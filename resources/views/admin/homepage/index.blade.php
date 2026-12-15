@extends('layouts.admin')

@section('title', __('admin.sidebar.homepage'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.homepage')" :description="__('admin.homepage_intro')">
        <a href="{{ route('admin.banners.index') }}" class="admin-btn-secondary">
            <x-icon name="image" :size="15" /> {{ __('admin.manage_banners') }}
        </a>
        <a href="{{ route('home') }}" target="_blank" class="admin-btn-secondary">
            <x-icon name="external" :size="15" /> {{ __('admin.preview') }}
        </a>
    </x-admin.page-header>

    <div class="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        <div class="space-y-3" id="sections">
            @forelse($sections as $section)
                <div class="admin-card p-4" data-id="{{ $section->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="cursor-grab text-stone-400" title="{{ __('admin.drag') }}">⠿</span>
                            <div>
                                <p class="text-sm font-medium">{{ $section->title ?: $section->typeEnum()->label() }}</p>
                                <p class="text-xs text-stone-500">{{ $section->typeEnum()->label() }} @if($section->subtitle) · {{ $section->subtitle }} @endif</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('admin.homepage.toggle', $section) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border px-2.5 py-1 text-xs {{ $section->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-stone-200 bg-stone-50 text-stone-500' }}">
                                    {{ $section->is_active ? __('admin.visible') : __('admin.hidden') }}
                                </button>
                            </form>
                            <button type="button" class="rounded p-1.5 text-stone-500 hover:bg-stone-100"
                                    @click="$el.closest('[data-id]').querySelector('details').open = !$el.closest('[data-id]').querySelector('details').open">
                                <x-icon name="chevron-down" :size="16" />
                            </button>
                        </div>
                    </div>

                    <details class="mt-3">
                        <summary class="cursor-pointer text-xs font-medium text-stone-500">{{ __('admin.edit_section') }}</summary>
                        @if($section->type === 'hero')
                            <p class="mt-3 rounded-lg bg-amber-50 p-2.5 text-xs text-amber-800">
                                {{ __('admin.hero_photo_hint') }}
                                <a href="{{ route('admin.banners.index') }}" class="underline">{{ __('admin.manage_banners') }}</a>
                            </p>
                        @endif
                        <form method="POST" action="{{ route('admin.homepage.update', $section) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                            @csrf @method('PUT')
                            <div>
                                <label class="admin-label">{{ __('admin.title') }}</label>
                                <input name="title" class="admin-input" value="{{ $section->title }}">
                            </div>
                            <div>
                                <label class="admin-label">{{ __('admin.subtitle') }}</label>
                                <input name="subtitle" class="admin-input" value="{{ $section->subtitle }}">
                            </div>
                            <div>
                                <label class="admin-label">{{ __('settings.fields.arabic_title') }}</label>
                                <input name="translations[ar][title]" dir="rtl" class="admin-input" value="{{ $section->translation('ar', 'title') }}">
                            </div>
                            <div>
                                <label class="admin-label">{{ __('settings.fields.arabic_subtitle') }}</label>
                                <input name="translations[ar][subtitle]" dir="rtl" class="admin-input" value="{{ $section->translation('ar', 'subtitle') }}">
                            </div>
                            <div>
                                <label class="admin-label">{{ __('admin.limit') }}</label>
                                <input type="number" name="config[limit]" min="1" max="24" class="admin-input" value="{{ $section->getValue('limit', 8) }}">
                            </div>
                            @if($section->type === 'featured_collection')
                                <div>
                                    <label class="admin-label">{{ __('admin.collection') }}</label>
                                    <select name="config[collection_id]" class="admin-input">
                                        <option value="">{{ __('admin.none') }}</option>
                                        @foreach($collections as $collection)
                                            <option value="{{ $collection->id }}" @selected($section->getValue('collection_id') == $collection->id)>{{ $collection->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @if(in_array($section->type, ['story', 'promo', 'hero'], true))
                                <div class="sm:col-span-2">
                                    <label class="admin-label">{{ __('admin.body_text') }}</label>
                                    <textarea name="config[body]" rows="3" class="admin-input">{{ $section->getValue('body') }}</textarea>
                                </div>
                                <div>
                                    <label class="admin-label">{{ __('admin.button_label') }}</label>
                                    <input name="config[cta_label]" class="admin-input" value="{{ $section->getValue('cta_label') }}">
                                </div>
                                <div>
                                    <label class="admin-label">{{ __('admin.button_url') }}</label>
                                    <input name="config[cta_url]" class="admin-input" value="{{ $section->getValue('cta_url') }}">
                                </div>
                            @endif
                            <div class="flex gap-2 sm:col-span-2">
                                <button type="submit" class="admin-btn-primary btn-sm">{{ __('admin.save') }}</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.homepage.destroy', $section) }}" class="mt-2" data-confirm="{{ __('admin.confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.remove_section') }}</button>
                        </form>
                    </details>
                </div>
            @empty
                <x-admin.empty :title="__('admin.no_results')" :text="__('admin.homepage_intro')" />
            @endforelse
        </div>

        <div class="admin-card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.add_section') }}</h2>
            <form method="POST" action="{{ route('admin.homepage.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="admin-label" for="type">{{ __('admin.type') }}</label>
                    <select id="type" name="type" class="admin-input">
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="title">{{ __('admin.title') }}</label>
                    <input id="title" name="title" class="admin-input">
                </div>
                <div>
                    <label class="admin-label" for="subtitle">{{ __('admin.subtitle') }}</label>
                    <input id="subtitle" name="subtitle" class="admin-input">
                </div>
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.add_section') }}</button>
            </form>
            <p class="mt-4 text-xs text-stone-500">{{ __('admin.drag_hint') }}</p>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        const list = document.getElementById('sections');
        if (list && typeof Sortable !== 'undefined') {
            new Sortable(list, {
                handle: '.cursor-grab',
                animation: 150,
                onEnd: async () => {
                    const order = [...list.querySelectorAll('[data-id]')].map((el) => Number(el.dataset.id));
                    await fetch('{{ route('admin.homepage.reorder') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ order }),
                    });
                },
            });
        }
    </script>
@endpush
