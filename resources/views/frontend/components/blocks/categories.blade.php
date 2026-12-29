@php
    $data = $block['data'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_categories');
@endphp
@if (! empty($data['categories']))
    <section class="container-page py-12" aria-label="{{ $title }}">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null])
        <ul class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            @foreach ($data['categories'] as $index => $category)
                <li>
                    <a href="{{ $category['url'] }}" class="card-soft group block overflow-hidden">
                        <span class="block aspect-[4/3] overflow-hidden bg-sand">
                            <img src="{{ \App\Support\ThemeMedia::setting('category_image_'.($index + 1), $category['image']) }}" alt="" loading="lazy" width="600" height="450" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                        </span>
                        <span class="block px-3 py-3 text-center text-sm font-bold uppercase group-hover:text-clay">{{ $category['name'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
