<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Enums\SectionType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\SizeGroup;
use Illuminate\Database\Seeder;

class ShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedFootwearCatalog();
        $this->seedHomepageSections();
    }

    protected function seedFootwearCatalog(): void
    {
        $shoesCategory = Category::where('slug', 'shoes')->first()
            ?? Category::first();
        $loafersCategory = Category::where('slug', 'loafers')->first()
            ?? $shoesCategory;
        $brand = Brand::first();

        // Ensure EU shoe sizes 40–46 exist
        $shoeSizeGroup = SizeGroup::where('name', 'like', '%Shoe%')->first()
            ?? SizeGroup::first();

        $euSizes = [];
        foreach (['40', '41', '42', '43', '44', '45', '46'] as $idx => $label) {
            $euSizes[$label] = Size::firstOrCreate(
                ['name' => $label],
                [
                    'size_group_id' => $shoeSizeGroup?->id,
                    'position' => 20 + $idx,
                ],
            );
        }

        $espresso = Color::firstOrCreate(
            ['name' => 'Espresso'],
            ['hex' => '#3e2723', 'position' => 9, 'is_active' => true],
        );

        $colorByName = Color::all()->keyBy(fn (Color $c) => strtolower($c->name));
        $defaultColor = $colorByName->get('black') ?? Color::first();

        $footwear = [
            [
                'slug' => 'suede-loafers',
                'name' => 'Amman Suede Loafer',
                'name_ar' => 'لوفر سويد عمّان',
                'short' => 'Hand-finished Italian espresso suede penny loafer with stacked leather heel.',
                'short_ar' => 'لوفر من السويد الإيطالي بلون الإسبريسو مع نعل جلدي متقن.',
                'price' => '136.000',
                'image' => 'demo/footwear/shoe-01.webp',
                'color' => 'espresso',
                'category' => $loafersCategory,
                'is_new' => false,
            ],
            [
                'slug' => 'court-leather-low',
                'name' => 'Court Leather Low',
                'name_ar' => 'حذاء كورت جلد منخفض',
                'short' => 'Minimalist ivory and matte black Italian calfskin low-top with suede heel tab.',
                'short_ar' => 'حذاء منخفض من جلد العجل الإيطالي باللونين العاجي والأسود مع لمسة سويد خلفية.',
                'price' => '118.000',
                'image' => 'demo/footwear/shoe-02.webp',
                'color' => 'ivory',
                'category' => $shoesCategory,
                'is_new' => true,
            ],
            [
                'slug' => 'onyx-sculpt-runner',
                'name' => 'Onyx Sculpt Runner',
                'name_ar' => 'حذاء أونيكس الرياضي',
                'short' => 'Pebbled matte black leather and charcoal suede runner on a sculpted ivory sole.',
                'short_ar' => 'حذاء رياضي فاخر من الجلد الأسود المحبّب والسويد الفحمي بنعل عاجي منحوت.',
                'price' => '128.000',
                'image' => 'demo/footwear/shoe-03.webp',
                'color' => 'black',
                'category' => $shoesCategory,
                'is_new' => true,
            ],
            [
                'slug' => 'desert-suede-chukka',
                'name' => 'Desert Suede Chukka',
                'name_ar' => 'بوت تشوكا سويد رملي',
                'short' => 'Unlined sand-camel suede desert chukka boot set on a natural dark crepe sole.',
                'short_ar' => 'بوت تشوكا من السويد الرملي الدافئ مع أربطة مشمّعة ونعل كريب طبيعي.',
                'price' => '145.000',
                'image' => 'demo/footwear/shoe-04.webp',
                'color' => 'camel',
                'category' => $shoesCategory,
                'is_new' => false,
            ],
            [
                'slug' => 'cobalt-high-top',
                'name' => 'Cobalt High-Top',
                'name_ar' => 'حذاء كوبالت جلد مرتفع',
                'short' => 'Architectural midnight-navy and black calfskin high-top with stitched white cupsole.',
                'short_ar' => 'حذاء مرتفع بتصميم معماري من جلد الكحلي الداكن والأسود مع نعل أبيض مخيط.',
                'price' => '152.000',
                'image' => 'demo/footwear/shoe-05.webp',
                'color' => 'navy',
                'category' => $shoesCategory,
                'is_new' => true,
            ],
            [
                'slug' => 'stone-knit-trainer',
                'name' => 'Stone Suede Runner',
                'name_ar' => 'حذاء ستون سويد رياضي',
                'short' => 'Olive-taupe suede trainer with espresso leather midfoot strap and sculpted sole.',
                'short_ar' => 'حذاء رياضي من السويد الزيتوني مع حزام جلد إسبريسو ونعل مريح منحوت.',
                'price' => '132.000',
                'image' => 'demo/footwear/shoe-06.webp',
                'color' => 'olive',
                'category' => $shoesCategory,
                'is_new' => false,
            ],
            [
                'slug' => 'ivory-heritage-low',
                'name' => 'Ivory Heritage Low',
                'name_ar' => 'حذاء عاجي كلاسيكي',
                'short' => 'Warm ivory calfskin retro low-top trimmed with stone suede and terracotta welt line.',
                'short_ar' => 'حذاء كلاسيكي من الجلد العاجي الدافئ مع تفاصيل سويد رمادي وخط تيراكوتا.',
                'price' => '115.000',
                'image' => 'demo/footwear/shoe-07.webp',
                'color' => 'ivory',
                'category' => $shoesCategory,
                'is_new' => false,
            ],
        ];

        foreach ($footwear as $idx => $spec) {
            $color = $colorByName->get($spec['color']) ?? $defaultColor;

            $product = Product::withTrashed()->updateOrCreate(
                ['slug' => $spec['slug']],
                [
                    'name' => $spec['name'],
                    'translations' => [
                        'ar' => [
                            'name' => $spec['name_ar'],
                            'short_description' => $spec['short_ar'],
                            'description' => '<p>'.$spec['short_ar'].'</p>',
                        ],
                    ],
                    'short_description' => $spec['short'],
                    'description' => '<p>'.$spec['short'].'</p>',
                    'category_id' => $spec['category']?->id,
                    'brand_id' => $brand?->id,
                    'base_price' => $spec['price'],
                    'status' => ProductStatus::Published->value,
                    'is_featured' => true,
                    'is_new' => $spec['is_new'],
                    'published_at' => now()->subDays(10 + $idx),
                    'deleted_at' => null,
                ],
            );

            // Replace/set primary footwear cutout image (position 0)
            $existingPrimary = $product->images()->orderBy('position')->first();
            if ($existingPrimary) {
                $existingPrimary->update([
                    'path' => $spec['image'],
                    'color_id' => $color?->id,
                    'kind' => 'front',
                    'position' => 0,
                ]);
            } else {
                ProductImage::create([
                    'product_id' => $product->id,
                    'color_id' => $color?->id,
                    'path' => $spec['image'],
                    'kind' => 'front',
                    'position' => 0,
                ]);
            }

            // Ensure EU 40–46 variants exist and are active
            foreach ($euSizes as $label => $size) {
                $sku = strtoupper('BRD-'.substr(str_replace('-', '', $spec['slug']), 0, 8).'-'.$label);
                ProductVariant::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'size_id' => $size->id,
                        'color_id' => $color?->id,
                    ],
                    [
                        'sku' => $sku,
                        'price' => $spec['price'],
                        'stock' => 14,
                        'low_stock_threshold' => 3,
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    protected function seedHomepageSections(): void
    {
        // Make sure Lookbook (Design 2) and FootwearWheel (Design 3) sit right after Hero (Design 1: 3D Clothing Rack)
        $orderedTypes = [
            SectionType::Hero->value,
            SectionType::Lookbook->value,
            SectionType::FootwearWheel->value,
        ];

        $lookbook = HomepageSection::updateOrCreate(
            ['type' => SectionType::Lookbook->value],
            [
                'title' => 'Try the Look.',
                'subtitle' => 'Five looks, styled head to toe. Click a look to inspect every piece.',
                'translations' => [
                    'ar' => [
                        'title' => 'جرّب الإطلالة.',
                        'subtitle' => 'خمس إطلالات متكاملة من الرأس إلى القدم. اضغط على أي إطلالة لاستكشاف كل قطعة.',
                    ],
                ],
                'config' => ['limit' => 5],
                'is_active' => true,
                'position' => 1,
            ],
        );

        $wheel = HomepageSection::updateOrCreate(
            ['type' => SectionType::FootwearWheel->value],
            [
                'title' => 'Footwear',
                'subtitle' => 'Drag the wheel to explore seven signature silhouettes.',
                'translations' => [
                    'ar' => [
                        'title' => 'الأحذية',
                        'subtitle' => 'اسحب العجلة لاستكشاف سبعة تصاميم مميزة.',
                    ],
                ],
                'config' => ['limit' => 7],
                'is_active' => true,
                'position' => 2,
            ],
        );

        // Normalize all section positions cleanly: Hero=0, Lookbook=1, FootwearWheel=2, rest sequential
        $hero = HomepageSection::where('type', SectionType::Hero->value)->first();
        if ($hero) {
            $hero->update(['position' => 0]);
        }

        $rest = HomepageSection::whereNotIn('type', $orderedTypes)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        foreach ($rest as $idx => $section) {
            $section->update(['position' => 3 + $idx]);
        }
    }
}
