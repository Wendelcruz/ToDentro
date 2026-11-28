<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Notifications\OrderConfirmed;
use App\Notifications\TicketsByEmail;
use App\Payments\InfinitePayGateway;
use App\Payments\ManualRefunds;
use App\Payments\PaymentGateway;
use App\Support\Br;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

class OrderService
{
    public function __construct(private PaymentGateway $gateway) {}

    /* ---------- taxa ---------- */

    public static function platformFee(int $priceCents): int
    {
        if ($priceCents <= 0) {
            return 0;
        }
        $fee = (int) round($priceCents * config('todentro.fee.percent') / 100);

        return max($fee, (int) config('todentro.fee.min_cents'));
    }

    /** @return array{price:int, fee:int, total:int, producer:int} */
    public static function amounts(int $priceCents, string $feePayer): array
    {
        $fee = self::platformFee($priceCents);
        if ($feePayer === 'producer') {
            return ['price' => $priceCents, 'fee' => $fee, 'total' => $priceCents, 'producer' => max(0, $priceCents - $fee)];
        }

        return ['price' => $priceCents, 'fee' => $fee, 'total' => $priceCents + $fee, 'producer' => $priceCents];
    }

    /* ---------- estoque ---------- */

    public static function taken(TicketType $type): int
    {
        $cutoff = now()->subMinutes((int) config('todentro.reserve_minutes'));

        return Order::where('ticket_type_id', $type->id)
            ->where(fn ($q) => $q->where('status', 'paid')
                ->orWhere(fn ($q) => $q->where('status', 'pending')->where('created_at', '>', $cutoff)))
            ->count();
    }

    public static function available(TicketType $type): int
    {
        return max(0, $type->quantity - self::taken($type));
    }

    /* ---------- pedidos ---------- */

    /**
     * @param  array{holder_name?: ?string, crs?: ?string, ticket_email?: ?string}  $details
     */
    public function create(User $buyer, Event $event, TicketType $type, ?string $partnerName = null, ?string $partnerCpf = null, array $details = []): Order
    {
        $amounts = self::amounts($type->price_cents, $event->fee_payer);
        // produtor aprovado recebe direto na InfinitePay dele; a taxa vira fatura semanal
        $producer = $event->producer()->first();
        $receiver = $this->gateway instanceof InfinitePayGateway && $producer?->receivesDirect() && $amounts['total'] > 0
            ? 'producer' : 'platform';
        if ($receiver === 'producer' && $producer->hasOverdueFees()) {
            throw new RuntimeException('As vendas deste evento estão pausadas no momento. Tente mais tarde.');
        }

        $order = DB::transaction(function () use ($buyer, $event, $type, $partnerName, $partnerCpf, $amounts, $details, $receiver) {
            // trava a linha do tipo de ingresso para evitar venda acima do estoque
            $locked = TicketType::whereKey($type->id)->lockForUpdate()->firstOrFail();
            if (self::available($locked) < 1) {
                throw new RuntimeException('Este ingresso acabou de esgotar.');
            }

            return Order::create([
                'user_id' => $buyer->id,
                'event_id' => $event->id,
                'ticket_type_id' => $type->id,
                'status' => 'pending',
                'price_cents' => $amounts['price'],
                'fee_cents' => $amounts['fee'],
                'total_cents' => $amounts['total'],
                'producer_cents' => $amounts['producer'],
                'partner_name' => $partnerName,
                'partner_cpf' => $partnerCpf,
                'holder_name' => $details['holder_name'] ?? null,
                'crs' => $details['crs'] ?? null,
                'ticket_email' => $details['ticket_email'] ?? null,
                'terms_accepted_at' => $details['terms_accepted_at'] ?? null,
                'gateway' => $this->gateway->name(),
                'receiver' => $receiver,
            ]);
        });

        if ($order->total_cents === 0) {
            $this->markPaid($order);

            return $order->refresh();
        }

        try {
            $charge = $this->gateway->createCharge($order);
        } catch (Throwable $e) {
            $order->update(['status' => 'cancelled']);
            throw $e;
        }
        $order->update([
            'gateway_ref' => $charge['ref'],
            'pay_url' => $charge['pay_url'],
            'split' => $charge['split'],
        ]);

        return $order;
    }

    /** Confirma o pagamento e emite os ingressos (idempotente). */
    public function markPaid(Order $order): void
    {
        $issued = DB::transaction(function () use ($order) {
            $o = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $o || in_array($o->status, ['paid', 'refunded'], true)) {
                return false;
            }
            $o->update(['status' => 'paid', 'paid_at' => now()]);

            $type = $o->ticketType;
            $buyer = $o->user;
            // o 1º titular é quem o comprador indicou (padrão: ele mesmo); o CPF fica o do comprador, responsável pela compra
            $holders = [[$o->holder_name ?: $buyer->name, $buyer->cpf]];
            if ($type->kind === 'casal') {
                $holders[] = [$o->partner_name ?: 'Acompanhante', $o->partner_cpf];
            }
            foreach ($holders as [$name, $cpf]) {
                $o->tickets()->create([
                    'event_id' => $o->event_id,
                    'kind' => $type->kind,
                    'label' => mb_substr($type->label(), 0, 80),
                    'color' => $type->displayColor(),
                    'holder_name' => $name,
                    'holder_cpf' => $cpf,
                    'code' => 'TD'.Br::randomCode(14),
                    'status' => 'valid',
                ]);
            }

            return true;
        });

        if ($issued) {
            $order->refresh();
            $order->user->notify(new OrderConfirmed($order));
            if ($order->ticket_email) {
                Notification::route('mail', $order->ticket_email)->notify(new TicketsByEmail($order));
            }
        }
    }

    public function markRefunded(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $o = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $o || $o->status === 'refunded') {
                return;
            }
            $o->update(['status' => 'refunded', 'refunded_at' => now()]);
            $o->tickets()->update(['status' => 'cancelled']);
        });
    }

    /**
     * Até quando o cliente pode desistir: X dias após o pagamento,
     * mas nunca a partir da 0h do dia do evento.
     */
    public static function refundDeadline(Order $order): ?Carbon
    {
        if (! $order->paid_at) {
            return null;
        }
        $byPurchase = $order->paid_at->copy()->addDays((int) config('todentro.refund_days'));
        $eventDay = $order->event->starts_at->copy()->startOfDay();

        return $byPurchase->lt($eventDay) ? $byPurchase : $eventDay;
    }

    /** Desistência pelo cliente (dentro do prazo, sem entrada registrada). */
    public function refundable(Order $order): bool
    {
        if ($order->status !== 'paid' || ! $order->paid_at) {
            return false;
        }
        if (now()->gte(self::refundDeadline($order))) {
            return false;
        }

        return ! $order->tickets()->whereNotNull('checked_in_at')->exists();
    }

    public function refund(Order $order): void
    {
        $manual = $order->total_cents > 0 && ($this->gateway instanceof ManualRefunds || $order->gateway === 'infinitepay');
        if ($order->gateway_ref && $order->total_cents > 0 && ! $manual) {
            $this->gateway->refund($order);
        }
        $this->markRefunded($order);
        if ($manual) {
            // o ingresso já foi cancelado; o dinheiro volta quando o admin fizer o estorno no app do gateway
            $order->forceFill(['manual_refund_at' => now()])->save();
        }
    }

    public function cancelPending(Order $order): void
    {
        if ($order->status === 'pending') {
            $order->update(['status' => 'cancelled']);
        }
    }
}
