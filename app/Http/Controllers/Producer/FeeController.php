<?php

namespace App\Http\Controllers\Producer;

use App\Models\FeeInvoice;
use App\Models\Order;
use App\Notifications\RefundCompleted;
use App\Services\FeeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

/** Produtor que recebe direto: faturas da taxa do Tô Dentro e estornos que ele mesmo faz no app. */
class FeeController extends ProducerController
{
    public function __construct(private FeeBilling $billing) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $u = $request->user();

        // volta do pagamento da fatura: confirma na InfinitePay
        if ($id = FeeInvoice::idFromNsu($request->query('order_nsu'))) {
            $inv = FeeInvoice::where('producer_id', $u->id)->find($id);
            if ($inv && $request->filled(['transaction_nsu', 'slug'])) {
                try {
                    if ($this->billing->confirm($inv, (string) $request->query('transaction_nsu'), (string) $request->query('slug'))) {
                        return to_route('producer.fees')->with('success', "Fatura #{$inv->id} paga. Obrigado!");
                    }
                } catch (Throwable) {
                    // o webhook confirma depois
                }
            }
        }

        return Inertia::render('producer/Fees', [
            'direct' => $u->receivesDirect(),
            'accrued' => FeeBilling::accrued($u->id),
            'dueDays' => (int) config('todentro.fee_invoice_due_days'),
            'invoices' => $u->feeInvoices()->latest('id')->limit(100)->get()->map(fn (FeeInvoice $i) => [
                'id' => $i->id,
                'amount' => $i->amount_cents,
                'orders' => $i->orders_count,
                'status' => $i->status,
                'overdue' => $i->isOverdue(),
                'due_at' => $i->due_at->toIso8601String(),
                'paid_at' => $i->paid_at?->toIso8601String(),
                'created_at' => $i->created_at->toIso8601String(),
            ]),
            'refunds' => Order::with(['user:id,name,email,phone', 'event:id,title,producer_id'])
                ->where('receiver', 'producer')
                ->whereNotNull('manual_refund_at')
                ->whereHas('event', fn ($q) => $q->where('producer_id', $u->id))
                ->orderByRaw('manual_refund_done_at is not null')->latest('manual_refund_at')->limit(200)->get()
                ->map(fn (Order $o) => [
                    'id' => $o->id,
                    'event' => $o->event->title,
                    'buyer' => $o->user->name,
                    'email' => $o->user->email,
                    'amount' => $o->total_cents,
                    'transaction' => $o->gateway_txn,
                    'receipt_url' => $o->receipt_url,
                    'requested_at' => $o->manual_refund_at->toIso8601String(),
                    'done_at' => $o->manual_refund_done_at?->toIso8601String(),
                ]),
        ]);
    }

    public function pay(Request $request, FeeInvoice $invoice): HttpResponse
    {
        abort_unless($invoice->producer_id === $request->user()->id, 404);
        if ($invoice->status !== 'open') {
            return to_route('producer.fees');
        }
        $url = $this->billing->ensureLink($invoice);

        return $url ? Inertia::location($url) : back()->with('error', 'Não foi possível gerar o link de pagamento agora. Tente de novo em instantes.');
    }

    public function refundDone(Request $request, Order $order): RedirectResponse
    {
        $order->loadMissing('event:id,producer_id');
        abort_unless($order->receiver === 'producer' && $order->event->producer_id === $request->user()->id, 404);
        abort_unless($order->manual_refund_at && ! $order->manual_refund_done_at, 422);
        $order->forceFill(['manual_refund_done_at' => now()])->save();
        if ($order->user()->where('status', 'active')->exists()) {
            $order->user->notify(new RefundCompleted($order)); // avisa o comprador
        }

        return back()->with('success', "Estorno do pedido #{$order->id} marcado como feito.");
    }
}
