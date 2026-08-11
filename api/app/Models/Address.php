<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'label', 'name', 'phone',
        'zip_code', 'street', 'number', 'complement',
        'neighborhood', 'city', 'state', 'country', 'is_default',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function toSnapshot(): array
    {
        return $this->only([
            'name', 'phone', 'zip_code', 'street', 'number',
            'complement', 'neighborhood', 'city', 'state', 'country',
        ]);
    }
}
