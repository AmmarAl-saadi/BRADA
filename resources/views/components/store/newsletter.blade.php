@props(['title' => null, 'text' => null])

<section class="border-y border-line bg-canvas">
    <div class="container-page grid items-center gap-8 py-16 md:grid-cols-2">
        <div>
            <h2 class="font-heading text-3xl md:text-4xl">{{ $title ?? __('shop.newsletter_title') }}</h2>
            <p class="mt-3 max-w-md text-sm leading-relaxed text-muted">{{ $text ?? __('shop.newsletter_text') }}</p>
        </div>
        <form method="POST" action="{{ route('store.newsletter') }}" class="flex flex-col gap-3 sm:flex-row">
            @csrf
            <input type="email" name="email" required placeholder="{{ __('shop.email_placeholder') }}"
                   class="field-input flex-1" aria-label="{{ __('shop.email_placeholder') }}">
            <button type="submit" class="btn-primary">{{ __('shop.subscribe') }}</button>
        </form>
    </div>
</section>
