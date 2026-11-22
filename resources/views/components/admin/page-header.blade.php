@props(['title', 'description' => null])

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-stone-900">{{ $title }}</h1>
        @if($description)
            <p class="mt-1 max-w-2xl text-sm text-stone-500">{{ $description }}</p>
        @endif
    </div>
    @if($actions ?? null)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
