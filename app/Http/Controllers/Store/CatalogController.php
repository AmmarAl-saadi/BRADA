<?php

namespace App\Http\Controllers\Store;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Collection;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CatalogController
{
    public function index(Request $request)
    {
        $products = $this->filteredQuery($request)->paginate(config('store.per_page'))->withQueryString();

        return view('store.catalog', [
            'products' => $products,
            'category' => null,
            'collection' => null,
            'filters' => $this->filterOptions(),
            'title' => __('shop.all_products'),
            'description' => setting('seo.meta_description'),
            'meta' => ['title' => __('shop.all_products').' — '.setting('site.name')],
        ]);
    }

    public function category(Request $request, Category $category)
    {
        abort_unless($category->is_active, 404);

        $ids = $category->descendantIds();
        $products = $this->filteredQuery($request)
            ->whereIn('category_id', $ids)
            ->paginate(config('store.per_page'))
            ->withQueryString();

        return view('store.catalog', [
            'products' => $products,
            'category' => $category->load('children'),
            'collection' => null,
            'filters' => $this->filterOptions($ids),
            'title' => $category->t('name'),
            'description' => $category->description,
            'meta' => [
                'title' => $category->meta_title ?: $category->t('name').' — '.setting('site.name'),
                'description' => $category->meta_description ?: $category->description,
                'image' => $category->banner ? media_url($category->banner) : null,
            ],
        ]);
    }

    public function collection(Request $request, Collection $collection)
    {
        abort_unless($collection->is_active, 404);

        $products = $collection->resolveProducts()->paginate(config('store.per_page'))->withQueryString();

        return view('store.catalog', [
            'products' => $products,
            'category' => null,
            'collection' => $collection,
            'filters' => $this->filterOptions(),
            'title' => $collection->t('name'),
            'description' => $collection->t('description'),
            'meta' => ['title' => $collection->t('name').' — '.setting('site.name')],
        ]);
    }

    protected function filteredQuery(Request $request): Builder
    {
        $query = Product::query()->published()->with(['images', 'category'])->withCount('approvedReviews');

        if ($sizes = array_filter((array) $request->input('size', []))) {
            $query->whereHas('variants', fn (Builder $q) => $q->whereIn('size_id', $sizes)->where('stock', '>', 0));
        }

        if ($colors = array_filter((array) $request->input('color', []))) {
            $query->whereHas('variants', fn (Builder $q) => $q->whereIn('color_id', $colors)->where('stock', '>', 0));
        }

        if ($brand = $request->integer('brand')) {
            $query->where('brand_id', $brand);
        }

        if ($request->filled('min_price')) {
            $query->where('base_price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('base_price', '<=', (float) $request->input('max_price'));
        }

        if ($request->boolean('in_stock')) {
            $query->whereHas('variants', fn (Builder $q) => $q->where('stock', '>', 0));
        }

        if ($request->boolean('on_sale')) {
            $query->onSale();
        }

        match ($request->input('sort')) {
            'price_asc' => $query->orderBy('base_price'),
            'price_desc' => $query->orderByDesc('base_price'),
            'popular' => $query->orderByDesc('views'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        return $query;
    }

    protected function filterOptions(?array $categoryIds = null): array
    {
        $productIds = $categoryIds
            ? Product::published()->whereIn('category_id', $categoryIds)->pluck('id')
            : null;

        $sizesQuery = Size::orderBy('position')->orderBy('id');
        $colorsQuery = Color::where('is_active', true)->orderBy('position');

        if ($productIds !== null) {
            $sizesQuery->whereHas('variants', fn (Builder $q) => $q->whereIn('product_id', $productIds)->where('is_active', true));
            $colorsQuery->whereHas('variants', fn (Builder $q) => $q->whereIn('product_id', $productIds)->where('is_active', true));
        }

        return [
            'sizes' => $sizesQuery->get(),
            'colors' => $colorsQuery->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'price_range' => [
                'min' => (float) Product::published()->min('base_price'),
                'max' => (float) Product::published()->max('base_price'),
            ],
        ];
    }
}
