@php($images = $data['images'] ?? collect())

@if($images->isNotEmpty())
    <section class="container-page py-16 md:py-20">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ $section->subtitle ?: __('homepage.gallery_text') }}</p>
                <h2 class="mt-2 font-heading text-3xl md:text-4xl">{{ $section->title ?: __('homepage.gallery_title') }}</h2>
            </div>
            @if(setting('site.socials.instagram'))
                <a href="{{ setting('site.socials.instagram') }}" target="_blank" rel="noopener" class="flex items-center gap-2 text-sm link-underline">
                    <x-icon name="instagram" :size="16" /> {{ __('shop.follow') }}
                </a>
            @endif
        </div>

        <div class="mt-8 grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-6">
            @foreach($images as $image)
                <a href="{{ $image['url'] }}" class="group relative aspect-square overflow-hidden bg-canvas" aria-label="{{ __('shop.instagram_post', ['name' => setting('site.name')]) }}">
                    <img src="{{ media_url($image['path']) }}" alt="" loading="lazy"
                         class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                </a>
            @endforeach
        </div>
    </section>
@endif
