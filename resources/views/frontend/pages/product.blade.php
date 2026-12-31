@extends('frontend.layout')

@php
    $messages = $messages ?? trans('frontend');
    $product = $product ?? [];
    $reviews = $reviews ?? [];
    $reviewStatus = $reviewStatus ?? null;
    $productName = $product['name'] ?? '';
    $locale = app()->getLocale();
    $variants = $product['variants'] ?? [];
    $options = $product['options'] ?? [];
    $defaultSku = $variants[0]['sku'] ?? null;
    $related = $product['related'] ?? [];
    $upsells = $product['upsells'] ?? [];
    $reviewCount = (int) ($product['rating_count'] ?? 0);
    $reviewAvg = (float) ($product['rating_avg'] ?? 0);
    $inputClass = 'w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-honey focus:outline-none';
    $text = fn (string $key): string => \App\Support\StoreContent::text($key);
    $assurances = array_filter([
        'truck' => $text('assurance_1'),
        'price' => $text('assurance_2'),
        'returns' => $text('assurance_3'),
        'care' => $text('assurance_4'),
    ]);
@endphp

@section('title'){{ $productName }}@endsection

@section('meta_description'){{ \App\Support\PageMeta::description($product['meta_description'] ?? $product['description'] ?? null) }}@endsection

@section('og_type')product
@endsection

@section('og_image'){{ $product['image']['url'] ?? '' }}@endsection

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', [
        'title' => $productName,
        'crumbs' => ! empty($product['category_url']) && ! empty($product['category_name']) ? [$product['category_name'] => $product['category_url']] : [],
    ])
@endsection

@section('content')
    <div class="space-y-12">
        @include('frontend.components.buy-box', ['product' => $product, 'assurances' => $assurances])

        {{-- Description --}}
        <div x-data="{ tab: window.location.hash === '#reviews' ? 'reviews' : 'description' }" @hashchange.window="if (window.location.hash === '#reviews') tab = 'reviews'">
        <div class="flex flex-wrap gap-1" role="tablist">
            @foreach (['description' => __('frontend.description'), 'details' => __('frontend.additional_info'), 'reviews' => __('frontend.reviews')] as $tabKey => $tabLabel)
                <button type="button" role="tab" id="tab-{{ $tabKey }}" aria-controls="panel-{{ $tabKey }}" :aria-selected="(tab === '{{ $tabKey }}').toString()" @click="tab = '{{ $tabKey }}'" class="rounded-t-lg border border-b-0 border-slate-200 px-5 py-3 text-sm font-bold" :class="tab === '{{ $tabKey }}' ? 'bg-honey text-ink' : 'text-slate-600 hover:text-clay'">{{ $tabLabel }}</button>
            @endforeach
        </div>

        <div class="rounded-b-xl rounded-tr-xl border border-slate-200 p-5 sm:p-6">
        <section id="panel-description" role="tabpanel" aria-labelledby="tab-description" x-show="tab === 'description'">
            @if (! empty($product['content']))
                <div class="article-content">{!! $product['content'] !!}</div>
            @else
                <p class="text-sm text-slate-500">{{ $messages['no_description'] ?? 'No description available.' }}</p>
            @endif
        </section>

        {{-- Additional information --}}
        <section id="panel-details" role="tabpanel" aria-labelledby="tab-details" x-show="tab === 'details'" x-cloak>
            <dl class="grid gap-x-8 gap-y-0 text-sm sm:grid-cols-2">
                @if ($defaultSku)
                    <div class="flex gap-3 border-b border-slate-100 py-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $messages['sku'] ?? 'SKU' }}</dt>
                        <dd class="text-slate-800">{{ $defaultSku }}</dd>
                    </div>
                @endif
                @if (! empty($product['brand']))
                    <div class="flex gap-3 border-b border-slate-100 py-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $messages['brand_label'] ?? 'Brand' }}</dt>
                        <dd class="text-slate-800">{{ $product['brand'] }}</dd>
                    </div>
                @endif
                @if (! empty($product['category_name']))
                    <div class="flex gap-3 border-b border-slate-100 py-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $messages['category_label'] ?? 'Category' }}</dt>
                        <dd class="text-slate-800">{{ $product['category_name'] }}</dd>
                    </div>
                @endif
                @foreach ($options as $option)
                    <div class="flex gap-3 border-b border-slate-100 py-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $option['label'] ?? ($option['name'] ?? '') }}</dt>
                        <dd class="text-slate-800">{{ implode(', ', array_column($option['values'] ?? [], 'label')) }}</dd>
                    </div>
                @endforeach
                @if (count($variants) > 0)
                    <div class="flex gap-3 border-b border-slate-100 py-2 sm:col-span-2">
                        <dt class="w-32 shrink-0 font-semibold text-slate-500">{{ $messages['select_variant'] ?? 'Choose an option' }}</dt>
                        <dd class="flex flex-wrap gap-1.5">
                            @foreach ($variants as $variant)
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $variant['label'] ?: ($variant['sku'] ?: ($messages['product'] ?? 'Product')) }} — {{ $variant['price_formatted'] ?? '' }}
                                </span>
                            @endforeach
                        </dd>
                    </div>
                @endif
            </dl>
        </section>

        {{-- Reviews --}}
        <section id="reviews" class="scroll-mt-24" x-show="tab === 'reviews'" x-cloak role="tabpanel" aria-labelledby="tab-reviews">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold tracking-tight text-ink">{{ $messages['customer_reviews'] ?? 'Customer reviews' }}</h2>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ $reviewCount }}</span>
            </div>

            @if ($reviewStatus)
                <div role="status" class="mb-4 border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ $reviewStatus }}
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="min-w-0 space-y-4">
                    @if ($reviewCount > 0)
                        <div class="flex flex-wrap items-center gap-3 bg-slate-50 px-4 py-3">
                            @include('frontend.components.rating', [
                                'rating' => $reviewAvg,
                                'count' => $reviewCount,
                                'starClass' => 'h-5 w-5',
                            ])
                            <span class="text-xl font-semibold text-ink">{{ number_format($reviewAvg, 1) }}</span>
                            <span class="text-sm text-slate-500">/ 5</span>
                            <span class="text-sm text-slate-500">{{ str_replace(':count', (string) $reviewCount, $messages['reviews_count'] ?? ':count reviews') }}</span>
                        </div>
                    @endif

                    @if (count($reviews) === 0)
                        <p class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">
                            {{ $messages['no_reviews'] ?? 'No reviews yet. Be the first to review this product.' }}
                        </p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($reviews as $review)
                                @php
                                    $reviewDate = ! empty($review['created_at'])
                                        ? \Illuminate\Support\Carbon::parse($review['created_at'])->locale(app()->getLocale())->isoFormat('LL')
                                        : '';
                                @endphp
                                <li class="rounded-lg border border-slate-200/80 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            @include('frontend.components.rating', [
                                                'rating' => $review['rating'] ?? 0,
                                                'starClass' => 'h-3.5 w-3.5',
                                            ])
                                            <span class="text-sm font-semibold text-slate-800">{{ $review['author'] ?? ($messages['verified_customer'] ?? 'Verified customer') }}</span>
                                        </div>
                                        @if ($reviewDate !== '')
                                            <time class="text-xs text-slate-500" datetime="{{ $review['created_at'] }}">{{ $reviewDate }}</time>
                                        @endif
                                    </div>
                                    @if (! empty($review['title']))
                                        <h3 class="mt-2 text-sm font-bold text-slate-800">{{ $review['title'] }}</h3>
                                    @endif
                                    @if (! empty($review['body']))
                                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $review['body'] }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="min-w-0">
                    <form action="{{ home_url('products/'.$product['id'].'/reviews', $locale) }}" method="POST" class="space-y-4 border border-slate-200/80 bg-slate-50/60 p-4">
                        @csrf
                        <h3 class="text-base font-bold text-ink">{{ $messages['write_review'] ?? 'Write a review' }}</h3>

                        <fieldset>
                            <legend class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $messages['rating'] ?? 'Rating' }} <span class="text-clay" aria-hidden="true">*</span>
                            </legend>
                            <div class="flex flex-wrap gap-1.5">
                                @for ($star = 5; $star >= 1; $star--)
                                    <label class="inline-flex cursor-pointer items-center gap-1 border border-slate-200 bg-white px-2.5 py-1.5 text-sm font-semibold text-slate-600 transition-colors has-[:checked]:border-honey has-[:checked]:bg-honey/10 has-[:checked]:text-clay has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-honey/30">
                                        <input
                                            type="radio"
                                            name="rating"
                                            value="{{ $star }}"
                                            class="sr-only"
                                            @checked((int) old('rating', 5) === $star)
                                            required
                                        >
                                        <svg class="h-4 w-4 text-clay" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path d="M10 1.6l2.47 5.01 5.53.8-4 3.9.94 5.51L10 14.22 5.06 16.82 6 11.31l-4-3.9 5.53-.8L10 1.6z"/>
                                        </svg>
                                        <span>{{ $star }}</span>
                                    </label>
                                @endfor
                            </div>
                            @error('rating')
                                <p class="mt-1.5 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div>
                            <label for="review-title" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $messages['review_title'] ?? 'Review title' }}
                            </label>
                            <input
                                id="review-title"
                                type="text"
                                name="title"
                                value="{{ old('title') }}"
                                maxlength="180"
                                class="{{ $inputClass }} @error('title') border-honey @enderror"
                            >
                            @error('title')
                                <p class="mt-1.5 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="review-body" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ $messages['review_body'] ?? 'Your review' }}
                            </label>
                            <textarea
                                id="review-body"
                                name="body"
                                rows="4"
                                maxlength="2000"
                                class="{{ $inputClass }} @error('body') border-honey @enderror"
                            >{{ old('body') }}</textarea>
                            @error('body')
                                <p class="mt-1.5 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="inline-flex w-full items-center justify-center btn-primary">
                            {{ $messages['submit_review'] ?? 'Submit review' }}
                        </button>

                        <p class="text-xs leading-5 text-slate-500">{{ __('frontend.review_moderation_note') }}</p>
                    </form>
                </div>
            </div>
        </section>

        </div>
        </div>

        @if (count($upsells) > 0)
            <section>
                @include('frontend.components.title', ['title' => __('frontend.upsell_products')])
                @include('frontend.components.carousel', ['items' => $upsells, 'partial' => 'frontend.components.product-card', 'key' => 'product', 'itemClass' => 'w-1/2 md:w-1/3 lg:w-1/4'])
            </section>
        @endif

        @if (count($related) > 0)
            <section>
                @include('frontend.components.title', ['title' => __('frontend.related_products')])
                @include('frontend.components.carousel', ['items' => $related, 'partial' => 'frontend.components.product-card', 'key' => 'product', 'itemClass' => 'w-1/2 md:w-1/3 lg:w-1/4'])
            </section>
        @endif
    </div>
@endsection
