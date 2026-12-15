@props(['compact' => false])

@php($logo = setting('site.logo') ?: 'brand/brada-logo.png')

{{-- The BRADA brass plaque logo. --}}
<img src="{{ media_url($logo) }}"
     alt="{{ $compact ? '' : setting('site.name', 'BRADA') }}"
     @if($compact) aria-hidden="true" @endif
     {{ $attributes->merge(['class' => 'h-14 w-auto select-none object-contain lg:h-[4.75rem]']) }}>
