<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('products.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('slug')) && filled($this->input('name'))) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }

        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
            'is_new' => $this->boolean('is_new'),
            'base_price' => (float) str_replace(',', '', (string) $this->input('base_price', 0)),
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:200', 'regex:/^[a-z0-9-]+$/', Rule::unique('products', 'slug')->ignore($product?->id)],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'gte:base_price'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(array_keys(\App\Enums\ProductStatus::options()))],
            'badge' => ['nullable', 'string', 'max:30'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'material_care' => ['nullable', 'string', 'max:2000'],
            'shipping_returns' => ['nullable', 'string', 'max:2000'],
            'size_guide_id' => ['nullable', 'exists:pages,id'],
            'color_ids' => ['nullable', 'array'],
            'color_ids.*' => ['integer', 'exists:colors,id'],
            'size_ids' => ['nullable', 'array'],
            'size_ids.*' => ['integer', 'exists:sizes,id'],
            'variants' => ['nullable', 'array'],
            'variants.*.sku' => ['nullable', 'string', 'max:60'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0'],
            'tags' => ['nullable', 'string', 'max:300'],
            'translations.ar.name' => ['nullable', 'string', 'max:180'],
            'translations.ar.short_description' => ['nullable', 'string', 'max:300'],
            'translations.ar.description' => ['nullable', 'string'],
            'translations.ar.material_care' => ['nullable', 'string', 'max:2000'],
            'translations.ar.shipping_returns' => ['nullable', 'string', 'max:2000'],
            'translations.ar.badge' => ['nullable', 'string', 'max:30'],
            'images.*' => ['nullable', 'image', 'max:8192'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => __('forms.slug_format'),
            'compare_at_price.gte' => __('forms.compare_price'),
        ];
    }
}
