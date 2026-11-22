<?php

namespace App\Http\Controllers\Admin;

use App\Models\Color;
use App\Models\Size;
use App\Models\SizeGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AttributeController
{
    public function index()
    {
        return view('admin.attributes.index', [
            'colors' => Color::withCount('variants')->orderBy('position')->get(),
            'groups' => SizeGroup::with('sizes')->withCount('sizes')->orderBy('position')->get(),
            'sizes' => Size::with('group')->orderBy('position')->get(),
        ]);
    }

    public function storeColor(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'hex' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $data['position'] = (int) Color::max('position') + 1;
        $data['is_active'] = true;
        Color::create($data);

        return back()->with('success', __('admin.colour_created'));
    }

    public function updateColor(Request $request, Color $color)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'hex' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $color->update($data);

        return back()->with('success', __('admin.colour_updated'));
    }

    public function destroyColor(Color $color)
    {
        $color->delete();

        return back()->with('success', __('admin.colour_deleted'));
    }

    public function storeGroup(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);

        SizeGroup::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'position' => (int) SizeGroup::max('position') + 1,
        ]);

        return back()->with('success', __('admin.size_group_created'));
    }

    public function destroyGroup(SizeGroup $group)
    {
        $group->delete();

        return back()->with('success', __('admin.size_group_deleted'));
    }

    public function storeSize(Request $request)
    {
        $data = $request->validate([
            'size_group_id' => ['required', 'integer', 'exists:size_groups,id'],
            'name' => ['required', 'string', 'max:20'],
        ]);

        Size::create($data + ['position' => (int) Size::max('position') + 1]);

        return back()->with('success', __('admin.size_created'));
    }

    public function updateSize(Request $request, Size $size)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20'],
            'size_group_id' => ['required', 'integer', 'exists:size_groups,id'],
        ]);

        $size->update($data);

        return back()->with('success', __('admin.size_updated'));
    }

    public function destroySize(Size $size)
    {
        $size->delete();

        return back()->with('success', __('admin.size_deleted'));
    }
}
