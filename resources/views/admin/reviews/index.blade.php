@extends('layouts.admin')

@section('title', __('admin.sidebar.reviews'))

@section('content')
    <x-admin.page-header :title="__('admin.sidebar.reviews')" :description="__('admin.reviews_intro')" />

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('admin.reviews.index') }}" class="rounded-lg border px-3 py-1.5 text-sm {{ !request('status') ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-200 bg-white text-stone-600' }}">{{ __('admin.all') }}</a>
        @foreach($statuses as $value => $label)
            <a href="{{ route('admin.reviews.index', ['status' => $value]) }}" class="rounded-lg border px-3 py-1.5 text-sm {{ request('status') === $value ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-200 bg-white text-stone-600' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse($reviews as $review)
            <div class="admin-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="flex gap-0.5 text-amber-500">
                                @for($i = 1; $i <= 5; $i++)
                                    <x-icon name="star" :size="13" class="{{ $i <= $review->rating ? '' : 'text-stone-300' }}" />
                                @endfor
                            </span>
                            <span class="text-sm font-medium">{{ $review->author_name }}</span>
                            <span class="text-xs text-stone-500">{{ $review->created_at->format('d M Y') }}</span>
                        </div>
                        <p class="mt-1 text-sm font-medium">{{ $review->title }}</p>
                        <p class="text-sm text-stone-600">{{ $review->body }}</p>
                        <p class="mt-1 text-xs text-stone-500">
                            {{ $review->product?->name }}
                            @if($review->product)
                                · <a href="{{ route('store.product', $review->product->slug) }}" target="_blank" class="underline">{{ __('admin.view_site') }}</a>
                            @endif
                        </p>
                    </div>
                    <x-admin.status-pill :label="$review->statusEnum()->label()" :color="$review->statusEnum()->color()" />
                </div>

                <form method="POST" action="{{ route('admin.reviews.update', $review) }}" class="mt-3 flex flex-wrap items-end gap-2 border-t border-stone-200 pt-3">
                    @csrf @method('PATCH')
                    <div>
                        <label class="admin-label text-xs">{{ __('admin.status') }}</label>
                        <select name="status" class="admin-input w-auto text-sm">
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($review->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-48 flex-1">
                        <label class="admin-label text-xs">{{ __('admin.reply') }}</label>
                        <input name="reply" value="{{ $review->reply }}" class="admin-input text-sm" placeholder="{{ __('admin.reply_hint') }}">
                    </div>
                    <button type="submit" class="admin-btn-primary btn-sm">{{ __('admin.save') }}</button>
                </form>

                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="mt-2" data-confirm="{{ __('admin.confirm_delete') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs text-red-600 underline">{{ __('admin.delete') }}</button>
                </form>
            </div>
        @empty
            <x-admin.empty :title="__('admin.no_results')" :text="__('admin.reviews_intro')" />
        @endforelse
    </div>

    <div class="mt-4">{{ $reviews->links() }}</div>
@endsection
