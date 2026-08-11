<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'gateway', 'provider_payment_id', 'method', 'status',
        'amount_cents', 'pix_qr_code', 'pix_qr_base64', 'pix_expiration',
        'boleto_url', 'provider_data', 'paid_at',
    ];

    protected $hidden = ['pix_qr_base64', 'provider_data'];

    protected function casts(): array
    {
        return [
            'amount_cents'   => 'integer',
            'pix_expiration' => 'datetime',
            'paid_at'        => 'datetime',
            'provider_data'  => 'array',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
