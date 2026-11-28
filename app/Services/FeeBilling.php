<?php

namespace App\Services;

use App\Models\FeeInvoice;
use App\Models\Order;
use App\Models\User;
use App\Notifications\FeeInvoiceIssued;
use App\Payments\InfinitePayGateway;
use App\Payments\PaymentGateway;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Taxa do Tô Dentro para produtores que recebem direto: só entra na fatura o pedido
 * que não pode mais ser estornado (fora do prazo de desistência ou já no dia do evento).
 */
class FeeBilling
{
    public function __construct(private PaymentGateway $gateway) {}

    /** Pedidos do produtor com taxa ainda não faturada e que não podem mais ser estornados. */
    public static function billable(int $producerId): Builder
    {
        $cutoff = Carbon::now()->subDays((int) config('todentro.refund_days'));

        return Order::query()
            ->where('receiver', 'producer')
            ->where('status', 'paid')
            ->whereNull('fee_invoice_id')
            ->where('fee_cents', '>', 0)
            ->whereHas('event', fn ($q) => $q->where('producer_id', $producerId))
            ->where(fn ($q) => $q->where('paid_at', '<=', $cutoff)
                ->orWhereHas('event', fn ($e) => $e->where('starts_at', '<', Carbon::today()->addDay())));
    }

    /** Taxa acumulada (faturável agora + ainda no prazo de desistência). */
    public static function accrued(int $producerId): array
    {
        $all = Order::query()->where('receiver', 'producer')->where('status', 'paid')->whereNull('fee_invoice_id')
            ->whereHas('event', fn ($q) => $q->where('producer_id', $producerId));

        return [
            'billable' => (int) self::billable($producerId)->sum('fee_cents'),
            'total' => (int) $all->sum('fee_cents'),
        ];
    }

    /** Gera as faturas da semana. Retorna quantas foram criadas. */
    public function run(): int
    {
        $created = 0;
        $producers = User::where('direct_payments', true)->get();
        foreach ($producers as $p) {
            $invoice = DB::transaction(function () use ($p) {
                $orders = self::billable($p->id)->lockForUpdate()->get(['id', 'fee_cents']);
                $amount = (int) $orders->sum('fee_cents');
                if ($amount <= 0) {
                    return null;
                }
                $inv = FeeInvoice::create([
                    'producer_id' => $p->id,
                    'amount_cents' => $amount,
                    'orders_count' => $orders->count(),
                    'status' => 'open',
                    'due_at' => now()->addDays((int) config('todentro.fee_invoice_due_days'))->endOfDay(),
                ]);
                Order::whereKey($orders->pluck('id'))->update(['fee_invoice_id' => $inv->id]);

                return $inv;
            });
            if (! $invoice) {
                continue;
            }
            $this->ensureLink($invoice);
            $p->notify(new FeeInvoiceIssued($invoice));
            $created++;
        }

        return $created;
    }

    /** Cria o link de pagamento da fatura (se ainda não existir). */
    public function ensureLink(FeeInvoice $invoice): ?string
    {
        if ($invoice->pay_url || $invoice->status !== 'open') {
            return $invoice->pay_url;
        }
        if (! $this->gateway instanceof InfinitePayGateway) {
            return null;
        }
        try {
            $invoice->update(['pay_url' => $this->gateway->invoiceLink($invoice)]);
        } catch (Throwable $e) {
            Log::warning('Fatura de taxa: falha ao criar link', ['invoice' => $invoice->id, 'error' => $e->getMessage()]);
        }

        return $invoice->pay_url;
    }

    /** Confirma o pagamento da fatura na InfinitePay (idempotente). */
    public function confirm(FeeInvoice $invoice, string $txn, string $slug): bool
    {
        if ($invoice->status === 'paid') {
            return true;
        }
        if ($invoice->status !== 'open' || ! $this->gateway instanceof InfinitePayGateway) {
            return false;
        }
        $check = $this->gateway->checkPayment($this->gateway->platformHandle(), true, FeeInvoice::nsu($invoice), $txn, $slug);
        if (! $check['paid'] || (int) $check['amount'] !== $invoice->amount_cents) {
            return false;
        }
        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
            'gateway_txn' => mb_substr($txn, 0, 80),
            'gateway_slug' => mb_substr($slug, 0, 80),
        ]);

        return true;
    }
}
