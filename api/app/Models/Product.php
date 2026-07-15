<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Product extends Model
{
    use HasFactory, HasSlug, SoftDeletes;

    protected $fillable = [
        'seller_id', 'category_id', 'brand_id',
        'title', 'slug', 'description',
        'condition', 'price_cents', 'compare_at_price_cents',
        'size', 'color', 'material', 'measurements',
        'accepts_offer', 'status', 'rejection_reason', 'suspension_reason',
        'is_boosted', 'boosted_until',
    ];

    protected function casts(): array
    {
        return [
            'price_cents'             => 'integer',
            'compare_at_price_cents'  => 'integer',
            'is_boosted'              => 'boolean',
            'accepts_offer'           => 'boolean',
            'boosted_until'           => 'datetime',
            'view_count'              => 'integer',
            'measurements'            => 'array',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn ($model) => $model->title ?: 'produto')
            ->saveSlugsTo('slug');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'seller_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('order');
    }

    public function mainImage(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('order')->limit(1);
    }

    public function authenticityProofs(): HasMany
    {
        return $this->hasMany(ProductAuthenticityProof::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForSeller($query, int $sellerId)
    {
        return $query->where('seller_id', $sellerId);
    }

    /** URL pública da primeira imagem, usada como thumbnail no admin. */
    public function getThumbUrlAttribute(): ?string
    {
        $img = $this->images()->first();
        return $img ? Storage::url($img->path) : null;
    }
}
