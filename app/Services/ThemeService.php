<?php

namespace App\Services;

class ThemeService
{
    public const COLORS = [
        'primary' => 'Primary',
        'primary_fg' => 'Text on primary',
        'secondary' => 'Secondary',
        'secondary_fg' => 'Text on secondary',
        'accent' => 'Accent',
        'accent_fg' => 'Text on accent',
        'bg' => 'Page background',
        'text' => 'Body text',
        'muted' => 'Muted text',
        'border' => 'Borders',
        'canvas' => 'Soft surface',
    ];

    public const FONTS = [
        'Playfair Display' => 'Playfair Display (editorial serif)',
        'Cormorant Garamond' => 'Cormorant Garamond (light serif)',
        'DM Serif Display' => 'DM Serif Display (display serif)',
        'Libre Baskerville' => 'Libre Baskerville (classic serif)',
        'Inter' => 'Inter (neutral sans)',
        'Manrope' => 'Manrope (modern sans)',
        'Work Sans' => 'Work Sans (clean sans)',
        'Karla' => 'Karla (friendly sans)',
        'Jost' => 'Jost (geometric sans)',
        'Marcellus' => 'Marcellus (classic capitals)',
    ];

    public const PRESETS = [
        'brass' => [
            'label' => 'Brada brass & marble (brand)',
            'values' => [
                'primary' => '#241a12', 'primary_fg' => '#f7edda',
                'secondary' => '#6f5c45', 'secondary_fg' => '#ffffff',
                'accent' => '#b08d57', 'accent_fg' => '#241a12',
                'bg' => '#fbf7ef', 'text' => '#241a12', 'muted' => '#7a6a58',
                'border' => '#e3d7c3', 'canvas' => '#f4ecdd',
            ],
        ],
        'stone' => [
            'label' => 'Warm stone (default)',
            'values' => [
                'primary' => '#1c1917', 'primary_fg' => '#ffffff',
                'secondary' => '#7c6f64', 'secondary_fg' => '#ffffff',
                'accent' => '#b45309', 'accent_fg' => '#ffffff',
                'bg' => '#ffffff', 'text' => '#1c1917', 'muted' => '#78716c',
                'border' => '#e7e5e4', 'canvas' => '#faf9f7',
            ],
        ],
        'ink' => [
            'label' => 'Ink & bone',
            'values' => [
                'primary' => '#0f172a', 'primary_fg' => '#ffffff',
                'secondary' => '#475569', 'secondary_fg' => '#ffffff',
                'accent' => '#0ea5e9', 'accent_fg' => '#ffffff',
                'bg' => '#ffffff', 'text' => '#0f172a', 'muted' => '#64748b',
                'border' => '#e2e8f0', 'canvas' => '#f8fafc',
            ],
        ],
        'olive' => [
            'label' => 'Olive grove',
            'values' => [
                'primary' => '#3f4a2f', 'primary_fg' => '#ffffff',
                'secondary' => '#7b8a5b', 'secondary_fg' => '#ffffff',
                'accent' => '#c2703d', 'accent_fg' => '#ffffff',
                'bg' => '#ffffff', 'text' => '#2b2b22', 'muted' => '#78786a',
                'border' => '#e4e4d8', 'canvas' => '#f8f7f1',
            ],
        ],
        'midnight' => [
            'label' => 'Midnight',
            'values' => [
                'primary' => '#e8e6e3', 'primary_fg' => '#111111',
                'secondary' => '#a8a29e', 'secondary_fg' => '#111111',
                'accent' => '#d4a373', 'accent_fg' => '#111111',
                'bg' => '#111111', 'text' => '#f5f5f4', 'muted' => '#a8a29e',
                'border' => '#2a2a2a', 'canvas' => '#191919',
            ],
        ],
        'rose' => [
            'label' => 'Dusty rose',
            'values' => [
                'primary' => '#4a2c33', 'primary_fg' => '#ffffff',
                'secondary' => '#a1767f', 'secondary_fg' => '#ffffff',
                'accent' => '#b5838d', 'accent_fg' => '#ffffff',
                'bg' => '#fffbfb', 'text' => '#3a2a2e', 'muted' => '#8a7378',
                'border' => '#eddfe1', 'canvas' => '#fbf3f4',
            ],
        ],
    ];

    public function __construct(protected SettingService $settings) {}

    public function cssVariables(): string
    {
        $lines = [];

        foreach (array_keys(self::COLORS) as $color) {
            $value = $this->settings->get('branding.'.$color, '');
            if (filled($value)) {
                $lines[] = '--c-'.str_replace('_', '-', $color).': '.e($value).';';
            }
        }

        $lines[] = '--radius: '.e($this->settings->get('branding.radius', '2px')).';';
        $lines[] = '--font-heading: "'.e($this->settings->get('branding.font_heading', 'Playfair Display')).'", Georgia, serif;';
        $lines[] = '--font-body: "'.e($this->settings->get('branding.font_body', 'Inter')).'", system-ui, sans-serif;';

        // Rack studio surfaces. Each falls back to the active theme or config default.
        $rackAccent = $this->settings->get('branding.rack_accent') ?: ($this->settings->get('branding.accent') ?: config('store.rack.accent', '#b08d57'));
        $rackMarquee = $this->settings->get('branding.rack_marquee') ?: ($this->settings->get('branding.text') ?: config('store.rack.marquee', '#241a12'));
        $rackStudio = $this->settings->get('branding.rack_studio') ?: config('store.rack.studio', '#f5efe4');

        $lines[] = '--rack-accent: '.e($rackAccent).';';
        $lines[] = '--rack-marquee: '.e($rackMarquee).';';
        $lines[] = '--rack-studio: '.e($rackStudio).';';

        return ':root{'.implode('', $lines).'}';
    }

    public function values(): array
    {
        return collect(array_keys(self::COLORS))
            ->mapWithKeys(fn ($key) => [$key => $this->settings->get('branding.'.$key)])
            ->all();
    }

    public function buttonRadius(): string
    {
        return match ($this->settings->get('branding.button_style', 'square')) {
            'pill' => '999px',
            'rounded' => '8px',
            default => $this->settings->get('branding.radius', '2px'),
        };
    }

    public function googleFontsUrl(): string
    {
        $families = collect([
            $this->settings->get('branding.font_heading', 'Playfair Display'),
            $this->settings->get('branding.font_body', 'Inter'),
        ])->filter()->unique()->map(fn ($font) => str_replace(' ', '+', $font).':wght@300;400;500;600;700');

        return 'https://fonts.googleapis.com/css2?'.collect($families)
            ->map(fn ($f) => 'family='.$f)
            ->implode('&').'&display=swap';
    }
}
