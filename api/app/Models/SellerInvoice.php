<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerInvoice extends Model
{
    protected $fillable = [
        'seller_id', 'subscription_id', 'amount_cents',
        'status', 'billing_cycle', 'provider_invoice_id',
        'invoice_url', 'due_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'due_at'       => 'datetime',
            'paid_at'      => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'seller_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(SellerSubscription::class);
    }
}
