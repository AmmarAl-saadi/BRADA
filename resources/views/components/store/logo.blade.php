@props(['compact' => false])

{{-- Brass triangle plaque with the BRADA wordmark, after the shop logo. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <svg viewBox="0 0 48 44" class="h-7 w-auto text-accent sm:h-10" fill="none" aria-hidden="true">
        <path d="M2.4 3.2h43.2L24 41.6 2.4 3.2Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
        <path d="M7.6 8.4h32.8L24 34.6 7.6 8.4Z" stroke="currentColor" stroke-width="0.8" opacity=".55" stroke-linejoin="round"/>
        <path d="M13.4 12.6h21.2L24 28.4 13.4 12.6Z" fill="currentColor" opacity=".07"/>
        <path d="M23.1 20.6h1.8v5.2h-1.8z" fill="currentColor"/>
        <path d="M20.6 18.6h6.8" stroke="currentColor" stroke-width="1.1"/>
        <circle cx="24" cy="10" r="1" fill="currentColor"/>
    </svg>

    @unless($compact)
        <span class="flex flex-col leading-none">
            <span class="font-heading text-[1.25rem] uppercase tracking-[0.18em] sm:text-[1.75rem] sm:tracking-[0.2em]">{{ setting('site.name', 'BRADA') }}</span>
            <span class="mt-1 flex items-center gap-2 text-[0.44rem] font-medium uppercase tracking-[0.32em] text-accent sm:text-[0.52rem] sm:tracking-[0.42em]">
                <span class="h-px w-2.5 bg-accent sm:w-3"></span>
                {{ setting('site.city', 'AMMAN') }}
                <span class="h-px w-2.5 bg-accent sm:w-3"></span>
            </span>
        </span>
    @endunless
</span>
