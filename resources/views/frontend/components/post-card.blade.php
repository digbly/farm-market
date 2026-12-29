@php
    $date = ! empty($post['created_at']) ? \Illuminate\Support\Carbon::parse($post['created_at'])->locale(app()->getLocale())->isoFormat('dddd, L') : '';
    $cover = $post['thumbnail'] ?? null;
@endphp
<article class="group flex h-full flex-col">
    @if ($cover)
        <a href="{{ $post['url'] ?? '#' }}" class="block aspect-[4/3] overflow-hidden rounded-2xl bg-sand" tabindex="-1" aria-hidden="true">
            <img src="{{ $cover }}" alt="" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
        </a>
    @endif
    <time class="mt-4 text-xs font-semibold text-slate-500" datetime="{{ $post['created_at'] ?? '' }}">{{ $date }}</time>
    <h3 class="mt-1 text-sm font-semibold leading-6 text-ink"><a href="{{ $post['url'] ?? '#' }}" class="hover:text-clay">{{ $post['title'] }}</a></h3>
    @if (! empty($post['description']))
        <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $post['description'] }}</p>
    @endif
</article>
