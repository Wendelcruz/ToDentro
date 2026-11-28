<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role', 'name', 'email', 'password', 'cpf', 'birth_date', 'phone', 'city_id',
        'invited_by', 'producer_id', 'producer_request', 'pix_key', 'asaas_wallet_id',
        'asaas_customer_id', 'adult_access', 'adult_pin_hash', 'adult_since', 'status',
        'terms_accepted_at', 'infinitepay_handle', 'direct_payments',
    ];

    /** Padrões iguais aos do banco, para o modelo recém-criado ter todos os atributos (modo strict). */
    protected $attributes = [
        'role' => 'participant',
        'status' => 'active',
        'adult_access' => false,
        'producer_request' => false,
        'cpf' => null,
        'birth_date' => null,
        'phone' => null,
        'city_id' => null,
        'invited_by' => null,
        'producer_id' => null,
        'pix_key' => null,
        'asaas_wallet_id' => null,
        'asaas_customer_id' => null,
        'adult_pin_hash' => null,
        'adult_since' => null,
        'email_verified_at' => null,
        'terms_accepted_at' => null,
        'infinitepay_handle' => null,
        'direct_payments' => false,
    ];

    protected $hidden = [
        'password', 'remember_token', 'adult_pin_hash', 'asaas_customer_id',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'producer_request' => 'boolean',
            'direct_payments' => 'boolean',
            'adult_access' => 'boolean',
            'adult_since' => 'datetime',
            'terms_accepted_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'active');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }

    /** O produtor dono do contexto: o próprio produtor ou o produtor da equipe. */
    public function producerScopeId(): ?int
    {
        return match ($this->role) {
            'producer' => $this->id,
            'staff' => $this->producer_id,
            default => null,
        };
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function producer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'producer_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'producer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function feeInvoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class, 'producer_id');
    }

    /** Recebe as vendas direto na própria InfinitePay (aprovado pelo admin e com InfiniteTag). */
    public function receivesDirect(): bool
    {
        return $this->direct_payments && (string) $this->infinitepay_handle !== '';
    }

    /** Tem fatura de taxa vencida: as vendas ficam pausadas até pagar. */
    public function hasOverdueFees(): bool
    {
        return $this->feeInvoices()->where('status', 'open')->where('due_at', '<', now())->exists();
    }

    public function staffMembers(): HasMany
    {
        return $this->hasMany(User::class, 'producer_id')->where('role', 'staff');
    }
}
