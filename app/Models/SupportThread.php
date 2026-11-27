<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportThread extends Model
{
    protected $fillable = ['user_id', 'event_id', 'subject', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class, 'thread_id')->orderBy('id');
    }

    public function canBeAccessedBy(User $u): bool
    {
        if ($u->isAdmin() || $this->user_id === $u->id) {
            return true;
        }

        return $this->event_id && $u->role === 'producer' && $this->event?->producer_id === $u->id;
    }
}
