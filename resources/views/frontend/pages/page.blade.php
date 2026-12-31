@extends('frontend.layout')

@section('title'){{ $heading ?? '' }}@endsection

@section('meta_description'){{ \App\Support\PageMeta::description($metaDescription ?? null) }}@endsection

@if (($template ?? null) !== null && ($blocks ?? []) !== [])
    @section('full')
        @foreach ($template['blocks'] ?? [] as $container => $containerLabel)
            @foreach ($blocks[$container] ?? [] as $block)
                @include('frontend.components.block-renderer', ['block' => $block])
            @endforeach
        @endforeach
    @endsection
@else
    @section('breadcrumbs')
        @include('frontend.components.breadcrumbs', ['title' => $heading ?? ''])
    @endsection

    @section('content')
        <article>
            <h1 class="mb-8 text-center text-3xl font-bold">{{ $heading ?? '' }}</h1>
            @if (! empty($content))
                <div class="article-content mx-auto max-w-2xl">{!! $content !!}</div>
            @else
                <p class="py-14 text-center text-slate-500">{{ __('frontend.no_content') }}</p>
            @endif
        </article>
        @endsection
@endif
