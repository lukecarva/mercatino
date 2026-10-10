<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    /**
     * Comissão (%) aplicada quando o vendedor não tem plano associado.
     * Espelha o default da coluna plans.commission_rate.
     */
    public const DEFAULT_COMMISSION_RATE = 18;

    protected $fillable = [
        'name', 'slug', 'price_month_cents', 'price_year_cents',
        'commission_rate', 'max_active_listings', 'included_boosts_per_cycle',
        'authentication_quota', 'withdrawal_min_cents', 'withdrawal_frequency',
        'features', 'is_active', 'position',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_active' => 'boolean',
            'max_active_listings' => 'integer',
        ];
    }

    public function sellerProfiles(): HasMany
    {
        return $this->hasMany(SellerProfile::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SellerSubscription::class);
    }
}
