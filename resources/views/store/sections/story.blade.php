@php($image = $section->getValue('image'))
@php($body = $section->getValue('body'))

<section class="bg-canvas py-16 md:py-24">
    <div class="container-page grid items-center gap-12 md:grid-cols-2">
        <div class="relative">
            <div class="aspect-[4/5] overflow-hidden rounded-brand bg-surface">
                @if($image)
                    <img src="{{ media_url($image) }}" alt="{{ $section->title }}" loading="lazy" class="h-full w-full object-cover">
                @else
                    <div class="flex h-full items-center justify-center">
                        <span class="font-heading text-3xl text-muted">{{ setting('site.name') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="max-w-md">
            <p class="eyebrow">{{ __('homepage.our_story') }}</p>
            <h2 class="mt-3 font-heading text-3xl leading-tight md:text-4xl">{{ $section->title ?: __('homepage.story_title') }}</h2>
            <div class="prose-editorial mt-5 text-muted">
                {!! $body ? nl2br(e($body)) : '<p>'.e(__('homepage.story_body')).'</p>' !!}
            </div>
            @if($section->getValue('cta_url'))
                <a href="{{ $section->getValue('cta_url') }}" class="btn-outline mt-7">
                    {{ $section->getValue('cta_label', __('shop.view_all')) }}
                </a>
            @endif
        </div>
    </div>
</section>
