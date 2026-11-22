@props(['title', 'text' => null, 'action' => null])

<div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-stone-300 bg-white px-6 py-14 text-center">
    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-stone-100 text-stone-400">
        <x-icon name="box" :size="20" />
    </span>
    <p class="mt-4 text-sm font-medium text-stone-900">{{ $title }}</p>
    @if($text)
        <p class="mt-1 max-w-sm text-sm text-stone-500">{{ $text }}</p>
    @endif
    @if($action)
        <div class="mt-5">{{ $action }}</div>
    @endif
</div>
