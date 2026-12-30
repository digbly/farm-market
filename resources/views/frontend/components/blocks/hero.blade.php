@php
    $data = $block['data'] ?? [];
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $slides = [];

    foreach (range(1, \App\Support\StoreContent::HERO_SLIDES) as $number) {
        $suffix = $number === 1 ? '' : '_'.$number;
        $slides[] = [
            'image' => \App\Support\ThemeMedia::setting('hero_image'.$suffix, \App\Support\ThemeMedia::asset('placeholder.svg')),
            'title' => ($number === 1 ? ($data['title'] ?? null) : null) ?: $text('hero_title'.$suffix),
            'subtitle' => ($number === 1 ? ($data['description'] ?? null) : null) ?: $text('hero_subtitle'.$suffix),
            'label' => $text('hero_cta_label'.$suffix),
            'url' => \App\Support\StoreContent::link('hero_cta_url'.$suffix, '/collections/all'),
        ];
    }
@endphp
<section
    class="relative overflow-hidden bg-sand"
    aria-roledescription="carousel"
    aria-label="{{ __('frontend.page_block_hero') }}"
    x-data="{ active: 0, total: {{ count($slides) }}, paused: false, go(step) { this.active = (this.active + step + this.total) % this.total } }"
    x-init="if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(() => { if (! paused) go(1) }, 7000)"
    @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false"
>
    <h1 class="sr-only">{{ $slides[0]['title'] }}</h1>
    <div class="relative h-[24rem] sm:h-[28rem] lg:h-[36rem]">
        @foreach ($slides as $index => $slide)
            <div class="absolute inset-0 transition-opacity duration-700" :class="active === {{ $index }} ? 'opacity-100' : 'pointer-events-none opacity-0'" :aria-hidden="(active !== {{ $index }}).toString()" :inert="active !== {{ $index }}" @if ($index > 0) x-cloak @endif>
                <img src="{{ $slide['image'] }}" alt="" width="1920" height="900" class="h-full w-full object-cover" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                <div class="absolute inset-0 bg-gradient-to-r from-sand/80 via-sand/30 via-35% to-transparent to-60% max-sm:from-sand max-sm:via-sand/70 max-sm:to-sand/30"></div>
                <div class="container-page absolute inset-0 flex items-center">
                    <div class="max-w-md lg:pl-20">
                        <p class="text-3xl font-bold leading-tight text-clay sm:text-4xl">{{ $slide['title'] }}</p>
                        <p class="mt-4 text-base font-bold text-ink">{{ $slide['subtitle'] }}</p>
                        <a href="{{ $slide['url'] }}" class="btn-primary mt-6">{{ $slide['label'] }}</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="absolute inset-x-0 bottom-4 flex justify-center gap-2">
        @foreach ($slides as $index => $slide)
            <button type="button" @click="active = {{ $index }}" class="flex h-6 min-w-6 items-center justify-center rounded-full" aria-label="{{ __('frontend.slide_number', ['number' => $index + 1]) }}" :aria-current="(active === {{ $index }}).toString()">
                <span class="block h-2.5 rounded-full border border-ink transition-all" :class="active === {{ $index }} ? 'w-7 bg-honey' : 'w-2.5 bg-white'"></span>
            </button>
        @endforeach
    </div>
</section>
