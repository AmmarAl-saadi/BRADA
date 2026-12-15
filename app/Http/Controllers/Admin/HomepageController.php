<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SectionType;
use App\Models\Collection;
use App\Models\HomepageSection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HomepageController
{
    public function index()
    {
        return view('admin.homepage.index', [
            'sections' => HomepageSection::orderBy('position')->get(),
            'types' => SectionType::options(),
            'collections' => Collection::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_column(SectionType::cases(), 'value'))],
            'title' => ['nullable', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:200'],
        ]);

        HomepageSection::create($data + [
            'position' => (int) HomepageSection::max('position') + 1,
            'is_active' => true,
            'config' => ['limit' => 8],
        ]);

        return back()->with('success', __('admin.section_created'));
    }

    public function update(Request $request, HomepageSection $section)
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'translations.ar.title' => ['nullable', 'string', 'max:120'],
            'translations.ar.subtitle' => ['nullable', 'string', 'max:200'],
            'translations.ar.body' => ['nullable', 'string', 'max:3000'],
            'translations.ar.cta_label' => ['nullable', 'string', 'max:60'],
            'config.limit' => ['nullable', 'integer', 'min:1', 'max:24'],
            'config.collection_id' => ['nullable', 'integer', 'exists:collections,id'],
            'config.cta_label' => ['nullable', 'string', 'max:60'],
            'config.cta_url' => ['nullable', 'string', 'max:255'],
            'config.body' => ['nullable', 'string', 'max:3000'],
            'config.image' => ['nullable', 'string', 'max:255'],
            'config.testimonials' => ['nullable', 'string', 'max:3000'],
            'config.category_ids' => ['nullable', 'array'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $config = array_filter($data['config'] ?? [], fn ($value) => $value !== null && $value !== '');
        $translations = array_replace_recursive($section->translations ?? [], $data['translations'] ?? []);

        $section->update([
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'translations' => $translations ?: null,
            'config' => $config,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        return back()->with('success', __('admin.section_updated'));
    }

    public function toggle(HomepageSection $section)
    {
        $section->update(['is_active' => ! $section->is_active]);

        return back()->with('success', __('admin.section_toggled'));
    }

    public function destroy(HomepageSection $section)
    {
        $section->delete();

        return back()->with('success', __('admin.section_deleted'));
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:homepage_sections,id'],
        ]);

        foreach ($data['order'] as $position => $id) {
            HomepageSection::whereKey($id)->update(['position' => $position]);
        }

        return response()->json(['ok' => true]);
    }
}
