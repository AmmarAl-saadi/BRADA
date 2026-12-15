@extends('layouts.store')

@section('content')
    <div class="container-page py-12 md:py-20">
        <div class="mx-auto max-w-3xl">
            <nav class="text-xs text-muted" aria-label="breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-ink">{{ __('shop.home') }}</a>
                <span class="mx-2">/</span>
                <span class="text-ink">{{ $page->t('title') }}</span>
            </nav>

            <h1 class="mt-4 font-heading text-4xl md:text-5xl">{{ $page->t('title') }}</h1>

            <div class="prose-editorial mt-8">
                {!! $page->t('content') !!}
            </div>

            @if($page->slug === 'size-guide')
                <div class="mt-10 overflow-hidden rounded-brand border border-line">
                    <table class="table-base">
                        <thead>
                            <tr><th>{{ __('pages.size') }}</th><th>{{ __('pages.bust_cm') }}</th><th>{{ __('pages.waist_cm') }}</th><th>{{ __('pages.hip_cm') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach([['XS', 80, 62, 88], ['S', 84, 66, 92], ['M', 88, 70, 96], ['L', 94, 76, 102], ['XL', 100, 82, 108]] as $row)
                                <tr>
                                    @foreach($row as $cell)<td>{{ $cell }}</td>@endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <p class="mt-10 text-sm text-muted">
                {{ __('pages.contact_intro') }}
                <a href="{{ route('store.contact') }}" class="underline decoration-line underline-offset-4 hover:decoration-primary">{{ __('pages.contact_title') }}</a>
            </p>
        </div>
    </div>
@endsection
