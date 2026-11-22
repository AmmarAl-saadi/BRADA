@extends('layouts.admin')

@section('title', __('admin.sidebar.media'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.media')" :description="__('admin.media_intro')" />

    <div class="grid gap-6 lg:grid-cols-[1fr_280px]">
        <div>
            <form method="GET" class="mb-4 flex gap-2">
                <input name="q" value="{{ request('q') }}" class="admin-input" placeholder="{{ __('admin.search') }}">
                <button type="submit" class="admin-btn-secondary">{{ __('admin.search') }}</button>
            </form>

            @if($media->isEmpty())
                <x-admin.empty :title="__('admin.no_results')" :text="__('admin.media_intro')" />
            @else
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                    @foreach($media as $item)
                        <div class="admin-card overflow-hidden">
                            <div class="aspect-square bg-stone-100">
                                <img src="{{ $item->url }}" alt="{{ $item->alt }}" class="h-full w-full object-cover" loading="lazy">
                            </div>
                            <div class="space-y-2 p-3">
                                <form method="POST" action="{{ route('admin.media.update', $item) }}" class="space-y-2">
                                    @csrf @method('PATCH')
                                    <input name="name" value="{{ $item->name }}" class="admin-input text-xs">
                                    <input name="alt" value="{{ $item->alt }}" placeholder="Alt text" class="admin-input text-xs">
                                    <button type="submit" class="text-xs font-medium text-stone-700 underline">{{ __('admin.save') }}</button>
                                </form>
                                <div class="flex items-center justify-between">
                                    <span class="text-[0.65rem] text-stone-400">{{ number_format($item->size / 1024) }} KB</span>
                                    <form method="POST" action="{{ route('admin.media.destroy', $item) }}" data-confirm="{{ __('admin.confirm_delete') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mt-4">{{ $media->links() }}</div>
        </div>

        <div class="admin-card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-500">{{ __('admin.upload_media') }}</h2>
            <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <input type="file" name="files[]" multiple accept="image/*" required class="admin-input">
                <input name="alt" placeholder="Alt text" class="admin-input">
                <p class="text-xs text-stone-500">{{ __('admin.upload_hint') }}</p>
                <button type="submit" class="admin-btn-primary w-full">{{ __('admin.upload') }}</button>
            </form>
        </div>
    </div>
@endsection
