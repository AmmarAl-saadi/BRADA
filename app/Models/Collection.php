<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Collection extends Model
{
    use HasTranslations;

    protected $fillable = [
        'name', 'translations', 'slug', 'type', 'rules', 'image', 'description',
        'is_active', 'position',
    ];

    protected function casts(): array
    {
        return ['translations' => 'array', 'rules' => 'array', 'is_active' => 'boolean'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('position')->orderByPivot('position');
    }

    /**
     * Resolve the collection's products. Rule based collections (for example
     * "everything on sale") are evaluated live; manual ones use the pivot.
     */
    public function resolveProducts(): Builder
    {
        $query = Product::query()->published()->with('images');

        if ($this->type === 'manual') {
            return $query->whereIn('id', $this->products()->pluck('products.id'));
        }

        $rules = $this->rules ?? [];

        if (! empty($rules['on_sale'])) {
            $query->onSale();
        }

        if (! empty($rules['featured'])) {
            $query->where('is_featured', true);
        }

        if (! empty($rules['category_id'])) {
            $query->where('category_id', $rules['category_id']);
        }

        if (! empty($rules['new'])) {
            $query->where('is_new', true);
        }

        if (! empty($rules['limit'])) {
            $query->limit((int) $rules['limit']);
        }

        return $query->latest();
    }

    public function getUrlAttribute(): string
    {
        return route('store.collection', $this->slug);
    }
}
