<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\TicketType;
use App\Payments\InfinitePayGateway;
use App\Payments\PaymentGateway;
use App\Services\AdultArea;
use App\Services\OrderService;
use App\Support\EventPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function show(Request $request, string $ref): Response
    {
        return $this->render($request, $ref, false);
    }

    public function showAdult(Request $request, string $ref): Response|RedirectResponse
    {
        $u = $request->user();
        $ev = Event::where('adult', true)->find((int) $ref);
        if (! ($ev && $ev->isOwnedBy($u)) && ! AdultArea::unlocked($u)) {
            $request->session()->put('adult_intended', $request->getRequestUri());

            return to_route('adult.gate');
        }

        return $this->render($request, $ref, true);
    }

    private function render(Request $request, string $ref, bool $adultRoute): Response
    {
        $u = $request->user();
        $ev = Event::with(['city', 'region', 'producer:id,name', 'photos'])->find((int) $ref);

        // um evento +18 nunca aparece pela rota geral (nem confirma que existe)
        abort_if(! $ev || $ev->adult !== $adultRoute || ! AdultArea::canSeeEvent($ev, $u), 404);

        if (! $u) {
            // depois de entrar/criar conta, volta para este evento
            $request->session()->put('url.intended', $ev->publicUrl());
        }
        $isOwner = $ev->isOwnedBy($u);
        $hasTicket = $u && $ev->orders()->where('user_id', $u->id)->where('status', 'paid')->exists();
        // produtor que recebe direto e tem fatura de taxa vencida: vendas pausadas
        $owner = $ev->producer()->first();
        $salesPaused = app(PaymentGateway::class) instanceof InfinitePayGateway
            && $owner?->receivesDirect() && $owner->hasOverdueFees();
        // área geral: endereço sempre visível; área +18: só depois da compra (ou para o dono)
        $showAddress = ! $ev->adult || $hasTicket || $isOwner;
        $place = $ev->neighborhood ?: EventPresenter::shortRegion($ev->region?->name);

        $types = $ev->ticketTypes()->where('active', true)->orderBy('price_cents')->get()
            ->map(function (TicketType $t) use ($ev) {
                $a = OrderService::amounts($t->price_cents, $ev->fee_payer);

                return [
                    'id' => $t->id,
                    'kind' => $t->kind,
                    'label' => $t->label(),
                    'name' => $t->name,
                    'color' => $t->displayColor(),
                    'people' => $t->people(),
                    'price' => $a['price'],
                    'fee' => $a['total'] - $a['price'],
                    'total' => $a['total'],
                    'available' => OrderService::available($t) > 0,
                ];
            });

        return Inertia::render('events/Show', [
            'event' => [
                'id' => $ev->id,
                'title' => $ev->title,
                'description' => $ev->description,
                'cover' => $ev->coverUrl(),
                'photos' => $ev->photos->pluck('url')->values(),
                'links' => $ev->linkList(),
                'starts_at' => $ev->starts_at->toIso8601String(),
                'ends_at' => $ev->ends_at->toIso8601String(),
                'min_age' => $ev->min_age,
                'adult' => $ev->adult,
                'status' => $ev->status,
                'producer' => $ev->producer->name,
                'city' => $ev->city->name,
                'place' => $place,
                'address' => $showAddress ? $ev->address : null,
                'map_url' => $showAddress
                    ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($ev->address.', '.$ev->city->name)
                    : null,
                'url' => $ev->publicUrl(),
                'crs_mode' => $ev->crsMode(),
                // o link do grupo só vai para quem comprou (ou para o dono)
                'has_group' => (bool) $ev->whatsapp_group_url,
                'group_url' => $hasTicket || $isOwner ? $ev->whatsapp_group_url : null,
            ],
            'types' => $types,
            'canBuy' => $ev->status === 'published' && $ev->ends_at->isFuture() && ! $salesPaused,
            'salesPaused' => $salesPaused,
            'hasTicket' => $hasTicket,
            'isOwner' => $isOwner,
            'announcements' => $hasTicket || $isOwner
                ? $ev->announcements()->get(['id', 'body', 'created_at'])
                : [],
            'refundDays' => (int) config('todentro.refund_days'),
        ]);
    }
}
