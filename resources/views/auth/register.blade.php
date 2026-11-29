@extends('layouts.auth')

@section('title', __('Create an account'))

@section('content')
    <x-auth-card
        :title="__('Create your account')"
        :description="__('Register to keep track of your repairs and projects.')"
        :compact="true"
    >
        <form class="auth-register-form" method="POST" action="{{ route('register') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="name">{{ __('Full name') }}</label>
                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text"
                    value="{{ old('name') }}" required autocomplete="name" autofocus>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">{{ __('Email address') }}</label>
                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email"
                    value="{{ old('email') }}" required autocomplete="username">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">{{ __('Password') }}</label>
                <div class="input-group">
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                        type="password" required autocomplete="new-password">
                    <button class="btn btn-outline-primary" type="button" data-password-toggle
                        data-show-label="{{ __('Show password') }}" data-hide-label="{{ __('Hide password') }}"
                        aria-label="{{ __('Show password') }}" aria-controls="password" aria-pressed="false">
                        <span class="bi bi-eye" data-password-toggle-icon aria-hidden="true"></span>
                    </button>
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="password_confirmation">{{ __('Confirm password') }}</label>
                <div class="input-group">
                    <input class="form-control @error('password') is-invalid @enderror" id="password_confirmation"
                        name="password_confirmation" type="password" required autocomplete="new-password">
                    <button class="btn btn-outline-primary" type="button" data-password-toggle
                        data-show-label="{{ __('Show password') }}" data-hide-label="{{ __('Hide password') }}"
                        aria-label="{{ __('Show password') }}" aria-controls="password_confirmation" aria-pressed="false">
                        <span class="bi bi-eye" data-password-toggle-icon aria-hidden="true"></span>
                    </button>
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <p class="form-text mb-3">
                <span class="bi bi-envelope-check me-1" aria-hidden="true"></span>
                {{ __('We’ll send a verification link to your email before you can access your account.') }}
            </p>

            <button class="btn btn-primary w-100" type="submit">
                <span class="bi bi-person-plus me-2" aria-hidden="true"></span>{{ __('Create account') }}
            </button>
            <p class="text-center text-body-secondary small mt-4 mb-0">
                {{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a>
            </p>
        </form>

    </x-auth-card>
@endsection
