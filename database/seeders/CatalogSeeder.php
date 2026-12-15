<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\SizeGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Brada is a menswear label: every category below is men's clothing,
 * footwear or accessories. There are no women's or kids' categories.
 */
class CatalogSeeder extends Seeder
{
    /** Department store tree: root name => [Arabic name, child categories => Arabic names]. */
    protected array $tree = [
        'T-Shirts & Polos' => [
            'ar' => 'تيشيرتات وبولو',
            'children' => [
                'T-Shirts' => 'تيشيرتات',
                'Polos' => 'بولو',
            ],
        ],
        'Shirts' => [
            'ar' => 'قمصان',
            'children' => [
                'Casual Shirts' => 'قمصان كاجوال',
                'Formal Shirts' => 'قمصان رسمية',
            ],
        ],
        'Sweaters & Hoodies' => [
            'ar' => 'كنزات وهوديات',
            'children' => [
                'Sweaters' => 'كنزات',
                'Cardigans' => 'كارديجان',
                'Hoodies' => 'هوديات',
            ],
        ],
        'Pants & Jeans' => [
            'ar' => 'بناطيل وجينز',
            'children' => [
                'Jeans' => 'جينز',
                'Chinos' => 'بناطيل شينو',
                'Tailored Trousers' => 'بناطيل رسمية',
                'Shorts' => 'شورتات',
            ],
        ],
        'Suits & Jackets' => [
            'ar' => 'بدلات وجاكيتات',
            'children' => [
                'Suits' => 'بدلات',
                'Blazers' => 'بليزرات',
                'Jackets' => 'جاكيتات',
                'Coats' => 'معاطف',
            ],
        ],
        'Shoes' => [
            'ar' => 'أحذية',
            'children' => [
                'Loafers' => 'لوفرات',
            ],
        ],
        'Accessories' => [
            'ar' => 'إكسسوارات',
            'children' => [
                'Bags' => 'حقائب',
                'Belts' => 'أحزمة',
                'Scarves' => 'أوشحة',
            ],
        ],
    ];

    /** Category slug => menswear photo used for its products. */
    protected array $imageByCategory = [
        'coats' => 'demo/coat.jpg',
        'jackets' => 'demo/jacket.jpg',
        'blazers' => 'demo/blazer.jpg',
        'suits' => 'demo/blazer.jpg',
        'sweaters' => 'demo/knit.jpg',
        'cardigans' => 'demo/knit.jpg',
        'polos' => 'demo/knit.jpg',
        'casual-shirts' => 'demo/shirt.jpg',
        'formal-shirts' => 'demo/shirt.jpg',
        't-shirts' => 'demo/tee.jpg',
        'hoodies' => 'demo/hoodie.jpg',
        'jeans' => 'demo/trousers.jpg',
        'chinos' => 'demo/trousers.jpg',
        'tailored-trousers' => 'demo/trousers.jpg',
        'shorts' => 'demo/shorts.jpg',
        'loafers' => 'demo/shoes.jpg',
        'bags' => 'demo/bag.jpg',
        'belts' => 'demo/belt.jpg',
        'scarves' => 'demo/scarf.jpg',
    ];

    /** Old seed categories that no longer belong in the store (children first). */
    protected array $legacySlugs = [
        'coats-jackets', 'shirts-blouses', 'dresses', 'women', 'men',
        'chinos-jeans', 'knitwear', 'trousers', 'outerwear', 'tees-sweats',
    ];

    /** Old womenswear pieces, rewritten as menswear pieces. old slug => [name, category]. */
    protected array $renames = [
        'silk-slip-dress' => ['Silk Knit Polo', 'polos'],
        'midi-wrap-skirt' => ['Corduroy Straight Trousers', 'chinos'],
        'pleated-midi-dress' => ['Pleated Cotton Shorts', 'shorts'],
        'silk-camisole' => ['Cotton Jersey Henley', 'casual-shirts'],
        'cotton-poplin-dress' => ['Cotton Poplin Overshirt', 'casual-shirts'],
        'ribbed-cotton-dress' => ['Ribbed Cotton Crewneck', 'sweaters'],
        'pleated-skirt' => ['Merino Half-Zip', 'sweaters'],
    ];

    protected array $products = [
        // T-shirts and polos
        ['Heavy Cotton Tee', 't-shirts'],
        ['Fine Gauge Polo', 'polos'],
        ['Merino Polo Shirt', 'polos'],
        // Shirts
        ['Poplin Oversized Shirt', 'casual-shirts'],
        ['Relaxed Poplin Shirt', 'casual-shirts'],
        ['Oxford Shirt', 'formal-shirts'],
        // Sweaters and hoodies
        ['Cashmere Crewneck', 'sweaters'],
        ['Cotton Turtleneck', 'sweaters'],
        ['Ribbed Knit Vest', 'sweaters'],
        ['Alpaca Blend Sweater', 'sweaters'],
        ['Cable Knit Sweater', 'sweaters'],
        ['Merino Cardigan', 'cardigans'],
        ['Mohair Throw Cardigan', 'cardigans'],
        ['Heavyweight Hoodie', 'hoodies'],
        // Pants and jeans
        ['Tapered Chinos', 'chinos'],
        ['Drawstring Linen Trousers', 'chinos'],
        ['Wide Leg Jeans', 'jeans'],
        ['Pleated Wide Trousers', 'tailored-trousers'],
        ['Tailored Wool Trousers', 'tailored-trousers'],
        // Suits and jackets
        ['Wool Wrap Coat', 'coats'],
        ['Short Trench Coat', 'coats'],
        ['Shearling Collar Coat', 'coats'],
        ['Cropped Denim Jacket', 'jackets'],
        ['Quilted Liner Jacket', 'jackets'],
        ['Boxy Cropped Jacket', 'jackets'],
        ['Linen Blazer', 'blazers'],
        ['Charcoal Two-Piece Suit', 'suits'],
        // Shoes
        ['Suede Loafers', 'loafers'],
        // Accessories
        ['Structured Tote', 'bags'],
        ['Canvas Weekender', 'bags'],
        ['Leather Crossbody', 'bags'],
        ['Leather Belt', 'belts'],
        ['Wool Scarf', 'scarves'],
        ['Silk Neck Scarf', 'scarves'],
        // Pieces carried over from the original seed (renamed from womenswear below).
        ['Silk Knit Polo', 'polos'],
        ['Cotton Jersey Henley', 'casual-shirts'],
        ['Cotton Poplin Overshirt', 'casual-shirts'],
        ['Corduroy Straight Trousers', 'chinos'],
        ['Pleated Cotton Shorts', 'shorts'],
        ['Ribbed Cotton Crewneck', 'sweaters'],
        ['Merino Half-Zip', 'sweaters'],
    ];

    /** Root category photo used by the home page category tiles. */
    protected array $categoryImages = [
        'T-Shirts & Polos' => 'demo/tee.jpg',
        'Shirts' => 'demo/shirt.jpg',
        'Sweaters & Hoodies' => 'demo/knit.jpg',
        'Pants & Jeans' => 'demo/trousers.jpg',
        'Suits & Jackets' => 'demo/coat.jpg',
        'Shoes' => 'demo/shoes.jpg',
        'Accessories' => 'demo/bag.jpg',
    ];

    public function run(): void
    {
        $colors = $this->seedColors();
        $sizes = $this->seedSizes();
        $brands = $this->seedBrands();
        $leaves = $this->seedCategories();

        $this->renameLegacyProducts($leaves);

        $this->seedProducts($colors, $sizes, $brands, $leaves);

        $this->pruneLegacyCategories();
    }

    protected function seedColors()
    {
        return collect([
            ['Ivory', '#f5f2eb'], ['Black', '#1a1a1a'], ['Camel', '#c19a6b'],
            ['Olive', '#6b7355'], ['Navy', '#22304a'], ['Terracotta', '#b5583f'],
            ['Grey', '#9a9a94'], ['Rose', '#c9a0a0'],
        ])->map(fn ($c, $i) => Color::firstOrCreate(
            ['name' => $c[0]],
            ['hex' => $c[1], 'position' => $i, 'is_active' => true],
        ));
    }

    /** Menswear sizing: S–XXL clothing, EU 40–45 shoes. Existing rows are kept so variants survive. */
    protected function seedSizes()
    {
        $clothing = SizeGroup::firstOrCreate(['slug' => 'clothing'], ['name' => 'Clothing', 'position' => 0]);
        $sizes = collect(['S', 'M', 'L', 'XL', 'XXL'])->map(fn ($name, $i) => Size::firstOrCreate(
            ['size_group_id' => $clothing->id, 'name' => $name],
            ['position' => $i],
        ));

        $shoes = SizeGroup::firstOrCreate(['slug' => 'shoes'], ['name' => 'Shoes', 'position' => 1]);
        $shoeNames = ['40', '41', '42', '43', '44', '45'];
        $existing = $shoes->sizes()->orderBy('position')->get();

        foreach ($shoeNames as $i => $name) {
            $size = $existing[$i] ?? null;

            if ($size) {
                $size->update(['name' => $name, 'position' => $i]);
            } else {
                Size::firstOrCreate(['size_group_id' => $shoes->id, 'name' => $name], ['position' => $i]);
            }
        }

        return $sizes;
    }

    protected function seedBrands()
    {
        return collect(['Atelier Noor', 'Maison Brada', 'Studio 12', 'Khalil & Co', 'Rima Weaves'])
            ->map(fn ($name, $i) => Brand::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true, 'position' => $i, 'description' => $name.' is an independent label focused on natural fibres and considered design.'],
            ));
    }

    /** @return array<string, Category> leaf slug => category */
    protected function seedCategories(): array
    {
        $leaves = [];
        $position = 0;

        foreach ($this->tree as $rootName => $config) {
            $root = Category::updateOrCreate(
                ['slug' => Str::slug($rootName)],
                [
                    'name' => $rootName,
                    'translations' => ['ar' => ['name' => $config['ar']]],
                    'parent_id' => null,
                    'position' => $position++,
                    'is_active' => true,
                ],
            );

            if ($photo = ($this->categoryImages[$rootName] ?? null)) {
                $root->update(['image' => $photo]);
            }

            foreach ($config['children'] as $childName => $childAr) {
                $leaf = Category::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    [
                        'name' => $childName,
                        'translations' => ['ar' => ['name' => $childAr]],
                        'parent_id' => $root->id,
                        'position' => $position++,
                        'is_active' => true,
                    ],
                );

                $leaves[$leaf->slug] = $leaf;
            }
        }

        return $leaves;
    }

    protected function renameLegacyProducts(array $leaves): void
    {
        foreach ($this->renames as $oldSlug => [$name, $categorySlug]) {
            $product = Product::withTrashed()->where('slug', $oldSlug)->first();

            if (! $product) {
                continue;
            }

            $product->update([
                'name' => $name,
                'slug' => Str::slug($name),
                'category_id' => $leaves[$categorySlug]->id,
                'meta_title' => $name.' — Brada',
                'meta_description' => 'Shop the '.$name.' at Brada. Free delivery over JOD 50.',
            ]);

            foreach ($product->variants as $variant) {
                $variant->update([
                    'sku' => $this->sku($name, $variant->color?->name, $variant->size?->name),
                ]);
            }

            // The old womenswear photo must not stay on a menswear piece.
            $this->syncProductImage($product, $this->imageByCategory[$categorySlug] ?? 'demo/shirt.jpg', $name);

            OrderItem::where('product_id', $product->id)->update(['name' => $name]);
        }
    }

    protected function seedProducts($colors, $sizes, $brands, array $leaves): void
    {
        // Newest pieces first, so "New in" is not an empty list.
        foreach ($this->products as $index => [$name, $categorySlug]) {
            $price = 18 + (($index * 7) % 120);
            $onSale = $index % 5 === 0;
            $image = $this->imageByCategory[$categorySlug] ?? 'demo/shirt.jpg';

            $product = Product::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'short_description' => 'A quietly considered piece in a soft, substantial fabric — cut to wear often and keep for years.',
                    'description' => '<p>Cut from a heavyweight natural fabric with a dry, tactile hand. The silhouette is generous but precise, with dropped shoulders and a clean finish inside and out.</p><p>Made in small batches in a family-run workshop. Model is 184cm and wears a size M.</p>',
                    'category_id' => $leaves[$categorySlug]->id,
                    'brand_id' => $brands[$index % $brands->count()]->id,
                    'base_price' => $price,
                    'compare_at_price' => $onSale ? round($price * 1.35, 3) : null,
                    'cost_price' => round($price * 0.45, 3),
                    'status' => 'published',
                    'is_featured' => $index % 6 === 0,
                    'is_new' => $index % 4 === 0,
                    'badge' => $onSale ? 'Last pieces' : null,
                    'published_at' => now()->subDays($index),
                    'meta_title' => $name.' — Brada',
                    'meta_description' => 'Shop the '.$name.' at Brada. Free delivery over JOD 50.',
                    'material_care' => 'Dry clean or hand wash cold. Dry flat away from direct sunlight. Warm iron if needed.',
                    'shipping_returns' => 'Dispatched within one working day. Free returns within 14 days, unworn with tags.',
                    'views' => 40 + (($index * 37) % 900),
                ],
            );

            $product->forceFill([
                'category_id' => $leaves[$categorySlug]->id,
                'status' => 'published',
            ])->save();

            $this->syncProductImage($product, $image, $name, $colors[$index % $colors->count()]->id);

            if ($product->variants()->exists()) {
                continue;
            }

            foreach ($colors->slice($index % 4, 3) as $color) {
                foreach ($sizes->slice(0, 4) as $size) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'color_id' => $color->id,
                        'size_id' => $size->id,
                        'sku' => $this->sku($name, $color->name, $size->name),
                        'stock' => (($index * 3 + $size->position * 2) % 9),
                        'low_stock_threshold' => 2,
                        'is_active' => true,
                    ]);
                }
            }
        }
    }

    /** One photo per product, taken from its category. */
    protected function syncProductImage(Product $product, string $path, string $alt, ?int $colorId = null): void
    {
        ProductImage::where('product_id', $product->id)->where('position', '>', 0)->delete();

        ProductImage::updateOrCreate(
            ['product_id' => $product->id, 'position' => 0],
            ['path' => $path, 'alt' => $alt, 'is_main' => true, 'color_id' => $colorId],
        );
    }

    protected function pruneLegacyCategories(): void
    {
        // Old seed categories only, and only once nothing points at them.
        // Two passes: a parent can only go after its children are gone.
        foreach ([1, 2] as $pass) {
            foreach ($this->legacySlugs as $slug) {
                $category = Category::where('slug', $slug)->first();

                if (! $category) {
                    continue;
                }

                if ($category->products()->exists() || $category->children()->exists()) {
                    continue;
                }

                $category->delete();
            }
        }
    }

    protected function sku(string $name, ?string $color, ?string $size): string
    {
        return strtoupper(Str::slug($name, '')).'-'.strtoupper(substr((string) $color, 0, 3)).'-'.$size;
    }
}
