@php($reviews = $data['reviews'] ?? collect())

@if($reviews->isNotEmpty())
    <section class="container-page py-16 md:py-20">
        <div class="flex flex-col items-center text-center">
            <p class="text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">{{ $section->t('subtitle') }}</p>
            <h2 class="mt-3 font-heading text-4xl font-light md:text-[3rem]">{{ $section->t('title') ?: __('homepage.testimonials_title') }}</h2>
            <span class="mt-6 h-px w-16 bg-accent"></span>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach($reviews->take(3) as $review)
                <figure class="border border-line bg-surface p-7 transition hover:border-accent">
                    <div class="flex gap-0.5 text-accent" aria-label="{{ $review->rating }} / 5">
                        @for($i = 1; $i <= 5; $i++)
                            <x-icon name="star" :size="14" class="{{ $i <= $review->rating ? 'fill-current' : 'opacity-25' }}" />
                        @endfor
                    </div>
                    @if($review->t('title'))
                        <p class="mt-4 font-heading text-2xl">{{ $review->t('title') }}</p>
                    @endif
                    <blockquote class="mt-2 text-sm leading-relaxed text-muted">{{ $review->t('body') }}</blockquote>
                    <figcaption class="mt-4 text-[0.78rem] uppercase tracking-[0.1em] text-muted">
                        {{ $review->author_name }}
                        @if($review->product)
                            <span class="normal-case tracking-normal"> — {{ $review->product->t('name') }}</span>
                        @endif
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </section>
@endif
