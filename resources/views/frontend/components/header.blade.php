@php
    $messages = $messages ?? trans('frontend');
    $navMenu = $navMenu ?? [];
    $cartCount = (int) ($cart['count'] ?? 0);
    $announcement = \App\Support\StoreContent::text('announcement');
    $hotline = (string) theme_setting('hotline');
    $navLink = 'inline-block py-7 text-sm font-bold text-white transition-colors hover:text-honey';
    $dropLink = 'block whitespace-nowrap py-2 text-sm text-slate-700 hover:text-clay';
    $mobileLink = 'block border-b border-white/10 py-3 text-sm font-bold text-white';
    $iconButton = 'relative text-white transition-colors hover:text-honey';
@endphp
<div x-data="{ menu: false, search: false }" @keydown.escape.window="menu = false; search = false" class="contents">
    @if ($announcement !== '')
        <div class="honeycomb">
            <div class="container-page flex items-center justify-center gap-3 py-2 text-center">
                <img src="{{ asset('images/farm-market/bee.svg') }}" alt="" width="32" height="32" class="hidden h-8 w-8 sm:block">
                <p class="text-xs font-bold uppercase tracking-wide text-ink sm:text-lg">{{ $announcement }}</p>
            </div>
        </div>
    @endif

    <header class="sticky top-0 z-40 bg-brand text-white">
        <div class="container-page grid min-h-20 grid-cols-[1fr_auto] items-center gap-4 lg:grid-cols-[1fr_auto_1fr]">
            <nav class="hidden items-center gap-7 lg:flex" aria-label="{{ $messages['nav_primary'] }}">
                @foreach ($navMenu as $item)
                    @if (! empty($item['children']))
                        <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @focusin="open = true" @focusout="if (! $el.contains($event.relatedTarget)) open = false" @keydown.escape.window="open = false">
                            @include('frontend.components.nav-link', ['item' => $item, 'class' => $navLink])
                            <span class="text-[10px]" aria-hidden="true">&#9662;</span>
                            <div x-show="open" x-cloak class="absolute left-0 top-full z-50 min-w-56 rounded-b-xl border-t-4 border-honey bg-white px-5 py-3 shadow-xl">
                                @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $dropLink])
                            </div>
                        </div>
                    @else
                        @include('frontend.components.nav-link', ['item' => $item, 'class' => $navLink])
                    @endif
                @endforeach
            </nav>

            <a href="{{ home_url() }}" class="flex min-w-0 items-center gap-2 py-2 lg:flex-col lg:gap-0.5">
                <img src="{{ $siteLogo ?: asset('images/farm-market/logo.svg') }}" alt="" width="44" height="44" class="h-11 w-auto shrink-0">
                <span class="min-w-0 text-xs font-bold uppercase leading-tight text-honey sm:tracking-widest">{{ $siteName }}</span>
            </a>

            <div class="flex items-center justify-end gap-4">
                @if ($hotline !== '')
                    <p class="hidden text-sm font-bold uppercase xl:block">{{ __('frontend.hotline') }}: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="inline-flex min-h-6 items-center text-honey">{{ $hotline }}</a></p>
                @endif

                @include('frontend.components.language-switcher')

                @if (Route::has('login'))
                    <a href="{{ \App\Support\AuthRoutes::url('login') }}" class="{{ $iconButton }} hidden sm:block" aria-label="{{ $messages['login'] }}">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4" /><path d="M4 21c0-4.5 3.500-7 8-7s8 2.500 8 7" /></svg>
                    </a>
                @endif
                <button type="button" class="{{ $iconButton }}" @click="search = ! search; if (search) $nextTick(() => $refs.query.focus())" :aria-expanded="search.toString()" aria-controls="header-search-panel" aria-label="{{ $messages['search'] }}">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.500-3.500" /></svg>
                </button>
                <button type="button" @click="$dispatch('open-cart')" class="{{ $iconButton }}" aria-label="{{ $messages['cart_title'] }} ({{ $cartCount }})">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="20" r="1.500" /><circle cx="18" cy="20" r="1.500" /><path d="M2 3h3l2.500 12h11.500l2-8H6" /></svg>
                    <span class="absolute -right-2.5 -top-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-honey px-1 text-[10px] font-bold text-ink">{{ $cartCount }}</span>
                </button>
                <button type="button" class="{{ $iconButton }} ml-1 lg:hidden" @click="menu = ! menu" :aria-expanded="menu.toString()" aria-controls="mobile-menu" aria-label="{{ $messages['toggle_menu'] }}">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 7h16M7 12h13M4 17h16" /></svg>
                </button>
            </div>
        </div>

        <div id="header-search-panel" x-show="search" x-cloak class="border-t border-white/10">
            <form action="{{ home_url('search') }}" method="get" role="search" class="container-page flex gap-2 py-3">
                <label for="header-search" class="sr-only">{{ $messages['search'] }}</label>
                <input x-ref="query" id="header-search" type="search" name="q" value="{{ request()->query('q', '') }}" placeholder="{{ $messages['search_placeholder'] }}" class="min-w-0 flex-1 rounded-full bg-white px-5 py-2.5 text-sm text-ink">
                <button type="submit" class="btn-primary">{{ $messages['search'] }}</button>
            </form>
        </div>

        <div id="mobile-menu" x-show="menu" x-cloak class="max-h-[75vh] overflow-y-auto border-t border-white/10 lg:hidden">
            <nav class="container-page py-2" aria-label="{{ $messages['menu'] }}">
                @forelse ($navMenu as $item)
                    @include('frontend.components.nav-link', ['item' => $item, 'class' => $mobileLink])
                    @if (! empty($item['children']))
                        <div class="pl-4">
                            @include('frontend.components.nav-dropdown-items', ['items' => $item['children'], 'class' => $mobileLink])
                        </div>
                    @endif
                @empty
                    <p class="py-3 text-sm">{{ $messages['no_menu_items'] }}</p>
                @endforelse
                @if (Route::has('login'))
                    <a href="{{ \App\Support\AuthRoutes::url('login') }}" class="{{ $mobileLink }}">{{ $messages['login'] }}</a>
                @endif
                @if ($hotline !== '')
                    <p class="py-3 text-sm">{{ __('frontend.hotline') }}: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}" class="font-bold text-honey">{{ $hotline }}</a></p>
                @endif
            </nav>
        </div>
    </header>

    {{-- Floating basket tab on the right edge; hidden on narrow screens where the sticky header cart handles it. --}}
    <button type="button" @click="$dispatch('open-cart')" class="fixed right-0 top-48 z-30 hidden items-center gap-1 rounded-l-full bg-honey py-3 pl-4 pr-3 text-ink shadow-lg sm:flex" aria-label="{{ $messages['cart_title'] }} ({{ $cartCount }})">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="20" r="1.500" /><circle cx="18" cy="20" r="1.500" /><path d="M2 3h3l2.500 12h11.500l2-8H6" /></svg>
        <span class="flex h-4 min-w-4 items-center justify-center rounded-full bg-white px-1 text-[10px] font-bold">{{ $cartCount }}</span>
    </button>
</div>
