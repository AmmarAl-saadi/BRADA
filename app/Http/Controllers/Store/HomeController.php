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
            'title' => setting('seo.meta_title'),
            'description' => setting('seo.meta_description'),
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
                'products' => Product::published()
                    ->with(['images', 'category', 'variants.color'])
                    ->latest('published_at')
                    ->latest('id')
                    ->limit(8)
                    ->get(),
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
                'images' => Product::published()
                    ->with('images')
                    ->whereHas('images')
                    ->latest()
                    ->limit($limit ?: 6)
                    ->get()
                    ->flatMap(fn (Product $p) => $p->images->take(2)->map(fn ($img) => [
                        'path' => $img->path,
                        'url' => $p->url,
                    ]))
                    ->take(6),
            ],
            SectionType::Story => [
                'categories' => Category::active()->roots()->limit(3)->get(),
            ],
            default => [],
        };
    }
}
