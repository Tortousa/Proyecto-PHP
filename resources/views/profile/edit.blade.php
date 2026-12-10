@extends('layouts.app')

@section('title', __('Settings') . ' — Segunda Marcha')

@section('header')
    <div>
        <h1 class="text-2xl font-bold text-white">{{ __('Settings') }}</h1>
        <p class="text-gray-400 text-sm mt-0.5">{{ __('Manage account and password') }}</p>
    </div>
@endsection

@section('content')

    <div class="max-w-2xl mx-auto space-y-6">

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ __('Personal information') }}</h2>
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="text-base font-bold text-gray-900 mb-5">{{ __('Change password') }}</h2>
            @include('profile.partials.update-password-form')
        </div>

        <div class="bg-red-50 border border-red-100 rounded-2xl p-6">
            <h2 class="text-base font-bold text-red-700 mb-1">{{ __('Danger zone') }}</h2>
            <p class="text-sm text-red-500 mb-5">{{ __('This action is irreversible. All your data, including your rentals, will be deleted.') }}</p>
            @include('profile.partials.delete-user-form')
        </div>

    </div>

@endsection
