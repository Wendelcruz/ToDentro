<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProducerLead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Produtores interessados (página /para-produtores): acompanhamento e exportação. */
class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        $leads = $this->query($request)->with('city:id,name,state,timezone')->latest('id')->paginate(30)->withQueryString();

        // quem já tem conta com o mesmo e-mail (e se já é produtor)
        $accounts = User::whereIn('email', $leads->pluck('email'))->get(['email', 'role'])->keyBy('email');

        return Inertia::render('admin/Leads', [
            'leads' => $leads->through(fn (ProducerLead $l) => [
                'id' => $l->id,
                'name' => $l->name,
                'email' => $l->email,
                'phone' => $l->phone,
                'whatsapp' => 'https://wa.me/55'.preg_replace('/\D/', '', $l->phone),
                'instagram' => $l->instagram,
                'city' => $l->city ? $l->city->name.'/'.$l->city->state : null,
                'event_type' => ProducerLead::EVENT_TYPES[$l->event_type] ?? $l->event_type,
                'frequency' => ProducerLead::FREQUENCIES[$l->frequency] ?? $l->frequency,
                'message' => $l->message,
                'status' => $l->status,
                'notes' => $l->notes,
                'source' => trim(implode(' / ', array_filter([$l->utm_source, $l->utm_campaign]))) ?: null,
                'account' => $accounts->get($l->email)?->role,
                'created_at' => $l->created_at->toIso8601String(),
            ]),
            'filters' => ['q' => (string) $request->query('q'), 'status' => $request->query('status')],
            'statuses' => ProducerLead::STATUSES,
            'counts' => ProducerLead::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function update(Request $request, ProducerLead $lead): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(array_keys(ProducerLead::STATUSES))],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $lead->update($data);

        return back()->with('success', 'Contato atualizado.');
    }

    /** LGPD: apagar a pedido da pessoa. */
    public function destroy(ProducerLead $lead): RedirectResponse
    {
        $lead->delete();

        return back()->with('success', 'Contato apagado.');
    }

    public function csv(Request $request): StreamedResponse
    {
        $leads = $this->query($request)->with('city:id,name,state,timezone')->latest('id')->get();

        return response()->streamDownload(function () use ($leads) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel reconhece o UTF-8
            fputcsv($out, ['Data', 'Nome', 'E-mail', 'WhatsApp', 'Instagram', 'Cidade', 'Tipo', 'Frequência', 'Status', 'Origem', 'Mensagem', 'Anotações'], ';');
            foreach ($leads as $l) {
                fputcsv($out, [
                    $l->created_at->format('d/m/Y H:i'), $l->name, $l->email, $l->phone, $l->instagram ? '@'.$l->instagram : '',
                    $l->city ? $l->city->name.'/'.$l->city->state : '',
                    ProducerLead::EVENT_TYPES[$l->event_type] ?? $l->event_type,
                    ProducerLead::FREQUENCIES[$l->frequency] ?? $l->frequency,
                    ProducerLead::STATUSES[$l->status] ?? $l->status,
                    implode(' / ', array_filter([$l->utm_source, $l->utm_medium, $l->utm_campaign])),
                    $l->message, $l->notes,
                ], ';');
            }
            fclose($out);
        }, 'contatos-produtores-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** @return Builder<ProducerLead> */
    private function query(Request $request): Builder
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');

        return ProducerLead::query()
            ->when(array_key_exists((string) $status, ProducerLead::STATUSES), fn ($b) => $b->where('status', $status))
            ->when($q !== '', fn ($b) => $b->where(fn ($b) => $b
                ->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhere('instagram', 'like', '%'.ltrim($q, '@').'%')
                ->orWhere('phone', 'like', "%{$q}%")));
    }
}
