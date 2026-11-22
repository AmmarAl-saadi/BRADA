<?php

namespace App\Models\Concerns;

trait HasTranslations
{
    /**
     * Read a translatable attribute for the active locale, falling back to
     * the base column so a half-translated catalogue never shows blanks.
     */
    public function t(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        if ($locale === config('app.fallback_locale')) {
            return $this->getAttribute($field);
        }

        $value = data_get($this->translations, $locale.'.'.$field);

        return filled($value) ? $value : $this->getAttribute($field);
    }

    public function translation(string $locale, string $field): ?string
    {
        return data_get($this->translations ?? [], $locale.'.'.$field);
    }
}
