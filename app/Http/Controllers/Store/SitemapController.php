<?php

namespace App\Http\Controllers\Store;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;

class SitemapController
{
    public function __invoke()
    {
        $urls = collect()
            ->push(['loc' => route('home'), 'priority' => '1.0'])
            ->push(['loc' => route('store.shop'), 'priority' => '0.9'])
            ->merge(Category::active()->get()->map(fn ($c) => [
                'loc' => route('store.category', $c->slug),
                'lastmod' => $c->updated_at?->toAtomString(),
                'priority' => '0.8',
            ]))
            ->merge(Product::published()->get()->map(fn ($p) => [
                'loc' => route('store.product', $p->slug),
                'lastmod' => $p->updated_at?->toAtomString(),
                'priority' => '0.7',
            ]))
            ->merge(Collection::where('is_active', true)->get()->map(fn ($c) => [
                'loc' => route('store.collection', $c->slug),
                'lastmod' => $c->updated_at?->toAtomString(),
                'priority' => '0.6',
            ]))
            ->merge(Page::published()->get()->map(fn ($p) => [
                'loc' => route('store.page', $p->slug),
                'lastmod' => $p->updated_at?->toAtomString(),
                'priority' => '0.5',
            ]));

        return response()
            ->view('store.sitemap', compact('urls'))
            ->header('Content-Type', 'application/xml');
    }
}
