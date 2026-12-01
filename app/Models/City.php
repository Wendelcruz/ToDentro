<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class City extends Model
{
    protected $fillable = ['ibge_code', 'name', 'slug', 'state', 'timezone', 'active'];

    protected $attributes = [
        'ibge_code' => null,
        'slug' => null,
        'timezone' => 'America/Sao_Paulo',
        'active' => true,
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'ibge_code' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (City $c) {
            if (! $c->slug || $c->isDirty('name')) {
                $c->slug = Str::slug($c->name);
            }
        });
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function regions(): HasMany
    {
        return $this->hasMany(Region::class)->orderBy('sort');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** Página da cidade: /mg/belo-horizonte */
    public function url(): string
    {
        return route('city.show', ['uf' => strtolower($this->state), 'slug' => $this->slug]);
    }

    public function label(): string
    {
        return $this->name.' / '.$this->state;
    }
}
