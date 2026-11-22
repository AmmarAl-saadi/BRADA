@extends('layouts.admin')

@section('title', __('admin.forbidden'))

@section('content')
    <div class="admin-card mx-auto max-w-lg p-10 text-center">
        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-700">403</p>
        <h1 class="mt-3 text-2xl font-semibold">{{ $message ?? __('admin.forbidden') }}</h1>
        <p class="mt-3 text-sm text-stone-500">{{ __('admin.forbidden_text') }}</p>
        <a href="{{ route('admin.dashboard') }}" class="admin-btn-primary mt-6">{{ __('admin.back_to_dashboard') }}</a>
    </div>
@endsection
