@extends('layouts.app')

@section('title', __('Edit') . ' — ' . ($car->maker->name ?? '') . ' ' . ($car->model->name ?? ''))

@section('header')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ __('Edit vehicle') }}</h1>
            <p class="text-gray-400 text-sm mt-0.5">{{ $car->maker->name }} {{ $car->model->name }} · {{ $car->year }}</p>
        </div>
        <a href="{{ route('cars.show', $car) }}"
           class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm font-semibold rounded-lg transition">
            ← {{ __('Cancel') }}
        </a>
    </div>
@endsection

@section('content')

    @if($errors->any())
        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
            ⚠ {{ __('Check the highlighted fields and try again.') }}
        </div>
    @endif

    <form action="{{ route('cars.update', $car) }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            <div class="lg:col-span-2 space-y-6">

                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-base font-bold text-gray-900 mb-4">{{ __('Vehicle details') }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form-select name="maker_id" :label="__('Make')" :options="$makers" :selected="old('maker_id', $car->maker_id)" />
                        <x-form-select name="model_id" :label="__('Model')" :options="$models" :selected="old('model_id', $car->model_id)" parent-field="maker_id" data-depends-on="maker_id" />
                        <x-form-select name="car_type_id" :label="__('Vehicle type')" :options="$carTypes" :translate="true" :selected="old('car_type_id', $car->car_type_id)" />
                        <x-form-select name="fuel_type_id" :label="__('Fuel')" :options="$fuelTypes" :translate="true" :selected="old('fuel_type_id', $car->fuel_type_id)" />
                        <x-form-input name="year" :label="__('Year')" type="number" :value="old('year', $car->year)" />
                        <x-form-input name="mileage" :label="__('Mileage (km)')" type="number" :value="old('mileage', $car->mileage)" />
                        <x-form-input name="vin" :label="__('VIN number')" :value="old('vin', $car->vin)" :required="true" />
                    </div>
                </div>

                @include("cars.partials.fleet-fields", ["car" => $car])
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-base font-bold text-gray-900 mb-4">{{ __('Description') }}</h2>
                    <x-form-textarea name="description" label="" :value="old('description', $car->description)" :rows="4" />
                </div>

            </div>

            <div class="space-y-6">

                {{-- Gestión de imágenes (Livewire CRUD) --}}
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <livewire:car-images :car="$car" />
                </div>

                <div class="bg-gray-900 rounded-2xl p-6">
                    <button type="submit"
                            class="w-full py-3 bg-yellow-400 hover:bg-yellow-300 text-gray-900 font-black text-base rounded-xl transition">
                        {{ __('Save changes') }}
                    </button>
                </div>

            </div>
        </div>
    </form>

@endsection
