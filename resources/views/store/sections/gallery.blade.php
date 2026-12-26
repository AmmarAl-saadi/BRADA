@php($images = $data['images'] ?? collect())

@if($images->isNotEmpty())
    <section class="container-page py-16 md:py-20">
        <div class="flex flex-col items-center gap-4 text-center">
            <div class="flex flex-col items-center">
                <p class="text-[0.72rem] font-semibold uppercase tracking-[0.26em] text-accent">{{ $section->t('subtitle') ?: __('homepage.gallery_text') }}</p>
                <h2 class="mt-3 font-heading text-4xl font-light md:text-[3rem]">{{ $section->t('title') ?: __('homepage.gallery_title') }}</h2>
                <span class="mx-auto mt-6 block h-px w-16 bg-accent"></span>
            </div>
            @if(setting('site.socials.instagram'))
                <a href="{{ setting('site.socials.instagram') }}" target="_blank" rel="noopener" class="flex items-center gap-2 text-[0.78rem] uppercase tracking-[0.12em] text-muted transition hover:text-accent">
                    <x-icon name="instagram" :size="15" /> {{ __('shop.follow') }}
                </a>
            @endif
        </div>

        <div class="mt-8 grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-6">
            @foreach($images as $image)
                @php($cutout = is_cutout_image($image['path']))
                <a href="{{ $image['url'] }}" class="group relative aspect-square overflow-hidden border border-line bg-canvas" aria-label="{{ __('shop.instagram_post', ['name' => setting('site.name')]) }}">
                    <img src="{{ media_url($image['path']) }}" alt="" loading="lazy"
                         class="h-full w-full transition duration-700 group-hover:scale-105 {{ $cutout ? 'object-contain object-bottom p-2 pt-3' : 'object-cover' }}">
                </a>
            @endforeach
        </div>
    </section>
@endif
