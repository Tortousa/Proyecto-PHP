@extends('layouts.app')

@section('title', $user->name . ' — Admin')

@section('header')
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-yellow-400 flex items-center justify-center text-gray-900 font-black text-xl">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div>
                <h1 class="text-2xl font-bold text-white">{{ $user->name }}</h1>
                <p class="text-gray-400 text-sm">{{ $user->email }}</p>
            </div>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.users.edit', $user) }}"
               class="px-4 py-2 bg-yellow-400 hover:bg-yellow-300 text-gray-900 text-sm font-bold rounded-lg transition">
                {{ __('Edit') }}
            </a>
            <a href="{{ route('admin.users.index') }}"
               class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm font-semibold rounded-lg transition">
                ← {{ __('Back') }}
            </a>
        </div>
    </div>
@endsection

@section('content')

    {{-- Estadísticas --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 text-center">
            <p class="text-3xl font-black text-gray-900">{{ $user->rentals->count() }}</p>
            <p class="text-sm text-gray-400 mt-1">{{ __('Rentals') }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 text-center">
            <p class="text-3xl font-black text-yellow-400">{{ $user->favouriteCars->count() }}</p>
            <p class="text-sm text-gray-400 mt-1">{{ __('Favourites') }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 text-center">
            <span class="inline-flex px-3 py-1.5 text-sm font-bold rounded-full
                {{ $user->hasRole('admin') ? 'bg-gray-900 text-yellow-400' : 'bg-gray-100 text-gray-600' }}">
                {{ $user->roleLabel() }}
            </span>
            <p class="text-sm text-gray-400 mt-2">{{ $user->branch->name ?? __('Role') }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 text-center">
            <p class="text-lg font-bold text-gray-900">{{ $user->created_at->format('d/m/Y') }}</p>
            <p class="text-sm text-gray-400 mt-1">{{ __('Registered') }}</p>
        </div>
    </div>

    {{-- Reservas del usuario --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
        <h2 class="text-lg font-bold text-gray-900 mb-5">{{ __('Rentals') }}</h2>
        @if($user->rentals->isEmpty())
            <p class="text-center text-gray-400 py-8">{{ __('This user has no rentals.') }}</p>
        @else
            <div class="divide-y divide-gray-100 text-sm">
                @foreach($user->rentals as $rental)
                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <span class="font-semibold text-gray-800">{{ $rental->car->maker->name ?? '' }} {{ $rental->car->model->name ?? '' }}</span>
                        <span class="text-gray-500">{{ $rental->start_date->format('d/m/Y') }} → {{ $rental->end_date->format('d/m/Y') }}</span>
                        <span class="text-gray-500">{{ __(\App\Models\Rental::STATUSES[$rental->status] ?? $rental->status) }}</span>
                        <span class="font-semibold">{{ number_format($rental->total_price, 2, ',', '.') }} €</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Favoritos --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-5">{{ __('Favourite cars') }}</h2>
        @if($user->favouriteCars->isEmpty())
            <p class="text-center text-gray-400 py-8">{{ __('This user has no favourites.') }}</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($user->favouriteCars as $car)
                    <x-car-card :car="$car" />
                @endforeach
            </div>
        @endif
    </div>

@endsection
