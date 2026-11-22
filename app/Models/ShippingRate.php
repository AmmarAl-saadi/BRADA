<?php

namespace App\Models;

use App\Enums\ShippingRateType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingRate extends Model
{
    protected $fillable = [
        'shipping_zone_id', 'name', 'type', 'amount', 'min_total', 'max_total',
        'free_over', 'delivery_time', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'min_total' => 'decimal:3',
            'max_total' => 'decimal:3',
            'free_over' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    public function appliesTo(float $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->type === ShippingRateType::Total->value) {
            if ($this->min_total !== null && $subtotal < (float) $this->min_total) {
                return false;
            }

            if ($this->max_total !== null && $subtotal > (float) $this->max_total) {
                return false;
            }
        }

        return true;
    }

    public function costFor(float $subtotal): float
    {
        if ($this->free_over !== null && $subtotal >= (float) $this->free_over) {
            return 0.0;
        }

        return (float) $this->amount;
    }
}
