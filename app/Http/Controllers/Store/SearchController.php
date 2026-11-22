<?php

namespace App\Http\Controllers\Store;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController
{
    public function index(Request $request)
    {
        $term = trim((string) $request->input('q'));

        $products = Product::published()
            ->with('images')
            ->when($term !== '', fn ($query) => $query->search($term))
            ->when($term === '', fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString();

        return view('store.search', [
            'term' => $term,
            'products' => $products,
            'popular' => Product::published()->with('images')->orderByDesc('views')->limit(4)->get(),
            'categories' => Category::active()->roots()->limit(6)->get(),
            'meta' => ['title' => ($term ?: __('search.title')).' — '.setting('site.name')],
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q'));

        if (mb_strlen($term) < 2) {
            return response()->json(['products' => [], 'categories' => []]);
        }

        $products = Product::published()
            ->with('images')
            ->search($term)
            ->limit(6)
            ->get()
            ->map(fn (Product $product) => [
                'name' => $product->t('name'),
                'url' => $product->url,
                'price' => money($product->base_price),
                'image' => media_url($product->main_image),
            ]);

        $categories = Category::active()
            ->where('name', 'like', '%'.$term.'%')
            ->limit(4)
            ->get()
            ->map(fn (Category $category) => [
                'name' => $category->t('name'),
                'url' => $category->url,
            ]);

        return response()->json(compact('products', 'categories'));
    }
}
