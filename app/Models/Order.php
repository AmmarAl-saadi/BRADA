<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'number', 'user_id', 'guest_email', 'customer_name', 'customer_phone', 'status',
        'payment_status', 'payment_method', 'subtotal', 'discount', 'shipping_cost', 'tax',
        'total', 'currency', 'coupon_code', 'shipping_address', 'billing_address', 'notes',
        'tracking_number', 'shipping_method', 'placed_at', 'restock_done',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'billing_address' => 'array',
            'subtotal' => 'decimal:3',
            'discount' => 'decimal:3',
            'shipping_cost' => 'decimal:3',
            'tax' => 'decimal:3',
            'total' => 'decimal:3',
            'placed_at' => 'datetime',
            'restock_done' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusEnum(): OrderStatus
    {
        return OrderStatus::from($this->status);
    }

    public function paymentStatusEnum(): PaymentStatus
    {
        return PaymentStatus::from($this->payment_status);
    }

    /** Human label for the payment method, using the names the storefront shows. */
    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cod' => (string) setting('payments.cod_title', 'Cash on delivery'),
            'bank_transfer' => (string) setting('payments.bank_title', 'Bank transfer'),
            'online' => (string) setting('payments.gateway_title', 'Pay online'),
            default => ucfirst(str_replace('_', ' ', (string) $this->payment_method)),
        };
    }

    public function getEmailAttribute(): ?string
    {
        return $this->guest_email ?: $this->user?->email;
    }

    public static function generateNumber(): string
    {
        $prefix = setting('orders.number_prefix', 'BRD');
        $next = (int) static::max('id') + 1;

        return sprintf('%s-%s-%04d', $prefix, now()->format('y'), $next);
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('created_at', '<=', $to));
    }

    /** Can this order give its stock back? Only once. */
    public function canRestock(): bool
    {
        return $this->statusEnum()->restocks()
            && ! $this->restock_done;
    }

    public function getItemCountAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }
}
