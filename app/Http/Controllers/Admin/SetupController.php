<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SettingService;
use App\Services\ThemeService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SetupController
{
    public function index()
    {
        return view('admin.setup', [
            'presets' => ThemeService::PRESETS,
            'current' => app(SettingService::class)->group('branding'),
        ]);
    }

    public function store(Request $request, SettingService $settings)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'currency_code' => ['required', 'string', 'max:5'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'primary' => ['required', 'string', 'max:9'],
            'accent' => ['required', 'string', 'max:9'],
            'category_name' => ['nullable', 'string', 'max:80'],
            'product_name' => ['nullable', 'string', 'max:120'],
            'product_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $values = [
            'site.name' => $data['site_name'],
            'site.tagline' => $data['tagline'] ?? null,
            'site.email' => $data['email'] ?? null,
            'site.phone' => $data['phone'] ?? null,
            'site.installed' => true,
            'currency.code' => strtoupper($data['currency_code']),
            'currency.symbol' => $data['currency_symbol'],
            'branding.primary' => $data['primary'],
            'branding.accent' => $data['accent'],
            'theme.published_at' => now()->toDateTimeString(),
        ];

        $settings->setMany($values);

        if (! empty($data['category_name'])) {
            $category = Category::firstOrCreate(
                ['slug' => Str::slug($data['category_name'])],
                ['name' => $data['category_name'], 'is_active' => true],
            );
        }

        if (! empty($data['product_name'])) {
            Product::create([
                'name' => $data['product_name'],
                'slug' => Str::slug($data['product_name']),
                'base_price' => $data['product_price'] ?? 0,
                'category_id' => $category->id ?? null,
                'status' => 'draft',
                'short_description' => __('setup.first_product_hint'),
            ]);
        }

        return redirect()->route('admin.dashboard')->with('success', __('setup.complete'));
    }
}
