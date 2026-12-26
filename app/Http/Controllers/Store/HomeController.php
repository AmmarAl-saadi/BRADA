<?php

namespace App\Http\Controllers\Store;

use App\Enums\SectionType;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class HomeController
{
    public function __invoke(Request $request)
    {
        $sections = HomepageSection::visible()->get();
        $data = [];

        foreach ($sections as $section) {
            $data[$section->id] = $this->dataFor($section);
        }

        $meta = [
            'title' => setting_localized('seo.meta_title', setting('site.name')),
            'description' => setting_localized('seo.meta_description'),
            'image' => setting('seo.meta_image'),
        ];

        return view('store.home', compact('sections', 'data', 'meta'));
    }

    protected function dataFor(HomepageSection $section): array
    {
        $limit = (int) $section->getValue('limit', 8);

        return match ($section->typeEnum()) {
            SectionType::Hero => [
                'banners' => Banner::visible()->where('placement', 'home_hero')->get(),
                'categories' => Category::active()->roots()->orderBy('position')->limit(8)->get(),
                'products' => $this->buildRackProducts(),
            ],
            SectionType::Lookbook => [
                'looks' => $this->buildLooks(),
            ],
            SectionType::FootwearWheel => [
                'shoes' => $this->buildFootwearWheel(),
            ],
            SectionType::CategoryTiles => [
                'categories' => Category::active()
                    ->roots()
                    ->when($section->getValue('category_ids'), fn ($q, $ids) => $q->whereIn('id', (array) $ids))
                    ->orderBy('position')
                    ->limit($limit ?: 4)
                    ->get(),
            ],
            SectionType::NewArrivals => [
                'products' => Product::published()->with('images')->latest('published_at')->latest('id')->limit($limit)->get(),
            ],
            SectionType::Rack => [
                'products' => Product::published()
                    ->with(['images', 'category', 'variants.color'])
                    ->latest('published_at')
                    ->latest('id')
                    ->limit($limit ?: 8)
                    ->get(),
            ],
            SectionType::BestSellers => [
                'products' => Product::published()
                    ->with('images')
                    ->withCount('reviews')
                    ->orderByDesc('views')
                    ->orderByDesc('reviews_count')
                    ->limit($limit)
                    ->get(),
            ],
            SectionType::Promo => [
                'banner' => Banner::visible()->where('placement', 'home_promo')->first(),
            ],
            SectionType::FeaturedCollection => [
                'collection' => ($id = $section->getValue('collection_id'))
                    ? Collection::find($id)
                    : null,
                'products' => ($id = $section->getValue('collection_id'))
                    ? Collection::find($id)?->resolveProducts()->limit($limit)->get() ?? collect()
                    : collect(),
            ],
            SectionType::Testimonials => [
                'reviews' => Review::approved()
                    ->with('product')
                    ->latest()
                    ->limit(6)
                    ->get(),
            ],
            SectionType::Gallery => [
                'images' => collect([
                    ['path' => 'demo/looks/look-01.webp', 'url' => route('store.product', 'merino-cardigan')],
                    ['path' => 'demo/looks/look-02.webp', 'url' => route('store.product', 'linen-blazer')],
                    ['path' => 'demo/shoes.jpg', 'url' => route('store.product', 'suede-loafers')],
                    ['path' => 'demo/looks/look-03.webp', 'url' => route('store.product', 'cashmere-crewneck')],
                    ['path' => 'demo/bag.jpg', 'url' => route('store.product', 'structured-tote')],
                    ['path' => 'demo/looks/look-05.webp', 'url' => route('store.product', 'boxy-cropped-jacket')],
                ])->take($limit ?: 6),
            ],
            SectionType::Story => [
                'categories' => Category::active()->roots()->limit(3)->get(),
            ],
            default => [],
        };
    }

    /**
     * Curate 7 cohesive upperwear & outerwear silhouettes for the physical boutique rail
     * (uniform hanging length and rich colour rhythm across the chrome bar).
     */
    protected function buildRackProducts()
    {
        $slugs = [
            'wool-wrap-coat',
            'cashmere-crewneck',
            'charcoal-two-piece-suit',
            'poplin-oversized-shirt',
            'silk-knit-polo',
            'linen-blazer',
            'merino-cardigan',
        ];

        $bySlug = Product::published()
            ->whereIn('slug', $slugs)
            ->with(['images', 'category', 'variants.color'])
            ->get()
            ->keyBy('slug');

        $ordered = collect($slugs)->map(fn (string $slug) => $bySlug->get($slug))->filter()->values();

        return $ordered->isNotEmpty()
            ? $ordered
            : Product::published()->with(['images', 'category', 'variants.color'])->limit(7)->get();
    }

    /**
     * Build the curated 5 head-to-toe editorial looks mapped to real Brada products.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildLooks(): array
    {
        $definitions = [
            [
                'id' => 'look-01',
                'num' => '01',
                'name_en' => 'Gallery Opening',
                'name_ar' => 'افتتاح المعرض',
                'image' => 'demo/looks/look-01.webp',
                'pieces' => [
                    ['slug' => 'merino-cardigan', 'pin' => ['x' => 50, 'y' => 30], 'is_new' => true],
                    ['slug' => 'corduroy-straight-trousers', 'pin' => ['x' => 48, 'y' => 63], 'is_new' => false],
                    ['slug' => 'suede-loafers', 'pin' => ['x' => 44, 'y' => 92], 'is_new' => false],
                ],
            ],
            [
                'id' => 'look-02',
                'num' => '02',
                'name_en' => 'Amman Tailoring',
                'name_ar' => 'خياطة عمّان',
                'image' => 'demo/looks/look-02.webp',
                'pieces' => [
                    ['slug' => 'linen-blazer', 'pin' => ['x' => 41, 'y' => 32], 'is_new' => false],
                    ['slug' => 'pleated-wide-trousers', 'pin' => ['x' => 52, 'y' => 64], 'is_new' => false],
                    ['slug' => 'suede-loafers', 'pin' => ['x' => 44, 'y' => 92], 'is_new' => false],
                ],
            ],
            [
                'id' => 'look-03',
                'num' => '03',
                'name_en' => 'Studio Day',
                'name_ar' => 'يوم في الاستوديو',
                'image' => 'demo/looks/look-03.webp',
                'pieces' => [
                    ['slug' => 'cashmere-crewneck', 'pin' => ['x' => 50, 'y' => 33], 'is_new' => true],
                    ['slug' => 'wide-leg-jeans', 'pin' => ['x' => 49, 'y' => 65], 'is_new' => false],
                    ['slug' => 'ivory-heritage-low', 'pin' => ['x' => 43, 'y' => 92], 'is_new' => true],
                ],
            ],
            [
                'id' => 'look-04',
                'num' => '04',
                'name_en' => 'Quiet Utility',
                'name_ar' => 'أناقة هادئة',
                'image' => 'demo/looks/look-04.webp',
                'pieces' => [
                    ['slug' => 'poplin-oversized-shirt', 'pin' => ['x' => 51, 'y' => 33], 'is_new' => false],
                    ['slug' => 'tapered-chinos', 'pin' => ['x' => 49, 'y' => 65], 'is_new' => false],
                    ['slug' => 'suede-loafers', 'pin' => ['x' => 44, 'y' => 92], 'is_new' => false],
                ],
            ],
            [
                'id' => 'look-05',
                'num' => '05',
                'name_en' => 'Weekend Layer',
                'name_ar' => 'إطلالة نهاية الأسبوع',
                'image' => 'demo/looks/look-05.webp',
                'pieces' => [
                    ['slug' => 'boxy-cropped-jacket', 'pin' => ['x' => 41, 'y' => 31], 'is_new' => true],
                    ['slug' => 'tailored-wool-trousers', 'pin' => ['x' => 51, 'y' => 64], 'is_new' => false],
                    ['slug' => 'onyx-sculpt-runner', 'pin' => ['x' => 43, 'y' => 92], 'is_new' => true],
                ],
            ],
        ];

        $slugs = collect($definitions)->flatMap(fn ($d) => collect($d['pieces'])->pluck('slug'))->unique()->all();
        $productsBySlug = Product::published()
            ->whereIn('slug', $slugs)
            ->with(['images', 'category', 'brand', 'variants' => fn ($q) => $q->where('is_active', true)->with('color')->orderByDesc('stock')])
            ->get()
            ->keyBy('slug');

        $isArabic = app()->getLocale() === 'ar';
        $looks = [];

        foreach ($definitions as $def) {
            $pieces = [];
            $sum = 0.0;

            foreach ($def['pieces'] as $idx => $pieceDef) {
                $product = $productsBySlug->get($pieceDef['slug']);
                if (! $product) {
                    continue;
                }

                // Prefer the variant matching the product's primary image color so sidebar & cart stay 100% consistent
                $primaryColorId = $product->images->firstWhere('path', $product->main_image)?->color_id;
                $variant = ($primaryColorId
                    ? $product->variants->first(fn ($v) => (int) $v->color_id === (int) $primaryColorId && $v->stock > 0)
                    : null) ?? $product->variants->first();
                $priceNum = (float) ($variant?->effective_price ?? $product->base_price);
                $sum += $priceNum;
                $pieceImg = $variant?->image ?: $product->main_image;

                $pieces[] = [
                    'index' => $idx + 1,
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'title' => $product->t('name'),
                    'eyebrow' => strtoupper($product->category?->t('name') ?: 'BRADA'),
                    'price' => money($priceNum),
                    'price_num' => $priceNum,
                    'image' => $pieceImg ? media_url($pieceImg) : '',
                    'url' => $product->url,
                    'is_new' => (bool) ($pieceDef['is_new'] || $product->is_new),
                    'pin' => $pieceDef['pin'],
                ];
            }

            if ($pieces === []) {
                continue;
            }

            $bundlePrice = round($sum * 0.9, 3);

            $looks[] = [
                'id' => $def['id'],
                'num' => $def['num'],
                'name' => $isArabic ? $def['name_ar'] : $def['name_en'],
                'image' => media_url($def['image']),
                'pieces' => $pieces,
                'original_total' => money($sum),
                'bundle_total' => money($bundlePrice),
            ];
        }

        return $looks;
    }

    /**
     * Build the 7 footwear silhouettes for the 3D Orbital Wheel showcase.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildFootwearWheel(): array
    {
        $slugs = [
            'suede-loafers',
            'court-leather-low',
            'onyx-sculpt-runner',
            'desert-suede-chukka',
            'cobalt-high-top',
            'stone-knit-trainer',
            'ivory-heritage-low',
        ];

        $products = Product::published()
            ->whereIn('slug', $slugs)
            ->with(['images', 'variants.size', 'category'])
            ->get()
            ->keyBy('slug');

        $shoes = [];
        foreach ($slugs as $slug) {
            $product = $products->get($slug);
            if (! $product) {
                continue;
            }

            $sizes = $product->variants
                ->where('is_active', true)
                ->filter(fn ($v) => $v->size && preg_match('/^\d{2}$/', (string) $v->size->name))
                ->sortBy(fn ($v) => (int) $v->size->name)
                ->values()
                ->map(fn ($v) => [
                    'id' => $v->size->id,
                    'variant_id' => $v->id,
                    'label' => (string) $v->size->name,
                    'in_stock' => $v->stock > 0,
                ])
                ->all();

            $shoes[] = [
                'id' => $product->id,
                'slug' => $product->slug,
                'title' => $product->t('name'),
                'subtitle' => $product->t('short_description'),
                'price' => money($product->base_price),
                'image' => $product->main_image ? media_url($product->main_image) : '',
                'url' => $product->url,
                'sizes' => $sizes,
            ];
        }

        return $shoes;
    }
}
