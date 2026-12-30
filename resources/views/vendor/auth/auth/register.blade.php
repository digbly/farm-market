@extends('auth::layouts.auth')

@php
    $inputClass = 'w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20';
    $labelClass = 'mb-1.5 block text-sm font-semibold text-ink';
@endphp

@section('auth-subtitle'){{ __('frontend.auth_create_account_subtitle') }}@endsection

@section('auth-body')
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-clay/30 bg-sand px-4 py-3 text-sm text-clay" role="alert">
            <ul class="list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ \App\Support\AuthRoutes::url('register') }}" class="space-y-4" x-data="{ showPassword: false }" novalidate>
        @csrf

        <div>
            <label for="register-name" class="{{ $labelClass }}">{{ __('frontend.auth_full_name') }}</label>
            <input id="register-name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" class="{{ $inputClass }} @error('name') border-clay @enderror">
            @error('name')
                <p class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="register-email" class="{{ $labelClass }}">{{ __('frontend.auth_email') }}</label>
            <input id="register-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="{{ __('frontend.auth_email_placeholder') }}" class="{{ $inputClass }} @error('email') border-clay @enderror">
            @error('email')
                <p class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="register-password" class="{{ $labelClass }}">{{ __('frontend.auth_password') }}</label>
            <div class="relative">
                <input id="register-password" type="password" name="password" required autocomplete="new-password" minlength="8" :type="showPassword ? 'text' : 'password'" class="{{ $inputClass }} pr-12 @error('password') border-clay @enderror">
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-pressed="showPassword.toString()"
                    :aria-label="showPassword ? '{{ __('frontend.auth_hide_password') }}' : '{{ __('frontend.auth_show_password') }}'"
                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-500 transition-colors hover:text-ink"
                >
                    <svg x-show="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" /><circle cx="12" cy="12" r="3" /></svg>
                    <svg x-show="showPassword" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18" /><path d="M10.6 5.1A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a17.8 17.8 0 0 1-3.2 4.4" /><path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.9 0 3.6-.6 5.1-1.5" /><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" /></svg>
                </button>
            </div>
            <p class="mt-1 text-xs text-slate-500">{{ __('frontend.auth_password_hint') }}</p>
            @error('password')
                <p class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="register-password-confirmation" class="{{ $labelClass }}">{{ __('frontend.auth_confirm_password') }}</label>
            <input id="register-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password" :type="showPassword ? 'text' : 'password'" class="{{ $inputClass }}">
        </div>

        @do_action('auth.register.form')

        <button type="submit" class="btn-primary w-full">{{ __('frontend.auth_create_account') }}</button>
    </form>

    <p class="pt-5 text-center text-sm text-slate-600">
        {{ __('frontend.auth_have_account') }}
        <a href="{{ \App\Support\AuthRoutes::url('login') }}" class="inline-flex min-h-6 items-center font-semibold text-clay hover:underline">{{ __('frontend.auth_sign_in') }}</a>
    </p>
@endsection
