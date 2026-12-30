{{--
    Gallery plus purchase card, shared by the home spotlight and the product page.
    Expects $product; optionally $points (bullet list), $assurances, $headingTag (tag) and $link (link the title).
--}}
@php
    $messages = $messages ?? trans('frontend');
    $locale = app()->getLocale();
    $headingTag = $headingTag ?? 'h1';
    $link = $link ?? false;
    $points = $points ?? [];
    $assurances = $assurances ?? [];
    $uid = 'buy-'.$product['id'];
    $variants = $product['variants'] ?? [];
    $gallery = array_values($product['gallery'] ?? []);
    $default = collect($variants)->first(fn (array $variant) => ! empty($variant['in_stock'])) ?? ($variants[0] ?? null);
    $canBuy = (bool) ($default['in_stock'] ?? false);
    $config = [
        'variants' => $variants,
        'selectedId' => $default['id'] ?? null,
        'qty' => 1,
        'active' => 0,
        'labels' => [
            'out_of_stock' => $messages['out_of_stock'],
            'in_stock' => $messages['in_stock'],
            'only_left' => $messages['only_left'],
        ],
    ];
@endphp
<div
    class="grid gap-8 lg:grid-cols-2"
    x-data="{
        ...{{ \Illuminate\Support\Js::from($config) }},
        get selected() { return this.variants.find((v) => String(v.id) === String(this.selectedId)) || null },
        get canBuy() { return !!(this.selected && this.selected.in_stock) },
        get hasDiscount() { return !!(this.selected && this.selected.compare_price && this.selected.compare_price > this.selected.price) },
        get maxQty() { return this.selected && this.selected.stock > 0 && ! this.selected.allow_backorder ? this.selected.stock : 99 },
        get stockLabel() {
            if (! this.canBuy) return this.labels.out_of_stock
            if (this.selected.stock > 0 && this.selected.stock <= 5 && ! this.selected.allow_backorder) return this.labels.only_left.replace(':count', this.selected.stock)
            return this.labels.in_stock
        },
    }"
>
    <div class="min-w-0">
        <div class="aspect-square overflow-hidden rounded-2xl bg-white">
            <img src="{{ $gallery[0]['url'] ?? '' }}" alt="{{ $gallery[0]['alt'] ?? $product['name'] }}" :src="{{ \Illuminate\Support\Js::from(array_column($gallery, 'url')) }}[active]" width="800" height="800" @if ($link) loading="lazy" @endif class="h-full w-full object-cover">
        </div>
        @if (count($gallery) > 1)
            <div class="mt-3 flex flex-wrap justify-center gap-3">
                @foreach ($gallery as $index => $image)
                    <button type="button" @click="active = {{ $index }}" :aria-pressed="(active === {{ $index }}).toString()" aria-label="{{ str_replace(':number', (string) ($index + 1), $messages['gallery_thumbnail']) }}" class="h-20 w-20 overflow-hidden rounded-lg border-2 bg-white" :class="active === {{ $index }} ? 'border-honey' : 'border-slate-200'">
                        <img src="{{ $image['thumb'] ?? $image['url'] }}" alt="" loading="lazy" width="80" height="80" class="h-full w-full object-cover">
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card-soft min-w-0 self-start p-5 sm:p-8">
        <{{ $headingTag }} class="text-2xl font-bold uppercase leading-snug">
            @if ($link)
                <a href="{{ $product['url'] }}" class="hover:text-clay">{{ $product['name'] }}</a>
            @else
                {{ $product['name'] }}
            @endif
        </{{ $headingTag }}>

        @if (! $link && (int) ($product['rating_count'] ?? 0) > 0)
            <p class="mt-2 text-sm">
                @include('frontend.components.rating', ['rating' => $product['rating_avg'], 'count' => $product['rating_count'], 'showCount' => true])
            </p>
        @endif

        <p class="mt-4 flex flex-wrap items-baseline gap-x-3 border-y border-slate-200 py-3">
            <span class="text-2xl font-bold text-clay" x-text="selected ? selected.price_formatted : ''">{{ $default['price_formatted'] ?? $product['price_formatted'] }}</span>
            <s class="text-base text-slate-500" x-show="hasDiscount" x-cloak x-text="selected?.compare_price_formatted"></s>
            <span class="text-base font-bold text-ink" x-show="hasDiscount" x-cloak x-text="hasDiscount ? '-' + Math.round((selected.compare_price - selected.price) / selected.compare_price * 100) + '%' : ''"></span>
        </p>

        @if ($points !== [])
            <ul class="mt-4 space-y-2 text-sm font-semibold">
                @foreach ($points as $point)
                    <li class="flex gap-2.5"><span class="mt-0.5 text-honey" aria-hidden="true">&#11042;</span>{{ $point }}</li>
                @endforeach
            </ul>
        @endif

        @if (! empty($product['short_description']))
            <p class="mt-4 text-sm leading-6 text-slate-600">{{ $product['short_description'] }}</p>
        @endif

        @if ($assurances !== [])
            <ul class="mt-4 grid gap-3 border-t border-slate-200 pt-4 text-sm sm:grid-cols-2">
                @foreach ($assurances as $icon => $assurance)
                    <li class="flex items-center gap-2.5">
                        <span class="text-clay">@include('frontend.components.icon', ['name' => $icon])</span>{{ $assurance }}
                    </li>
                @endforeach
            </ul>
        @endif

        <form action="{{ home_url('cart/items', $locale) }}" method="POST" class="mt-5 border-t border-slate-200 pt-5">
            @csrf
            <input type="hidden" name="variant_id" value="{{ $default['id'] ?? '' }}" :value="selectedId">

            @if (count($variants) > 1)
                <p id="{{ $uid }}-variants" class="text-sm font-bold">{{ $messages['select_variant'] }}</p>
                <div role="group" aria-labelledby="{{ $uid }}-variants" class="mt-2 flex flex-wrap gap-2">
                    @foreach ($variants as $variant)
                        @php $id = \Illuminate\Support\Js::from($variant['id']); @endphp
                        <button type="button" @click="selectedId = {{ $id }}; qty = 1" :aria-pressed="(String(selectedId) === String({{ $id }})).toString()" @disabled(empty($variant['in_stock'])) class="rounded-md border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-40" :class="String(selectedId) === String({{ $id }}) ? 'border-honey bg-honey font-bold text-ink' : 'border-slate-300'">{{ $variant['label'] ?: $variant['sku'] }}</button>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center rounded-full border border-slate-300">
                    <button type="button" class="px-4 py-1.5 text-lg" @click="if (qty > 1) qty--" aria-label="{{ $messages['quantity'] }} -">&minus;</button>
                    <label for="{{ $uid }}-qty" class="sr-only">{{ $messages['quantity'] }}</label>
                    <input id="{{ $uid }}-qty" type="number" name="quantity" value="1" min="1" x-model.number="qty" :max="maxQty" inputmode="numeric" class="w-12 bg-transparent text-center text-sm font-bold [appearance:textfield]">
                    <button type="button" class="px-4 py-1.5 text-lg" @click="if (qty < maxQty) qty++" aria-label="{{ $messages['quantity'] }} +">+</button>
                </div>
                <p class="text-sm font-bold" x-text="stockLabel">{{ $canBuy ? $messages['in_stock'] : $messages['out_of_stock'] }}</p>
            </div>

            <div class="mt-5 flex flex-wrap gap-3">
                <button type="submit" :disabled="! canBuy" @disabled(! $canBuy) class="btn-outline disabled:cursor-not-allowed disabled:opacity-40">{{ $messages['add_to_cart'] }}</button>
                <button type="submit" name="buy_now" value="1" :disabled="! canBuy" @disabled(! $canBuy) class="btn-primary disabled:cursor-not-allowed disabled:opacity-40">{{ $messages['buy_now'] }}</button>
            </div>
        </form>
    </div>
</div>
