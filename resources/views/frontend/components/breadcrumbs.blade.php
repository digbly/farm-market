<nav aria-label="{{ __('frontend.breadcrumb') }}">
    <ol class="container-page flex flex-wrap items-center gap-2.5 py-4 text-sm">
        <li><a href="{{ home_url() }}" class="hover:text-clay">{{ __('frontend.home') }}</a></li>
        @foreach ($crumbs ?? [] as $label => $url)
            <li aria-hidden="true" class="text-slate-400">/</li>
            <li><a href="{{ $url }}" class="hover:text-clay">{{ $label }}</a></li>
        @endforeach
        <li aria-hidden="true" class="text-slate-400">/</li>
        <li aria-current="page" class="min-w-0 truncate text-clay">{{ $title }}</li>
    </ol>
</nav>
