@extends('layouts.guest')

@section('content')
<form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <x-form-input name="name" :label="__('Name')" :required="true" autofocus autocomplete="name" />
        <x-form-input name="email" :label="__('Email')" type="email" :required="true" autocomplete="username" />
        <x-form-input name="phone" :label="__('Phone')" type="tel" :required="true" autocomplete="tel" />
        <x-form-input name="password" :label="__('Password')" type="password" :required="true" autocomplete="new-password" />
        <x-form-input name="password_confirmation" :label="__('Confirm Password')" type="password" :required="true" autocomplete="new-password" />

        <div class="flex items-center justify-end">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
@endsection
