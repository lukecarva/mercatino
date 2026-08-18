<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LedgerEntry extends Model
{
    protected $fillable = [
        'seller_id', 'type', 'amount_cents',
        'balance_after_cents', 'description',
        'reference_type', 'reference_id',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents'        => 'integer',
            'balance_after_cents' => 'integer',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'seller_id');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
