@props(['label', 'value', 'hint' => null, 'icon' => 'chart', 'tone' => 'default'])

<div class="admin-card p-5">
    <div class="flex items-start justify-between">
        <p class="text-xs font-medium uppercase tracking-wider text-stone-500">{{ $label }}</p>
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-stone-100 text-stone-500">
            <x-icon :name="$icon" :size="16" />
        </span>
    </div>
    <p class="mt-3 text-2xl font-semibold tracking-tight text-stone-900">{{ $value }}</p>
    @if($hint)
        <p class="mt-1 text-xs text-stone-500">{{ $hint }}</p>
    @endif
</div>
