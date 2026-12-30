@extends('auth::layouts.auth')

@php
    $inputClass = 'w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20';
    $labelClass = 'mb-1.5 block text-sm font-semibold text-ink';
@endphp

@section('auth-subtitle'){{ __('frontend.auth_reset_subtitle') }}@endsection

@section('auth-body')
    @if (session('success'))
        <div class="space-y-5 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-sand text-clay">
                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="m8.5 12.5 2.5 2.5 4.5-5" /></svg>
            </div>
            <p class="text-sm leading-6 text-slate-600">{{ __('frontend.auth_check_email') }}</p>
            <a href="{{ \App\Support\AuthRoutes::url('password.request') }}" class="btn-primary w-full">{{ __('frontend.auth_send_another') }}</a>
            <div class="pt-1">
                <a href="{{ \App\Support\AuthRoutes::url('login') }}" class="inline-flex min-h-6 items-center gap-2 text-sm font-semibold text-clay hover:underline">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" /></svg>
                    {{ __('frontend.auth_back_to_login') }}
                </a>
            </div>
        </div>
    @else
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-clay/30 bg-sand px-4 py-3 text-sm text-clay" role="alert">
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ \App\Support\AuthRoutes::url('password.email') }}" class="space-y-4" novalidate>
            @csrf
            <div>
                <label for="forgot-email" class="{{ $labelClass }}">{{ __('frontend.auth_email') }}</label>
                <input id="forgot-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="{{ __('frontend.auth_email_placeholder') }}" class="{{ $inputClass }} @error('email') border-clay @enderror">
                @error('email')
                    <p class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-primary w-full">{{ __('frontend.auth_send_reset') }}</button>
        </form>

        <div class="pt-5 text-center">
            <a href="{{ \App\Support\AuthRoutes::url('login') }}" class="inline-flex min-h-6 items-center gap-2 text-sm font-semibold text-clay hover:underline">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6" /></svg>
                {{ __('frontend.auth_back_to_login') }}
            </a>
        </div>
    @endif
@endsection
