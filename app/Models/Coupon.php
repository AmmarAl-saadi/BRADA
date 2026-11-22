<?php

namespace App\Models;

use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'name', 'type', 'value', 'min_order', 'max_uses', 'used_count',
        'per_user_limit', 'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:3',
            'min_order' => 'decimal:3',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'used_count' => 'integer',
            'max_uses' => 'integer',
            'per_user_limit' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'coupon_code', 'code');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function isExpired(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    public function hasUsesLeft(): bool
    {
        return $this->max_uses === null || $this->used_count < $this->max_uses;
    }

    /** Discount in store currency for a given subtotal. */
    public function discountFor(float $subtotal): float
    {
        return match (CouponType::from($this->type)) {
            CouponType::Percent => round($subtotal * ((float) $this->value / 100), 3),
            CouponType::Fixed => min((float) $this->value, $subtotal),
            CouponType::FreeShipping => 0.0,
        };
    }

    public function typeEnum(): CouponType
    {
        return CouponType::from($this->type);
    }
}
