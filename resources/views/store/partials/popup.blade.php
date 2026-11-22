@if(setting('appearance.popup_enabled', false))
    <div x-data="{ open: localStorage.getItem('popup-dismissed') !== '{{ now()->format('Y-m-d') }}' }"
         x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-black/50" @click="open = false; localStorage.setItem('popup-dismissed', '{{ now()->format('Y-m-d') }}')"></div>
        <div class="relative w-full max-w-md rounded-brand bg-surface p-8 shadow-soft" @keydown.escape.window="open = false">
            <button type="button" class="absolute end-3 top-3 btn-ghost p-2"
                    @click="open = false; localStorage.setItem('popup-dismissed', '{{ now()->format('Y-m-d') }}')"
                    aria-label="{{ __('shop.close') }}">
                <x-icon name="close" :size="18" />
            </button>
            <p class="eyebrow">{{ setting('site.name') }}</p>
            <h2 class="mt-3 font-heading text-3xl">{{ setting('appearance.popup_title') }}</h2>
            <p class="mt-3 text-sm text-muted">{{ setting('appearance.popup_text') }}</p>
            <form method="POST" action="{{ route('store.newsletter') }}" class="mt-6 space-y-3">
                @csrf
                <input type="email" name="email" required placeholder="{{ __('shop.email_placeholder') }}" class="field-input">
                <button type="submit" class="btn-primary w-full">{{ __('shop.subscribe') }}</button>
            </form>
        </div>
    </div>
@endif
