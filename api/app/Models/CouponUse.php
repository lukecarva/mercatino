<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponUse extends Model
{
    protected $fillable = ['coupon_id', 'user_id', 'order_id', 'discount_cents'];

    public function coupon(): BelongsTo { return $this->belongsTo(Coupon::class); }
    public function user(): BelongsTo   { return $this->belongsTo(User::class); }
}
