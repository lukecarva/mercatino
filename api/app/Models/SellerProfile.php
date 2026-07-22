<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class SellerProfile extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'user_id', 'plan_id', 'store_name', 'slug', 'bio',
        'logo', 'banner', 'document', 'identity_status',
        'identity_verified_at', 'seller_terms_accepted_at',
        'payment_recipient_id', 'rating_avg', 'rating_count',
    ];

    protected function casts(): array
    {
        return [
            'identity_verified_at'     => 'datetime',
            'seller_terms_accepted_at' => 'datetime',
            'rating_avg'               => 'float',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('store_name')
            ->saveSlugsTo('slug');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'seller_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'seller_id');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class, 'seller_id');
    }
}
