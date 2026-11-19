@extends('layouts.app')

@section('header')
    <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('My Profile') }}
            </h2>
            <a href="{{ route('profile.edit') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-bold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                {{ __('Edit Profile') }}
            </a>
        </div>
@endsection

@section('content')
<div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            {{-- Tarjeta de usuario --}}
            <div class="bg-white shadow sm:rounded-lg p-6 flex items-center gap-6">
                <div class="w-20 h-20 rounded-full bg-indigo-100 flex items-center justify-center text-3xl font-bold text-indigo-600">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-gray-900">{{ $user->name }}</h3>
                    <p class="text-gray-500">{{ $user->email }}</p>
                    @if($user->phone)
                        <p class="text-gray-500 text-sm">{{ $user->phone }}</p>
                    @endif
                    <span class="mt-2 inline-block px-3 py-1 text-xs font-semibold rounded-full
                        {{ $user->hasRole('admin') ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                        {{ $user->roleLabel() }}@if($user->branch) · {{ $user->branch->name }}@endif
                    </span>
                </div>
                <div class="ml-auto grid grid-cols-2 gap-6 text-center">
                    <div>
                        <p class="text-3xl font-bold text-indigo-600">{{ $user->rentals->count() }}</p>
                        <p class="text-sm text-gray-500">{{ __('Rentals') }}</p>
                    </div>
                    <div>
                        <p class="text-3xl font-bold text-pink-500">{{ $user->favouriteCars->count() }}</p>
                        <p class="text-sm text-gray-500">{{ __('Favourites') }}</p>
                    </div>
                </div>
            </div>

            {{-- Mis reservas --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-gray-800">{{ __('My rentals') }}</h3>
                    <a href="{{ route('rentals.index') }}"
                       class="inline-flex items-center px-3 py-2 bg-indigo-600 text-white text-xs font-bold uppercase rounded-md hover:bg-indigo-700 transition">
                        {{ __('See all') }}
                    </a>
                </div>

                @if($user->rentals->isEmpty())
                    <p class="text-gray-500 text-center py-8">{{ __("You don't have any rentals yet.") }}</p>
                @else
                    <div class="divide-y divide-gray-100 text-sm">
                        @foreach($user->rentals->take(5) as $rental)
                            <div class="flex flex-wrap justify-between gap-2 py-3">
                                <span class="font-semibold text-gray-800">{{ $rental->car->maker->name ?? '' }} {{ $rental->car->model->name ?? '' }}</span>
                                <span class="text-gray-500">{{ $rental->start_date->format('d/m/Y') }} → {{ $rental->end_date->format('d/m/Y') }}</span>
                                <span class="text-gray-500">{{ __(\App\Models\Rental::STATUSES[$rental->status] ?? $rental->status) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Mis favoritos --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-6">{{ __('My Favourites') }}</h3>

                @if($user->favouriteCars->isEmpty())
                    <p class="text-gray-500 text-center py-8">{{ __("You haven't saved any favourites yet.") }}</p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($user->favouriteCars as $car)
                            <x-car-card :car="$car" />
                        @endforeach
                    </div>
                @endif
            </div>

        </div>
    </div>
@endsection
