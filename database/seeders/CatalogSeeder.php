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
        'coats' => 'demo/coat.webp',
        'jackets' => 'demo/jacket.webp',
        'blazers' => 'demo/blazer.webp',
        'suits' => 'demo/suit.webp',
        'sweaters' => 'demo/knit.webp',
        'cardigans' => 'demo/cardigan.webp',
        'polos' => 'demo/polo.webp',
        'casual-shirts' => 'demo/shirt.webp',
        'formal-shirts' => 'demo/shirt.webp',
        't-shirts' => 'demo/tee.webp',
        'hoodies' => 'demo/hoodie.webp',
        'jeans' => 'demo/jeans.webp',
        'chinos' => 'demo/chinos.webp',
        'tailored-trousers' => 'demo/trousers.webp',
        'shorts' => 'demo/shorts.webp',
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

    /** Arabic product name and short description, keyed by the English name. */
    protected array $arabicProducts = [
        'Heavy Cotton Tee' => ['تيشيرت قطن ثقيل', 'تيشيرت من قطن ثقيل بنسجة ناعمة وقصّة مريحة، مناسب للاستخدام اليومي.'],
        'Fine Gauge Polo' => ['بولو ناعم الحياكة', 'بولو بحياكة ناعمة ولمسة أنيقة، يجمع بين الراحة والأناقة في قطعة واحدة.'],
        'Merino Polo Shirt' => ['قميص بولو ميرينو', 'قميص بولو من صوف ميرينو الناعم بقصّة مرتبة وملمس فاخر.'],
        'Poplin Oversized Shirt' => ['قميص بوبلين واسع', 'قميص بوبلين بقصّة واسعة وأنيقة، خفيف ومريح لكل يوم.'],
        'Relaxed Poplin Shirt' => ['قميص بوبلين مريح', 'قميص بوبلين بقصّة مريحة وتفاصيل نظيفة، مناسب للعمل والخروج.'],
        'Oxford Shirt' => ['قميص أوكسفورد', 'قميص أوكسفورد كلاسيكي من قماش متين، قطعة أساسية في الخزانة.'],
        'Cashmere Crewneck' => ['كنزة كشمير برقبة دائرية', 'كنزة كشمير ناعمة ودافئة برقبة دائرية وقصّة خالدة.'],
        'Cotton Turtleneck' => ['كنزة قطن برقبة عالية', 'كنزة قطن برقبة عالية تمنحك الدفء والأناقة في الطقس البارد.'],
        'Ribbed Knit Vest' => ['سديري صوف مضلع', 'سديري محبوك بنسجة مضلعة، قطعة عملية تُنسّق فوق القميص.'],
        'Alpaca Blend Sweater' => ['كنزة مزيج ألبكة', 'كنزة فاخرة من مزيج الألبكة بملمس ناعم ودفء خفيف.'],
        'Cable Knit Sweater' => ['كنزة بحياكة مجدولة', 'كنزة صوف بحياكة مجدولة كلاسيكية وتفاصيل بارزة.'],
        'Merino Cardigan' => ['كارديجان ميرينو', 'كارديجان من صوف ميرينو بأزرار أنيقة، مناسب للطبقات.'],
        'Mohair Throw Cardigan' => ['كارديجان موهير', 'كارديجان ناعم من الموهير بقصّة مريحة ولمسة دافئة.'],
        'Heavyweight Hoodie' => ['هودي ثقيل', 'هودي من قطن ثقيل بقصّة مريحة وكابوشن، مثالي للاستخدام اليومي.'],
        'Tapered Chinos' => ['بنطال شينو ضيق', 'بنطال شينو بقصّة ضيقة تدريجياً، أنيق ومريح للعمل والمناسبات.'],
        'Drawstring Linen Trousers' => ['بنطال كتان برباط', 'بنطال كتان خفيف برباط عند الخصر، مثالي للأجواء الدافئة.'],
        'Wide Leg Jeans' => ['جينز واسع', 'جينز بقصّة واسعة مريحة ومظهر عصري.'],
        'Pleated Wide Trousers' => ['بنطال واسع بكسرات', 'بنطال رسمي واسع بكسرات أنيقة وقصّة مريحة.'],
        'Tailored Wool Trousers' => ['بنطال صوف رسمي', 'بنطال رسمي من الصوف بقصّة مدروسة وتفاصيل راقية.'],
        'Wool Wrap Coat' => ['معطف صوف باللف', 'معطف صوف فاخر بقصّة ملفوفة وأنيقة للشتاء.'],
        'Short Trench Coat' => ['معطف ترنش قصير', 'معطف ترنش قصير بتفاصيل كلاسيكية، مناسب للأيام الباردة.'],
        'Shearling Collar Coat' => ['معطف بياقة فرو', 'معطف دافئ بياقة فرو ناعمة ومظهر فاخر.'],
        'Cropped Denim Jacket' => ['جاكيت جينز قصير', 'جاكيت جينز قصير بقصّة كلاسيكية، مناسب للطبقات.'],
        'Quilted Liner Jacket' => ['جاكيت مبطن', 'جاكيت مبطن خفيف يمنحك الدفء دون ثقل.'],
        'Boxy Cropped Jacket' => ['جاكيت قصير واسع', 'جاكيت بقصّة قصيرة وواسعة ومظهر عصري.'],
        'Linen Blazer' => ['بليزر كتان', 'بليزر كتان خفيف بقصّة أنيقة، مناسب للصيف والمناسبات.'],
        'Charcoal Two-Piece Suit' => ['بدلة رسمية بلون فحمي', 'بدلة رسمية من قطعتين بقصّة مدروسة ولمسة راقية.'],
        'Suede Loafers' => ['حذاء لوفر جلد شمواه', 'حذاء لوفر من الجلد الشمواه بملمس ناعم وخطوط نظيفة.'],
        'Structured Tote' => ['حقيبة يد متينة', 'حقيبة يد متينة التصميم بقاعدة واسعة وتفاصيل أنيقة.'],
        'Canvas Weekender' => ['حقيبة سفر قماشية', 'حقيبة سفر قماشية واسعة، مثالية لعطلات نهاية الأسبوع.'],
        'Leather Crossbody' => ['حقيبة كتف جلدية', 'حقيبة كتف جلدية صغيرة وعملية بتصميم بسيط.'],
        'Leather Belt' => ['حزام جلدي', 'حزام جلدي كلاسيكي بإبزيم أنيق، يكمل الإطلالة.'],
        'Wool Scarf' => ['وشاح صوف', 'وشاح صوف دافئ وناعم بتفاصيل أنيقة.'],
        'Silk Neck Scarf' => ['وشاح رقبة حريري', 'وشاح رقبة من الحرير بملمس فاخر ولمسة لونية أنيقة.'],
        'Silk Knit Polo' => ['بولو حريري محبوك', 'بولو محبوك بملمس حريري ناعم وقصّة أنيقة.'],
        'Cotton Jersey Henley' => ['قميص هنلي قطن جيرسيه', 'قميص هنلي من قطن جيرسيه ناعم بأزرار عند الرقبة.'],
        'Cotton Poplin Overshirt' => ['قميص بوبلين خارجي', 'قميص خارجي من البوبلين بقصّة عملية ومظهر أنيق.'],
        'Corduroy Straight Trousers' => ['بنطال كوردروي مستقيم', 'بنطال كوردروي بقصّة مستقيمة وملمس دافئ.'],
        'Pleated Cotton Shorts' => ['شورت قطني بكسرات', 'شورت قطني بكسرات أنيقة، مريح للأجواء الحارة.'],
        'Ribbed Cotton Crewneck' => ['كنزة قطن مضلعة', 'كنزة قطن بنسجة مضلعة وملمس ناعم، قطعة أساسية.'],
        'Merino Half-Zip' => ['كنزة ميرينو نصف سحاب', 'كنزة ميرينو برقبة نصف سحاب، عملية وأنيقة.'],
    ];

    /** @return array<string, mixed> */
    protected function productTranslations(string $name): array
    {
        $arabic = $this->arabicProducts[$name] ?? [$name, null];

        return ['ar' => [
            'name' => $arabic[0],
            'short_description' => $arabic[1],
            'description' => '<p>مصنوع من قماش طبيعي متين بملمس جاف وأنيق. القصّة واسعة لكن مدروسة، بأكتاف منسدلة وتشطيب نظيف من الداخل والخارج.</p><p>يُصنع بكميات صغيرة في ورشة عائلية. العارض بطول 184 سم ويرتدي مقاس M.</p>',
            'material_care' => 'تنظيف جاف أو غسل يدوي بماء بارد. تُجفف مسطحة بعيداً عن أشعة الشمس المباشرة. كيّ دافئ عند الحاجة.',
            'shipping_returns' => 'يُرسل خلال يوم عمل واحد. إرجاع مجاني خلال 14 يوماً، غير مستخدم وبالعلامات الأصلية.',
            'meta_title' => $arabic[0].' — Brada',
            'meta_description' => 'تسوّق '.$arabic[0].' من برادا. توصيل مجاني للطلبات فوق 50 ديناراً.',
            'badge' => 'آخر القطع',
        ]];
    }

    /** Root category photo used by the home page category tiles. */
    protected array $categoryImages = [
        'T-Shirts & Polos' => 'demo/tee.webp',
        'Shirts' => 'demo/shirt.webp',
        'Sweaters & Hoodies' => 'demo/knit.webp',
        'Pants & Jeans' => 'demo/trousers.webp',
        'Suits & Jackets' => 'demo/blazer.webp',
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
                'translations' => $this->productTranslations($name),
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

            $translations = $this->productTranslations($name);

            $product = Product::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'translations' => $translations,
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

            if (! $product->translation('ar', 'name')) {
                $product->update(['translations' => $translations]);
            }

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
