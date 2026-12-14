@extends('layouts.app')

@section('title', __('Dashboard') . ' — Segunda Marcha')

@section('header')
<div class="flex items-center justify-between gap-4">
    <div>
        <p class="text-gray-500 text-xs uppercase tracking-wider font-semibold mb-0.5">{{ __('Welcome') }}</p>
        <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
            {{ explode(' ', Auth::user()->name)[0] }}<span class="text-yellow-400">.</span>
        </h1>
        <p class="text-gray-400 text-sm mt-0.5">{{ __('Vehicles available to rent') }}</p>
    </div>
    {{-- Cada botón solo aparece si la policy deja usarlo (mismas reglas que comprueba el servidor) --}}
    <div class="flex gap-2">
        @can('create', \App\Models\Car::class)
            <a href="{{ route('cars.create') }}" class="btn-primary-sm font-bold text-xs">
                {{ __('+ Add vehicle') }}
            </a>
        @endcan
    </div>
</div>
@endsection

@section('content')

<livewire:car-search context="dashboard" />

{{-- ── FAVORITOS ── --}}
<div class="mt-12">
    <div class="card p-6">
        <livewire:favourites-list />
    </div>
</div>

@endsection
