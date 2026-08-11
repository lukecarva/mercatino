<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'buyer_id', 'coupon_id', 'code', 'status', 'payment_method',
        'subtotal_cents', 'shipping_cents', 'discount_cents', 'total_cents',
        'shipping_address',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'subtotal_cents'   => 'integer',
            'shipping_cents'   => 'integer',
            'discount_cents'   => 'integer',
            'total_cents'      => 'integer',
        ];
    }

    public function buyer(): BelongsTo    { return $this->belongsTo(User::class, 'buyer_id'); }
    public function coupon(): BelongsTo   { return $this->belongsTo(Coupon::class); }
    public function subOrders(): HasMany  { return $this->hasMany(SubOrder::class); }
    public function disputes(): HasMany   { return $this->hasMany(Dispute::class); }
    public function payment(): HasOne     { return $this->hasOne(Payment::class); }

    public static function generateCode(): string
    {
        do {
            $code = 'MKT-' . strtoupper(\Illuminate\Support\Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
