<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'event_id', 'ticket_type_id', 'status', 'price_cents', 'fee_cents',
        'total_cents', 'producer_cents', 'partner_name', 'partner_cpf', 'gateway',
        'gateway_ref', 'pay_url', 'split', 'paid_at', 'refunded_at', 'holder_name', 'crs', 'ticket_email', 'terms_accepted_at',
        'gateway_txn', 'gateway_slug', 'capture_method', 'receipt_url', 'manual_refund_at', 'manual_refund_done_at', 'receiver', 'fee_invoice_id',
    ];

    protected $attributes = [
        'holder_name' => null,
        'crs' => null,
        'ticket_email' => null,
        'terms_accepted_at' => null,
        'gateway_txn' => null,
        'gateway_slug' => null,
        'capture_method' => null,
        'receipt_url' => null,
        'manual_refund_at' => null,
        'manual_refund_done_at' => null,
        'receiver' => 'platform',
        'fee_invoice_id' => null,
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'fee_cents' => 'integer',
            'total_cents' => 'integer',
            'producer_cents' => 'integer',
            'split' => 'boolean',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'manual_refund_at' => 'datetime',
            'manual_refund_done_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
