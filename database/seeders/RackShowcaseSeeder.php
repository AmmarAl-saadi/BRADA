<?php

namespace Database\Seeders;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Seeder;

class RackShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $colors = Color::all()->keyBy(fn (Color $c) => strtolower($c->name));
        $sizes = Size::whereIn('name', ['S', 'M', 'L', 'XL'])->orderBy('position')->get();

        // 7 distinct, uniform-height silhouettes with bookended bright Ivory anchors & rich contrast
        $specs = [
            'oxford-shirt' => [
                'primary' => 'ivory',
                'colorways' => [
                    'ivory' => ['demo/rack/shirt-ivory.webp', 'demo/rack/shirt-ivory-back.webp'],
                    'camel' => ['demo/rack/shirt-camel.webp', 'demo/rack/shirt-camel-back.webp'],
                    'olive' => ['demo/rack/shirt-olive.webp', 'demo/rack/shirt-olive-back.webp'],
                ],
            ],
            'boxy-cropped-jacket' => [
                'primary' => 'black',
                'colorways' => [
                    'black' => ['demo/rack/jacket-black.webp', 'demo/rack/jacket-black-back.webp'],
                    'camel' => ['demo/rack/jacket-camel.webp', 'demo/rack/jacket-camel-back.webp'],
                    'olive' => ['demo/rack/jacket-olive.webp', 'demo/rack/jacket-olive-back.webp'],
                ],
            ],
            'linen-blazer' => [
                'primary' => 'navy',
                'colorways' => [
                    'navy' => ['demo/rack/blazer-navy.webp', 'demo/rack/blazer-navy-back.webp'],
                    'black' => ['demo/rack/blazer-black.webp', 'demo/rack/blazer-black-back.webp'],
                    'camel' => ['demo/rack/blazer-camel.webp', 'demo/rack/blazer-camel-back.webp'],
                ],
            ],
            'poplin-oversized-shirt' => [
                'primary' => 'camel',
                'colorways' => [
                    'camel' => ['demo/rack/shirt-camel.webp', 'demo/rack/shirt-camel-back.webp'],
                    'olive' => ['demo/rack/shirt-olive.webp', 'demo/rack/shirt-olive-back.webp'],
                    'navy' => ['demo/rack/shirt-navy.webp', 'demo/rack/shirt-navy-back.webp'],
                ],
            ],
            'silk-knit-polo' => [
                'primary' => 'olive',
                'colorways' => [
                    'olive' => ['demo/rack/polo-olive.webp', 'demo/rack/polo-olive-back.webp'],
                    'navy' => ['demo/rack/polo-navy.webp', 'demo/rack/polo-navy-back.webp'],
                    'ivory' => ['demo/rack/polo-ivory.webp', 'demo/rack/polo-ivory-back.webp'],
                ],
            ],
            'cotton-turtleneck' => [
                'primary' => 'terracotta',
                'colorways' => [
                    'terracotta' => ['demo/rack/knit-terracotta.webp', 'demo/rack/knit-terracotta-back.webp'],
                    'olive' => ['demo/rack/knit-olive.webp', 'demo/rack/knit-olive-back.webp'],
                    'camel' => ['demo/rack/knit-camel.webp', 'demo/rack/knit-camel-back.webp'],
                ],
            ],
            'heavy-cotton-tee' => [
                'primary' => 'ivory',
                'colorways' => [
                    'ivory' => ['demo/rack/tee-ivory.webp', 'demo/rack/tee-ivory-back.webp'],
                    'camel' => ['demo/rack/tee-camel.webp', 'demo/rack/tee-camel-back.webp'],
                    'black' => ['demo/rack/tee-black.webp', 'demo/rack/tee-black-back.webp'],
                ],
            ],
        ];

        foreach ($specs as $slug => $spec) {
            $product = Product::where('slug', $slug)->first();
            if (! $product) {
                continue;
            }

            $desiredColorIds = [];
            $pos = 0;

            // Replace product images cleanly in exact primary-first order
            $product->images()->delete();

            foreach ($spec['colorways'] as $colorKey => [$frontPath, $backPath]) {
                $color = $colors->get($colorKey);
                if (! $color) {
                    continue;
                }
                $desiredColorIds[] = $color->id;
                $isMain = ($colorKey === $spec['primary']);

                ProductImage::create([
                    'product_id' => $product->id,
                    'color_id' => $color->id,
                    'path' => $frontPath,
                    'kind' => 'front',
                    'is_main' => $isMain,
                    'position' => $pos++,
                ]);

                ProductImage::create([
                    'product_id' => $product->id,
                    'color_id' => $color->id,
                    'path' => $backPath,
                    'kind' => 'back',
                    'is_main' => false,
                    'position' => $pos++,
                ]);

                // Ensure active variants exist for each colorway
                foreach ($sizes as $size) {
                    $sku = strtoupper('BRD-'.substr(str_replace('-', '', $slug), 0, 6).'-'.substr($colorKey, 0, 3).'-'.$size->name);
                    ProductVariant::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'color_id' => $color->id,
                            'size_id' => $size->id,
                        ],
                        [
                            'sku' => $sku,
                            'price' => $product->base_price,
                            'stock' => 15,
                            'low_stock_threshold' => 3,
                            'is_active' => true,
                        ],
                    );
                }
            }

            // Deactivate stale colorways not in this product's curated rack palette
            if ($desiredColorIds !== []) {
                $product->variants()->whereNotIn('color_id', $desiredColorIds)->update(['is_active' => false]);
            }
        }
    }
}
