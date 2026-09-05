<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'buyer_id', 'seller_id', 'product_id', 'order_id',
        'rating', 'comment', 'seller_reply', 'seller_replied_at',
        'removed_at', 'removal_reason', 'is_flagged',
    ];

    protected function casts(): array
    {
        return [
            'rating'            => 'integer',
            'seller_replied_at' => 'datetime',
            'removed_at'        => 'datetime',
            'is_flagged'        => 'boolean',
        ];
    }

    /** Auto-flag reviews that contain suspicious keywords. */
    protected static function booted(): void
    {
        $flagWords = [
            'fraude', 'golpe', 'calote', 'roubou', 'ladrão', 'ladrona',
            'fake', 'mentira', 'mentiroso', 'mentirosa', 'estelionato',
            'criminoso', 'enganou', 'enganar', 'processo',
        ];

        static::saving(function (Review $review) use ($flagWords) {
            if ($review->isDirty('comment') && $review->comment) {
                $lower = mb_strtolower($review->comment);
                $review->is_flagged = collect($flagWords)
                    ->contains(fn ($w) => str_contains($lower, $w));
            }
        });
    }

    public function buyer(): BelongsTo   { return $this->belongsTo(User::class, 'buyer_id'); }
    public function seller(): BelongsTo  { return $this->belongsTo(SellerProfile::class, 'seller_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
