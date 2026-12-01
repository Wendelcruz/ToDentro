<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProducerLead extends Model
{
    public const EVENT_TYPES = [
        'festa' => 'Festa / balada',
        'show' => 'Show / música ao vivo',
        'prive' => 'Privê +18',
        'cultura' => 'Teatro / cultura',
        'corporativo' => 'Corporativo / formatura',
        'esporte' => 'Esportivo',
        'outro' => 'Outro',
    ];

    public const FREQUENCIES = [
        'primeiro' => 'Vou fazer o primeiro',
        'ocasional' => '1 por mês ou menos',
        'mensal' => '2 a 4 por mês',
        'semanal' => '5 ou mais por mês',
    ];

    public const STATUSES = [
        'new' => 'Novo',
        'contacted' => 'Em conversa',
        'converted' => 'Virou produtor',
        'discarded' => 'Descartado',
    ];

    protected $fillable = [
        'name', 'email', 'phone', 'instagram', 'city_id', 'event_type', 'frequency', 'message',
        'consent_at', 'status', 'notes', 'utm_source', 'utm_medium', 'utm_campaign', 'user_id',
    ];

    protected $attributes = [
        'status' => 'new',
        'instagram' => null,
        'city_id' => null,
        'message' => null,
        'notes' => null,
        'utm_source' => null,
        'utm_medium' => null,
        'utm_campaign' => null,
        'user_id' => null,
    ];

    protected function casts(): array
    {
        return ['consent_at' => 'datetime'];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
