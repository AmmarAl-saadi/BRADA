<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Requests\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Size;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController
{
    public function __construct(protected ProductService $products) {}

    public function index(Request $request)
    {
        $query = Product::query()->with(['category', 'images'])->withCount('variants');

        if ($term = $request->input('q')) {
            $query->search($term);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($category = $request->integer('category')) {
            $query->where('category_id', $category);
        }

        if ($request->boolean('low_stock')) {
            $query->whereHas('variants', fn ($q) => $q->whereColumn('stock', '<=', 'low_stock_threshold'));
        }

        match ($request->input('sort')) {
            'price' => $query->orderBy('base_price'),
            'stock' => $query->withSum('variants', 'stock')->orderBy('variants_sum_stock'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return view('admin.products.index', [
            'products' => $query->paginate(config('store.admin_per_page'))->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'statuses' => ProductStatus::options(),
        ]);
    }

    public function create()
    {
        $product = new Product([
            'status' => ProductStatus::Draft->value,
            'base_price' => 0,
            'is_new' => true,
        ]);

        return view('admin.products.form', $this->formData($product));
    }

    public function store(ProductRequest $request)
    {
        $product = $this->products->create($request->validated());

        if ($colors = $request->input('color_ids', [])) {
            $this->products->generateVariants($product, $colors, $request->input('size_ids', []));
        }

        return redirect()->route('admin.products.edit', $product)
            ->with('success', __('admin.product_created'));
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product)
    {
        $this->products->update($product, $request->validated());

        return redirect()->route('admin.products.edit', $product)
            ->with('success', __('admin.product_updated'));
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', __('admin.product_trashed'));
    }

    public function duplicate(Product $product)
    {
        $copy = $this->products->duplicate($product);

        return redirect()->route('admin.products.edit', $copy)
            ->with('success', __('admin.product_duplicated'));
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:publish,unpublish,feature,unfeature,delete,category,discount'],
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:products,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:90'],
        ]);

        $products = Product::whereIn('id', $data['ids']);

        match ($data['action']) {
            'publish' => $products->update(['status' => 'published', 'published_at' => now()]),
            'unpublish' => $products->update(['status' => 'draft']),
            'feature' => $products->update(['is_featured' => true]),
            'unfeature' => $products->update(['is_featured' => false]),
            'delete' => $products->get()->each->delete(),
            'category' => $products->update(['category_id' => $data['category_id']]),
            'discount' => Product::whereIn('id', $data['ids'])->get()->each(function (Product $product) use ($data) {
                $product->update([
                    'compare_at_price' => $product->base_price,
                    'base_price' => round((float) $product->base_price * (1 - ((float) $data['discount'] / 100)), 3),
                ]);
            }),
        };

        return back()->with('success', __('admin.bulk_done'));
    }

    public function uploadImages(Request $request, Product $product)
    {
        $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['image', 'max:8192'],
        ]);

        $this->products->handleUploads($product, $request->file('images', []));

        return back()->with('success', __('admin.images_uploaded'));
    }

    public function updateImage(Request $request, Product $product, ProductImage $image)
    {
        abort_unless($image->product_id === $product->id, 404);

        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:180'],
            'color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'kind' => ['nullable', 'in:front,back,profile'],
            'is_main' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_main')) {
            $product->images()->update(['is_main' => false]);
            $data['is_main'] = true;
        }

        $image->update($data);

        return back()->with('success', __('admin.image_updated'));
    }

    public function destroyImage(Product $product, ProductImage $image)
    {
        abort_unless($image->product_id === $product->id, 404);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        if ($product->images()->where('is_main', true)->doesntExist()) {
            $product->images()->orderBy('position')->first()?->update(['is_main' => true]);
        }

        return back()->with('success', __('admin.image_removed'));
    }

    public function generateVariants(Request $request, Product $product)
    {
        $data = $request->validate([
            'color_ids' => ['nullable', 'array'],
            'color_ids.*' => ['integer', 'exists:colors,id'],
            'size_ids' => ['nullable', 'array'],
            'size_ids.*' => ['integer', 'exists:sizes,id'],
        ]);

        $created = $this->products->generateVariants(
            $product,
            $data['color_ids'] ?? [],
            $data['size_ids'] ?? [],
        );

        return back()->with('success', trans_choice('admin.variants_generated', $created, ['count' => $created]));
    }

    protected function formData(Product $product): array
    {
        return [
            'product' => $product->exists
                ? $product->load(['images', 'variants.color', 'variants.size', 'tags'])
                : $product,
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'colors' => Color::orderBy('position')->get(),
            'sizes' => Size::orderBy('position')->get(),
            'pages' => Page::orderBy('title')->get(),
            'statuses' => ProductStatus::options(),
            'selectedColors' => $product->exists ? $product->variants->pluck('color_id')->filter()->unique()->values()->all() : [],
            'selectedSizes' => $product->exists ? $product->variants->pluck('size_id')->filter()->unique()->values()->all() : [],
            'tagString' => $product->exists ? $product->tags->pluck('name')->implode(', ') : '',
            'arabic' => $product->exists ? ($product->translations['ar'] ?? []) : [],
            'previewSlug' => $product->exists ? $product->slug : Str::slug(old('name', '')),
        ];
    }
}
