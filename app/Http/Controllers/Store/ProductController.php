<?php

namespace App\Http\Controllers\Store;

use App\Models\Color;
use App\Models\Product;
use App\Models\RestockAlert;
use App\Models\Review;
use App\Models\Size;
use Illuminate\Http\Request;

class ProductController
{
    public function show(Request $request, Product $product)
    {
        abort_unless($product->status === 'published' || (auth()->check() && auth()->user()->isStaff()), 404);

        $product->load([
            'images',
            'variants.color',
            'variants.size',
            'category',
            'brand',
            'approvedReviews.user',
            'sizeGuide',
        ]);

        $product->increment('views');

        $recent = collect($request->session()->get('recently_viewed', []))
            ->reject(fn ($id) => (int) $id === $product->id)
            ->take(8)
            ->values()
            ->all();

        $request->session()->put('recently_viewed', array_slice(array_unique(array_merge([$product->id], $recent)), 0, 8));

        $related = Product::published()
            ->with('images')
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->limit(4)
            ->get();

        $activeVariants = $product->variants->where('is_active', true);

        $colors = Color::whereIn('id', $activeVariants->pluck('color_id')->filter())->orderBy('position')->get();
        $sizes = Size::whereIn('id', $activeVariants->pluck('size_id')->filter())->orderBy('position')->orderBy('id')->get();

        $recentlyViewed = Product::published()
            ->with('images')
            ->whereIn('id', $recent)
            ->get();

        $imagesByColor = $product->images
            ->filter(fn ($img) => filled($img->color_id) && (blank($img->kind) || $img->kind === 'front'))
            ->keyBy('color_id');

        $variantPayload = $activeVariants
            ->map(fn ($variant) => [
                'id' => $variant->id,
                'color_id' => $variant->color_id,
                'size_id' => $variant->size_id,
                'sku' => $variant->sku,
                'stock' => $variant->stock,
                'price' => (float) $variant->effective_price,
                'image' => $variant->image
                    ? media_url($variant->image)
                    : ($imagesByColor->has($variant->color_id) ? media_url($imagesByColor->get($variant->color_id)->path) : null),
            ])->values();

        // Optional ?color=<id> preselects a colourway (used by the rack quick view).
        // Otherwise default to the first colour with stock so sizes are immediately selectable.
        $requestedColor = (int) $request->query('color', 0);
        if ($colors->contains('id', $requestedColor)) {
            $initialColor = $requestedColor;
        } else {
            $inStockColorId = $activeVariants->first(fn ($v) => $v->stock > 0 && $v->color_id)?->color_id;
            $initialColor = $inStockColorId ?? $colors->first()?->id;
        }

        $colorNames = $colors->mapWithKeys(fn (Color $c) => [$c->id => $c->displayName()])->all();

        $meta = [
            'title' => $product->meta_title ?: $product->t('name').' — '.setting('site.name'),
            'description' => $product->meta_description ?: strip_tags((string) $product->t('short_description')),
            'image' => $product->main_image ? media_url($product->main_image) : null,
            'type' => 'product',
            'product' => $product,
        ];

        return view('store.product', compact(
            'product', 'related', 'colors', 'sizes', 'variantPayload',
            'recentlyViewed', 'meta', 'initialColor', 'colorNames'
        ));
    }

    public function review(Request $request, Product $product)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
            'author_name' => ['nullable', 'required_without:user', 'string', 'max:80'],
        ]);

        Review::create([
            'product_id' => $product->id,
            'user_id' => $request->user()?->id,
            'author_name' => $request->user()?->name ?? $data['author_name'],
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'],
            'status' => 'pending',
        ]);

        return back()->with('success', __('product.review_thanks'));
    }

    public function notifyMe(Request $request, Product $product)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:120'],
            'variant_id' => ['required', 'integer'],
        ]);

        $variant = $product->variants()->whereKey($data['variant_id'])->firstOrFail();

        RestockAlert::firstOrCreate([
            'product_variant_id' => $variant->id,
            'email' => $data['email'],
        ]);

        return back()->with('success', __('product.notify_thanks'));
    }
}
