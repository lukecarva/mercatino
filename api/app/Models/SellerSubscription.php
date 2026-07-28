<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id', 'plan_id', 'status', 'billing_cycle',
        'provider_subscription_id', 'started_at', 'current_period_end',
        'trial_ends_at', 'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at'          => 'datetime',
            'current_period_end'  => 'datetime',
            'trial_ends_at'       => 'datetime',
            'canceled_at'         => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
