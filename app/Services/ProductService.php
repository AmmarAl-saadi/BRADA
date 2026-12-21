<?php

namespace App\Services;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(protected MediaService $media) {}

    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $product = Product::create($this->attributes($data));

            $this->syncTags($product, $data['tags'] ?? null);
            $this->handleUploads($product, $data['images'] ?? []);

            return $product;
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $product->update($this->attributes($data, $product));

            $this->syncTags($product, $data['tags'] ?? null);
            $this->updateVariants($product, $data['variants'] ?? []);
            $this->handleUploads($product, $data['images'] ?? []);

            return $product;
        });
    }

    public function duplicate(Product $product): Product
    {
        $copy = $product->replicate(['views', 'slug', 'published_at']);
        $copy->name = $product->name.' (copy)';
        $copy->slug = Str::slug($copy->name).'-'.Str::lower(Str::random(4));
        $copy->status = 'draft';
        $copy->is_featured = false;
        $copy->is_new = false;
        $copy->save();

        foreach ($product->images as $image) {
            ProductImage::create([
                'product_id' => $copy->id,
                'color_id' => $image->color_id,
                'kind' => $image->kind,
                'path' => $image->path,
                'alt' => $image->alt,
                'position' => $image->position,
                'is_main' => $image->is_main,
            ]);
        }

        foreach ($product->variants as $variant) {
            ProductVariant::create([
                'product_id' => $copy->id,
                'color_id' => $variant->color_id,
                'size_id' => $variant->size_id,
                'sku' => $variant->sku.'-C'.Str::upper(Str::random(3)),
                'price' => $variant->price,
                'stock' => $variant->stock,
                'low_stock_threshold' => $variant->low_stock_threshold,
                'is_active' => $variant->is_active,
            ]);
        }

        $copy->tags()->sync($product->tags()->pluck('tags.id'));

        return $copy;
    }

    public function generateVariants(Product $product, array $colorIds, array $sizeIds): int
    {
        $created = 0;
        $colorIds = array_values(array_unique(array_filter($colorIds)));
        $sizeIds = array_values(array_unique(array_filter($sizeIds)));

        foreach ($colorIds ?: [null] as $colorId) {
            foreach ($sizeIds ?: [null] as $sizeId) {
                if ($colorId === null && $sizeId === null) {
                    continue;
                }

                $exists = $product->variants()
                    ->where('color_id', $colorId)
                    ->where('size_id', $sizeId)
                    ->exists();

                if ($exists) {
                    continue;
                }

                ProductVariant::create([
                    'product_id' => $product->id,
                    'color_id' => $colorId,
                    'size_id' => $sizeId,
                    'sku' => $this->makeSku($product, $colorId, $sizeId),
                    'stock' => 0,
                    'is_active' => true,
                ]);

                $created++;
            }
        }

        return $created;
    }

    protected function attributes(array $data, ?Product $product = null): array
    {
        $status = $data['status'];
        $publishedAt = $data['published_at'] ?? null;

        if ($status === 'published' && blank($publishedAt)) {
            $publishedAt = $product?->published_at ?? now();
        }

        $translations = $product?->translations ?? [];

        foreach ((array) ($data['translations'] ?? []) as $locale => $fields) {
            $translations[$locale] = array_filter((array) $fields, fn ($value) => filled($value));
        }

        return [
            'name' => $data['name'],
            'slug' => $data['slug'],
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'brand_id' => $data['brand_id'] ?? null,
            'base_price' => $data['base_price'],
            'compare_at_price' => $data['compare_at_price'] ?? null,
            'cost_price' => $data['cost_price'] ?? null,
            'status' => $status,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'is_new' => (bool) ($data['is_new'] ?? false),
            'badge' => $data['badge'] ?? null,
            'published_at' => $publishedAt,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'material_care' => $data['material_care'] ?? null,
            'shipping_returns' => $data['shipping_returns'] ?? null,
            'size_guide_id' => $data['size_guide_id'] ?? null,
            'translations' => $translations,
        ];
    }

    protected function syncTags(Product $product, ?string $tags): void
    {
        if ($tags === null) {
            return;
        }

        $ids = collect(explode(',', $tags))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->unique()
            ->map(fn ($tag) => Tag::firstOrCreate(
                ['slug' => Str::slug($tag)],
                ['name' => $tag],
            )->id);

        $product->tags()->sync($ids);
    }

    public function updateVariants(Product $product, array $variants): void
    {
        foreach ($variants as $id => $values) {
            $variant = $product->variants()->whereKey($id)->first();

            if (! $variant) {
                continue;
            }

            $variant->update([
                'sku' => filled($values['sku'] ?? null) ? $values['sku'] : $variant->sku,
                'price' => filled($values['price'] ?? null) ? $values['price'] : null,
                'stock' => max(0, (int) ($values['stock'] ?? 0)),
                'low_stock_threshold' => max(0, (int) ($values['low_stock_threshold'] ?? 3)),
                'is_active' => ! empty($values['is_active']),
            ]);
        }
    }

    public function handleUploads(Product $product, array $images): void
    {
        $position = (int) $product->images()->max('position');

        foreach (array_filter($images) as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $media = $this->media->upload($file, $product->name);

            ProductImage::create([
                'product_id' => $product->id,
                'path' => $media->path,
                'alt' => $product->name,
                'position' => ++$position,
                'is_main' => ! $product->images()->exists(),
            ]);
        }
    }

    public function makeSku(Product $product, ?int $colorId, ?int $sizeId): string
    {
        $color = $colorId ? Color::find($colorId) : null;
        $size = $sizeId ? Size::find($sizeId) : null;

        $parts = array_filter([
            Str::upper(Str::slug($product->name, '')),
            $color ? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $color->name), 0, 3)) : null,
            $size ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $size->name)) : null,
        ]);

        $base = implode('-', $parts) ?: 'SKU-'.$product->id;
        $sku = $base;
        $suffix = 1;

        while (ProductVariant::where('sku', $sku)->exists()) {
            $sku = $base.'-'.++$suffix;
        }

        return $sku;
    }
}
