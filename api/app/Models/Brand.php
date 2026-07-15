<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Brand extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = ['name', 'slug', 'logo', 'is_active', 'is_premium'];

    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'is_premium' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $bust = fn () => Cache::forget('brands:active:v3');
        static::saved($bust);
        static::deleted($bust);
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function favoritedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_brand_favorites')->withTimestamps();
    }
}
