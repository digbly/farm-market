@php
    $data = $block['data'] ?? [];
    $posts = $data['posts'] ?? [];
    $title = ($data['title'] ?? null) ?: __('frontend.page_block_journal');
    $allUrl = $posts[0]['categories'][0]['url'] ?? null;
@endphp
@if ($posts !== [])
    <section class="container-page py-12" aria-label="{{ $title }}">
        @include('frontend.components.title', ['title' => $title, 'subtitle' => $data['description'] ?? null])
        <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($posts as $post)
                @include('frontend.components.post-card', ['post' => $post])
            @endforeach
        </div>
        @if ($allUrl)
            <p class="mt-9 text-center"><a href="{{ $allUrl }}" class="btn-outline">{{ __('frontend.view_more') }}</a></p>
        @endif
    </section>
@endif
