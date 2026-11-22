@extends('layouts.store')

@section('content')
    @forelse($sections as $section)
        @include($section->typeEnum()->view(), ['section' => $section, 'data' => $data[$section->id] ?? []])
    @empty
        <section class="container-page py-24 text-center">
            <h1 class="font-heading text-4xl">{{ setting('site.name') }}</h1>
            <p class="mt-4 text-muted">{{ setting('site.tagline') }}</p>
            <a href="{{ route('store.shop') }}" class="btn-primary mt-8">{{ __('shop.all_products') }}</a>
        </section>
    @endforelse
@endsection
