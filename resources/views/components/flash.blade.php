@php
    $messages = collect([
        'success' => session('success'),
        'warning' => session('warning'),
        'error' => session('error'),
    ])->filter();
@endphp

@if($messages->isNotEmpty())
    <div class="container-page mt-4 space-y-2" role="status" aria-live="polite">
        @foreach($messages as $type => $message)
            <div class="flex items-start gap-3 rounded-brand border px-4 py-3 text-sm
                {{ $type === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : '' }}
                {{ $type === 'warning' ? 'border-amber-200 bg-amber-50 text-amber-900' : '' }}
                {{ $type === 'error' ? 'border-red-200 bg-red-50 text-red-900' : '' }}">
                <x-icon :name="$type === 'success' ? 'check' : 'info'" :size="18" class="mt-0.5" />
                <p class="flex-1">{{ $message }}</p>
            </div>
        @endforeach
    </div>
@endif

@if(isset($errors) && $errors->any() && !request()->routeIs('admin.*'))
    <div class="container-page mt-4">
        <div class="rounded-brand border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
            <p class="font-medium">{{ __('pages.error_title') }}</p>
            <ul class="mt-1 list-disc space-y-1 ps-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
