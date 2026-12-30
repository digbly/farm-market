@extends('auth::layouts.auth')

@section('auth-subtitle'){{ __('frontend.auth_verify_message', ['email' => $email ?? '']) }}@endsection

@section('auth-body')
    <div class="space-y-5 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-sand text-clay">
            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3 7 9 6 9-6" /></svg>
        </div>
        <a href="{{ admin_url() }}" class="btn-primary w-full">{{ __('frontend.auth_continue') }}</a>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn-outline w-full">{{ __('frontend.auth_resend_verification') }}</button>
        </form>
    </div>
@endsection
