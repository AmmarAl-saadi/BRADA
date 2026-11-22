@php($reviews = $data['reviews'] ?? collect())

@if($reviews->isNotEmpty())
    <section class="container-page py-16 md:py-20">
        <div class="text-center">
            <p class="eyebrow">{{ $section->subtitle }}</p>
            <h2 class="mt-2 font-heading text-3xl md:text-4xl">{{ $section->title ?: __('homepage.testimonials_title') }}</h2>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach($reviews->take(3) as $review)
                <figure class="rounded-brand border border-line p-6">
                    <div class="flex gap-0.5 text-accent">
                        @for($i = 1; $i <= 5; $i++)
                            <x-icon name="star" :size="14" class="{{ $i <= $review->rating ? '' : 'opacity-30' }}" />
                        @endfor
                    </div>
                    @if($review->title)
                        <p class="mt-4 font-heading text-xl">{{ $review->title }}</p>
                    @endif
                    <blockquote class="mt-2 text-sm leading-relaxed text-muted">{{ $review->body }}</blockquote>
                    <figcaption class="mt-4 text-xs uppercase tracking-widest text-muted">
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
