<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fatura semanal da taxa do Tô Dentro para produtores que recebem as vendas direto. */
class FeeInvoice extends Model
{
    protected $fillable = [
        'producer_id', 'amount_cents', 'orders_count', 'status', 'due_at', 'pay_url',
        'gateway_txn', 'gateway_slug', 'paid_at', 'note',
    ];

    protected $attributes = [
        'status' => 'open',
        'pay_url' => null,
        'gateway_txn' => null,
        'gateway_slug' => null,
        'paid_at' => null,
        'note' => null,
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'orders_count' => 'integer',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function producer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'producer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->due_at->isPast();
    }

    public static function nsu(self $invoice): string
    {
        return 'FAT-'.$invoice->id;
    }

    public static function idFromNsu(?string $nsu): ?int
    {
        return preg_match('/^FAT-(\d+)$/', (string) $nsu, $m) ? (int) $m[1] : null;
    }
}
