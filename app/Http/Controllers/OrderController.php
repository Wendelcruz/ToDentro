<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use App\Payments\InfinitePayGateway;
use App\Payments\PaymentGateway;
use App\Rules\Cpf;
use App\Services\AdultArea;
use App\Services\OrderService;
use App\Support\Br;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function store(Request $request, Event $event): HttpResponse
    {
        $u = $request->user();
        abort_if($event->status !== 'published' || $event->ends_at->isPast(), 404);
        if ($event->adult && ! AdultArea::unlocked($u)) {
            $request->session()->put('adult_intended', $event->publicUrl());

            return to_route('adult.gate');
        }
        if (! $u->cpf) {
            return to_route('account.edit')->with('error', 'Complete seu CPF em Minha conta antes de comprar.');
        }

        $data = $request->validate([
            'ticket_type_id' => ['required', 'integer', Rule::exists('ticket_types', 'id')
                ->where('event_id', $event->id)->where('active', true)],
        ], ['ticket_type_id.*' => 'Escolha um tipo de ingresso.']);
        $type = $event->ticketTypes()->findOrFail($data['ticket_type_id']);

        $partnerName = $partnerCpf = null;
        if ($event->adult && $type->kind === 'casal') {
            $request->merge([
                'partner_name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('partner_name'))),
                'partner_cpf' => Br::digits($request->input('partner_cpf')),
            ]);
            $request->validate([
                'partner_name' => ['required', 'min:5', 'max:160', 'regex:/\S+\s+\S+/'],
                'partner_cpf' => ['required', new Cpf, Rule::notIn([$u->cpf])],
                'partner_adult' => ['accepted'],
            ], [
                'partner_name.*' => 'Informe o nome completo do seu par.',
                'partner_cpf.not_in' => 'Informe o CPF do seu par, não o seu.',
                'partner_adult.accepted' => 'Confirme que o seu par tem 18 anos ou mais.',
            ]);
            $partnerName = $request->input('partner_name');
            $partnerCpf = $request->input('partner_cpf');
        }

        // Privê: nome de quem vai usar o ingresso (padrão: o comprador); CRS conforme o evento
        $request->merge([
            'holder_name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('holder_name'))),
            'crs' => Br::digits($request->input('crs')),
            'ticket_email' => strtolower(trim((string) $request->input('ticket_email'))),
        ]);
        $crsMode = $event->crsMode();
        $extra = $request->validate([
            'holder_name' => $event->adult ? ['required', 'min:5', 'max:160', 'regex:/\S+\s+\S+/'] : ['nullable'],
            'crs' => match ($crsMode) {
                'required' => ['required', 'digits_between:1,20'],
                'optional' => ['nullable', 'digits_between:1,20'],
                default => ['nullable'],
            },
            'ticket_email' => ['nullable', 'email', 'max:190'],
            'accept_terms' => ['accepted'],
        ], [
            'accept_terms.accepted' => 'Para comprar, confirme que está ciente das condições do ingresso.',
            'holder_name.*' => 'Informe o nome completo de quem vai usar o ingresso.',
            'crs.required' => 'Este evento exige o número do seu CRS.',
            'crs.digits_between' => 'O CRS deve ter só números.',
            'ticket_email.email' => 'Informe um e-mail válido para receber o ingresso.',
        ]);
        $details = [
            'holder_name' => $event->adult ? $extra['holder_name'] : null,
            'crs' => $crsMode !== 'off' ? (($extra['crs'] ?? '') ?: null) : null,
            'ticket_email' => ($extra['ticket_email'] ?? '') ?: null,
            'terms_accepted_at' => now(),
        ];

        try {
            $order = $this->orders->create($u, $event, $type, $partnerName, $partnerCpf, $details);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['ticket_type_id' => $e->getMessage()]);
        } catch (Throwable $e) {
            Log::error('Falha ao criar cobrança', ['event' => $event->id, 'error' => $e->getMessage()]);
            throw ValidationException::withMessages([
                'ticket_type_id' => 'Não foi possível iniciar o pagamento agora. Tente de novo em instantes.',
            ]);
        }

        if ($order->status === 'paid') {
            return to_route('orders.show', $order)->with('success', 'Pronto, você está dentro!');
        }

        // página de pagamento do gateway (externa: InfinitePay ou Asaas)
        return Inertia::location($order->pay_url);
    }

    public function show(Request $request, Order $order): Response|RedirectResponse
    {
        if ($redirect = $this->authorizeOrder($request, $order)) {
            return $redirect;
        }
        // volta da página da InfinitePay: os dados da URL não são confiáveis, então confirma na própria InfinitePay
        $gateway = app(PaymentGateway::class);
        if ($order->status === 'pending' && $gateway instanceof InfinitePayGateway && $request->filled(['transaction_nsu', 'slug'])) {
            try {
                if (InfinitePayWebhookController::confirm($order, (string) $request->query('transaction_nsu'), (string) $request->query('slug'), $gateway, $this->orders, $request->query('receipt_url'))) {
                    return to_route('orders.show', $order)->with('success', 'Pagamento confirmado. Você está dentro!');
                }
            } catch (Throwable $e) {
                Log::warning('InfinitePay: confirmação no retorno falhou', ['order' => $order->id, 'error' => $e->getMessage()]);
            }
        }
        $order->load(['event', 'ticketType', 'tickets']);

        return Inertia::render('orders/Show', [
            'order' => [
                'id' => $order->id,
                'status' => $order->status,
                'price' => $order->price_cents,
                'fee' => $order->total_cents - $order->price_cents,
                'total' => $order->total_cents,
                // depois do prazo de reserva o ingresso volta ao estoque: não oferece mais o link
                'pay_url' => $order->status === 'pending'
                    && $order->created_at->gt(now()->subMinutes((int) config('todentro.reserve_minutes')))
                    ? $order->pay_url : null,
                'created_at' => $order->created_at->toIso8601String(),
                'paid_at' => $order->paid_at?->toIso8601String(),
                'refunded_at' => $order->refunded_at?->toIso8601String(),
                'type' => ['label' => $order->ticketType->label(), 'color' => $order->ticketType->displayColor()],
                'partner_name' => $order->partner_name,
                'tickets' => $order->tickets->map(fn ($t) => [
                    'code' => $t->code,
                    'holder_name' => $t->holder_name,
                    'status' => $t->status,
                    'checked_in_at' => $t->checked_in_at?->toIso8601String(),
                ]),
            ],
            'event' => [
                'title' => $order->event->title,
                'url' => $order->event->publicUrl(),
                'starts_at' => $order->event->starts_at->toIso8601String(),
                'adult' => $order->event->adult,
                'group_url' => $order->status === 'paid' ? $order->event->whatsapp_group_url : null,
            ],
            'refundable' => $this->orders->refundable($order),
            'refundUntil' => OrderService::refundDeadline($order)?->toIso8601String(),
            'manualRefund' => $order->manual_refund_at ? [
                'requested_at' => $order->manual_refund_at->toIso8601String(),
                'done_at' => $order->manual_refund_done_at?->toIso8601String(),
                'days' => (int) config('todentro.manual_refund_business_days'),
            ] : null,
            'refundDays' => (int) config('todentro.refund_days'),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($redirect = $this->authorizeOrder($request, $order)) {
            return $redirect;
        }
        if ($order->status === 'pending') {
            $this->orders->cancelPending($order);

            return to_route('orders.show', $order)->with('success', 'Pedido cancelado.');
        }
        if (! $this->orders->refundable($order)) {
            return to_route('orders.show', $order)
                ->with('error', 'Este pedido não pode mais ser cancelado pelo site. Fale com o suporte.');
        }
        try {
            $this->orders->refund($order);
        } catch (Throwable $e) {
            Log::error('Falha no estorno', ['order' => $order->id, 'error' => $e->getMessage()]);

            return to_route('orders.show', $order)
                ->with('error', 'Não foi possível estornar agora. Tente de novo ou fale com o suporte.');
        }

        if ($order->fresh()->manual_refund_at) {
            $days = (int) config('todentro.manual_refund_business_days');

            return to_route('orders.show', $order)->with('success',
                'Seu ingresso foi cancelado. O estorno de '.Br::money($order->total_cents)." será feito em até {$days} dias úteis, pela mesma forma de pagamento, e você receberá um aviso por e-mail.");
        }

        return to_route('orders.show', $order)
            ->with('success', 'Pedido cancelado. O valor total, incluindo a taxa, será devolvido pela mesma forma de pagamento.');
    }

    /** Só o dono (ou admin) vê o pedido; pedidos +18 exigem a área desbloqueada. */
    public static function authorizeOrder(Request $request, Order $order): ?RedirectResponse
    {
        /** @var User $u */
        $u = $request->user();
        abort_unless($order->user_id === $u->id || $u->isAdmin(), 404);
        if ($order->event()->value('adult') && ! AdultArea::unlocked($u)) {
            $request->session()->put('adult_intended', $request->getRequestUri());

            return to_route('adult.gate');
        }

        return null;
    }
}
