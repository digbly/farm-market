@php
    $messages = $messages ?? trans('frontend');
    $product = $product ?? [];
    $imageUrl = $product['image']['url'] ?? '';
    $imageAlt = ($product['image']['alt'] ?? null) ?: ($product['name'] ?? '');
    $inStock = (bool) ($product['in_stock'] ?? false);
    $singleVariant = $inStock
        && (int) ($product['variants_count'] ?? 0) === 1
        && ! empty($product['default_variant_id'])
        && ($product['default_variant_in_stock'] ?? true);
    $productName = $product['name'] ?? '';
    $productUrl = $product['url'] ?? '#';
    $discount = ! empty($product['on_sale']) ? (int) ($product['discount_percent'] ?? 0) : 0;
@endphp
<article class="group flex h-full flex-col overflow-hidden rounded-2xl bg-white text-center transition-shadow hover:shadow-[0_8px_30px_rgba(42,38,34,0.12)]">
    <div class="relative overflow-hidden rounded-2xl bg-sand">
        <a href="{{ $productUrl }}" class="block aspect-square" aria-label="{{ $productName }}">
            @if ($imageUrl !== '')
                <img src="{{ $imageUrl }}" alt="{{ $imageAlt }}" width="600" height="600" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
            @endif
        </a>

        @if (! $inStock)
            <span class="pointer-events-none absolute right-2 top-2 rounded-full bg-ink px-3 py-1 text-[11px] font-bold uppercase text-white">{{ $messages['out_of_stock'] }}</span>
        @endif

        @if ($singleVariant)
            <form action="{{ home_url('cart/items') }}" method="POST" class="absolute bottom-2 right-2">
                @csrf
                <input type="hidden" name="variant_id" value="{{ $product['default_variant_id'] }}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" aria-label="{{ $messages['add_to_cart'].' - '.$productName }}" title="{{ $messages['add_to_cart'] }}" class="flex h-10 w-10 items-center justify-center rounded-full bg-honey text-2xl leading-none text-ink shadow hover:bg-ink hover:text-white">+</button>
            </form>
        @endif
    </div>

    <h3 class="mt-3 px-2 text-sm leading-6 text-ink sm:text-base"><a href="{{ $productUrl }}" class="hover:text-clay">{{ $productName }}</a></h3>
    <p class="mt-1 flex flex-wrap items-baseline justify-center gap-x-2.5 px-2 pb-3">
        @if ($discount > 0)
            <span class="text-sm font-bold text-ink">-{{ $discount }}%</span>
        @endif
        <span class="text-lg font-bold text-ink">{{ $product['price_formatted'] ?? '' }}</span>
        @if (! empty($product['compare_price_formatted']))
            <s class="text-xs text-slate-500">{{ $product['compare_price_formatted'] }}</s>
        @endif
    </p>
</article>
