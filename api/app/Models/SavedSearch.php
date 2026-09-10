<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedSearch extends Model
{
    protected $fillable = ['user_id', 'name', 'params'];

    protected function casts(): array
    {
        return ['params' => 'array'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
