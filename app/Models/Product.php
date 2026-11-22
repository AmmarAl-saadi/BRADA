<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    protected $fillable = [
        'name', 'translations', 'slug', 'short_description', 'description', 'category_id',
        'brand_id', 'base_price', 'compare_at_price', 'cost_price', 'status', 'is_featured',
        'is_new', 'badge', 'published_at', 'meta_title', 'meta_description', 'material_care',
        'shipping_returns', 'size_guide_id', 'views',
    ];

    protected function casts(): array
    {
        return [
            'translations' => 'array',
            'base_price' => 'decimal:3',
            'compare_at_price' => 'decimal:3',
            'cost_price' => 'decimal:3',
            'is_featured' => 'boolean',
            'is_new' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('status', 'approved');
    }

    public function sizeGuide(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'size_guide_id');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Published->value)
            ->where(function (Builder $q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function scopeOnSale(Builder $query): Builder
    {
        return $query->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'base_price');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->whereHas('variants', fn (Builder $q) => $q->where('stock', '>', 0));
    }

    public function statusEnum(): ProductStatus
    {
        return ProductStatus::from($this->status);
    }

    public function getMainImageAttribute(): ?string
    {
        $image = $this->relationLoaded('images')
            ? ($this->images->firstWhere('is_main', true) ?? $this->images->first())
            : ($this->images()->where('is_main', true)->first() ?? $this->images()->first());

        return $image?->path;
    }

    public function getHoverImageAttribute(): ?string
    {
        $images = $this->relationLoaded('images') ? $this->images : $this->images()->get();

        return $images->count() > 1 ? $images->get(1)?->path : null;
    }

    public function getIsOnSaleAttribute(): bool
    {
        return $this->compare_at_price !== null && (float) $this->compare_at_price > (float) $this->base_price;
    }

    public function getDiscountPercentAttribute(): ?int
    {
        if (! $this->is_on_sale) {
            return null;
        }

        $compare = (float) $this->compare_at_price;

        return $compare > 0 ? (int) round((($compare - (float) $this->base_price) / $compare) * 100) : null;
    }

    public function getTotalStockAttribute(): int
    {
        return (int) ($this->relationLoaded('variants')
            ? $this->variants->sum('stock')
            : $this->variants()->sum('stock'));
    }

    public function getIsSoldOutAttribute(): bool
    {
        return $this->total_stock <= 0;
    }

    public function getRatingAttribute(): float
    {
        $avg = $this->relationLoaded('approvedReviews')
            ? $this->approvedReviews->avg('rating')
            : $this->approvedReviews()->avg('rating');

        return round((float) ($avg ?? 0), 1);
    }

    public function getUrlAttribute(): string
    {
        return route('store.product', $this->slug);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('tags', fn (Builder $t) => $t->where('name', 'like', $like))
                ->orWhereHas('variants', fn (Builder $v) => $v->where('sku', 'like', $like));
        });
    }

    protected function price(): Attribute
    {
        return Attribute::get(fn () => (float) $this->base_price);
    }
}
