<?php

namespace App\Support;

class SettingsSchema
{
    /**
     * Each group renders as a tabbed settings screen. Every field is written
     * back through SettingService, so new options never need a migration.
     */
    public static function groups(): array
    {
        return [
            'general' => [
                'label' => __('settings.groups.general'),
                'icon' => 'store',
                'fields' => [
                    ['key' => 'site.name', 'label' => __('settings.fields.site_name'), 'type' => 'text', 'required' => true],
                    ['key' => 'site.tagline', 'label' => __('settings.fields.tagline'), 'type' => 'text'],
                    ['key' => 'site.tagline_ar', 'label' => __('settings.fields.tagline_ar'), 'type' => 'text'],
                    ['key' => 'site.email', 'label' => __('settings.fields.store_email'), 'type' => 'email'],
                    ['key' => 'site.phone', 'label' => __('settings.fields.phone'), 'type' => 'text'],
                    ['key' => 'site.whatsapp', 'label' => __('settings.fields.whatsapp'), 'type' => 'text'],
                    ['key' => 'site.address', 'label' => __('settings.fields.address'), 'type' => 'text'],
                    ['key' => 'orders.number_prefix', 'label' => __('settings.fields.order_prefix'), 'type' => 'text', 'hint' => __('settings.hints.order_prefix')],
                    ['key' => 'site.copyright', 'label' => __('settings.fields.copyright'), 'type' => 'text'],
                ],
                'switches' => [
                    ['key' => 'site.announcement_enabled', 'label' => __('settings.fields.announcement_enabled')],
                    ['key' => 'maintenance.enabled', 'label' => __('settings.fields.maintenance'), 'hint' => __('settings.hints.maintenance')],
                    ['key' => 'orders.guest_checkout', 'label' => __('settings.fields.guest_checkout')],
                    ['key' => 'orders.low_stock_alert', 'label' => __('settings.fields.low_stock')],
                ],
                'textareas' => [
                    ['key' => 'site.announcement_text', 'label' => __('settings.fields.announcement_text'), 'rows' => 2],
                    ['key' => 'site.announcement_text_ar', 'label' => __('settings.fields.announcement_text_ar'), 'rows' => 2],
                    ['key' => 'site.announcement_link', 'label' => __('settings.fields.announcement_link'), 'rows' => 1],
                    ['key' => 'maintenance.message', 'label' => __('settings.fields.maintenance_message'), 'rows' => 2],
                ],
            ],
            'currency' => [
                'label' => __('settings.groups.currency'),
                'icon' => 'currency',
                'fields' => [
                    ['key' => 'currency.code', 'label' => __('settings.fields.currency_code'), 'type' => 'text', 'required' => true],
                    ['key' => 'currency.symbol', 'label' => __('settings.fields.currency_symbol'), 'type' => 'text', 'required' => true],
                    ['key' => 'currency.decimals', 'label' => __('settings.fields.currency_decimals'), 'type' => 'number', 'min' => 0, 'max' => 3],
                    ['key' => 'currency.position', 'label' => __('settings.fields.currency_position'), 'type' => 'select', 'options' => ['before' => __('settings.before'), 'after' => __('settings.after')]],
                ],
            ],
            'shipping' => [
                'label' => __('settings.groups.shipping'),
                'icon' => 'truck',
                'fields' => [
                    ['key' => 'shipping.default_cost', 'label' => __('settings.fields.default_shipping'), 'type' => 'number', 'step' => '0.001'],
                    ['key' => 'shipping.free_over', 'label' => __('settings.fields.free_over'), 'type' => 'number', 'step' => '0.001'],
                    ['key' => 'shipping.delivery_time', 'label' => __('settings.fields.delivery_time'), 'type' => 'text'],
                ],
                'textareas' => [],
                'switches' => [],
            ],
            'tax' => [
                'label' => __('settings.groups.tax'),
                'icon' => 'receipt',
                'fields' => [
                    ['key' => 'tax.rate', 'label' => __('settings.fields.tax_rate'), 'type' => 'number', 'step' => '0.01'],
                    ['key' => 'tax.label', 'label' => __('settings.fields.tax_label'), 'type' => 'text'],
                ],
                'switches' => [
                    ['key' => 'tax.inclusive', 'label' => __('settings.fields.tax_inclusive'), 'hint' => __('settings.hints.tax_inclusive')],
                ],
                'textareas' => [],
            ],
            'payments' => [
                'label' => __('settings.groups.payments'),
                'icon' => 'card',
                'fields' => [
                    ['key' => 'payments.cod_title', 'label' => __('settings.fields.cod_title'), 'type' => 'text'],
                    ['key' => 'payments.bank_title', 'label' => __('settings.fields.bank_title'), 'type' => 'text'],
                    ['key' => 'payments.gateway_title', 'label' => __('settings.fields.gateway_title'), 'type' => 'text'],
                ],
                'textareas' => [
                    ['key' => 'payments.cod_instructions', 'label' => __('settings.fields.cod_instructions'), 'rows' => 2],
                    ['key' => 'payments.bank_instructions', 'label' => __('settings.fields.bank_instructions'), 'rows' => 2],
                    ['key' => 'payments.bank_details', 'label' => __('settings.fields.bank_details'), 'rows' => 3],
                    ['key' => 'payments.gateway_instructions', 'label' => __('settings.fields.gateway_instructions'), 'rows' => 2],
                ],
                'switches' => [
                    ['key' => 'payments.cod_enabled', 'label' => __('settings.fields.cod_enabled')],
                    ['key' => 'payments.bank_enabled', 'label' => __('settings.fields.bank_enabled')],
                    ['key' => 'payments.gateway_enabled', 'label' => __('settings.fields.gateway_enabled')],
                ],
            ],
            'emails' => [
                'label' => __('settings.groups.emails'),
                'icon' => 'mail',
                'fields' => [
                    ['key' => 'mail.sender_name', 'label' => __('settings.fields.sender_name'), 'type' => 'text'],
                    ['key' => 'mail.sender_email', 'label' => __('settings.fields.sender_email'), 'type' => 'email'],
                    ['key' => 'mail.order_subject', 'label' => __('settings.fields.order_subject'), 'type' => 'text', 'hint' => __('settings.hints.order_subject')],
                ],
                'textareas' => [
                    ['key' => 'mail.order_footer', 'label' => __('settings.fields.order_footer'), 'rows' => 2],
                ],
                'switches' => [],
            ],
            'seo' => [
                'label' => __('settings.groups.seo'),
                'icon' => 'search',
                'fields' => [
                    ['key' => 'seo.meta_title', 'label' => __('settings.fields.meta_title'), 'type' => 'text'],
                    ['key' => 'seo.google_analytics', 'label' => __('settings.fields.google_analytics'), 'type' => 'text', 'hint' => __('settings.hints.google_analytics')],
                    ['key' => 'seo.meta_pixel', 'label' => __('settings.fields.meta_pixel'), 'type' => 'text'],
                ],
                'textareas' => [
                    ['key' => 'seo.meta_description', 'label' => __('settings.fields.meta_description'), 'rows' => 3],
                    ['key' => 'seo.custom_head', 'label' => __('settings.fields.custom_head'), 'rows' => 3, 'hint' => __('settings.hints.custom_code')],
                    ['key' => 'seo.custom_footer', 'label' => __('settings.fields.custom_footer'), 'rows' => 3, 'hint' => __('settings.hints.custom_code')],
                ],
                'switches' => [],
            ],
            'social' => [
                'label' => __('settings.groups.social'),
                'icon' => 'share',
                'fields' => [
                    ['key' => 'site.socials.instagram', 'label' => 'Instagram', 'type' => 'text'],
                    ['key' => 'site.socials.facebook', 'label' => 'Facebook', 'type' => 'text'],
                    ['key' => 'site.socials.tiktok', 'label' => 'TikTok', 'type' => 'text'],
                    ['key' => 'site.socials.x', 'label' => 'X', 'type' => 'text'],
                ],
                'textareas' => [],
                'switches' => [],
            ],
        ];
    }

    public static function keysFor(string $group): array
    {
        $definition = self::groups()[$group] ?? null;

        if (! $definition) {
            return [];
        }

        return collect($definition['fields'] ?? [])
            ->merge($definition['textareas'] ?? [])
            ->merge($definition['switches'] ?? [])
            ->pluck('key')
            ->all();
    }
}
