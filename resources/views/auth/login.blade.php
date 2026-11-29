@extends('layouts.guest')

@section('content')
<!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <x-form-input name="email" :label="__('Email')" type="email" :required="true" autofocus autocomplete="username" />
        <x-form-input name="password" :label="__('Password')" type="password" :required="true" autocomplete="current-password" />
        <x-form-checkbox name="remember" id="remember_me" :label="__('Remember me')" />

        <div class="flex items-center justify-end">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
@endsection
