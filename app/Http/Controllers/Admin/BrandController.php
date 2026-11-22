<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController
{
    public function index()
    {
        return view('admin.brands.index', [
            'brands' => Brand::withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, MediaService $media)
    {
        $data = $this->validated($request);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

        if ($request->hasFile('logo')) {
            $data['logo'] = $media->upload($request->file('logo'), $data['name'])->path;
        }

        Brand::create($data);

        return back()->with('success', __('admin.brand_created'));
    }

    public function update(Request $request, Brand $brand, MediaService $media)
    {
        $data = $this->validated($request, $brand);

        if ($request->hasFile('logo')) {
            $data['logo'] = $media->upload($request->file('logo'), $brand->name)->path;
        }

        $brand->update($data);

        return back()->with('success', __('admin.brand_updated'));
    }

    public function destroy(Brand $brand)
    {
        $brand->delete();

        return back()->with('success', __('admin.brand_deleted'));
    }

    protected function validated(Request $request, ?Brand $brand = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9-]+$/', Rule::unique('brands', 'slug')->ignore($brand?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:4096'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
