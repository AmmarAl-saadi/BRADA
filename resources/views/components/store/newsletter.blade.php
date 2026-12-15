@props(['title' => null, 'text' => null])

<section class="relative overflow-hidden bg-espresso text-[#e7dac3]">
    <div class="pointer-events-none absolute inset-0 opacity-[0.12]"
         style="background-image: radial-gradient(circle at 20% 20%, #b08d57 0, transparent 45%), radial-gradient(circle at 80% 80%, #b08d57 0, transparent 45%)"></div>
    <div class="container-page relative grid items-center gap-10 py-18 md:grid-cols-2 md:py-22">
        <div>
            <p class="text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">{{ setting('site.name') }}</p>
            <h2 class="mt-3 font-heading text-4xl font-light leading-[1.08] md:text-[2.8rem]">{{ $title ?? __('shop.newsletter_title') }}</h2>
            <p class="mt-3 max-w-md text-sm leading-relaxed text-[#a8947a]">{{ $text ?? __('shop.newsletter_text') }}</p>
        </div>
        <form method="POST" action="{{ route('store.newsletter') }}" class="flex flex-col gap-3 sm:flex-row">
            @csrf
            <input type="email" name="email" required placeholder="{{ __('shop.email_placeholder') }}"
                   aria-label="{{ __('shop.email_placeholder') }}"
                   class="min-w-0 flex-1 border border-[#4c3b2b] bg-[#180f09] px-4 py-3 text-sm text-[#efe4d1] placeholder:text-[#8a7a63] focus:border-accent focus:ring-1 focus:ring-accent">
            <button type="submit" class="shrink-0 bg-accent px-7 py-3 text-[0.78rem] font-semibold uppercase tracking-[0.14em] text-accent-fg transition hover:bg-[#c9a26a]">{{ __('shop.subscribe') }}</button>
        </form>
    </div>
</section>
