@php($image = $section->getValue('image'))
@php($body = $section->t('body') ?: $section->getValue('body'))

<section class="bg-marble py-20 md:py-28">
    <div class="container-page grid items-center gap-12 md:grid-cols-2 md:gap-16">
        <div class="relative">
            <div class="border border-accent p-2.5">
                <div class="aspect-[4/5] overflow-hidden bg-canvas">
                    @if($image)
                        <img src="{{ media_url($image) }}" alt="{{ $section->t('title') }}" loading="lazy" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full items-center justify-center">
                            <span class="font-heading text-3xl text-muted">{{ setting('site.name') }}</span>
                        </div>
                    @endif
                </div>
            </div>
            <span class="pointer-events-none absolute -bottom-3 -end-3 hidden h-16 w-16 border-b border-e border-accent md:block"></span>
        </div>

        <div class="max-w-md">
            <p class="flex items-center gap-3 text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">
                <span class="h-px w-8 bg-accent"></span>
                {{ __('homepage.our_story') }}
            </p>
            <h2 class="mt-4 font-heading text-4xl font-light leading-[1.08] md:text-[3rem]">{{ $section->t('title') ?: __('homepage.story_title') }}</h2>
            <div class="prose-editorial mt-6 text-muted">
                {!! $body ? nl2br(e($body)) : '<p>'.e(__('homepage.story_body')).'</p>' !!}
            </div>
            @if($section->getValue('cta_url'))
                <a href="{{ $section->getValue('cta_url') }}" class="btn-outline mt-8">
                    {{ $section->t('cta_label') ?: $section->getValue('cta_label', __('shop.view_all')) }}
                </a>
            @endif
        </div>
    </div>
</section>
