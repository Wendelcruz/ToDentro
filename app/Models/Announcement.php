<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = ['event_id', 'body'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
