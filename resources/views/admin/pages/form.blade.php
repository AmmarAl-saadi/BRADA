@extends('layouts.admin')

@section('title', $page->exists ? $page->title : __('admin.add_page'))

@push('head')
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
@endpush

@section('content')
    <x-admin.page-header :title="$page->exists ? $page->title : __('admin.add_page')" :description="__('admin.page_editor_intro')">
        <a href="{{ route('admin.pages.index') }}" class="admin-btn-secondary">{{ __('admin.back') }}</a>
        @if($page->exists)
            <a href="{{ route('store.page', $page->slug) }}" target="_blank" class="admin-btn-secondary">{{ __('admin.preview') }}</a>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        @csrf
        @if($page->exists) @method('PUT') @endif

        <div class="space-y-4">
            <div class="admin-card space-y-4 p-6">
                <div>
                    <label class="admin-label" for="title">{{ __('admin.title') }}</label>
                    <input id="title" name="title" required class="admin-input" value="{{ old('title', $page->title) }}">
                </div>
                <div>
                    <label class="admin-label" for="slug">{{ __('admin.slug') }}</label>
                    <input id="slug" name="slug" class="admin-input" value="{{ old('slug', $page->slug) }}" placeholder="about">
                </div>
                <div>
                    <label class="admin-label">{{ __('admin.content') }}</label>
                    <div class="rounded-lg border border-stone-300 bg-white">
                        <div id="editor" style="min-height:320px">{!! old('content', $page->content) !!}</div>
                    </div>
                    <input type="hidden" name="content" id="content" value="{{ old('content', $page->content) }}">
                </div>
                <div class="border-t border-stone-200 pt-4">
                    <label class="admin-label" for="ar_title">{{ __('settings.fields.arabic_title') }}</label>
                    <input id="ar_title" name="translations[ar][title]" dir="rtl" class="admin-input" value="{{ old('translations.ar.title', $page->translation('ar', 'title')) }}">
                </div>
                <div>
                    <label class="admin-label" for="ar_content">{{ __('admin.content') }} ({{ __('settings.groups.general') }} — العربية)</label>
                    <textarea id="ar_content" name="translations[ar][content]" dir="rtl" rows="8" class="admin-input">{{ old('translations.ar.content', $page->translation('ar', 'content')) }}</textarea>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="admin-card space-y-4 p-6">
                <div>
                    <label class="admin-label" for="status">{{ __('admin.status') }}</label>
                    <select id="status" name="status" class="admin-input">
                        <option value="published" @selected(old('status', $page->status) === 'published')>{{ __('admin.published') }}</option>
                        <option value="draft" @selected(old('status', $page->status) === 'draft')>{{ __('admin.draft') }}</option>
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="position">{{ __('admin.position') }}</label>
                    <input id="position" type="number" name="position" class="admin-input" value="{{ old('position', $page->position) }}">
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="show_in_footer" value="0">
                    <input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer)) class="rounded border-stone-300">
                    {{ __('admin.show_in_footer') }}
                </label>
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.save') }}</button>
            </div>

            <div class="admin-card space-y-4 p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.tab_seo') }}</h2>
                <div>
                    <label class="admin-label" for="meta_title">{{ __('admin.meta_title') }}</label>
                    <input id="meta_title" name="meta_title" class="admin-input" value="{{ old('meta_title', $page->meta_title) }}">
                </div>
                <div>
                    <label class="admin-label" for="meta_description">{{ __('admin.meta_description') }}</label>
                    <textarea id="meta_description" name="meta_description" rows="3" class="admin-input">{{ old('meta_description', $page->meta_description) }}</textarea>
                </div>
            </div>

            @if($page->exists)
                <button type="submit" form="delete-page" class="admin-btn-danger w-full">{{ __('admin.move_to_trash') }}</button>
            @endif
        </div>
    </form>

    @if($page->exists)
        <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" id="delete-page" class="hidden" data-confirm="{{ __('admin.confirm_delete') }}">
            @csrf @method('DELETE')
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        const editorEl = document.getElementById('editor');
        if (editorEl && typeof Quill !== 'undefined') {
            const quill = new Quill(editorEl, {
                theme: 'snow',
                modules: {
                    toolbar: [
                        [{ header: [2, 3, false] }],
                        ['bold', 'italic', 'underline', 'link'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['blockquote', 'image'],
                        ['clean'],
                    ],
                },
            });

            quill.on('text-change', () => {
                document.getElementById('content').value = quill.root.innerHTML;
            });

            document.querySelector('form').addEventListener('submit', () => {
                document.getElementById('content').value = quill.root.innerHTML;
            });
        }
    </script>
@endpush
