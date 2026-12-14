@extends('layouts.app')

@section('title', ($car->maker->name ?? '') . ' ' . ($car->model->name ?? '') . ' — Segunda Marcha')

@section('header')
<div class="flex items-center justify-between gap-4">
    <div class="min-w-0">
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('home') }}#catalogo"
               class="text-gray-500 hover:text-white transition-colors duration-150 flex items-center gap-1 text-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                {{ __('Back') }}
            </a>
        </div>
        <h1 class="text-2xl sm:text-3xl font-black text-white truncate tracking-tight">
            {{ $car->maker->name ?? '—' }} {{ $car->model->name ?? '—' }}
        </h1>
        <p class="text-gray-400 text-sm mt-0.5 flex items-center gap-2">
            <span>{{ $car->year }}</span>
            <span class="text-gray-700">·</span>
            <span>{{ number_format($car->mileage) }} km</span>
            @if($car->fuelType)
                <span class="text-gray-700">·</span>
                <span>{{ __($car->fuelType->name) }}</span>
            @endif
            @if($car->city)
                <span class="text-gray-700">·</span>
                <span>{{ $car->city->name }}</span>
            @endif
        </p>
    </div>
    <div class="shrink-0 text-right">
        <p class="text-xs text-gray-500 uppercase tracking-wider font-medium">{{ __('From') }}</p>
        <p class="price-tag-lg">{{ number_format($car->daily_rate, 2, ',', '.') }} € <span class="text-sm font-medium text-gray-400">/ {{ __('day') }}</span></p>
    </div>
</div>
@endsection

@section('content')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-7">

    {{-- ── COLUMNA PRINCIPAL ────────────────────────────────────────────── --}}
    <div class="lg:col-span-2 space-y-6">

        {{-- Imagen principal --}}
        <div class="card overflow-hidden aspect-video min-h-52 flex items-center justify-center bg-gray-100">
            @if($car->primaryImage)
                <img src="{{ $car->primaryImage->url }}"
                     alt="{{ $car->maker->name }} {{ $car->model->name }}"
                     class="w-full h-full object-cover">
            @else
                <div class="flex flex-col items-center gap-3 text-gray-300">
                    <svg class="h-16 w-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <p class="text-sm">{{ __('No photos') }}</p>
                </div>
            @endif
        </div>
        @if($car->primaryImage?->isPlaceholder())
            <p class="!mt-2 text-xs text-gray-500">{{ __('Reference photo: the actual vehicle may differ in colour or version.') }}</p>
        @endif

        {{-- Ficha técnica --}}
        <div class="card p-6">
            <h2 class="font-bold text-gray-900 text-base mb-5 yellow-line">{{ __('Vehicle data') }}</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach([
                    [__('Make'),     $car->maker->name ?? '—'],
                    [__('Model'),     $car->model->name ?? '—'],
                    [__('Year'),      $car->year],
                    [__('Mileage'),   number_format($car->mileage) . ' km'],
                    [__('Fuel type'), __($car->fuelType->name ?? '—')],
                    [__('Vehicle type'), __($car->carType->name ?? '—')],
                ] as [$label, $value])
                <div class="data-cell">
                    <p class="data-label">{{ $label }}</p>
                    <p class="data-value">{{ $value }}</p>
                </div>
                @endforeach

            </div>
        </div>

        {{-- Equipamiento de serie (Car n:n Feature) --}}
        @if($car->features->isNotEmpty())
        <div class="card p-6">
            <h2 class="font-bold text-gray-900 text-base mb-4 yellow-line">{{ __('Equipment') }}</h2>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm text-gray-700">
                @foreach($car->features as $feature)
                    <li class="flex items-center gap-2">
                        <span class="text-yellow-500">✓</span> {{ __($feature->name) }}
                    </li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Descripción --}}
        @if($car->description)
        <div class="card p-6">
            <h2 class="font-bold text-gray-900 text-base mb-4 yellow-line">{{ __('Description') }}</h2>
            <p class="text-gray-600 leading-relaxed text-sm">{{ $car->description }}</p>
        </div>
        @endif
    </div>

    {{-- ── SIDEBAR ──────────────────────────────────────────────────────── --}}
    <div class="space-y-5">

        {{-- Tarifa y reserva --}}
        <div class="card p-6">
            <p class="text-gray-500 text-xs uppercase tracking-wider font-semibold mb-1">{{ __('Daily rate') }}</p>
            <p class="price-tag-lg">{{ number_format($car->daily_rate, 2, ',', '.') }} €</p>
            <p class="text-xs text-gray-500 mt-1">{{ __('Deposit') }}: {{ number_format($car->deposit, 2, ',', '.') }} € · {{ __('refundable, not included in the price') }}</p>

            @auth
                @can('create', \App\Models\Rental::class)
                    @if(!$car->isBookable())
                        <p class="mt-4 text-sm text-gray-500">{{ __('This vehicle is not available for rental.') }}</p>
                    @else
                    <form action="{{ route('rentals.store', $car) }}" method="POST" class="mt-4 space-y-3">
                        @csrf
                        <x-form-date name="start_date" :label="__('Pickup date')" :min="now()->toDateString()" :required="true" />
                        <x-form-date name="end_date" :label="__('Return date')" :min="now()->toDateString()" :required="true" />
                        @error('car') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary w-full py-3 font-bold text-sm">{{ __('Request rental') }}</button>
                    </form>
                    @endif
                @endcan
            @else
                <a href="{{ route('login') }}" class="btn-primary w-full py-3 font-bold text-sm mt-4">{{ __('Log in to rent') }}</a>
            @endauth

            @can('update', $car)
                <div class="mt-5 pt-5 border-t border-gray-100 space-y-2.5">
                    <a href="{{ route('cars.edit', $car) }}" class="btn-secondary w-full py-2.5 font-bold text-sm">
                        {{ __('Edit vehicle') }}
                    </a>
                    @can('delete', $car)
                        <form action="{{ route('cars.destroy', $car) }}" method="POST">
                            @csrf @method('DELETE')
                            <button type="submit" data-confirm="{{ __('Remove this vehicle from the fleet?') }}"
                                    class="btn-danger w-full py-2.5 text-sm font-semibold">
                                {{ __('Remove from fleet') }}
                            </button>
                        </form>
                    @endcan
                </div>
            @endcan
        </div>

        {{-- PDF --}}
        @auth
        <a href="{{ route('cars.pdf', $car) }}"
           class="card flex items-center gap-3 px-5 py-3.5 hover:shadow-card-hover
                  transition-all duration-200 hover:-translate-y-px">
            <div class="w-9 h-9 bg-red-50 rounded-lg flex items-center justify-center shrink-0">
                <svg class="h-5 w-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h4a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-800">{{ __('Download PDF') }}</p>
                <p class="text-xs text-gray-400">{{ __('Full spec sheet') }}</p>
            </div>
            <svg class="h-4 w-4 text-gray-300 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
        @endauth

        {{-- Sucursal de recogida --}}
        @if($car->branch)
        <div class="card p-6">
            <h2 class="font-bold text-gray-900 text-base mb-5 yellow-line">{{ __('Pickup branch') }}</h2>
            <div class="space-y-2 text-sm">
                <p class="font-semibold text-gray-800">{{ $car->branch->name }}</p>
                <p class="text-gray-500">{{ $car->branch->address }} · {{ $car->branch->city->name ?? '' }}</p>
                <p class="text-gray-500">{{ __('Phone') }}: {{ $car->branch->phone }}</p>
                <p class="text-gray-500">{{ __('Opening hours') }}: {{ substr($car->branch->opens_at, 0, 5) }} – {{ substr($car->branch->closes_at, 0, 5) }}</p>
            </div>
        </div>
        @endif

        {{-- Favorito --}}
        @auth
        <div class="card p-4 flex items-center gap-3">
            <div class="flex-1 text-sm text-gray-600">{{ __('Save to favourites') }}</div>
            <livewire:favourite-button :car-id="$car->id" :key="'show-fav-'.$car->id" />
        </div>
        @endauth

    </div>
</div>

@endsection
