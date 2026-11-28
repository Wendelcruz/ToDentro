<?php

namespace App\Http\Controllers\Producer;

use App\Models\Event;
use App\Models\TicketType;
use App\Support\Br;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Tipos de ingresso. Área geral: nome livre (Inteira, Meia, VIP...) e cor da paleta.
 * Área +18: Casal / Solteiro / Solteira com cores fixas. O preço trava após a primeira venda.
 */
class TicketTypeController extends ProducerController
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        abort_if($event->status === 'cancelled', 422);
        $request->merge(['price_cents' => Br::parseMoney($request->input('price'))]);

        $rules = [
            'price_cents' => ['required', 'integer', 'min:0', 'max:10000000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'name' => ['nullable', 'string', 'max:80'],
        ];
        if ($event->adult) {
            $rules['kind'] = ['required', Rule::in(array_keys(Catalog::ADULT_KINDS))];
        } else {
            $rules['name'] = ['required', 'string', 'min:2', 'max:80'];
            $rules['color'] = ['required', Rule::in(array_keys(Catalog::GENERAL_COLORS))];
        }
        $data = $request->validate($rules, [
            'name.required' => 'Dê um nome ao ingresso (ex.: Inteira, Meia-entrada, VIP, Pista).',
            'kind.*' => 'Escolha Casal, Solteiro ou Solteira.',
        ], ['quantity' => 'quantidade', 'price_cents' => 'preço']);

        $type = $event->ticketTypes()->create([
            'kind' => $event->adult ? $data['kind'] : 'geral',
            'name' => $event->adult ? (($data['name'] ?? '') ?: '1º lote') : $data['name'],
            'price_cents' => $data['price_cents'],
            'quantity' => $data['quantity'],
            'color' => $event->adult ? null : $data['color'],
            'active' => true,
            'sort' => $event->ticketTypes()->count(),
        ]);

        return to_route('producer.events.show', [$event, 'aba' => 'ingressos'])->with('success', $type->label().' adicionado.');
    }

    /** Privê: cadastra Casal, Solteiro e Solteira de uma vez (quantidade 0 = não vender esse tipo). */
    public function storeAdultSet(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        abort_unless($event->adult && $event->status !== 'cancelled', 422);

        $kinds = array_keys(Catalog::ADULT_KINDS);
        $rows = [];
        foreach ($kinds as $k) {
            $rows[$k] = [
                'price_cents' => Br::parseMoney($request->input("types.$k.price")),
                'quantity' => (int) $request->input("types.$k.quantity"),
            ];
        }
        $request->merge(['set' => $rows]);
        $request->validate([
            'set.*.price_cents' => ['integer', 'min:0', 'max:10000000'],
            'set.*.quantity' => ['integer', 'min:0', 'max:100000'],
        ]);
        $selling = array_filter($rows, fn ($r) => $r['quantity'] > 0);
        if (! $selling) {
            return back()->withErrors(['types' => 'Informe a quantidade de pelo menos um tipo de ingresso.']);
        }

        $sort = $event->ticketTypes()->count();
        foreach ($selling as $kind => $r) {
            $event->ticketTypes()->create([
                'kind' => $kind,
                'name' => trim((string) $request->input('lot')) ?: '1º lote',
                'price_cents' => $r['price_cents'],
                'quantity' => $r['quantity'],
                'color' => null,
                'active' => true,
                'sort' => $sort++,
            ]);
        }

        return to_route('producer.events.show', [$event, 'aba' => 'ingressos'])
            ->with('success', count($selling).' tipo(s) de ingresso cadastrado(s).');
    }

    public function update(Request $request, TicketType $ticketType): RedirectResponse
    {
        $event = $ticketType->event;
        $this->authorizeEvent($request, $event);

        if ($request->boolean('toggle')) {
            $ticketType->update(['active' => ! $ticketType->active]);

            return back()->with('success', $ticketType->active ? 'Ingresso reativado.' : 'Ingresso pausado.');
        }

        $taken = $ticketType->orders()->whereIn('status', ['paid', 'pending'])->count();
        $request->merge(['price_cents' => Br::parseMoney($request->input('price'))]);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'min:'.max(1, $taken), 'max:100000'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], ['quantity.min' => "A quantidade não pode ser menor que o já vendido ({$taken})."], ['quantity' => 'quantidade']);

        $changes = ['quantity' => $data['quantity']];
        if (! empty($data['name']) && mb_strlen($data['name']) >= 2) {
            $changes['name'] = $data['name'];
        }
        if ($taken === 0) {
            $changes['price_cents'] = $data['price_cents'];
        }
        $ticketType->update($changes);

        return back()->with('success', 'Ingresso atualizado.');
    }
}
