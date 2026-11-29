@extends('layouts.guest')

@section('content')
<form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-form-input name="email" :label="__('Email')" type="email" :value="$request->email" :required="true" autofocus autocomplete="username" />
        <x-form-input name="password" :label="__('Password')" type="password" :required="true" autocomplete="new-password" />
        <x-form-input name="password_confirmation" :label="__('Confirm Password')" type="password" :required="true" autocomplete="new-password" />

        <div class="flex items-center justify-end">
            <x-primary-button>
                {{ __('Reset Password') }}
            </x-primary-button>
        </div>
    </form>
@endsection
