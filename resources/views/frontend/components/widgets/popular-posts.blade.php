@php
    $posts = $widget['data']['posts'] ?? [];
@endphp
<section>
    <h3 class="text-sm font-bold uppercase text-ink">{{ $widget['label'] ?? '' }}</h3>
    @if (count($posts) === 0)
        <p class="mt-3 text-sm text-slate-500">{{ __('frontend.widget_no_posts') }}</p>
    @else
        <ul class="mt-3 divide-y divide-slate-200">
            @foreach ($posts as $post)
                <li class="flex gap-3 py-3">
                    @if (! empty($post['thumbnail']))
                        <img src="{{ $post['thumbnail'] }}" alt="" loading="lazy" width="90" height="68" class="h-[4.25rem] w-[5.6rem] shrink-0 rounded-lg object-cover">
                    @endif
                    <div class="min-w-0">
                        <a href="{{ $post['url'] ?? '#' }}" class="line-clamp-3 text-sm font-bold leading-5 hover:text-clay">{{ $post['title'] }}</a>
                        @if (! empty($post['created_at']))
                            <time class="mt-1 block text-xs italic text-slate-500" datetime="{{ $post['created_at'] }}">{{ \Illuminate\Support\Carbon::parse($post['created_at'])->locale(app()->getLocale())->isoFormat('LL') }}</time>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
