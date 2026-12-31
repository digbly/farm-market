@extends('frontend.layout')

@section('title'){{ $post['title'] ?? '' }}@endsection

@section('meta_description'){{ \App\Support\PageMeta::description($post['description'] ?? null) }}@endsection

@section('og_type')article
@endsection

@section('og_image'){{ $post['thumbnail'] ?? '' }}@endsection

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', [
        'title' => $post['title'] ?? '',
        'crumbs' => collect($post['categories'] ?? [])->take(1)->mapWithKeys(fn ($category) => [$category['name'] => $category['url'] ?? '#'])->all(),
    ])
@endsection

@section('content')
    @php
        $messages = $messages ?? trans('frontend');
        $commentStatus = $commentStatus ?? null;
        $comments = $comments ?? ['data' => [], 'total' => 0];
        $formatDate = fn (?string $value): string => ! empty($value)
            ? \Illuminate\Support\Carbon::parse($value)->locale(app()->getLocale())->isoFormat('LL')
            : '';
    @endphp

    <div class="grid gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
    <div class="order-last lg:order-first">
        @include('frontend.components.blog-sidebar')
    </div>
    <article class="min-w-0">
        <header>
            <p class="flex flex-wrap gap-3 text-xs font-bold uppercase tracking-[0.2em]">
                @foreach ($post['categories'] ?? [] as $category)
                    <a href="{{ $category['url'] ?? '#' }}" class="text-clay">{{ $category['name'] }}</a>
                @endforeach
            </p>
            <h1 class="mt-3 text-3xl font-bold leading-tight text-ink sm:text-4xl">{{ $post['title'] ?? '' }}</h1>
            @if (! empty($post['description']))
                <p class="mt-5 text-base leading-7 text-slate-600">{{ $post['description'] }}</p>
            @endif
            <p class="mt-5 text-xs text-slate-500">
                {{ $messages['by'] }} {{ $post['author_name'] ?? $siteName }} ·
                <time datetime="{{ $post['created_at'] ?? '' }}">{{ $formatDate($post['created_at'] ?? null) }}</time> ·
                {{ $post['views'] ?? 0 }} {{ $messages['views'] }}
            </p>
        </header>

        @if (! empty($post['thumbnail']))
            <img src="{{ $post['thumbnail'] }}" alt="" class="mt-8 aspect-[14/9] w-full rounded-2xl object-cover">
        @endif

        <div class="mt-8">
            <div class="article-content">{!! $post['content'] ?? '' !!}</div>
        </div>

        <section id="comments" class="mt-14 border-t border-slate-200 pt-8">
            <h2 class="flex items-center gap-2 text-xl font-bold tracking-tight text-slate-900">
                <svg class="h-5 w-5 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
                {{ $messages['comments'] ?? 'Comments' }}
                <span class="text-sm font-semibold text-slate-500">({{ $comments['total'] ?? 0 }})</span>
            </h2>

            @if (! empty($commentStatus))
                <p class="mt-4 border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800" role="status">{{ $commentStatus }}</p>
            @endif

            <div class="mt-6">
                @include('frontend.components.comments.comment-list', ['postId' => $post['id'] ?? null, 'comments' => $comments['data'] ?? []])
            </div>

            @include('frontend.components.pagination', ['paginator' => $comments])

            <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-ink">
                    <svg class="h-4 w-4 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 20h9" />
                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
                    </svg>
                    {{ $messages['leave_comment'] ?? 'Leave a comment' }}
                </h3>
                @include('frontend.components.comments.comment-form', [
                    'postId' => $post['id'] ?? null,
                    'submitLabel' => $messages['submit_comment'] ?? 'Post comment',
                ])
            </div>
        </section>
    </article>
    </div>
@endsection
