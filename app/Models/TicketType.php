<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketType extends Model
{
    /** @use \Illuminate\Database\Eloquent\Factories\HasFactory<\Database\Factories\TicketTypeFactory> */
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    protected $fillable = ['event_id', 'kind', 'name', 'price_cents', 'quantity', 'color', 'active', 'sort'];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'quantity' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Nome exibido: tipos livres usam o nome; +18 usa Casal/Solteiro/Solteira. */
    public function label(): string
    {
        return $this->kind === 'geral' ? $this->name : (Catalog::ADULT_KINDS[$this->kind]['label'] ?? $this->kind);
    }

    public function displayColor(): string
    {
        return $this->kind === 'geral'
            ? ($this->color ?: '#F5C451')
            : (Catalog::ADULT_KINDS[$this->kind]['color'] ?? '#999999');
    }

    /** Quantas pessoas entram com um ingresso deste tipo. */
    public function people(): int
    {
        return Catalog::ADULT_KINDS[$this->kind]['people'] ?? 1;
    }
}
