<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    protected $fillable = [
        'buyer_id', 'product_id', 'amount_cents',
        'status', 'message', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'expires_at'   => 'datetime',
        ];
    }

    public function buyer(): BelongsTo   { return $this->belongsTo(User::class, 'buyer_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
