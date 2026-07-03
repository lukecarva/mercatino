<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole('admin');
    }

    protected $fillable = [
        'name', 'email', 'password', 'phone',
        'avatar', 'last_login_at',
        'suspended_at', 'suspension_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at'      => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
        ];
    }

    public function sellerProfile(): HasOne
    {
        return $this->hasOne(SellerProfile::class);
    }

    /** Pedidos feitos como comprador. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    /** Produtos listados (via perfil de vendedor). */
    public function products(): HasManyThrough
    {
        return $this->hasManyThrough(Product::class, SellerProfile::class, 'user_id', 'seller_id');
    }

    /** Entradas do ledger financeiro (via perfil de vendedor). */
    public function ledgerEntries(): HasManyThrough
    {
        return $this->hasManyThrough(LedgerEntry::class, SellerProfile::class, 'user_id', 'seller_id');
    }

    public function favoriteBrands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'user_brand_favorites')->withTimestamps();
    }
}
