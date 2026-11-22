<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VariantGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_variants_are_generated_for_every_colour_and_size_combination(): void
    {
        $product = Product::create([
            'name' => 'Merino Knit',
            'slug' => 'merino-knit',
            'base_price' => 60,
            'status' => 'draft',
        ]);

        $colors = collect(['Oatmeal', 'Black'])->map(fn ($name, $i) => Color::create([
            'name' => $name,
            'hex' => $i ? '#111111' : '#e8e1d6',
            'position' => $i,
            'is_active' => true,
        ]));

        $sizes = collect(['S', 'M'])->map(fn ($name, $i) => Size::create([
            'name' => $name,
            'position' => $i,
        ]));

        $service = app(ProductService::class);

        $created = $service->generateVariants($product, $colors->pluck('id')->all(), $sizes->pluck('id')->all());

        $this->assertSame(4, $created);
        $this->assertSame(4, $product->variants()->count());
        $this->assertSame(4, $product->variants()->distinct()->count('sku'));

        $this->assertSame(0, $service->generateVariants($product, $colors->pluck('id')->all(), $sizes->pluck('id')->all()));
    }
}
