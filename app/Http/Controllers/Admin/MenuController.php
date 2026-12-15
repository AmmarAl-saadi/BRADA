<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController
{
    public function index()
    {
        $menus = Menu::with('allItems')->orderBy('id')->get();

        if ($menus->isEmpty()) {
            foreach (['header' => 'Header', 'footer_1' => 'Footer column 1', 'footer_2' => 'Footer column 2'] as $location => $name) {
                Menu::create(['name' => $name, 'location' => $location]);
            }

            $menus = Menu::with('allItems')->orderBy('id')->get();
        }

        return view('admin.menus.index', [
            'menus' => $menus,
            'categories' => Category::orderBy('name')->get(),
            'pages' => Page::orderBy('title')->get(),
            'collections' => Collection::orderBy('name')->get(),
        ]);
    }

    public function storeItem(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'translations.ar.label' => ['nullable', 'string', 'max:60'],
            'type' => ['required', 'in:url,category,page,collection'],
            'target' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', Rule::exists('menu_items', 'id')->where('menu_id', $menu->id)],
        ]);

        MenuItem::create($data + [
            'menu_id' => $menu->id,
            'position' => (int) $menu->allItems()->max('position') + 1,
        ]);

        return back()->with('success', __('admin.menu_item_created'));
    }

    public function updateItem(Request $request, MenuItem $item)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'translations.ar.label' => ['nullable', 'string', 'max:60'],
            'type' => ['required', 'in:url,category,page,collection'],
            'target' => ['required', 'string', 'max:255'],
        ]);

        $item->update($data);

        return back()->with('success', __('admin.menu_item_updated'));
    }

    public function destroyItem(MenuItem $item)
    {
        $item->delete();

        return back()->with('success', __('admin.menu_item_deleted'));
    }

    public function reorder(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        foreach ($data['order'] as $position => $id) {
            MenuItem::where('menu_id', $menu->id)->whereKey($id)->update(['position' => $position]);
        }

        return response()->json(['ok' => true]);
    }
}
