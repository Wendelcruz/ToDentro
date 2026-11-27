<?php

namespace App\Models;

use App\Support\Br;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invite extends Model
{
    protected $fillable = ['code', 'created_by', 'max_uses', 'uses', 'expires_at', 'note'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function normalize(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    public static function findValid(?string $code): ?self
    {
        $inv = self::where('code', self::normalize($code))->first();
        if (! $inv || $inv->uses >= $inv->max_uses) {
            return null;
        }
        if ($inv->expires_at && $inv->expires_at->isPast()) {
            return null;
        }

        return $inv;
    }

    public static function generate(int $creatorId, int $maxUses, ?\DateTimeInterface $expiresAt, ?string $note): self
    {
        do {
            $code = Br::randomCode(8);
        } while (self::where('code', $code)->exists());

        return self::create([
            'code' => $code,
            'created_by' => $creatorId,
            'max_uses' => max(1, min(1000, $maxUses)),
            'uses' => 0,
            'expires_at' => $expiresAt,
            'note' => $note ? mb_substr($note, 0, 160) : null,
        ]);
    }
}
