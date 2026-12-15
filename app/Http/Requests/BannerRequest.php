<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('banners.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'translations.ar.title' => ['nullable', 'string', 'max:120'],
            'translations.ar.subtitle' => ['nullable', 'string', 'max:200'],
            'translations.ar.button_text' => ['nullable', 'string', 'max:40'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'link' => ['nullable', 'string', 'max:255'],
            'button_text' => ['nullable', 'string', 'max:40'],
            'placement' => ['required', 'in:home_hero,home_promo,popup'],
            'position' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
            'image_desktop' => ['nullable', 'image', 'max:8192'],
            'image_mobile' => ['nullable', 'image', 'max:8192'],
        ];
    }
}
