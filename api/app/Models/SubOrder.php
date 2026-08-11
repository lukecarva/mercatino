<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubOrder extends Model
{
    protected $fillable = [
        'order_id', 'seller_id', 'status',
        'subtotal_cents', 'commission_cents', 'seller_net_cents', 'shipping_cents',
        'tracking_code', 'tracking_url',
        'shipped_at', 'delivered_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_cents'   => 'integer',
            'commission_cents' => 'integer',
            'seller_net_cents' => 'integer',
            'shipping_cents'   => 'integer',
            'shipped_at'       => 'datetime',
            'delivered_at'     => 'datetime',
            'completed_at'     => 'datetime',
        ];
    }

    public function order(): BelongsTo  { return $this->belongsTo(Order::class); }
    public function seller(): BelongsTo { return $this->belongsTo(SellerProfile::class, 'seller_id'); }
    public function items(): HasMany    { return $this->hasMany(OrderItem::class); }
}
