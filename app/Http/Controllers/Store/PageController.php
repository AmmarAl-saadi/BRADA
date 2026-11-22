<?php

namespace App\Http\Controllers\Store;

use App\Models\Page;

class PageController
{
    public function show(Page $page)
    {
        abort_unless($page->status === 'published', 404);

        return view('store.page', [
            'page' => $page,
            'meta' => [
                'title' => $page->meta_title ?: $page->t('title').' — '.setting('site.name'),
                'description' => $page->meta_description ?: str(strip_tags((string) $page->content))->limit(155)->toString(),
            ],
        ]);
    }
}
