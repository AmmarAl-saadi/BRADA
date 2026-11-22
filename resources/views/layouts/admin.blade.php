<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('admin.portal')) — {{ setting('site.name') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="{{ app(\App\Services\ThemeService::class)->googleFontsUrl() }}" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(setting('site.favicon'))
        <link rel="icon" href="{{ media_url(setting('site.favicon')) }}">
    @endif
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
    @stack('head')
</head>
<body class="min-h-screen bg-stone-50 text-stone-900" x-data="{ sidebar: false, profile: false }">

<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 start-0 z-40 w-64 -translate-x-full overflow-y-auto border-e border-stone-200 bg-white transition lg:static lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : '-translate-x-full'" x-cloak>
        <div class="flex h-16 items-center gap-2 border-b border-stone-200 px-5">
            <a href="{{ route('admin.dashboard') }}" class="font-heading text-xl tracking-wide">{{ setting('site.name') }}</a>
            <span class="pill bg-stone-100 text-stone-500">{{ __('admin.portal') }}</span>
        </div>

        <nav class="space-y-1 p-3 pb-24 text-sm" aria-label="{{ __('admin.sidebar.dashboard') }}">
            <a href="{{ route('admin.dashboard') }}"
               class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'admin-nav-link-active' : '' }}">
                <x-icon name="grid" :size="17" /> {{ __('admin.sidebar.dashboard') }}
            </a>

            @can('products.view')
                <p class="px-3 pb-1 pt-4 text-[0.65rem] font-semibold uppercase tracking-wider text-stone-400">{{ __('admin.sidebar.catalog') }}</p>
                <a href="{{ route('admin.products.index') }}" class="admin-nav-link {{ request()->routeIs('admin.products.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="tag" :size="17" /> {{ __('admin.sidebar.products') }}
                </a>
            @endcan
            @can('categories.manage')
                <a href="{{ route('admin.categories.index') }}" class="admin-nav-link {{ request()->routeIs('admin.categories.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="grid" :size="17" /> {{ __('admin.sidebar.categories') }}
                </a>
            @endcan
            @can('brands.manage')
                <a href="{{ route('admin.brands.index') }}" class="admin-nav-link {{ request()->routeIs('admin.brands.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="sparkles" :size="17" /> {{ __('admin.sidebar.brands') }}
                </a>
            @endcan
            @can('collections.manage')
                <a href="{{ route('admin.collections.index') }}" class="admin-nav-link {{ request()->routeIs('admin.collections.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="grid" :size="17" /> {{ __('admin.sidebar.collections') }}
                </a>
            @endcan
            @can('attributes.manage')
                <a href="{{ route('admin.attributes.index') }}" class="admin-nav-link {{ request()->routeIs('admin.attributes.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="sliders" :size="17" /> {{ __('admin.sidebar.attributes') }}
                </a>
            @endcan
            @can('inventory.view')
                <a href="{{ route('admin.inventory.index') }}" class="admin-nav-link {{ request()->routeIs('admin.inventory.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="box" :size="17" /> {{ __('admin.sidebar.inventory') }}
                </a>
            @endcan

            @canany(['orders.view', 'customers.view', 'reviews.manage', 'coupons.manage'])
                <p class="px-3 pb-1 pt-4 text-[0.65rem] font-semibold uppercase tracking-wider text-stone-400">{{ __('admin.sidebar.sales') }}</p>
            @endcanany
            @can('orders.view')
                <a href="{{ route('admin.orders.index') }}" class="admin-nav-link {{ request()->routeIs('admin.orders.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="box" :size="17" /> {{ __('admin.sidebar.orders') }}
                    @php($pending = \App\Models\Order::where('status', 'pending')->count())
                    @if($pending)
                        <span class="ms-auto rounded-full bg-amber-100 px-2 py-0.5 text-[0.65rem] font-semibold text-amber-800">{{ $pending }}</span>
                    @endif
                </a>
            @endcan
            @can('customers.view')
                <a href="{{ route('admin.customers.index') }}" class="admin-nav-link {{ request()->routeIs('admin.customers.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="users" :size="17" /> {{ __('admin.sidebar.customers') }}
                </a>
            @endcan
            @can('reviews.manage')
                <a href="{{ route('admin.reviews.index') }}" class="admin-nav-link {{ request()->routeIs('admin.reviews.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="star" :size="17" /> {{ __('admin.sidebar.reviews') }}
                </a>
            @endcan
            @can('coupons.manage')
                <a href="{{ route('admin.coupons.index') }}" class="admin-nav-link {{ request()->routeIs('admin.coupons.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="gift" :size="17" /> {{ __('admin.sidebar.coupons') }}
                </a>
            @endcan

            @canany(['homepage.manage', 'banners.manage', 'menus.manage', 'pages.manage', 'appearance.manage', 'media.manage'])
                <p class="px-3 pb-1 pt-4 text-[0.65rem] font-semibold uppercase tracking-wider text-stone-400">{{ __('admin.sidebar.website') }}</p>
            @endcanany
            @can('homepage.manage')
                <a href="{{ route('admin.homepage.index') }}" class="admin-nav-link {{ request()->routeIs('admin.homepage.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="layout" :size="17" /> {{ __('admin.sidebar.homepage') }}
                </a>
            @endcan
            @can('banners.manage')
                <a href="{{ route('admin.banners.index') }}" class="admin-nav-link {{ request()->routeIs('admin.banners.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="image" :size="17" /> {{ __('admin.sidebar.banners') }}
                </a>
            @endcan
            @can('menus.manage')
                <a href="{{ route('admin.menus.index') }}" class="admin-nav-link {{ request()->routeIs('admin.menus.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="menu" :size="17" /> {{ __('admin.sidebar.menus') }}
                </a>
            @endcan
            @can('pages.manage')
                <a href="{{ route('admin.pages.index') }}" class="admin-nav-link {{ request()->routeIs('admin.pages.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="document" :size="17" /> {{ __('admin.sidebar.pages') }}
                </a>
            @endcan
            @can('appearance.manage')
                <a href="{{ route('admin.appearance.index') }}" class="admin-nav-link {{ request()->routeIs('admin.appearance.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="eye" :size="17" /> {{ __('admin.sidebar.appearance') }}
                </a>
            @endcan
            @can('media.manage')
                <a href="{{ route('admin.media.index') }}" class="admin-nav-link {{ request()->routeIs('admin.media.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="image" :size="17" /> {{ __('admin.sidebar.media') }}
                </a>
            @endcan

            @can('settings.manage')
                <p class="px-3 pb-1 pt-4 text-[0.65rem] font-semibold uppercase tracking-wider text-stone-400">{{ __('admin.sidebar.settings') }}</p>
                <a href="{{ route('admin.settings.edit', 'general') }}" class="admin-nav-link {{ request()->is('admin/settings*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="settings" :size="17" /> {{ __('admin.sidebar.general') }}
                </a>
            @endcan

            @canany(['staff.manage', 'roles.manage', 'activity.view', 'inbox.manage'])
                <p class="px-3 pb-1 pt-4 text-[0.65rem] font-semibold uppercase tracking-wider text-stone-400">{{ __('admin.sidebar.team') }}</p>
            @endcanany
            @can('staff.manage')
                <a href="{{ route('admin.staff.index') }}" class="admin-nav-link {{ request()->routeIs('admin.staff.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="users" :size="17" /> {{ __('admin.sidebar.staff') }}
                </a>
            @endcan
            @can('roles.manage')
                <a href="{{ route('admin.roles.index') }}" class="admin-nav-link {{ request()->routeIs('admin.roles.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="shield" :size="17" /> {{ __('admin.sidebar.roles') }}
                </a>
            @endcan
            @can('inbox.manage')
                <a href="{{ route('admin.inbox.index') }}" class="admin-nav-link {{ request()->routeIs('admin.inbox.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="mail" :size="17" /> {{ __('admin.sidebar.inbox') }}
                    @php($unread = \App\Models\ContactMessage::where('status', 'unread')->count())
                    @if($unread)
                        <span class="ms-auto rounded-full bg-stone-900 px-2 py-0.5 text-[0.65rem] font-semibold text-white">{{ $unread }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.subscribers.index') }}" class="admin-nav-link {{ request()->routeIs('admin.subscribers.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="mail" :size="17" /> {{ __('admin.sidebar.subscribers') }}
                </a>
            @endcan
            @can('activity.view')
                <a href="{{ route('admin.activity.index') }}" class="admin-nav-link {{ request()->routeIs('admin.activity.*') ? 'admin-nav-link-active' : '' }}">
                    <x-icon name="clock" :size="17" /> {{ __('admin.sidebar.activity') }}
                </a>
            @endcan
        </nav>
    </aside>

    <div x-show="sidebar" x-cloak class="fixed inset-0 z-30 bg-stone-900/40 lg:hidden" @click="sidebar = false"></div>

    {{-- Main --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-stone-200 bg-white/95 px-4 backdrop-blur lg:px-8">
            <button type="button" class="rounded-lg p-2 text-stone-600 hover:bg-stone-100 lg:hidden" @click="sidebar = !sidebar" aria-label="{{ __('shop.menu') }}">
                <x-icon name="menu" :size="20" />
            </button>

            <form method="GET" action="{{ route('admin.products.index') }}" class="hidden max-w-xs flex-1 items-center gap-2 rounded-lg border border-stone-200 bg-stone-50 px-3 py-2 sm:flex">
                <x-icon name="search" :size="16" class="text-stone-400" />
                <input type="search" name="q" placeholder="{{ __('admin.search') }} {{ __('admin.sidebar.products') }}…" class="w-full border-0 bg-transparent p-0 text-sm placeholder:text-stone-400 focus:ring-0">
            </form>

            <div class="ms-auto flex items-center gap-2">
                <a href="{{ route('home') }}" target="_blank" rel="noopener"
                   class="hidden items-center gap-1.5 rounded-lg px-3 py-2 text-sm text-stone-600 hover:bg-stone-100 sm:flex">
                    <x-icon name="external" :size="15" /> {{ __('admin.view_site') }}
                </a>

                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-stone-100">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-stone-900 text-xs font-semibold text-white">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="hidden text-sm font-medium sm:block">{{ auth()->user()->name }}</span>
                        <x-icon name="chevron-down" :size="14" class="text-stone-400" />
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" x-transition
                         class="absolute end-0 top-full z-30 mt-1 w-56 rounded-lg border border-stone-200 bg-white py-1.5 shadow-lg">
                        <p class="px-3 py-2 text-xs text-stone-500">{{ auth()->user()->email }}</p>
                        <a href="{{ route('admin.password.edit') }}" class="block px-3 py-2 text-sm hover:bg-stone-50">{{ __('admin.change_password_first') }}</a>
                        <a href="{{ route('admin.setup') }}" class="block px-3 py-2 text-sm hover:bg-stone-50">{{ __('setup.title') }}</a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-3 py-2 text-start text-sm text-stone-600 hover:bg-stone-50">{{ __('admin.logout') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 lg:px-8 lg:py-8">
            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <p class="font-medium">{{ __('pages.error_title') }}</p>
                    <ul class="mt-1 list-disc space-y-1 ps-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @foreach(['success' => 'emerald', 'warning' => 'amber', 'error' => 'red'] as $type => $color)
                @if(session($type))
                    <div class="mb-5 flex items-start gap-3 rounded-xl border border-{{ $color }}-200 bg-{{ $color }}-50 px-4 py-3 text-sm text-{{ $color }}-800" role="status">
                        <x-icon :name="$type === 'success' ? 'check' : 'info'" :size="17" class="mt-0.5" />
                        <p class="flex-1">{{ session($type) }}</p>
                    </div>
                @endif
            @endforeach

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
