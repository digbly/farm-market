@php
    $data = $block['data'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_best_sellers');
@endphp
@if (! empty($data['products']))
    <section class="bg-honey" aria-label="{{ $title }}">
        <div class="container-page pb-6 pt-12">
            @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null, 'class' => 'text-ink'])
            @include('frontend.components.product-grid', ['products' => $data['products'], 'gridClass' => 'grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4'])
            <p class="mt-9 text-center">
                <a href="{{ \App\Support\StoreContent::link('best_sellers_url', '/collections/all') }}" class="text-sm font-bold text-ink underline underline-offset-4 hover:text-white">{{ __('frontend.view_more_products') }} &rarr;</a>
            </p>
        </div>
        {{-- Honey drip edge. --}}
        <svg class="block h-10 w-full text-white" viewBox="0 0 1440 40" preserveAspectRatio="none" fill="currentColor" aria-hidden="true"><path d="M0 40V14c60 0 60 16 130 16s60-24 140-24 80 28 180 28 100-20 190-20 90 18 170 18 100-30 180-30 90 30 180 30 80-20 140-20 70 14 130 14v34z" /></svg>
    </section>
@endif
