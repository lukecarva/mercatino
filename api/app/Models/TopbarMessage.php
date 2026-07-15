<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class TopbarMessage extends Model
{
    use HasFactory;

    protected $fillable = ['text', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        $bust = fn () => Cache::forget('topbar_messages');
        static::saved($bust);
        static::deleted($bust);
    }
}
