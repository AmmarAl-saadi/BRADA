<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ setting('branding.primary', '#1c1917') }}">

    <title>{{ $meta['title'] ?? setting_localized('seo.meta_title', setting('site.name')) }}</title>
    <meta name="description" content="{{ $meta['description'] ?? setting_localized('seo.meta_description') }}">
    @if(!empty($meta['robots']))
        <meta name="robots" content="{{ $meta['robots'] }}">
    @endif
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="{{ ($meta['type'] ?? 'website') === 'product' ? 'product' : 'website' }}">
    <meta property="og:site_name" content="{{ setting('site.name') }}">
    <meta property="og:title" content="{{ $meta['title'] ?? setting('site.name') }}">
    <meta property="og:description" content="{{ $meta['description'] ?? setting('seo.meta_description') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if(!empty($meta['image']))
        <meta property="og:image" content="{{ $meta['image'] }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="{{ media_url(setting('site.favicon') ?: 'brand/brada-favicon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ media_url('brand/brada-apple-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ app(\App\Services\ThemeService::class)->googleFontsUrl() }}" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! theme_css() !!}</style>
    @if(app(\App\Services\ThemeService::class)->buttonRadius() !== setting('branding.radius'))
        <style>:root{--button-radius: {{ app(\App\Services\ThemeService::class)->buttonRadius() }};}</style>
    @endif

    @if(setting('seo.meta_pixel'))
        <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
        document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', '{{ setting('seo.meta_pixel') }}');fbq('track', 'PageView');</script>
    @endif

    @if(setting('seo.google_analytics'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('seo.google_analytics') }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ setting('seo.google_analytics') }}');
        </script>
    @endif

    {!! setting('seo.custom_head') !!}

    @if(!empty($meta['product']))
        @php($p = $meta['product'])
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $p->t('name'),
                'description' => strip_tags((string) $p->t('short_description')),
                'image' => $p->main_image ? [media_url($p->main_image)] : [],
                'sku' => $p->variants->first()?->sku,
                'brand' => ['@type' => 'Brand', 'name' => $p->brand?->name ?? setting('site.name')],
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => setting('currency.code', 'JOD'),
                    'price' => (string) $p->base_price,
                    'availability' => $p->is_sold_out ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                    'url' => $p->url,
                ],
                'aggregateRating' => $p->reviews->count() ? [
                    '@type' => 'AggregateRating',
                    'ratingValue' => $p->rating,
                    'reviewCount' => $p->reviews->count(),
                ] : null,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endif

    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => setting('site.name'),
            'url' => url('/'),
            'email' => setting('site.email'),
            'telephone' => setting('site.phone'),
            'address' => setting('site.address'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
</head>
<body class="min-h-screen bg-surface text-ink"
      x-data="{ mobileMenu: false, cartOpen: false, searchOpen: false }"
      @keydown.escape.window="mobileMenu = false; cartOpen = false; searchOpen = false">

<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-fg">
    {{ __('shop.skip_to_content') }}
</a>

@if(setting('site.announcement_enabled', true) && setting_localized('site.announcement_text'))
    <div class="bg-espresso text-[#e9dcc4]">
        <div class="container-page flex items-center justify-center gap-3 py-2 text-center text-[0.66rem] uppercase leading-snug tracking-[0.08em] sm:py-2.5 sm:text-[0.74rem] sm:tracking-[0.18em]">
            <span class="hidden h-px w-8 bg-accent sm:block"></span>
            @if(setting('site.announcement_link'))
                <a href="{{ setting('site.announcement_link') }}" class="transition hover:text-accent">{{ setting_localized('site.announcement_text') }}</a>
            @else
                <span>{{ setting_localized('site.announcement_text') }}</span>
            @endif
            <span class="hidden h-px w-8 bg-accent sm:block"></span>
        </div>
    </div>
@endif

<header class="sticky top-0 z-40 bg-surface backdrop-blur">
    <div class="h-px w-full bg-gradient-to-r from-transparent via-accent to-transparent"></div>
    <div class="container-page">
        <div class="grid h-[4.5rem] grid-cols-[1fr_auto_1fr] items-center gap-2 lg:flex lg:h-24 lg:justify-between lg:gap-4">
            <div class="flex items-center lg:hidden">
                <button type="button" @click="mobileMenu = true" class="btn-ghost -ms-2 min-h-[44px] min-w-[44px] p-2.5" aria-label="{{ __('shop.menu') }}">
                    <x-icon name="menu" :size="22" />
                </button>
            </div>

            <a href="{{ route('home') }}" class="flex items-center justify-center lg:hidden" aria-label="{{ setting('site.name') }} — {{ __('shop.home') }}">
                <x-store.logo />
            </a>

            <div class="hidden flex-1 items-center gap-10 lg:flex {{ setting('branding.header_layout') === 'center' ? 'lg:justify-center' : 'lg:justify-start' }}">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="{{ setting('site.name') }} — {{ __('shop.home') }}">
                    <x-store.logo />
                </a>

                <nav class="hidden items-center gap-4 lg:flex xl:gap-6" aria-label="{{ __('shop.menu') }}">
                    @if($headerMenu)
                        @foreach($headerMenu->items as $item)
                            <div class="group relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                                <a href="{{ $item->url }}" class="link-underline whitespace-nowrap py-2 text-[0.7rem] font-medium uppercase tracking-[0.1em] text-ink transition hover:text-accent xl:text-[0.76rem] xl:tracking-[0.12em]">
                                    {{ $item->display_label }}
                                </a>
                                @if($item->children->isNotEmpty())
                                    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                                         class="absolute start-0 top-full z-50 w-60 border border-accent bg-surface p-3 shadow-soft">
                                        @foreach($item->children as $child)
                                            <a href="{{ $child->url }}" class="block px-3 py-2 text-[0.8rem] uppercase tracking-[0.1em] text-muted transition hover:bg-canvas hover:text-accent">
                                                {{ $child->display_label }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </nav>
            </div>

            <div class="flex items-center justify-end gap-0.5 text-ink sm:gap-2 lg:flex-none">
                @if(count((array) setting('site.locales', ['en'])) > 1)
                    @foreach(config('store.locales') as $code => $locale)
                        @continue($code === app()->getLocale())
                        <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}" dir="{{ $locale['rtl'] ? 'rtl' : 'ltr' }}"
                           class="btn-ghost whitespace-nowrap px-2 py-2.5 text-[0.72rem] font-medium uppercase tracking-[0.08em] sm:px-2.5 sm:text-[0.76rem] sm:tracking-[0.1em]"
                           aria-label="{{ $locale['label'] }}"><span class="sm:hidden">{{ strtoupper($code) }}</span><span class="hidden sm:inline">{{ $locale['label'] }}</span></a>
                    @endforeach
                @endif
                <button type="button" @click="searchOpen = !searchOpen" class="btn-ghost min-h-[44px] min-w-[44px] p-2.5" aria-label="{{ __('shop.search') }}">
                    <x-icon name="search" :size="20" />
                </button>

                <a href="{{ route('wishlist.index') }}" class="hidden btn-ghost p-2.5 lg:inline-flex" aria-label="{{ __('account.wishlist') }}">
                    <x-icon name="heart" :size="20" />
                </a>

                @auth
                    <div class="relative hidden lg:block" x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="btn-ghost p-2.5" aria-label="{{ __('account.dashboard') }}">
                            <x-icon name="user" :size="20" />
                        </button>
                        <div x-show="open" x-cloak @click.outside="open = false" x-transition
                             class="absolute end-0 top-full z-50 w-52 border border-line bg-surface py-2 shadow-soft">
                            <a href="{{ route('account.dashboard') }}" class="block px-4 py-2 text-sm hover:bg-canvas">{{ __('account.dashboard') }}</a>
                            <a href="{{ route('account.orders') }}" class="block px-4 py-2 text-sm hover:bg-canvas">{{ __('account.orders') }}</a>
                            <a href="{{ route('account.wishlist') }}" class="block px-4 py-2 text-sm hover:bg-canvas">{{ __('account.wishlist') }}</a>
                            @if(auth()->user()->isStaff())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm hover:bg-canvas">{{ __('admin.portal') }}</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2 text-start text-sm text-muted hover:bg-canvas">{{ __('account.logout') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost hidden p-2.5 lg:inline-flex" aria-label="{{ __('auth.sign_in') }}">
                        <x-icon name="user" :size="20" />
                    </a>
                @endauth

                <button type="button" @click="cartOpen = true; fetch('{{ route('cart.mini') }}').then(r => r.json()).then(d => { document.getElementById('mini-cart').innerHTML = d.html; })"
                        class="btn-ghost relative min-h-[44px] min-w-[44px] p-2.5" aria-label="{{ __('cart.title') }}">
                    <x-icon name="bag" :size="20" />
                    <span id="cart-count" data-bag-count class="absolute end-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[0.68rem] font-semibold text-accent-fg">
                        {{ $cartCount ?? 0 }}
                    </span>
                </button>
            </div>
        </div>

        <div x-show="searchOpen" x-cloak x-transition class="border-t border-line py-4">
            <form action="{{ route('store.search') }}" method="GET" class="flex items-center gap-3" role="search">
                <x-icon name="search" :size="18" class="text-muted" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shop.search_placeholder') }}"
                       class="w-full border-0 bg-transparent p-0 text-lg placeholder:text-muted focus:ring-0" autofocus>
                <button type="submit" class="btn-primary btn-sm">{{ __('shop.search') }}</button>
            </form>
        </div>
    </div>
</header>

{{-- Mobile navigation --}}
        <div x-show="mobileMenu" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/50" @click="mobileMenu = false"></div>
    <div class="absolute inset-y-0 start-0 flex w-[88%] max-w-sm flex-col bg-surface p-6 shadow-soft"
         x-show="mobileMenu" x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="-translate-x-full rtl:translate-x-full" x-transition:enter-end="translate-x-0"
         @keydown.escape.window="mobileMenu = false">
        <div class="flex items-center justify-between border-b border-line pb-5">
            <x-store.logo class="h-12 w-auto origin-left" />
            <button type="button" @click="mobileMenu = false" class="btn-ghost p-2" aria-label="{{ __('shop.close') }}">
                <x-icon name="close" />
            </button>
        </div>
        <nav class="mt-6 flex-1 overflow-y-auto">
            @foreach($navCategories as $category)
                <a href="{{ $category->url }}" class="block border-b border-line py-3 font-heading text-[1.35rem] tracking-wide transition hover:text-accent">{{ $category->t('name') }}</a>
                @foreach($category->children as $child)
                    <a href="{{ $child->url }}" class="block py-2 ps-4 text-[0.82rem] uppercase tracking-[0.1em] text-muted transition hover:text-accent">{{ $child->t('name') }}</a>
                @endforeach
            @endforeach
        </nav>
        <div class="mt-6 space-y-3 border-t border-line pt-5 text-[0.82rem] uppercase tracking-[0.1em] text-muted">
            <a href="{{ route('store.search') }}" class="block hover:text-accent">{{ __('shop.search') }}</a>
            <a href="{{ route('wishlist.index') }}" class="block hover:text-accent">{{ __('account.wishlist') }}</a>
            @auth
                <a href="{{ route('account.dashboard') }}" class="block hover:text-accent">{{ __('account.dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="block hover:text-accent">{{ __('auth.sign_in') }}</a>
            @endauth
            @if(count((array) setting('site.locales', ['en'])) > 1)
                <div class="flex gap-3 pt-2 text-xs uppercase tracking-wider text-muted">
                    @foreach(config('store.locales') as $code => $locale)
                        <a href="{{ route('locale.switch', $code) }}" class="{{ app()->getLocale() === $code ? 'text-ink underline' : '' }}">{{ $locale['label'] }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Cart drawer --}}
<div x-show="cartOpen" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/40" @click="cartOpen = false"></div>
    <div class="absolute inset-y-0 end-0 flex w-full max-w-md flex-col border-s border-accent bg-surface shadow-soft"
         x-show="cartOpen" x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-x-full rtl:-translate-x-full" x-transition:enter-end="translate-x-0"
         @keydown.escape.window="cartOpen = false">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <h2 class="font-heading text-xl">{{ __('cart.title') }}</h2>
            <button type="button" @click="cartOpen = false" class="btn-ghost p-2" aria-label="{{ __('shop.close') }}">
                <x-icon name="close" />
            </button>
        </div>
        <div id="mini-cart" class="flex-1 overflow-y-auto px-5 py-4">
            <p class="py-10 text-center text-sm text-muted">{{ __('shop.loading') }}</p>
        </div>
        <div class="border-t border-line p-5">
            <a href="{{ route('cart.index') }}" class="btn-primary w-full">{{ __('cart.title') }}</a>
            <a href="{{ route('checkout.index') }}" class="btn-outline mt-2 w-full">{{ __('cart.checkout') }}</a>
        </div>
    </div>
</div>

<x-flash />

<main id="main">
    @yield('content')
</main>

<footer class="mt-24 bg-espresso text-[#d9cbb3]">
    <div class="h-px w-full bg-gradient-to-r from-transparent via-accent to-transparent"></div>

    <div class="container-page grid gap-12 py-16 md:grid-cols-2 lg:grid-cols-4">
        <div>
            <x-store.logo class="h-20 w-auto" />
            <p class="mt-6 max-w-xs text-[0.95rem] leading-relaxed text-[#a8947a]">{{ setting_localized('site.tagline') }}</p>
            <div class="mt-6 flex gap-3">
                @foreach((array) setting('site.socials', []) as $network => $link)
                    @if($link)
                        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($network) }}"
                           class="flex h-10 w-10 items-center justify-center rounded-full border border-[#4c3b2b] text-[#c8b596] transition hover:border-accent hover:text-accent">
                            <x-icon :name="$network === 'instagram' ? 'instagram' : ($network === 'facebook' ? 'facebook' : 'external')" :size="16" />
                        </a>
                    @endif
                @endforeach
            </div>
        </div>

        @if($footerMenu)
            <div>
                <p class="eyebrow mb-5">{{ __('shop.shop') }}</p>
                <ul class="space-y-2.5 text-sm text-[#c8b596]">
                    @foreach($footerMenu->items as $item)
                        <li><a href="{{ $item->url }}" class="transition hover:text-accent">{{ $item->display_label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($footerMenuTwo)
            <div>
                <p class="eyebrow mb-5">{{ __('pages.contact_title') }}</p>
                <ul class="space-y-2.5 text-sm text-[#c8b596]">
                    @foreach($footerMenuTwo->items as $item)
                        <li><a href="{{ $item->url }}" class="transition hover:text-accent">{{ $item->display_label }}</a></li>
                    @endforeach
                    @if(setting('site.email'))
                        <li><a href="mailto:{{ setting('site.email') }}" class="transition hover:text-accent">{{ setting('site.email') }}</a></li>
                    @endif
                    @if(setting('site.phone'))
                        <li><a href="tel:{{ preg_replace('/\s+/', '', setting('site.phone')) }}" dir="ltr" class="transition hover:text-accent">{{ setting('site.phone') }}</a></li>
                    @endif
                </ul>
            </div>
        @endif

        <div>
            <p class="eyebrow mb-5">{{ __('shop.newsletter_title') }}</p>
            <p class="text-sm leading-relaxed text-[#a8947a]">{{ __('shop.newsletter_text') }}</p>
            <form method="POST" action="{{ route('store.newsletter') }}" class="mt-5 flex gap-2">
                @csrf
                <input type="email" name="email" required placeholder="{{ __('shop.email_placeholder') }}"
                       aria-label="{{ __('shop.email_placeholder') }}"
                       class="min-w-0 flex-1 border border-[#4c3b2b] bg-[#180f09] px-3 py-2.5 text-sm text-[#efe4d1] placeholder:text-[#8a7a63] focus:border-accent focus:ring-1 focus:ring-accent">
                <button type="submit" class="shrink-0 bg-accent px-4 py-2.5 text-[0.76rem] font-semibold uppercase tracking-[0.12em] text-accent-fg transition hover:bg-[#c9a26a]">{{ __('shop.subscribe') }}</button>
            </form>
        </div>
    </div>

    <div class="border-t border-[#3a2c20]">
        <div class="container-page flex flex-col items-center justify-between gap-4 py-6 text-[0.76rem] uppercase tracking-[0.1em] text-[#8d7c65] sm:flex-row">
            <p><bdi dir="ltr">&copy; {{ now()->year }} {{ setting('site.name') }}</bdi>@if(filled(setting('site.copyright'))) &middot; {{ setting('site.copyright') }}@endif</p>
            <div class="flex items-center gap-5">
                @if(count((array) setting('site.locales', ['en'])) > 1)
                    @foreach(config('store.locales') as $code => $locale)
                        <a href="{{ route('locale.switch', $code) }}" class="{{ app()->getLocale() === $code ? 'text-accent' : 'hover:text-accent' }}">{{ $locale['label'] }}</a>
                    @endforeach
                @endif
                <span class="hidden sm:inline">{{ __('pages.trust_secure') }}</span>
            </div>
        </div>
    </div>
</footer>

@include('store.partials.popup')

{!! setting('seo.custom_footer') !!}
</body>
</html>
