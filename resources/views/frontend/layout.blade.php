@php
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $siteLogo = $siteLogo ?? null;
    $messages = $messages ?? trans('frontend');
    $navMenu = $navMenu ?? [];
    $footerSupportNav = $footerSupportNav ?? [];
    $footerPolicyNav = $footerPolicyNav ?? [];
    $cart = $cart ?? ['count' => 0, 'items' => []];
    $flash = $flash ?? [];
    $flashStyles = [
        'success' => 'border-brand bg-white text-brand',
        'error' => 'border-clay bg-white text-clay',
        'warning' => 'border-amber-600 bg-white text-amber-800',
    ];
    // Home page widgets; the blog pages have their own sidebar.
    $showSidebar = ! empty($sidebarWidgets)
        && request()->routeIs('home', '*.home')
        && (string) theme_setting('home_widgets') !== '0';

    $sectionTitle = trim($__env->yieldContent('title'));
    $documentTitle = $sectionTitle !== '' ? $sectionTitle.' · '.$siteName : $siteName;
    $sectionDescription = trim($__env->yieldContent('meta_description'));
    $metaDescription = $sectionDescription !== '' ? $sectionDescription : \App\Support\PageMeta::description();
    $canonicalUrl = $canonicalUrl ?? \App\Support\LocalizedRoutes::canonical(request());
    $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
    $sectionImage = trim($__env->yieldContent('og_image'));
    $shareImage = $sectionImage !== '' ? $sectionImage : ($siteLogo ?: \App\Support\ThemeMedia::setting('hero_image'));
    $ogImage = \App\Support\PageMeta::image($shareImage ?: \App\Support\ThemeMedia::asset('logo.svg'));
    $alternateUrls = \App\Support\LocalizedRoutes::alternates(request());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $documentTitle }}</title>
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:type" content="{{ $ogType }}">
        <meta property="og:title" content="{{ $documentTitle }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        @if ($ogImage !== '')
            <meta property="og:image" content="{{ $ogImage }}">
        @endif
        <meta property="og:locale" content="{{ \App\Support\PageMeta::ogLocale() }}">
        <meta name="twitter:card" content="{{ $ogImage !== '' ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $documentTitle }}">
        <meta name="twitter:description" content="{{ $metaDescription }}">
        @foreach ($alternateUrls as $code => $url)
            <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
        @endforeach
        <link rel="icon" href="{{ asset('images/farm-market/logo.svg') }}" type="image/svg+xml">

        {{-- Pages, including 404, must still render before the assets are built. --}}
        @if (is_file(public_path('hot')) || is_file(public_path('build/manifest.json')))
            @vite(['resources/js/frontend.js'])
        @endif

        @stack('head')
    </head>
    <body class="bg-paper font-sans text-slate-800 antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-[70] focus:bg-white focus:px-4 focus:py-2">{{ $messages['skip_to_content'] ?? 'Skip to content' }}</a>

        <div class="flex min-h-screen flex-col">
            @include('frontend.components.header')

            @if (! empty($flash['success']) || ! empty($flash['error']) || ! empty($flash['warning']))
                <div class="container-page pt-4" aria-live="polite">
                    @foreach ($flashStyles as $flashType => $flashClass)
                        @if (! empty($flash[$flashType]))
                            <div role="{{ $flashType === 'success' ? 'status' : 'alert' }}" class="mb-2 border-l-4 px-4 py-3 text-sm font-medium {{ $flashClass }}">
                                {{ $flash[$flashType] }}
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            <main id="main-content" class="min-w-0 flex-1">
                @yield('breadcrumbs')

                @hasSection('full')
                    @yield('full')
                @else
                    <div class="container-page py-10">
                        @yield('content')
                    </div>
                @endif

                @if ($showSidebar)
                    <div class="container-page border-t border-slate-200 py-10">
                        @include('frontend.components.sidebar', ['widgets' => $sidebarWidgets])
                    </div>
                @endif
            </main>

            @include('frontend.components.footer')
            @include('frontend.components.cart-drawer')
        </div>

        @stack('scripts')
    </body>
</html>
