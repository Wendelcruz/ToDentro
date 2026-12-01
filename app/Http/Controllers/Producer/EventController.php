<?php

namespace App\Http\Controllers\Producer;

use App\Models\City;
use App\Models\Event;
use App\Models\Payout;
use App\Models\Region;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Services\EventCash;
use App\Services\ImageStore;
use App\Services\OrderService;
use App\Support\Br;
use App\Support\Catalog;
use App\Support\Geocoder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EventController extends ProducerController
{
    public function __construct(private OrderService $orders) {}

    public function create(): Response
    {
        return Inertia::render('producer/EventForm', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $data['producer_id'] = $request->user()->id;
        $data['status'] = 'draft';
        $data['adult'] = $request->boolean('adult');
        $data['address_hidden'] = $data['adult'];
        if ($data['adult']) {
            $data['min_age'] = 18;
        }
        $data['cover'] = $this->saveCover($request);

        $event = Event::create($data);
        $this->applyLocation($request, $event, true);

        return to_route('producer.events.show', [$event, 'aba' => 'ingressos'])
            ->with('success', 'Evento criado como rascunho. Agora cadastre os ingressos e publique.');
    }

    public function edit(Request $request, Event $event): Response
    {
        $this->authorizeEvent($request, $event);

        return Inertia::render('producer/EventForm', $this->formData($event));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $data = $this->validated($request, $event);

        // a área (geral/+18) só muda enquanto não houver ingressos cadastrados
        if (! $event->ticketTypes()->exists()) {
            $data['adult'] = $request->boolean('adult');
        }
        $adult = $data['adult'] ?? $event->adult;
        $data['address_hidden'] = $adult;
        if ($adult) {
            $data['min_age'] = 18;
        }
        if ($request->hasFile('cover')) {
            $old = $event->cover;
            $data['cover'] = $this->saveCover($request);
            ImageStore::delete($old);
        }

        $changedWhenOrWhere = $event->starts_at->format('Y-m-d H:i') !== $data['starts_at']->format('Y-m-d H:i')
            || $event->address !== $data['address']
            || $event->city_id !== $data['city_id'];
        $placeChanged = $event->address !== $data['address'] || $event->city_id !== $data['city_id']
            || (string) $event->neighborhood !== (string) $data['neighborhood'];
        $event->update($data);
        $this->applyLocation($request, $event, $placeChanged);

        if ($changedWhenOrWhere && $event->orders()->where('status', 'paid')->exists()) {
            $event->announcements()->create([
                'body' => 'Atualização do evento: '.$event->localFormat('D, d/m · H\hi').' · '.$event->address,
            ]);
        }

        return to_route('producer.events.show', $event)->with('success', 'Evento atualizado.');
    }

    public function show(Request $request, Event $event): Response
    {
        $this->authorizeEvent($request, $event);
        $event->load(['city:id,name,state,timezone', 'region:id,name', 'photos', 'producer:id,name,pix_key']);

        $types = $event->ticketTypes()->withCount([
            'orders as sold' => fn ($q) => $q->where('status', 'paid'),
            'orders as taken' => fn ($q) => $q->whereIn('status', ['paid', 'pending']),
        ])->get()->map(fn (TicketType $t) => [
            'id' => $t->id,
            'kind' => $t->kind,
            'label' => $t->label(),
            'name' => $t->name,
            'color' => $t->displayColor(),
            'price' => $t->price_cents,
            'quantity' => $t->quantity,
            'active' => $t->active,
            'sold' => $t->sold,
            'locked' => $t->taken > 0,
            'available' => OrderService::available($t),
        ]);

        $tickets = Ticket::query()
            ->join('orders', 'orders.id', '=', 'tickets.order_id')
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->where('tickets.event_id', $event->id)
            ->where('orders.status', 'paid')
            ->orderBy('tickets.holder_name')
            ->limit(5000)
            ->get(['tickets.id', 'tickets.holder_name', 'tickets.label', 'tickets.color', 'tickets.code', 'tickets.checked_in_at', 'tickets.status', 'users.email', 'users.phone', 'orders.crs']);

        $byKind = $tickets->where('status', 'valid')->groupBy('label')->map(fn ($g, $label) => [
            'label' => $label,
            'color' => $g->first()->color,
            'total' => $g->count(),
            'inside' => $g->whereNotNull('checked_in_at')->count(),
        ])->values();

        return Inertia::render('producer/EventManage', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'status' => $event->status,
                'adult' => $event->adult,
                'starts_at' => $event->localIso(),
                'ends_at' => $event->localIso('ends_at'),
                'past' => $event->ends_at->isPast(),
                'city' => $event->city->name,
                'address' => $event->address,
                'has_point' => $event->hasPoint(),
                'geo_source' => $event->geo_source,
                'cover' => $event->coverUrl(),
                'public_url' => $event->publicUrl(),
                'fee_payer' => $event->fee_payer,
            ],
            'tab' => in_array($request->query('aba'), ['resumo', 'ingressos', 'participantes', 'fotos', 'avisos', 'caixa'], true)
                ? $request->query('aba') : 'resumo',
            'types' => $types,
            'byKind' => $byKind,
            'participants' => $tickets->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->holder_name,
                'label' => $t->label,
                'color' => $t->color,
                'code' => $t->code,
                'status' => $t->status,
                'checked_in_at' => $t->checked_in_at?->toIso8601String(),
                'email' => $t->email,
                'phone' => $t->phone,
                'crs' => $t->crs,
            ]),
            'photos' => $event->photos->map(fn ($p) => ['id' => $p->id, 'url' => $p->url]),
            'announcements' => $event->announcements()->get(['id', 'body', 'created_at']),
            'cash' => EventCash::for($event),
            'payouts' => Payout::where('event_id', $event->id)->latest('id')->get(['id', 'amount_cents', 'status', 'note', 'created_at', 'paid_at']),
            'hasPix' => (bool) $event->producer->pix_key,
            'refundDays' => (int) config('todentro.refund_days'),
            'generalColors' => Catalog::GENERAL_COLORS,
            'adultKinds' => Catalog::ADULT_KINDS,
        ]);
    }

    public function status(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $to = $request->input('status');
        abort_if($event->status === 'cancelled', 422, 'Evento cancelado não pode mudar de status.');

        if ($to === 'published') {
            if (! $event->ticketTypes()->where('active', true)->exists()) {
                return to_route('producer.events.show', [$event, 'aba' => 'ingressos'])
                    ->with('error', 'Cadastre pelo menos um tipo de ingresso antes de publicar.');
            }
            $event->update(['status' => 'published']);

            return back()->with('success', 'Evento publicado! Ele já aparece no site.');
        }
        if ($to === 'draft') {
            $event->update(['status' => 'draft']);

            return back()->with('success', 'Evento ocultado. Ingressos já vendidos continuam válidos.');
        }
        if ($to === 'cancelled') {
            if ($request->input('confirm') !== 'CANCELAR') {
                return back()->with('error', 'Para cancelar, digite CANCELAR no campo de confirmação.');
            }
            $event->update(['status' => 'cancelled']);
            $fails = 0;
            foreach ($event->orders()->where('status', 'paid')->get() as $order) {
                try {
                    $this->orders->refund($order);
                } catch (Throwable $e) {
                    Log::error('Estorno no cancelamento falhou', ['order' => $order->id, 'error' => $e->getMessage()]);
                    $fails++;
                }
            }
            $event->orders()->where('status', 'pending')->update(['status' => 'cancelled']);
            $event->announcements()->create(['body' => 'Este evento foi cancelado pelo produtor. Os valores pagos serão devolvidos integralmente.']);

            return back()->with(
                $fails ? 'error' : 'success',
                $fails ? "Evento cancelado, mas {$fails} estorno(s) falharam. Fale com o suporte." : 'Evento cancelado e todos os pedidos estornados.'
            );
        }

        return back();
    }

    public function csv(Request $request, Event $event): StreamedResponse
    {
        $this->authorizeEvent($request, $event);
        $rows = DB::table('tickets')
            ->join('orders', 'orders.id', '=', 'tickets.order_id')
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->where('tickets.event_id', $event->id)
            ->where('orders.status', 'paid')
            ->orderBy('tickets.holder_name')
            ->get(['tickets.holder_name', 'tickets.holder_cpf', 'tickets.label', 'tickets.code', 'tickets.checked_in_at', 'users.email', 'users.phone', 'orders.crs']);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel reconhece o UTF-8
            fputcsv($out, ['Nome', 'CPF', 'Tipo', 'Código', 'Entrada', 'E-mail', 'Celular', 'CRS'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->holder_name, Br::formatCpf($r->holder_cpf), $r->label, $r->code,
                    $r->checked_in_at ? date('d/m/Y H:i', strtotime($r->checked_in_at)) : '', $r->email, $r->phone, $r->crs,
                ], ';');
            }
            fclose($out);
        }, 'participantes-'.$event->id.'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** @return array<string, mixed> */
    private function formData(?Event $event): array
    {
        $event?->loadMissing('city');
        $cityInfo = fn (?City $c) => $c?->only(['id', 'name', 'state', 'timezone']);

        return [
            'event' => $event ? [
                'id' => $event->id,
                'title' => $event->title,
                'description' => $event->description,
                'city_id' => $event->city_id,
                'region_id' => $event->region_id,
                'neighborhood' => $event->neighborhood,
                'address' => $event->address,
                'links' => $event->links,
                // o formulário trabalha no horário local da cidade do evento
                'starts_at' => $event->starts_at->copy()->setTimezone($event->tz())->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at->copy()->setTimezone($event->tz())->format('Y-m-d\TH:i'),
                'city' => $cityInfo($event->city),
                'fee_payer' => $event->fee_payer,
                'adult' => $event->adult,
                'min_age' => $event->min_age,
                'whatsapp_group_url' => $event->whatsapp_group_url,
                'crs_mode' => $event->crs_mode,
                'cover' => $event->coverUrl(),
                'adult_locked' => $event->ticketTypes()->exists(),
                'lat' => $event->lat,
                'lng' => $event->lng,
                'geo_source' => $event->geo_source,
            ] : null,
            // a cidade é escolhida pela busca (todos os municípios); regiões só existem nas cidades que o admin dividiu
            'defaultCity' => $event ? null : $cityInfo(City::find(auth()->user()->city_id)),
            'regions' => Region::orderBy('sort')->get(['id', 'city_id', 'name']),
            'ageRatings' => Catalog::AGE_RATINGS,
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Event $event): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['nullable', 'string', 'max:10000'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('active', true)],
            'region_id' => ['nullable', Rule::exists('regions', 'id')->where('city_id', $request->integer('city_id'))],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'links' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'fee_payer' => ['required', Rule::in(['buyer', 'producer'])],
            'min_age' => ['required', 'integer', Rule::in(array_keys(Catalog::AGE_RATINGS))],
            'adult' => ['boolean'],
            'cover' => ['nullable', 'image', 'max:8192'],
            // só links de convite do WhatsApp
            'whatsapp_group_url' => ['nullable', 'string', 'max:255', 'regex:#^https://chat\.whatsapp\.com/[A-Za-z0-9]+/?(\?\S*)?$#'],
            'crs_mode' => ['nullable', Rule::in(['off', 'optional', 'required'])],
            // ponto no mapa marcado à mão: "lat, lng" ou link do Google Maps com as coordenadas
            'location' => ['nullable', 'string', 'max:1000', function (string $attr, mixed $v, \Closure $fail) {
                if (trim((string) $v) !== '' && ! Geocoder::parse((string) $v)) {
                    $fail('Não entendemos esse ponto. Cole as coordenadas, por exemplo: -19.9320, -43.9380.');
                }
            }],
        ], [
            'ends_at.after' => 'O término precisa ser depois do início.',
            'city_id.exists' => 'Escolha a cidade na lista.',
            'city_id.required' => 'Escolha a cidade na lista.',
            'whatsapp_group_url.regex' => 'Cole o link de convite do grupo (começa com https://chat.whatsapp.com/).',
        ], [
            'title' => 'nome do evento', 'address' => 'endereço', 'starts_at' => 'início', 'ends_at' => 'término',
        ]);

        // até 5 links http(s), um por linha
        $links = collect(preg_split('/\r?\n/', (string) ($data['links'] ?? '')))
            ->map(fn ($l) => trim($l))
            ->filter(fn ($l) => preg_match('#^https?://\S+$#i', $l))
            ->take(5)->implode("\n");
        $tz = City::whereKey((int) $data['city_id'])->value('timezone') ?: config('app.timezone');

        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'city_id' => (int) $data['city_id'],
            'region_id' => $data['region_id'] ?? null,
            'neighborhood' => $data['neighborhood'] ?? null,
            'address' => $data['address'],
            'links' => $links ?: null,
            // o produtor digita no horário local da cidade; gravamos no fuso do servidor
            'starts_at' => Carbon::parse($data['starts_at'], $tz)->setTimezone(config('app.timezone')),
            'ends_at' => Carbon::parse($data['ends_at'], $tz)->setTimezone(config('app.timezone')),
            'fee_payer' => $data['fee_payer'],
            'min_age' => (int) $data['min_age'],
            'whatsapp_group_url' => trim((string) ($data['whatsapp_group_url'] ?? '')) ?: null,
            'crs_mode' => $data['crs_mode'] ?? 'off',
        ];
    }

    /**
     * Ponto no mapa: o que o produtor colou vale; campo vazio = achar pelo endereço
     * (quando o local mudou, quando ainda não há ponto ou quando ele limpou o ponto manual).
     */
    private function applyLocation(Request $request, Event $event, bool $placeChanged): void
    {
        $manual = Geocoder::parse((string) $request->input('location'));
        if ($manual) {
            $event->forceFill(['lat' => $manual[0], 'lng' => $manual[1], 'geo_source' => 'manual'])->saveQuietly();

            return;
        }
        if ($event->geo_source === 'manual' || $placeChanged || ! $event->hasPoint()) {
            $event->forceFill(['geo_source' => null])->saveQuietly();
            Geocoder::locate($event);
        }
    }

    private function saveCover(Request $request): ?string
    {
        if (! $request->hasFile('cover')) {
            return null;
        }
        try {
            return ImageStore::save($request->file('cover'), 'covers');
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['cover' => $e->getMessage()]);
        }
    }
}
