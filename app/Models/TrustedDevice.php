<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Perangkat (browser) yang tidak diminta kode 2FA lagi. Cookie hanya berisi token acak; masa berlaku
 * dihitung di server = renewed_at + users.trusted_device_days, jadi super_admin bisa memperpanjang
 * atau melupakan perangkat dari jauh.
 */
class TrustedDevice extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'label', 'renewed_at', 'last_used_at'];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'renewed_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function expiresAt(): Attribute
    {
        return Attribute::get(fn () => $this->renewed_at->copy()->addDays($this->user->trusted_device_days ?: 30));
    }

    public function isActive(): bool
    {
        return $this->expires_at->isFuture();
    }
}
