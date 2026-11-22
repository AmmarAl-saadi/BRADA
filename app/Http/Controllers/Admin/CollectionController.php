<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CollectionController
{
    public function index()
    {
        return view('admin.collections.index', [
            'collections' => Collection::withCount('products')->orderBy('position')->get(),
            'categories' => Category::orderBy('name')->get(),
            'products' => Product::orderBy('name')->limit(300)->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, MediaService $media)
    {
        $data = $this->validated($request);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

        if ($request->hasFile('image')) {
            $data['image'] = $media->upload($request->file('image'), $data['name'])->path;
        }

        $collection = Collection::create($data);

        if ($collection->type === 'manual') {
            $collection->products()->sync($request->input('product_ids', []));
        }

        return back()->with('success', __('admin.collection_created'));
    }

    public function update(Request $request, Collection $collection, MediaService $media)
    {
        $data = $this->validated($request, $collection);

        if ($request->hasFile('image')) {
            $data['image'] = $media->upload($request->file('image'), $collection->name)->path;
        }

        $collection->update($data);

        if ($collection->type === 'manual') {
            $collection->products()->sync($request->input('product_ids', []));
        }

        return back()->with('success', __('admin.collection_updated'));
    }

    public function destroy(Collection $collection)
    {
        $collection->delete();

        return back()->with('success', __('admin.collection_deleted'));
    }

    protected function validated(Request $request, ?Collection $collection = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9-]+$/', Rule::unique('collections', 'slug')->ignore($collection?->id)],
            'type' => ['required', 'in:manual,rules'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:8192'],
            'rules' => ['nullable', 'array'],
            'product_ids' => ['nullable', 'array'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['rules'] = array_filter([
            'on_sale' => $request->boolean('rules.on_sale'),
            'featured' => $request->boolean('rules.featured'),
            'new' => $request->boolean('rules.new'),
            'category_id' => $request->input('rules.category_id'),
            'limit' => $request->input('rules.limit'),
        ]);

        return $data;
    }
}
