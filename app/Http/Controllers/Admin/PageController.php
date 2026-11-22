<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\PageRequest;
use App\Models\Page;

class PageController
{
    public function index()
    {
        return view('admin.pages.index', [
            'pages' => Page::orderBy('position')->orderBy('title')->paginate(config('store.admin_per_page')),
        ]);
    }

    public function create()
    {
        return view('admin.pages.form', ['page' => new Page(['status' => 'draft'])]);
    }

    public function store(PageRequest $request)
    {
        $page = Page::create($request->validated());

        return redirect()->route('admin.pages.edit', $page)->with('success', __('admin.page_created'));
    }

    public function edit(Page $page)
    {
        return view('admin.pages.form', compact('page'));
    }

    public function update(PageRequest $request, Page $page)
    {
        $page->update($request->validated());

        return back()->with('success', __('admin.page_updated'));
    }

    public function destroy(Page $page)
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', __('admin.page_trashed'));
    }
}
