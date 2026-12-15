<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasTranslations;

    protected $fillable = ['menu_id', 'parent_id', 'label', 'translations', 'type', 'target', 'position'];

    protected function casts(): array
    {
        return ['translations' => 'array'];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    /** Menu label in the active language; category links use the category name. */
    public function getDisplayLabelAttribute(): string
    {
        if ($this->type === 'category' && app()->getLocale() !== config('app.fallback_locale')) {
            $category = Category::where('slug', $this->target)->first();

            if ($category) {
                return $category->t('name');
            }
        }

        return $this->t('label') ?? $this->label;
    }

    public function getUrlAttribute(): string
    {
        return match ($this->type) {
            'category' => route('store.category', $this->target),
            'collection' => route('store.collection', $this->target),
            'page' => route('store.page', $this->target),
            default => $this->target ?: '#',
        };
    }
}
