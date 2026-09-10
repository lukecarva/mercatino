<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    protected $fillable = [
        'seller_id', 'code', 'type', 'value',
        'min_order_cents', 'max_uses', 'uses_count',
        'is_active', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active'       => 'boolean',
            'expires_at'      => 'datetime',
            'min_order_cents' => 'integer',
            'uses_count'      => 'integer',
        ];
    }

    public function seller(): BelongsTo { return $this->belongsTo(SellerProfile::class, 'seller_id'); }
    public function uses(): HasMany     { return $this->hasMany(CouponUse::class); }

    public function isValid(): bool
    {
        if (!$this->is_active) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->max_uses !== null && $this->uses_count >= $this->max_uses) return false;
        return true;
    }
}
