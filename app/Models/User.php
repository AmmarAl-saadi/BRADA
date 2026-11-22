<?php

namespace App\Models;

use App\Enums\UserType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'type', 'status', 'is_blocked',
        'locale', 'notes', 'tags', 'last_login_at', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'tags' => 'array',
            'is_blocked' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isStaff(): bool
    {
        return $this->type === UserType::Staff->value && $this->status === 'active';
    }

    public function isManager(): bool
    {
        return $this->isStaff() && $this->hasRole('Manager');
    }

    public function isCustomer(): bool
    {
        return $this->type === UserType::Customer->value;
    }

    public function scopeStaff($query)
    {
        return $query->where('type', UserType::Staff->value);
    }

    public function scopeCustomers($query)
    {
        return $query->where('type', UserType::Customer->value);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function wishlist(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function defaultAddress(): ?Address
    {
        return $this->addresses()->orderByDesc('is_default')->first();
    }

    /** Lifetime value of delivered orders. */
    public function lifetimeValue(): float
    {
        return (float) $this->orders()->where('status', 'delivered')->sum('total');
    }
}
