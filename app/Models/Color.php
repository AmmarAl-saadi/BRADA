<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    protected $fillable = ['name', 'hex', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($locale === 'ar') {
            $map = [
                'ivory' => 'عاجي',
                'black' => 'أسود',
                'camel' => 'جملي',
                'olive' => 'زيتوني',
                'navy' => 'كحلي',
                'terracotta' => 'تيراكوتا',
                'grey' => 'رمادي',
                'gray' => 'رمادي',
                'rose' => 'وردي',
                'espresso' => 'إسبريسو',
                'charcoal' => 'فحمي',
                'stone' => 'حجري',
                'sand' => 'رملي',
                'white' => 'أبيض',
                'brown' => 'بني',
            ];

            $key = strtolower(trim((string) $this->name));

            if (isset($map[$key])) {
                return $map[$key];
            }
        }

        return (string) $this->name;
    }
}
