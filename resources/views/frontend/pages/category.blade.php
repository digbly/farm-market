@extends('frontend.layout')

@section('title'){{ $heading }}@endsection

@section('meta_description'){{ \App\Support\PageMeta::description($subheading ?? null) }}@endsection

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', ['title' => $heading])
@endsection

@section('content')
    <div class="grid gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <div class="order-last lg:order-first">
            @include('frontend.components.blog-sidebar')
        </div>

        <div class="min-w-0">
            <h1 class="text-2xl font-bold">{{ $heading }}</h1>
            @if (! empty($subheading))
                <p class="mt-1 text-sm text-slate-500">{{ $subheading }}</p>
            @endif

            @if (empty($posts['data']))
                <p class="py-14 text-center text-slate-500">{{ __('frontend.no_posts') }}</p>
            @else
                <div class="mt-6 grid gap-7 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($posts['data'] as $post)
                        @include('frontend.components.post-card', ['post' => $post])
                    @endforeach
                </div>
            @endif

            @include('frontend.components.pagination', ['paginator' => $posts])
        </div>
    </div>
@endsection
