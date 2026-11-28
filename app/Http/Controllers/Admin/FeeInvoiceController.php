<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Faturas da taxa dos produtores que recebem direto. */
class FeeInvoiceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Fees', [
            'invoices' => FeeInvoice::with('producer:id,name,email')
                ->orderByRaw("status = 'open' desc")->latest('id')->limit(300)->get()
                ->map(fn (FeeInvoice $i) => [
                    'id' => $i->id,
                    'producer' => $i->producer->name,
                    'email' => $i->producer->email,
                    'amount' => $i->amount_cents,
                    'orders' => $i->orders_count,
                    'status' => $i->status,
                    'overdue' => $i->isOverdue(),
                    'due_at' => $i->due_at->toIso8601String(),
                    'paid_at' => $i->paid_at?->toIso8601String(),
                    'note' => $i->note,
                ]),
        ]);
    }

    /** Baixa manual (pago por outro meio) ou cancelamento (as taxas voltam a ser faturáveis). */
    public function update(Request $request, FeeInvoice $invoice): RedirectResponse
    {
        abort_unless($invoice->status === 'open', 422, 'Esta fatura já foi resolvida.');
        $data = $request->validate(['action' => ['required', Rule::in(['paid', 'cancel'])], 'note' => ['nullable', 'string', 'max:255']]);

        if ($data['action'] === 'paid') {
            $invoice->update(['status' => 'paid', 'paid_at' => now(), 'note' => $data['note'] ?? 'Baixa manual']);

            return back()->with('success', "Fatura #{$invoice->id} marcada como paga.");
        }
        Order::where('fee_invoice_id', $invoice->id)->update(['fee_invoice_id' => null]);
        $invoice->update(['status' => 'cancelled', 'note' => $data['note'] ?? null]);

        return back()->with('success', "Fatura #{$invoice->id} cancelada.");
    }
}
