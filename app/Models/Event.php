<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected $fillable = [
        'producer_id', 'title', 'slug', 'description', 'city_id', 'region_id', 'neighborhood',
        'address', 'address_hidden', 'links', 'starts_at', 'ends_at', 'cover', 'fee_payer',
        'adult', 'min_age', 'status', 'whatsapp_group_url', 'crs_mode',
    ];

    protected $attributes = [
        'whatsapp_group_url' => null,
        'crs_mode' => 'off',
        'lat' => null,
        'lng' => null,
        'geo_source' => null,
    ];

    /** Endereço completo para mapas e apps: "Rua X, 10, Savassi, Belo Horizonte - MG, Brasil". */
    public function fullAddress(): string
    {
        $this->loadMissing('city:id,name,state,timezone');
        $parts = [trim((string) $this->address)];
        $n = trim((string) $this->neighborhood);
        if ($n !== '' && ! Str::contains(Str::lower($this->address), Str::lower($n))) {
            $parts[] = $n;
        }
        if ($this->city) {
            $parts[] = $this->city->name.' - '.$this->city->state;
        }
        $parts[] = 'Brasil';

        return implode(', ', array_filter($parts));
    }

    public function hasPoint(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    /**
     * Links de rota: Google Maps, Waze e Uber (destino já preenchido).
     * Maps e Waze acham bem pelo endereço; o Uber precisa das coordenadas.
     * Ponto marcado à mão pelo produtor vale para todos.
     *
     * @return array{maps: string, waze: string, uber: string, lat: ?float, lng: ?float, address: string}
     */
    public function directions(): array
    {
        $address = $this->fullAddress();
        $point = $this->hasPoint() ? $this->lat.','.$this->lng : null;
        $byPoint = $point && $this->geo_source === 'manual';

        $uber = 'https://m.uber.com/ul/?action=setPickup&pickup=my_location';
        if ($point) {
            $uber .= '&dropoff[latitude]='.$this->lat.'&dropoff[longitude]='.$this->lng;
        }
        // evento +18: discrição, o nome do evento não vai para o app de corrida
        $uber .= '&dropoff[nickname]='.rawurlencode($this->adult ? 'Destino' : Str::limit($this->title, 60, ''))
            .'&dropoff[formatted_address]='.rawurlencode($address);

        return [
            'maps' => 'https://www.google.com/maps/dir/?api=1&travelmode=driving&destination='.rawurlencode($byPoint ? $point : $address),
            'waze' => $byPoint
                ? 'https://waze.com/ul?ll='.rawurlencode($point).'&navigate=yes'
                : 'https://waze.com/ul?q='.rawurlencode($address).'&navigate=yes',
            'uber' => $uber,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'address' => $address,
        ];
    }

    /** Fuso do evento = fuso da cidade (Manaus -4, Acre -5, Noronha -2...). */
    public function tz(): string
    {
        if (! array_key_exists('city_id', $this->attributes)) {
            return config('app.timezone');
        }
        $this->loadMissing('city:id,name,state,timezone');

        return $this->city?->timezone ?: config('app.timezone');
    }

    /** Data/hora do evento em ISO com o deslocamento da cidade (o front mostra no horário local). */
    public function localIso(string $attr = 'starts_at'): string
    {
        return $this->{$attr}->copy()->setTimezone($this->tz())->toIso8601String();
    }

    /** Data/hora formatada no horário local da cidade (e-mails, avisos). */
    public function localFormat(string $format, string $attr = 'starts_at'): string
    {
        return $this->{$attr}->copy()->setTimezone($this->tz())->translatedFormat($format);
    }

    /** 0h do dia do evento no horário local da cidade (devolvido no fuso do servidor). */
    public function localDayStart(): Carbon
    {
        return $this->starts_at->copy()->setTimezone($this->tz())->startOfDay()->setTimezone(config('app.timezone'));
    }

    /** CRS só existe na área +18. */
    public function crsMode(): string
    {
        return $this->adult ? $this->crs_mode : 'off';
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'address_hidden' => 'boolean',
            'adult' => 'boolean',
            'min_age' => 'integer',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Event $e) {
            if ($e->isDirty('title') || ! $e->slug) {
                $e->slug = Str::slug($e->title) ?: 'evento';
            }
        });
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    public function scopeArea(Builder $q, bool $adult): Builder
    {
        return $q->where('adult', $adult);
    }

    public function producer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'producer_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(EventPhoto::class)->orderBy('id');
    }

    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class)->orderBy('sort')->orderBy('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class)->latest('id');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class)->latest('id');
    }

    public function isOwnedBy(?User $u): bool
    {
        return $u !== null && ($u->id === $this->producer_id || $u->isAdmin());
    }

    /** Ref usada nas URLs: "12-nome-do-evento" */
    public function ref(): string
    {
        return $this->id.'-'.$this->slug;
    }

    public function publicUrl(): string
    {
        return $this->adult
            ? route('adult.event', $this->ref())
            : route('events.show', $this->ref());
    }

    public function coverUrl(): string
    {
        return $this->cover ? Storage::disk('public')->url($this->cover) : asset('img/cover-default.svg');
    }

    /** @return list<string> */
    public function linkList(): array
    {
        return array_values(array_filter(explode("\n", (string) $this->links)));
    }

    public function minPrice(): ?int
    {
        $v = $this->ticketTypes()->where('active', true)->min('price_cents');

        return $v === null ? null : (int) $v;
    }
}
