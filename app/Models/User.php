<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// role, reseller_status, reseller_level_id sengaja tidak fillable: hanya diubah lewat forceFill di kode tepercaya.
#[Fillable(['name', 'email', 'password', 'phone', 'address', 'destination_id', 'destination_label'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function routeNotificationForWhatsapp(): ?string
    {
        return $this->phone;
    }

    public function favorites(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'favorites')->withPivot('created_at');
    }

    public function orders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function resellerLevel(): BelongsTo
    {
        return $this->belongsTo(ResellerLevel::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isApprovedReseller(): bool
    {
        return $this->role === 'reseller' && $this->reseller_status === 'approved';
    }
}
