<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoostCredit extends Model
{
    protected $fillable = ['seller_id', 'plan_id', 'period', 'total', 'used'];

    protected function casts(): array
    {
        return ['total' => 'integer', 'used' => 'integer'];
    }

    public function seller(): BelongsTo { return $this->belongsTo(SellerProfile::class, 'seller_id'); }
    public function plan(): BelongsTo   { return $this->belongsTo(Plan::class); }
}
