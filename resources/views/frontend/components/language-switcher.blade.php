@php
    $languages = setting('multiple_language', 'none') === 'prefix'
        ? \Digbly\Core\Models\Language::languages()
        : collect();
@endphp
@if ($languages->count() > 1)
    <nav class="flex items-center gap-2" aria-label="{{ __('frontend.language') }}">
        @foreach ($languages as $code => $language)
            <a
                href="{{ \App\Support\LocalizedRoutes::alternateUrl(request(), (string) $code) }}"
                hreflang="{{ $code }}"
                lang="{{ $code }}"
                title="{{ $language->name }}"
                @if (app()->getLocale() === $code) aria-current="true" @endif
                class="inline-flex min-h-6 min-w-6 items-center justify-center px-0.5 text-xs uppercase tracking-widest {{ app()->getLocale() === $code ? 'font-bold underline underline-offset-4' : 'opacity-70 hover:opacity-100' }}"
            >{{ $code }}</a>
        @endforeach
    </nav>
@endif
