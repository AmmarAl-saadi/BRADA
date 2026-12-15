<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pages.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('slug')) && filled($this->input('title'))) {
            $this->merge(['slug' => Str::slug($this->input('title'))]);
        }

        $this->merge(['show_in_footer' => $this->boolean('show_in_footer')]);
    }

    public function rules(): array
    {
        $page = $this->route('page');

        return [
            'title' => ['required', 'string', 'max:180'],
            'translations.ar.title' => ['nullable', 'string', 'max:180'],
            'translations.ar.content' => ['nullable', 'string'],
            'translations.ar.meta_title' => ['nullable', 'string', 'max:180'],
            'translations.ar.meta_description' => ['nullable', 'string', 'max:300'],
            'slug' => ['required', 'string', 'max:200', 'regex:/^[a-z0-9-]+$/', Rule::unique('pages', 'slug')->ignore($page?->id)],
            'content' => ['nullable', 'string'],
            'status' => ['required', 'in:published,draft'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'show_in_footer' => ['boolean'],
            'position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
