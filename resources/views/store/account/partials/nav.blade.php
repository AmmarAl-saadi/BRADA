@php
    $links = [
        ['route' => 'account.dashboard', 'label' => __('account.overview'), 'icon' => 'grid'],
        ['route' => 'account.orders', 'label' => __('account.orders'), 'icon' => 'box'],
        ['route' => 'account.addresses', 'label' => __('account.addresses'), 'icon' => 'pin'],
        ['route' => 'account.wishlist', 'label' => __('account.wishlist'), 'icon' => 'heart'],
        ['route' => 'account.profile', 'label' => __('account.profile'), 'icon' => 'user'],
    ];
@endphp

<div class="border-b border-line pb-6 lg:border-b-0 lg:pb-0">
    <p class="text-sm text-muted">{{ __('account.hello', ['name' => auth()->user()->name]) }}</p>
    <nav class="mt-5 flex gap-1 overflow-x-auto no-scrollbar lg:flex-col">
        @foreach($links as $link)
            <a href="{{ route($link['route']) }}"
               class="flex items-center gap-2 whitespace-nowrap rounded-brand px-3 py-2.5 text-sm transition
                      {{ request()->routeIs($link['route'].'*') ? 'bg-primary text-primary-fg' : 'text-muted hover:bg-canvas hover:text-ink' }}">
                <x-icon :name="$link['icon']" :size="16" /> {{ $link['label'] }}
            </a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="lg:mt-2">
            @csrf
            <button type="submit" class="flex w-full items-center gap-2 whitespace-nowrap rounded-brand px-3 py-2.5 text-sm text-muted transition hover:bg-canvas hover:text-ink">
                <x-icon name="logout" :size="16" /> {{ __('account.logout') }}
            </button>
        </form>
    </nav>
</div>
