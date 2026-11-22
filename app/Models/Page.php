<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Page extends Model
{
    use HasTranslations, SoftDeletes;

    protected $fillable = [
        'title', 'translations', 'slug', 'content', 'status', 'meta_title',
        'meta_description', 'show_in_footer', 'position',
    ];

    protected function casts(): array
    {
        return ['translations' => 'array', 'show_in_footer' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function getUrlAttribute(): string
    {
        return route('store.page', $this->slug);
    }

    protected static function booted(): void
    {
        static::saving(function (self $page) {
            if (blank($page->slug)) {
                $page->slug = Str::slug($page->title);
            }
        });
    }
}
