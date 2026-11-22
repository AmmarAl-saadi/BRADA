<?php

namespace App\Http\Controllers\Admin;

use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\Request;

class MediaController
{
    public function __construct(protected MediaService $media) {}

    public function index(Request $request)
    {
        $query = Media::latest();

        if ($term = $request->input('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('alt', 'like', "%{$term}%"));
        }

        return view('admin.media.index', [
            'media' => $query->paginate(24)->withQueryString(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'files' => ['required', 'array'],
            'files.*' => ['image', 'max:8192'],
            'alt' => ['nullable', 'string', 'max:180'],
        ]);

        foreach ($request->file('files', []) as $file) {
            $this->media->upload($file, $request->input('alt'));
        }

        return back()->with('success', __('admin.media_uploaded'));
    }

    public function update(Request $request, Media $medium)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'alt' => ['nullable', 'string', 'max:180'],
        ]);

        $medium->update($data);

        return back()->with('success', __('admin.media_updated'));
    }

    public function destroy(Media $medium)
    {
        $inUse = \App\Models\ProductImage::where('path', $medium->path)->exists()
            || \App\Models\Category::where('image', $medium->path)->orWhere('banner', $medium->path)->exists()
            || \App\Models\Banner::where('image_desktop', $medium->path)->orWhere('image_mobile', $medium->path)->exists();

        if ($inUse) {
            return back()->with('warning', __('admin.media_in_use'));
        }

        $this->media->delete($medium);

        return back()->with('success', __('admin.media_deleted'));
    }
}
