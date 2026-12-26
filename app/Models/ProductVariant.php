<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'color_id', 'size_id', 'sku', 'price', 'stock',
        'low_stock_threshold', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:3',
            'stock' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function getEffectivePriceAttribute(): float
    {
        return $this->price !== null ? (float) $this->price : (float) $this->product->base_price;
    }

    public function getLabelAttribute(): string
    {
        return collect([$this->color?->displayName(), $this->size?->name])->filter()->implode(' / ');
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= $this->low_stock_threshold;
    }

    public function getImageAttribute(): ?string
    {
        if (! $this->color_id || ! $this->product) {
            return null;
        }

        $images = $this->product->images->where('color_id', $this->color_id);

        return ($images->firstWhere('kind', 'front')
            ?? $images->first(fn ($img) => blank($img->kind))
            ?? $images->first())?->path;
    }
}
