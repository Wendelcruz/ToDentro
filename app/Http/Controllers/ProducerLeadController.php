<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\ProducerLead;
use App\Models\User;
use App\Notifications\NewProducerLead;
use App\Support\Br;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Página "Venda seus ingressos no Tô Dentro" e o formulário de interesse dos produtores. */
class ProducerLeadController extends Controller
{
    public function show(Request $request): Response
    {
        // guarda a origem do anúncio (utm) até o envio do formulário
        $utm = array_filter($request->only(['utm_source', 'utm_medium', 'utm_campaign']), fn ($v) => is_string($v) && $v !== '');
        if ($utm) {
            $request->session()->put('lead_utm', array_map(fn ($v) => mb_substr($v, 0, 120), $utm));
        }
        $u = $request->user();

        return Inertia::render('Producers', [
            'fee' => ['percent' => (float) config('todentro.fee.percent'), 'min_cents' => (int) config('todentro.fee.min_cents')],
            'refundDays' => (int) config('todentro.refund_days'),
            'eventTypes' => ProducerLead::EVENT_TYPES,
            'frequencies' => ProducerLead::FREQUENCIES,
            'prefill' => $u ? [
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'city' => $u->city_id ? City::find($u->city_id, ['id', 'name', 'state']) : null,
            ] : null,
            'sent' => (bool) $request->session()->get('lead_sent'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // robôs preenchem o campo escondido
        if (filled($request->input('website'))) {
            return back()->with('lead_sent', true);
        }
        $request->merge([
            'name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name'))),
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => Br::digits($request->input('phone')),
            'instagram' => ltrim(trim((string) $request->input('instagram')), '@') ?: null,
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'digits_between:10,11'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9._]+$/'],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'event_type' => ['required', Rule::in(array_keys(ProducerLead::EVENT_TYPES))],
            'frequency' => ['required', Rule::in(array_keys(ProducerLead::FREQUENCIES))],
            'message' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'Precisamos da sua autorização para entrar em contato.',
            'phone.digits_between' => 'Informe um WhatsApp com DDD.',
            'instagram.regex' => 'Informe só o @ do Instagram (letras, números, ponto e _).',
        ], ['name' => 'nome', 'phone' => 'WhatsApp', 'event_type' => 'tipo de evento', 'frequency' => 'frequência']);

        $fields = collect($data)->except('consent')->all() + session('lead_utm', []) + [
            'consent_at' => now(),
            'user_id' => $request->user()?->id ?? User::where('email', $data['email'])->value('id'),
        ];
        $fields['phone'] = Br::maskPhone($data['phone']);

        // mesmo e-mail nos últimos 30 dias: atualiza em vez de duplicar
        $lead = ProducerLead::where('email', $data['email'])->where('created_at', '>', now()->subDays(30))->latest('id')->first();
        if ($lead) {
            $lead->update(collect($fields)->except(['status', 'notes'])->all());
        } else {
            $lead = ProducerLead::create($fields);
            Notification::send(User::where('role', 'admin')->where('status', 'active')->get(), new NewProducerLead($lead));
        }
        $request->session()->forget('lead_utm');

        return back()->with('lead_sent', true);
    }
}
