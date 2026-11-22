<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\MediaService;
use Illuminate\Http\Request;

class CategoryController
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => Category::with(['children' => fn ($q) => $q->withCount('products')])
                ->withCount('products')
                ->roots()
                ->orderBy('position')
                ->get(),
            'parents' => Category::roots()->orderBy('name')->get(),
        ]);
    }

    public function store(CategoryRequest $request, MediaService $media)
    {
        $data = $request->validated();
        $data['position'] = $data['position'] ?? (int) Category::max('position') + 1;

        foreach (['image', 'banner'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $media->upload($request->file($field), $data['name'])->path;
            }
        }

        Category::create($data);

        return back()->with('success', __('admin.category_created'));
    }

    public function update(CategoryRequest $request, Category $category, MediaService $media)
    {
        $data = $request->validated();

        foreach (['image', 'banner'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $media->upload($request->file($field), $data['name'])->path;
            }
        }

        $category->update($data);

        return back()->with('success', __('admin.category_updated'));
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return back()->with('success', __('admin.category_trashed'));
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:categories,id'],
        ]);

        foreach ($data['order'] as $position => $id) {
            Category::whereKey($id)->update(['position' => $position]);
        }

        return response()->json(['ok' => true]);
    }
}
