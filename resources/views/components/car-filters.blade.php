@props([])

@php
    // Filtros aplicados ahora mismo (para el punto amarillo del botón en móvil)
    $activeFilters = collect(['maker', 'min_price', 'max_price', 'fuel_type'])->filter(fn ($f) => filled(request($f)))->count();
@endphp

{{-- En pantallas pequeñas los filtros se pliegan tras el botón "Filtros"; desde md siempre visibles --}}
<form method="GET" action="{{ url()->current() }}" x-data="{ open: false }"
      class="mb-6 p-4 bg-white border border-gray-200 rounded-2xl shadow-sm">

    <button type="button" @click="open = !open" :aria-expanded="open"
            class="md:hidden w-full flex items-center justify-between text-sm font-semibold text-gray-700">
        <span class="flex items-center gap-2">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
            </svg>
            {{ __('Filters') }}
            @if($activeFilters)
                <span class="px-1.5 rounded-full bg-yellow-400 text-gray-900 text-xs font-bold tabular-nums">{{ $activeFilters }}</span>
            @endif
        </span>
        <svg class="h-4 w-4 text-gray-400 transition-transform duration-200" :class="open && 'rotate-180'"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div :class="{ 'hidden': !open, 'mt-4 md:mt-0': open }" class="hidden md:block">
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
        <div>
            <label for="maker" class="block text-xs font-semibold text-gray-600 mb-1.5">{{ __('Make') }}</label>
            <input type="text" name="maker" id="maker" value="{{ request('maker') }}"
                   placeholder="{{ __('Search by make') }}"
                   class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900
                          placeholder-gray-400 focus:ring-2 focus:ring-yellow-400 focus:border-yellow-400
                          outline-none transition-all duration-200 focus:bg-white">
        </div>

        <div>
            <label for="min_price" class="block text-xs font-semibold text-gray-600 mb-1.5">{{ __('Min. price') }}</label>
            <input type="number" name="min_price" id="min_price" value="{{ request('min_price') }}"
                   placeholder="0"
                   class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900
                          placeholder-gray-400 focus:ring-2 focus:ring-yellow-400 focus:border-yellow-400
                          outline-none transition-all duration-200 focus:bg-white">
        </div>

        <div>
            <label for="max_price" class="block text-xs font-semibold text-gray-600 mb-1.5">{{ __('Max. price') }}</label>
            <input type="number" name="max_price" id="max_price" value="{{ request('max_price') }}"
                   placeholder="100000"
                   class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900
                          placeholder-gray-400 focus:ring-2 focus:ring-yellow-400 focus:border-yellow-400
                          outline-none transition-all duration-200 focus:bg-white">
        </div>

        <div>
            <label for="fuel_type" class="block text-xs font-semibold text-gray-600 mb-1.5">{{ __('Fuel type') }}</label>
            <select name="fuel_type" id="fuel_type"
                    class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-900
                           focus:ring-2 focus:ring-yellow-400 focus:border-yellow-400
                           outline-none transition-all duration-200 cursor-pointer focus:bg-white">
                <option value="">{{ __('All') }}</option>
                @foreach($fuelTypes as $fuelType)
                    <option value="{{ $fuelType->id }}" {{ request('fuel_type') == $fuelType->id ? 'selected' : '' }}>
                        {{ __($fuelType->name) }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mt-4 flex items-center justify-between">
        <button type="submit" class="btn-primary-sm font-semibold text-xs px-5">
            {{ __('Filter') }}
        </button>
        <a href="{{ url()->current() }}" class="text-xs text-gray-400 hover:text-gray-600 transition-colors duration-150">
            {{ __('Clear filters') }}
        </a>
    </div>
    </div>
</form>
