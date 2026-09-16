<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class DisputeEvidence extends Model
{
    // "evidence" é incontável no inflector, então o nome inferido seria
    // 'dispute_evidence'; a migration criou 'dispute_evidences'.
    protected $table = 'dispute_evidences';

    protected $fillable = ['dispute_id', 'uploader_id', 'path', 'description'];

    public function dispute(): BelongsTo  { return $this->belongsTo(Dispute::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploader_id'); }

    /** URL assinada temporária para o arquivo privado. */
    public function getUrlAttribute(): ?string
    {
        if (! $this->path) {
            return null;
        }

        return URL::temporarySignedRoute(
            'files.dispute-evidence',
            now()->addMinutes(30),
            ['evidence' => $this->id],
        );
    }
}
