<?php

/**
 * Applies the BRADA brand identity (brass & marble) to the stored settings.
 * Run with: php tools/apply-brand-theme.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$settings = app(App\Services\SettingService::class);

$settings->setMany([
    'site.name' => 'BRADA',
    'site.city' => 'AMMAN',
    'site.tagline' => 'Menswear made in Amman, made to last.',
    'site.description' => 'A menswear house in Amman. Tailoring, knitwear and quiet essentials for the modern man.',
    'site.logo' => 'brand/brada-logo.png',
    'site.favicon' => 'brand/brada-favicon.png',
    'site.announcement_text' => 'Complimentary delivery on orders over JOD 50',
    'site.socials' => [
        'instagram' => 'https://www.instagram.com/brada.mens/',
        'facebook' => 'https://www.facebook.com/brada.mens/',
        'tiktok' => '',
        'x' => '',
    ],
    'branding.primary' => '#241a12',
    'branding.primary_fg' => '#f7edda',
    'branding.secondary' => '#6f5c45',
    'branding.secondary_fg' => '#ffffff',
    'branding.accent' => '#b08d57',
    'branding.accent_fg' => '#241a12',
    'branding.bg' => '#fbf7ef',
    'branding.text' => '#241a12',
    'branding.muted' => '#7a6a58',
    'branding.border' => '#e3d7c3',
    'branding.canvas' => '#f4ecdd',
    'branding.radius' => '0px',
    'branding.button_style' => 'square',
    'branding.font_heading' => 'Cormorant Garamond',
    'branding.font_body' => 'Jost',
    'seo.meta_title' => 'BRADA Amman — Menswear, tailoring and knitwear',
    'seo.meta_description' => 'BRADA is a menswear house in Amman. Shop shirting, knitwear, outerwear, trousers and accessories, made to last.',
]);

echo "Brand theme applied.\n";
