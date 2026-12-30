@extends('frontend.layout')

@php
    $siteName = $siteName ?? app(\App\Support\BrandData::class)->name();
    $pageTitle = match (true) {
        request()->routeIs('login', '*.login') => __('frontend.auth_sign_in'),
        request()->routeIs('register', '*.register') => __('frontend.auth_create_account'),
        request()->routeIs('password.request', '*.password.request') => __('frontend.auth_reset_password'),
        request()->routeIs('password.reset', '*.password.reset') => __('frontend.auth_new_password'),
        request()->routeIs('verification.notice') => __('frontend.auth_verify_email'),
        default => $title ?? $siteName,
    };
@endphp

@section('title'){{ $pageTitle }}@endsection

@push('head')
    @do_action('auth.head')
@endpush

@section('content')
    <div class="mx-auto w-full max-w-md">
        <div class="mb-6 text-center">
            <img src="{{ ($siteLogo ?? null) ?: asset('images/farm-market/logo.svg') }}" alt="" width="56" height="56" class="mx-auto h-14 w-auto">
            <p class="mt-2 text-sm font-bold uppercase tracking-[0.2em] text-clay">{{ $siteName }}</p>
            <h1 class="mt-2 text-3xl font-bold leading-tight text-ink">{{ $pageTitle }}</h1>
            @hasSection('auth-subtitle')
                <p class="mt-2 text-sm leading-6 text-slate-500">@yield('auth-subtitle')</p>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-[0_8px_30px_rgba(42,38,34,0.08)] sm:p-8">
            @yield('auth-body')
        </div>
    </div>
@endsection

@push('scripts')
    @do_action('auth.footer')
@endpush
