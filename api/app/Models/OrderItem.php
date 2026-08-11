<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'sub_order_id', 'product_id',
        'title', 'price_cents', 'condition', 'image_url',
    ];

    protected function casts(): array
    {
        return ['price_cents' => 'integer'];
    }

    public function subOrder(): BelongsTo { return $this->belongsTo(SubOrder::class); }
    public function product(): BelongsTo  { return $this->belongsTo(Product::class); }
}
