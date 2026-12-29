@php
    $data = $block['data'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_process');
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $count = \App\Support\StoreContent::count('process_count', 4, \App\Support\StoreContent::PROCESS_STEPS);
@endphp
<section class="relative overflow-hidden py-12" aria-label="{{ $title }}">
    <div class="container-page">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null, 'class' => 'text-clay'])
        <ol class="grid gap-5 sm:grid-cols-2 {{ $count >= 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
            @foreach (range(1, $count) as $number)
                @php $image = \App\Support\ThemeMedia::setting("process_image_{$number}"); @endphp
                <li class="relative rounded-2xl px-5 py-6 text-center max-sm:card-soft {{ $number % 2 === 0 ? 'lg:mt-8' : '' }}">
                    <span class="block text-6xl font-bold leading-none text-honey">{{ $number }}</span>
                    @if ($image)
                        <img src="{{ $image }}" alt="" loading="lazy" width="240" height="240" class="mx-auto mt-4 h-28 w-28 rounded-full object-cover ring-4 ring-honey-light">
                    @endif
                    <h3 class="mx-auto mt-3 max-w-[14rem] text-base font-semibold text-ink">{{ $text("process_title_{$number}") }}</h3>
                    <p class="mx-auto mt-3 max-w-[15rem] text-sm leading-6 text-slate-600">{{ $text("process_text_{$number}") }}</p>
                    <img src="{{ asset('images/farm-market/bee.svg') }}" alt="" width="40" height="40" loading="lazy" class="mx-auto mt-3 h-10 w-10 {{ $number % 2 === 0 ? '-scale-x-100' : '' }}">
                </li>
            @endforeach
        </ol>
    </div>
</section>
