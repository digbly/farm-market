@php
    $data = $block['data'] ?? [];
    $product = $data['product'] ?? null;
    $points = array_filter(array_map(fn (int $n) => \App\Support\StoreContent::text("spotlight_point_{$n}"), [1, 2, 3]));
@endphp
@if ($product)
    <section class="bg-sand py-12" aria-label="{{ ($data['title'] ?? null) ?: __('frontend.page_block_spotlight') }}">
        <div class="container-page">
            @if (! empty($data['title']))
                @include('frontend.components.title', ['title' => $data['title'], 'subtitle' => $data['description'] ?? null])
            @endif
            @include('frontend.components.buy-box', ['product' => $product, 'points' => $points, 'headingTag' => 'h2', 'link' => true])
        </div>
    </section>
@endif
