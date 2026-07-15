<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class HeroCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'abbr', 'image', 'position', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $bust = fn () => Cache::forget('hero_categories');
        static::saved($bust);
        static::deleted($bust);
    }
}
