<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\BannerRequest;
use App\Models\Banner;
use App\Services\MediaService;

class BannerController
{
    public function index()
    {
        return view('admin.banners.index', [
            'banners' => Banner::orderBy('placement')->orderBy('position')->get(),
        ]);
    }

    public function store(BannerRequest $request, MediaService $media)
    {
        $data = $request->validated();

        foreach (['image_desktop', 'image_mobile'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $media->upload($request->file($field), $data['title'])->path;
            }
        }

        Banner::create($data);

        return back()->with('success', __('admin.banner_created'));
    }

    public function update(BannerRequest $request, Banner $banner, MediaService $media)
    {
        $data = $request->validated();

        foreach (['image_desktop', 'image_mobile'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $media->upload($request->file($field), $data['title'])->path;
            }
        }

        $banner->update($data);

        return back()->with('success', __('admin.banner_updated'));
    }

    public function destroy(Banner $banner)
    {
        $banner->delete();

        return back()->with('success', __('admin.banner_deleted'));
    }
}
