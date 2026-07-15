<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ProductAuthenticityProof extends Model
{
    protected $fillable = ['product_id', 'type', 'notes', 'path'];

    protected static function booted(): void
    {
        static::deleting(function (self $proof) {
            if ($proof->path) {
                Storage::disk('local')->delete($proof->path);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** URL assinada temporária para o arquivo privado (null se não houver). */
    public function getUrlAttribute(): ?string
    {
        if (! $this->path) {
            return null;
        }

        return URL::temporarySignedRoute(
            'files.product-proof',
            now()->addMinutes(30),
            ['proof' => $this->id],
        );
    }
}
