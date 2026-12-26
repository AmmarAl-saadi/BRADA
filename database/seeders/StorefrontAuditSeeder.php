<?php

namespace Database\Seeders;

use App\Enums\SectionType;
use App\Models\Color;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Size;
use App\Services\SettingService;
use Illuminate\Database\Seeder;

class StorefrontAuditSeeder extends Seeder
{
    public function run(SettingService $settings): void
    {
        $this->fixSizeOrdering();
        $this->fixFootwearAndColors();
        $this->fixPricesAndBadges();
        $this->fixTestimonials();
        $this->fixSettingsAndSections($settings);
    }

    protected function fixSizeOrdering(): void
    {
        $positions = [
            'XS' => 0, 'S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4, 'XXL' => 5,
            '40' => 20, '41' => 21, '42' => 22, '43' => 23, '44' => 24, '45' => 25, '46' => 26,
        ];

        foreach ($positions as $name => $pos) {
            Size::where('name', $name)->update(['position' => $pos]);
        }
    }

    protected function fixFootwearAndColors(): void
    {
        $espresso = Color::firstOrCreate(
            ['name' => 'Espresso'],
            ['hex' => '#3e2723', 'position' => 9, 'is_active' => true],
        );

        $black = Color::where('name', 'Black')->first();
        $camel = Color::where('name', 'Camel')->first();
        $euSizes = Size::whereIn('name', ['40', '41', '42', '43', '44', '45', '46'])->orderBy('position')->get();

        // 1. Clean Amman Suede Loafer: ONLY Espresso EU 40–46 (remove legacy clothing sizes & mismatched colors)
        if ($loafer = Product::where('slug', 'suede-loafers')->first()) {
            $euIds = $euSizes->pluck('id')->all();
            $loafer->variants()
                ->where(function ($q) use ($euIds, $espresso) {
                    $q->whereNotIn('size_id', $euIds)
                        ->orWhere('color_id', '!=', $espresso->id);
                })
                ->delete();

            foreach ($euSizes as $size) {
                ProductVariant::updateOrCreate(
                    [
                        'product_id' => $loafer->id,
                        'size_id' => $size->id,
                        'color_id' => $espresso->id,
                    ],
                    [
                        'sku' => 'BRD-SUEDELOA-'.$size->name,
                        'price' => '136.000',
                        'stock' => 14,
                        'low_stock_threshold' => 3,
                        'is_active' => true,
                    ],
                );
            }

            $loafer->images()->delete();
            ProductImage::create([
                'product_id' => $loafer->id,
                'color_id' => $espresso->id,
                'path' => 'demo/footwear/shoe-01.webp',
                'kind' => 'front',
                'is_main' => true,
                'position' => 0,
            ]);
        }

        // 2. Make Charcoal Two-Piece Suit open in rich Charcoal/Black matching its name
        if ($suit = Product::where('slug', 'charcoal-two-piece-suit')->first()) {
            if ($black) {
                $existingMain = $suit->images()->where('path', 'demo/variants/blazer-1a1a1a.webp')->first();
                $suit->images()->update(['is_main' => false]);
                if ($existingMain) {
                    $existingMain->update(['color_id' => $black->id, 'kind' => 'front', 'is_main' => true, 'position' => 0]);
                } else {
                    $suit->images()->increment('position');
                    ProductImage::create([
                        'product_id' => $suit->id,
                        'color_id' => $black->id,
                        'path' => 'demo/variants/blazer-1a1a1a.webp',
                        'kind' => 'front',
                        'is_main' => true,
                        'position' => 0,
                    ]);
                }

                $suitSizes = Size::whereIn('name', ['S', 'M', 'L', 'XL'])->get();
                foreach ($suitSizes as $sz) {
                    ProductVariant::updateOrCreate(
                        ['product_id' => $suit->id, 'size_id' => $sz->id, 'color_id' => $black->id],
                        [
                            'sku' => 'BRD-CHSUIT-BLK-'.$sz->name,
                            'price' => '240.000',
                            'stock' => 12,
                            'low_stock_threshold' => 3,
                            'is_active' => true,
                        ],
                    );
                }
            }
        }

        // 3. Align Cashmere Crewneck primary image color_id with Camel so Look 03 & Cart thumbnail match label
        if ($cashmere = Product::where('slug', 'cashmere-crewneck')->first()) {
            if ($camel) {
                $firstImg = $cashmere->images()->orderBy('position')->first();
                if ($firstImg && ($firstImg->path === 'demo/knit.webp' || $firstImg->path === 'demo/variants/knit-c19a6b.webp')) {
                    $firstImg->update(['color_id' => $camel->id, 'is_main' => true]);
                }
            }
            if ($black && ! $cashmere->images()->where('color_id', $black->id)->exists()) {
                ProductImage::create([
                    'product_id' => $cashmere->id,
                    'color_id' => $black->id,
                    'path' => 'demo/variants/knit-1a1a1a.webp',
                    'kind' => 'front',
                    'position' => 1,
                ]);
            }
            if (($olive = Color::where('name', 'Olive')->first()) && ! $cashmere->images()->where('color_id', $olive->id)->exists()) {
                ProductImage::create([
                    'product_id' => $cashmere->id,
                    'color_id' => $olive->id,
                    'path' => 'demo/variants/knit-6b7355.webp',
                    'kind' => 'front',
                    'position' => 2,
                ]);
            }
        }
    }

    protected function fixPricesAndBadges(): void
    {
        $catalog = [
            'wool-wrap-coat' => ['195.000', '245.000', 'Limited', 'كمية محدودة'],
            'shearling-collar-coat' => ['220.000', null, null, null],
            'short-trench-coat' => ['175.000', null, null, null],
            'charcoal-two-piece-suit' => ['240.000', null, null, null],
            'linen-blazer' => ['148.000', '185.000', null, null],
            'boxy-cropped-jacket' => ['128.000', null, null, null],
            'cropped-denim-jacket' => ['118.000', null, null, null],
            'quilted-liner-jacket' => ['112.000', null, null, null],
            'cashmere-crewneck' => ['115.000', null, null, null],
            'mohair-throw-cardigan' => ['108.000', '135.000', null, null],
            'merino-cardigan' => ['96.000', null, null, null],
            'cable-knit-sweater' => ['88.000', null, null, null],
            'alpaca-blend-sweater' => ['92.000', null, null, null],
            'ribbed-cotton-crewneck' => ['74.000', null, null, null],
            'cotton-turtleneck' => ['68.000', null, null, null],
            'ribbed-knit-vest' => ['62.000', null, null, null],
            'merino-half-zip' => ['84.000', null, null, null],
            'heavyweight-hoodie' => ['64.000', null, null, null],
            'tailored-wool-trousers' => ['86.000', null, null, null],
            'pleated-wide-trousers' => ['78.000', null, null, null],
            'corduroy-straight-trousers' => ['76.000', null, null, null],
            'wide-leg-jeans' => ['79.000', null, null, null],
            'tapered-chinos' => ['58.000', '72.000', null, null],
            'drawstring-linen-trousers' => ['54.000', '68.000', null, null],
            'pleated-cotton-shorts' => ['48.000', null, null, null],
            'poplin-oversized-shirt' => ['64.000', null, null, null],
            'oxford-shirt' => ['68.000', null, null, null],
            'relaxed-poplin-shirt' => ['62.000', null, null, null],
            'cotton-poplin-overshirt' => ['76.000', null, null, null],
            'silk-knit-polo' => ['72.000', null, null, null],
            'merino-polo-shirt' => ['59.000', '74.000', null, null],
            'fine-gauge-polo' => ['56.000', null, null, null],
            'cotton-jersey-henley' => ['42.000', '54.000', null, null],
            'heavy-cotton-tee' => ['34.000', null, null, null],
            'canvas-weekender' => ['125.000', null, null, null],
            'structured-tote' => ['98.000', null, null, null],
            'leather-crossbody' => ['85.000', null, null, null],
            'leather-belt' => ['42.000', null, null, null],
            'wool-scarf' => ['46.000', null, null, null],
            'silk-neck-scarf' => ['34.000', '45.000', 'Last pieces', 'آخر القطع'],
        ];

        foreach ($catalog as $slug => [$price, $compare, $badgeEn, $badgeAr]) {
            $product = Product::where('slug', $slug)->first();
            if (! $product) {
                continue;
            }

            $translations = $product->translations ?? [];
            if ($badgeAr) {
                $translations['ar']['badge'] = $badgeAr;
            } elseif (isset($translations['ar']['badge'])) {
                unset($translations['ar']['badge']);
            }

            $product->update([
                'base_price' => $price,
                'compare_at_price' => $compare,
                'badge' => $badgeEn,
                'translations' => $translations,
            ]);

            $product->variants()->update(['price' => $price]);
        }
    }

    protected function fixTestimonials(): void
    {
        $names = [
            'Tariq Al-Masri',
            'Zaid Khoury',
            'Omar Mansour',
            'Kareem Haddad',
            'Faisal Nassar',
            'Yousef Darwish',
        ];

        $approved = Review::where('status', 'approved')->orderBy('id')->get();
        foreach ($approved as $index => $review) {
            $review->update(['author_name' => $names[$index % count($names)]]);
        }
    }

    protected function fixSettingsAndSections(SettingService $settings): void
    {
        $settings->setMany([
            'site.name' => 'BRADA',
            'site.phone' => '+962 6 461 8420',
            'site.whatsapp' => '+962 7 9542 1800',
            'site.announcement_text' => 'Complimentary delivery on orders over JOD 50',
            'site.announcement_text_ar' => 'توصيل مجاني للطلبات فوق 50 د.أ',
            'seo.meta_title' => 'BRADA Amman — Menswear, tailoring and knitwear',
            'seo.meta_title_ar' => 'برادا عمّان — أزياء رجالية وخياطة وتريكو',
            'seo.meta_description' => 'BRADA is a menswear house in Amman. Shop shirting, knitwear, outerwear, trousers and footwear, made to last.',
            'seo.meta_description_ar' => 'برادا دار أزياء رجالية في عمّان. تسوّق القمصان والتريكو والمعاطف والبناطيل والأحذية المصنوعة لتدوم.',
            'shipping.delivery_time' => '1–3 working days',
            'shipping.delivery_time_ar' => '1–3 أيام عمل',
            'payments.bank_details' => "Bank: Jordan Kuwait Bank — Jabal Amman Branch\nAccount name: BRADA Menswear Trading LLC\nIBAN: Shared in your order confirmation email & WhatsApp",
        ]);

        // Normalize consistent uppercase BRADA in page meta titles
        foreach (Page::all() as $page) {
            $changed = false;
            $metaTitle = $page->meta_title;
            if (is_string($metaTitle) && str_contains($metaTitle, '— Brada')) {
                $metaTitle = str_replace('— Brada', '— BRADA', $metaTitle);
                $changed = true;
            }
            $translations = $page->translations ?? [];
            if (isset($translations['ar']['meta_title']) && str_contains($translations['ar']['meta_title'], '— Brada')) {
                $translations['ar']['meta_title'] = str_replace('— Brada', '— BRADA', $translations['ar']['meta_title']);
                $changed = true;
            }
            if ($changed) {
                $page->update(['meta_title' => $metaTitle, 'translations' => $translations]);
            }
        }

        // Align @brada gallery heading with @brada.mens Instagram handle
        if ($gallery = HomepageSection::where('type', SectionType::Gallery->value)->first()) {
            $tr = $gallery->translations ?? [];
            $tr['ar']['title'] = '@brada.mens';
            $gallery->update(['title' => '@brada.mens', 'translations' => $tr]);
        }

        // Hide redundant back-to-back newsletter section directly above footer's newsletter signup
        HomepageSection::where('type', SectionType::Newsletter->value)->update(['is_active' => false]);
    }
}
