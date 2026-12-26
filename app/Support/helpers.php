<?php

use App\Services\SettingService;
use App\Services\ThemeService;

if (! function_exists('setting')) {
    /**
     * Read a settings value, e.g. setting('site.name', 'Brada').
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('setting_localized')) {
    /**
     * Read a setting in the active locale. It checks <key>_<locale> first
     * (for example site.announcement_text_ar) and falls back to the base key.
     */
    function setting_localized(string $key, mixed $default = null): mixed
    {
        $locale = app()->getLocale();

        if ($locale !== config('app.fallback_locale')) {
            $localized = setting($key.'_'.$locale);

            if (filled($localized)) {
                return $localized;
            }
        }

        return setting($key, $default);
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount with the configured currency, e.g. "JOD 24.500".
     */
    function money(float|int|string|null $amount, bool $withCurrency = true): string
    {
        $amount = (float) ($amount ?? 0);
        $decimals = (int) setting('currency.decimals', 3);
        $formatted = number_format($amount, $decimals);

        if (! $withCurrency) {
            return $formatted;
        }

        $symbol = (string) setting('currency.symbol', 'JOD');

        return (string) setting('currency.position', 'before') === 'after'
            ? $formatted.' '.$symbol
            : $symbol.' '.$formatted;
    }
}

if (! function_exists('theme_css')) {
    function theme_css(): string
    {
        return app(ThemeService::class)->cssVariables();
    }
}

if (! function_exists('is_rtl')) {
    function is_rtl(?string $locale = null): bool
    {
        return in_array($locale ?? app()->getLocale(), ['ar', 'he', 'fa', 'ur'], true);
    }
}

if (! function_exists('media_url')) {
    /**
     * Resolve an uploaded path, an absolute URL or a bundled placeholder.
     */
    function media_url(?string $path, ?string $fallback = null): string
    {
        if (blank($path)) {
            return $fallback ?? asset('images/placeholder.svg');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/'.ltrim($path, '/'));
    }
}

if (! function_exists('is_cutout_image')) {
    /**
     * Transparent studio cutouts (.webp) should render with object-contain so
     * shoe toes/heels and garment sleeves are never cropped by portrait cards.
     */
    function is_cutout_image(?string $path): bool
    {
        if (blank($path)) {
            return false;
        }

        $clean = (string) (parse_url($path, PHP_URL_PATH) ?: $path);

        return str_ends_with(strtolower($clean), '.webp');
    }
}
