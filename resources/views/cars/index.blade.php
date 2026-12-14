@extends('layouts.app')

@section('title', __('Fleet') . ' — Segunda Marcha')

@section('header')
<div class="flex items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">{{ __('Fleet') }}</h1>
        <p class="text-gray-400 text-sm mt-0.5">{{ __('Vehicles, rates and availability by branch') }}</p>
    </div>
    @can('create', \App\Models\Car::class)
        <a href="{{ route('cars.create') }}" class="btn-primary-sm font-bold text-xs sm:text-sm">
            {{ __('+ Add vehicle') }}
        </a>
    @endcan
</div>
@endsection

@section('content')

<livewire:car-search context="fleet" />

@endsection
