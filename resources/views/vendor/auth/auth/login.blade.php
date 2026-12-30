@extends('auth::layouts.auth')

@php
    $inputClass = 'w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20';
    $labelClass = 'mb-1.5 block text-sm font-semibold text-ink';
@endphp

@section('auth-subtitle'){{ __('frontend.auth_sign_in_subtitle') }}@endsection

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

    <form method="POST" action="{{ \App\Support\AuthRoutes::url('login.attempt') }}" class="space-y-4" x-data="{ showPassword: false }" novalidate>
        @csrf
        <input type="hidden" name="redirect" value="{{ old('redirect', $redirect ?? '') }}">

        <div>
            <label for="login-email" class="{{ $labelClass }}">{{ __('frontend.auth_email') }}</label>
            <input id="login-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="{{ __('frontend.auth_email_placeholder') }}" class="{{ $inputClass }} @error('email') border-clay @enderror">
            @error('email')
                <p class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="login-password" class="{{ $labelClass }}">{{ __('frontend.auth_password') }}</label>
            <div class="relative">
                <input id="login-password" type="password" name="password" required autocomplete="current-password" :type="showPassword ? 'text' : 'password'" class="{{ $inputClass }} pr-12 @error('password') border-clay @enderror">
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
            @error('password')
                <p class="mt-1 text-xs font-medium text-clay" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex min-h-6 cursor-pointer items-center gap-2 text-sm text-slate-700">
                <input type="hidden" name="remember" value="0">
                <input type="checkbox" name="remember" value="1" @checked(old('remember', true)) class="h-4 w-4 accent-clay">
                <span>{{ __('frontend.auth_remember') }}</span>
            </label>
            <a href="{{ \App\Support\AuthRoutes::url('password.request') }}" class="inline-flex min-h-6 items-center text-sm font-semibold text-clay hover:underline">{{ __('frontend.auth_forgot_password') }}</a>
        </div>

        @do_action('auth.login.form')

        <button type="submit" class="btn-primary w-full">{{ __('frontend.auth_sign_in') }}</button>
    </form>

    @if (! empty($providers))
        <div class="mt-6">
            <p class="mb-3 text-center text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('frontend.auth_or_continue_with') }}</p>
            <div class="grid grid-cols-2 gap-3">
                @foreach ($providers as $provider)
                    @php
                        $providerParams = ['driver' => $provider['value']];
                        if (! empty($redirect)) {
                            $providerParams['redirect'] = $redirect;
                        }
                    @endphp
                    <a href="{{ route('social.redirect', $providerParams) }}" class="inline-flex min-h-10 items-center justify-center rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-clay hover:text-clay">{{ $provider['label'] }}</a>
                @endforeach
            </div>
        </div>
    @endif

    <p class="pt-5 text-center text-sm text-slate-600">
        {{ __('frontend.auth_no_account') }}
        <a href="{{ \App\Support\AuthRoutes::url('register') }}" class="inline-flex min-h-6 items-center font-semibold text-clay hover:underline">{{ __('frontend.auth_create_account') }}</a>
    </p>
@endsection
