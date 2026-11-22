@extends('layouts.admin')

@section('title', $message->subject ?: __('admin.sidebar.inbox'))

@section('content')
    <x-admin.page-header :title="$message->subject ?: __('admin.message')" :description="$message->created_at->format('d M Y, H:i')">
        <a href="{{ route('admin.inbox.index') }}" class="admin-btn-secondary">{{ __('admin.back') }}</a>
        <a href="mailto:{{ $message->email }}?subject=Re: {{ urlencode($message->subject ?? '') }}" class="admin-btn-primary">{{ __('admin.reply_by_email') }}</a>
    </x-admin.page-header>

    <div class="admin-card max-w-2xl p-6">
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-xs uppercase tracking-wider text-stone-400">{{ __('admin.name') }}</dt><dd class="mt-0.5">{{ $message->name }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wider text-stone-400">{{ __('admin.email') }}</dt><dd class="mt-0.5">{{ $message->email }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wider text-stone-400">{{ __('admin.phone') }}</dt><dd class="mt-0.5">{{ $message->phone ?: '—' }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wider text-stone-400">{{ __('admin.status') }}</dt><dd class="mt-0.5">{{ ucfirst($message->status) }}</dd></div>
        </dl>
        <div class="mt-5 whitespace-pre-line border-t border-stone-200 pt-5 text-sm leading-relaxed">{{ $message->message }}</div>
    </div>
@endsection
