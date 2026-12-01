<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Order;
use App\Models\Ticket;
use App\Services\AdultArea;
use App\Services\OrderService;
use App\Services\Wallet\AppleWallet;
use App\Services\Wallet\GoogleWallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class TicketController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): Response
    {
        $u = $request->user();
        $unlocked = AdultArea::peek($u);
        $reserveCutoff = now()->subMinutes((int) config('todentro.reserve_minutes'));

        $orders = Order::with(['event:id,city_id,title,slug,starts_at,ends_at,cover,adult,whatsapp_group_url', 'ticketType', 'tickets'])
            ->where('user_id', $u->id)
            ->whereIn('status', ['paid', 'pending', 'refunded'])
            ->get()
            // pedido pendente vencido não interessa mais
            ->reject(fn (Order $o) => $o->status === 'pending' && $o->created_at->lte($reserveCutoff))
            ->sortByDesc(fn (Order $o) => $o->event->starts_at)
            ->values();

        // discrição: ingressos +18 só aparecem com a área desbloqueada
        $hiddenAdult = 0;
        if (! $unlocked) {
            $hiddenAdult = $orders->filter(fn ($o) => $o->event->adult && $o->status === 'paid')->count();
            $orders = $orders->reject(fn ($o) => $o->event->adult)->values();
        }

        $paidEventIds = $orders->where('status', 'paid')->pluck('event_id')->unique();
        $announcements = Announcement::with('event:id,title')
            ->whereIn('event_id', $paidEventIds)->latest('id')->limit(10)->get()
            ->map(fn ($a) => ['id' => $a->id, 'body' => $a->body, 'event' => $a->event->title, 'created_at' => $a->created_at->toIso8601String()]);

        return Inertia::render('tickets/Index', [
            'orders' => $orders->map(fn (Order $o) => [
                'id' => $o->id,
                'status' => $o->status,
                'pay_url' => $o->status === 'pending' ? $o->pay_url : null,
                'refundable' => $this->orders->refundable($o),
                'refund_until' => OrderService::refundDeadline($o)?->toIso8601String(),
                'event' => [
                    'title' => $o->event->title,
                    'url' => $o->event->publicUrl(),
                    'cover' => $o->event->coverUrl(),
                    'starts_at' => $o->event->localIso(),
                    'past' => $o->event->ends_at->isPast(),
                    'adult' => $o->event->adult,
                    'group_url' => $o->status === 'paid' ? $o->event->whatsapp_group_url : null,
                ],
                'type' => ['label' => $o->ticketType->label(), 'color' => $o->ticketType->displayColor()],
                'tickets' => $o->tickets->map(fn (Ticket $t) => [
                    'code' => $t->code,
                    'holder_name' => $t->holder_name,
                    'status' => $t->status,
                    'checked_in' => (bool) $t->checked_in_at,
                ]),
            ]),
            'announcements' => $announcements,
            'hiddenAdult' => $hiddenAdult,
        ]);
    }

    /** Dono do ingresso (ou admin); ingressos +18 exigem a área desbloqueada. */
    private function loadTicket(Request $request, string $code): Ticket|RedirectResponse
    {
        $u = $request->user();
        $t = Ticket::with(['order:id,user_id,status', 'event', 'event.city:id,name,state,timezone'])->where('code', $code)->first();
        abort_unless($t && ($t->order->user_id === $u->id || $u->isAdmin()), 404);
        if ($t->event->adult && ! AdultArea::unlocked($u)) {
            $request->session()->put('adult_intended', route('tickets.show', $code, false));

            return to_route('adult.gate');
        }

        return $t;
    }

    public function apple(Request $request, string $code, AppleWallet $wallet): SymfonyResponse
    {
        abort_unless(AppleWallet::enabled(), 404);
        $t = $this->loadTicket($request, $code);
        if ($t instanceof RedirectResponse) {
            return $t;
        }

        return response($wallet->pkpass($t), 200, [
            'Content-Type' => 'application/vnd.apple.pkpass',
            'Content-Disposition' => 'attachment; filename="ingresso-'.$t->code.'.pkpass"',
        ]);
    }

    public function google(Request $request, string $code, GoogleWallet $wallet): RedirectResponse
    {
        abort_unless(GoogleWallet::enabled(), 404);
        $t = $this->loadTicket($request, $code);
        if ($t instanceof RedirectResponse) {
            return $t;
        }

        return redirect()->away($wallet->saveUrl($t));
    }

    public function show(Request $request, string $code): Response|RedirectResponse
    {
        $t = $this->loadTicket($request, $code);
        if ($t instanceof RedirectResponse) {
            return $t;
        }

        return Inertia::render('tickets/Show', [
            'wallet' => [
                'apple' => AppleWallet::enabled() && $t->status === 'valid',
                'google' => GoogleWallet::enabled() && $t->status === 'valid',
            ],
            'ticket' => [
                'code' => $t->code,
                'label' => $t->label,
                'color' => $t->color,
                'holder_name' => $t->holder_name,
                'status' => $t->status,
                'checked_in_at' => $t->checked_in_at?->toIso8601String(),
                'order_id' => $t->order_id,
            ],
            'event' => [
                'title' => $t->event->title,
                'starts_at' => $t->event->localIso(),
                'address' => $t->event->address,
                'city' => $t->event->city->name,
                'adult' => $t->event->adult,
                'directions' => $t->event->directions(),
            ],
        ]);
    }
}
