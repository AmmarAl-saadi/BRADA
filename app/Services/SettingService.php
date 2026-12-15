<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SettingService
{
    public const CACHE_KEY = 'settings.all';

    /** @var array<string, mixed>|null */
    protected ?array $memory = null;

    /**
     * Defaults keep the storefront functional before the setup wizard runs.
     */
    public function defaults(): array
    {
        return [
            'site.name' => 'BRADA',
            'site.city' => 'AMMAN',
            'site.tagline' => 'Menswear made in Amman, made to last.',
            'site.tagline_ar' => 'أزياء رجالية صُنعت في عمّان لتدوم.',
            'site.description' => 'A menswear house in Amman. Tailoring, knitwear and quiet essentials for the modern man.',
            'site.logo' => 'brand/brada-logo.png',
            'site.logo_dark' => null,
            'site.favicon' => 'brand/brada-favicon.png',
            'site.email' => 'hello@brada.store',
            'site.phone' => '+962 7 9000 0000',
            'site.whatsapp' => '+962 7 9000 0000',
            'site.address' => 'Amman, Jordan',
            'site.currency_name' => 'Jordanian Dinar',
            'site.installed' => false,
            'site.locales' => ['en', 'ar'],
            'site.default_locale' => 'en',
            'site.announcement_enabled' => true,
            'site.announcement_text' => 'Complimentary delivery on orders over JOD 50',
            'site.announcement_text_ar' => 'توصيل مجاني للطلبات فوق 50 ديناراً',
            'site.announcement_link' => '/category/new-arrivals',
            'site.copyright' => null,
            'site.socials' => [
                'instagram' => 'https://www.instagram.com/brada.mens/',
                'facebook' => 'https://www.facebook.com/brada.mens/',
                'tiktok' => '',
                'x' => '',
            ],
            'currency.code' => 'JOD',
            'currency.symbol' => 'JOD',
            'currency.decimals' => 3,
            'currency.position' => 'before',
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
            'branding.font_heading' => 'Cormorant Garamond',
            'branding.font_body' => 'Jost',
            'branding.button_style' => 'square',
            'branding.card_style' => 'bordered',
            'branding.header_layout' => 'left',
            'branding.draft' => null,
            'theme.published_at' => null,
            'orders.number_prefix' => 'BRD',
            'orders.low_stock_alert' => true,
            'orders.guest_checkout' => true,
            'orders.auto_confirm' => false,
            'tax.rate' => 0,
            'tax.inclusive' => false,
            'tax.label' => 'Tax',
            'shipping.free_over' => 50,
            'shipping.default_cost' => 3,
            'shipping.delivery_time' => '1 to 3 working days',
            'payments.cod_enabled' => true,
            'payments.cod_title' => 'Cash on delivery',
            'payments.cod_instructions' => 'Pay the courier in cash when your order arrives.',
            'payments.bank_enabled' => false,
            'payments.bank_title' => 'Bank transfer',
            'payments.bank_instructions' => 'Transfer the total to our account and send us the receipt.',
            'payments.bank_details' => '',
            'payments.gateway_enabled' => false,
            'payments.gateway_title' => 'Pay online',
            'payments.gateway_instructions' => 'You will be redirected to complete payment.',
            'payments.gateway_driver' => 'example',
            'mail.sender_name' => 'Brada',
            'mail.sender_email' => 'orders@brada.store',
            'mail.order_subject' => 'Your order {number} is confirmed',
            'mail.order_footer' => 'Thank you for shopping with us.',
            'seo.meta_title' => 'BRADA Amman — Menswear, tailoring and knitwear',
            'seo.meta_description' => 'BRADA is a menswear house in Amman. Shop shirting, knitwear, outerwear, trousers and accessories, made to last.',
            'seo.meta_image' => null,
            'seo.google_analytics' => null,
            'seo.meta_pixel' => null,
            'seo.custom_head' => null,
            'seo.custom_footer' => null,
            'maintenance.enabled' => false,
            'maintenance.message' => 'We are restocking. Back shortly.',
            'legal.terms' => '',
            'legal.privacy' => '',
            'appearance.popup_enabled' => false,
            'appearance.popup_title' => 'Get 10% off your first order',
            'appearance.popup_text' => 'Join the list and receive our styling notes and early access.',
            'checkout.terms_note' => 'By placing your order you agree to our terms and privacy policy.',
        ];
    }

    public function all(): array
    {
        if ($this->memory !== null) {
            return $this->memory;
        }

        $stored = [];

        if (Schema::hasTable('settings')) {
            $stored = Cache::rememberForever(self::CACHE_KEY, function () {
                return Setting::query()
                    ->get()
                    ->mapWithKeys(fn (Setting $row) => [$row->group.'.'.$row->key => $row->value])
                    ->all();
            });
        }

        $values = [];

        foreach ($stored as $key => $value) {
            $values[$key] = $this->decode($value);
        }

        return $this->memory = array_merge($this->defaults(), $values);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public function group(string $group): array
    {
        $result = [];

        foreach ($this->all() as $key => $value) {
            if (str_starts_with($key, $group.'.')) {
                $result[substr($key, strlen($group) + 1)] = $value;
            }
        }

        return $result;
    }

    public function set(string $key, mixed $value): void
    {
        [$group, $name] = array_pad(explode('.', $key, 2), 2, 'general');

        Setting::updateOrCreate(
            ['group' => $group, 'key' => $name],
            ['value' => is_scalar($value) || $value === null ? $value : json_encode($value)],
        );

        $this->flush();
    }

    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value);
        }
    }

    public function flush(): void
    {
        $this->memory = null;
        Cache::forget(self::CACHE_KEY);
    }

    protected function decode(?string $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }
}
