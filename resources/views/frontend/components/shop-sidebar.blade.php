@php
    $heading = 'text-sm font-bold uppercase text-ink';
    $linkClass = 'block w-full py-3 text-sm hover:text-clay';
    $menu = $sidebarMenu ?? [];

    if ($menu === []) {
        $menu = array_map(fn (array $category) => ['label' => $category['name'], 'url' => $category['url'], 'children' => $category['children']], $sidebarCategories ?? []);
    }
@endphp
<aside class="space-y-10" aria-label="{{ __('frontend.product_categories') }}">
    <nav aria-label="{{ __('frontend.product_categories') }}">
        <h2 class="{{ $heading }}">{{ __('frontend.product_categories') }}</h2>
        <ul class="mt-2 divide-y divide-dashed divide-slate-300">
            @foreach ($menu as $item)
                <li x-data="{ open: false }">
                    <div class="flex items-center gap-2">
                        @include('frontend.components.nav-link', ['item' => $item, 'class' => $linkClass])
                        @if (! empty($item['children']))
                            <button type="button" class="px-2 py-2 text-lg" @click="open = ! open" :aria-expanded="open.toString()" aria-label="{{ __('frontend.toggle_submenu', ['name' => $item['label']]) }}">&rsaquo;</button>
                        @endif
                    </div>
                    @if (! empty($item['children']))
                        <div x-show="open" x-cloak class="pb-2 pl-4">
                            @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => 'block py-1.5 text-sm text-slate-600 hover:text-clay'])
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>

    @if (! empty($bestSellers))
        <section>
            <h2 class="{{ $heading }}">{{ __('frontend.best_sellers') }}</h2>
            <ul class="mt-4 space-y-4">
                @foreach ($bestSellers as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="group flex gap-3">
                            <img src="{{ $item['image']['url'] ?? '' }}" alt="" loading="lazy" width="72" height="72" class="h-[4.5rem] w-[4.5rem] shrink-0 rounded-lg object-cover">
                            <span class="min-w-0 text-sm">
                                <span class="block font-semibold group-hover:text-clay">{{ $item['name'] }}</span>
                                <span class="font-bold text-clay">{{ $item['price_formatted'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</aside>
