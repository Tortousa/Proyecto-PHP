{{-- Buscador de coches: portada, dashboard y flota (App\Livewire\CarSearch).
     En la portada la barra ocupa todo el ancho y se queda fija al bajar; en las otras dos es una tarjeta. --}}
@php
    $isHome    = $context === \App\Livewire\CarSearch::HOME;
    $isFleet   = $context === \App\Livewire\CarSearch::FLEET;
    // Filtros aplicados dentro del panel (la búsqueda y las fechas ya están a la vista)
    $inPanel   = count(array_diff_key($chips, array_flip(['search', 'dates'])));
    // Solo estas acciones cambian la lista: el corazón no debe atenuar los coches mientras se guarda
    $reloads   = 'filters, removeFilter, clearFilters, gotoPage, nextPage, previousPage';
    $field     = 'text-sm rounded-xl bg-gray-50 focus:bg-white';
@endphp
{{-- Portada: al filtrar con la barra fija se vuelve al principio de la lista, para no quedarse mirando
     un hueco cuando los resultados nuevos ocupan menos. --}}
<div id="car-search" class="scroll-mt-16" x-data
     @cars-filtered="$nextTick(() => {
         const isStuck = getComputedStyle($refs.bar).position === 'sticky' && $el.getBoundingClientRect().top < 64;
         if (isStuck) $el.scrollIntoView({ behavior: 'instant' });
     })">

{{-- ── FILTROS ──────────────────────────────────────────────────────────────── --}}
<section x-ref="bar" @class([
    'bg-white border-gray-200 shadow-sm',
    'border-b py-4 lg:sticky lg:top-16 z-40' => $isHome,
    'border rounded-2xl p-4' => !$isHome,
])>
    <div @class(['max-w-7xl mx-auto px-4 sm:px-6 lg:px-8' => $isHome]) x-data="{ open: false }">

        {{-- Siempre a la vista: búsqueda, fechas, botón de filtros y número de resultados --}}
        <div class="grid grid-cols-2 lg:flex lg:items-end gap-3">
            <div class="col-span-2 lg:flex-1">
                <x-form-input name="filters.search" id="filter_search" :label="__('Search')" :placeholder="__('Search make or model...')"
                              maxlength="60" autocomplete="off" :class="$field" wire:model.live.debounce.300ms="filters.search" />
            </div>
            <div class="lg:w-44">
                <x-form-date name="filters.from" id="filter_from" :label="__('Pickup date')" :min="today()->toDateString()"
                             :class="$field" wire:model.live.debounce.500ms="filters.from" />
            </div>
            <div class="lg:w-44">
                <x-form-date name="filters.to" id="filter_to" :label="__('Return date')" :min="$filters->from ?: today()->toDateString()"
                             :class="$field" wire:model.live.debounce.500ms="filters.to" />
            </div>

            <button type="button" @click="open = !open" aria-expanded="false" :aria-expanded="open.toString()"
                    class="justify-self-start flex items-center gap-2 px-3 py-2 rounded-xl border border-gray-300 bg-gray-50
                           hover:bg-gray-100 text-sm font-semibold text-gray-700 transition-all duration-150">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                </svg>
                {{ __('Filters') }}
                @if($inPanel)
                    <span class="px-1.5 rounded-full bg-yellow-400 text-gray-900 text-xs font-bold tabular-nums">{{ $inPanel }}</span>
                @endif
                <svg class="h-4 w-4 text-gray-400 transition-transform duration-200" :class="open && 'rotate-180'"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <p class="justify-self-end self-center lg:self-end lg:py-2 lg:w-28 lg:text-right text-sm text-gray-500" aria-live="polite"
               wire:loading.class="animate-pulse" wire:target="{{ $reloads }}">
                <span class="tabular-nums font-semibold text-gray-900">{{ $cars->total() }}</span>
                {{ $cars->total() === 1 ? __('result') : __('results') }}
            </p>
        </div>

        @if($hint = $filters->datesHint())
            <p class="mt-2 text-xs text-amber-700">{{ $hint }}</p>
        @endif

        {{-- Filtros aplicados: cada uno se quita con su ✕ --}}
        @if($chips)
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @foreach($chips as $key => $text)
                    <button type="button" wire:key="chip-{{ $key }}" wire:click="removeFilter('{{ $key }}')"
                            aria-label="{{ __('Remove filter: :filter', ['filter' => $text]) }}"
                            class="flex items-center gap-1.5 max-w-full px-2.5 py-1 rounded-full bg-gray-900 text-white text-xs font-medium
                                   hover:bg-gray-700 transition-colors duration-150">
                        <span class="truncate">{{ $text }}</span>
                        <span class="text-yellow-400" aria-hidden="true">✕</span>
                    </button>
                @endforeach
                <button type="button" wire:click="clearFilters"
                        class="px-1 text-xs text-gray-500 hover:text-gray-900 underline transition-colors duration-150">
                    {{ __('Clear filters') }}
                </button>
            </div>
        @endif

        {{-- Panel desplegable. "hidden" va en el HTML para que no parpadee abierto antes de cargar Alpine.
             En la portada tiene su propio scroll: la barra es fija y el panel podría no caber en la pantalla. --}}
        <div @class(['hidden mt-4 pt-4 border-t border-gray-100 space-y-5', 'lg:max-h-[60vh] lg:overflow-y-auto' => $isHome])
             :class="{ 'hidden': !open }">

            <fieldset>
                <legend class="mb-2 text-sm font-bold text-gray-900">{{ __('Car details') }}</legend>
                <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
                    <x-form-select name="filters.make" id="filter_make" :label="__('Make')" :placeholder="__('All makes')"
                                   :options="$options['makers']" :class="$field" wire:model.live="filters.make" />
                    {{-- wire:key: al cambiar de marca se crea de nuevo con sus modelos --}}
                    <div wire:key="models-{{ $filters->make }}">
                        <x-form-select name="filters.model" id="filter_model" :label="__('Model')"
                                       :placeholder="$filters->make === '' ? __('Pick a make') : __('All models')"
                                       :options="$options['models']" :disabled="$filters->make === ''"
                                       :class="$field . ' disabled:opacity-60'" wire:model.live="filters.model" />
                    </div>
                    <x-form-select name="filters.type" id="filter_type" :label="__('Vehicle type')" :placeholder="__('All types')"
                                   :options="$options['types']" :translate="true" :class="$field" wire:model.live="filters.type" />
                    <x-form-select name="filters.fuel" id="filter_fuel" :label="__('Fuel type')" :placeholder="__('All fuel types')"
                                   :options="$options['fuels']" :translate="true" :class="$field" wire:model.live="filters.fuel" />
                    <x-form-input name="filters.minYear" id="filter_year" type="number" :label="__('Year from')" min="1990" :max="date('Y')"
                                  placeholder="2020" :class="$field" wire:model.live.debounce.500ms="filters.minYear" />
                    <x-form-input name="filters.maxMileage" id="filter_km" type="number" :label="__('Max. km')" min="0" step="1000"
                                  placeholder="80000" :class="$field" wire:model.live.debounce.500ms="filters.maxMileage" />
                </div>
            </fieldset>

            <x-collapsible :title="__('Equipment')" :count="count($filters->featureIds())">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach(\App\Models\Feature::CATEGORIES as $category => $categoryName)
                        @continue(!$options['features']->has($category))
                        <fieldset class="space-y-2">
                            <legend class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __($categoryName) }}</legend>
                            @foreach($options['features'][$category] as $feature)
                                <x-form-checkbox name="filters.features" :id="'filter_feature_' . $feature->id" :label="__($feature->name)"
                                                 :value="$feature->id" wire:model.live="filters.features" />
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
            </x-collapsible>

            <fieldset>
                <legend class="mb-2 text-sm font-bold text-gray-900">{{ __('Rental') }}</legend>
                <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
                    @if($options['branches']->isNotEmpty())
                        <x-form-select name="filters.branch" id="filter_branch" :label="__('Branch')" :placeholder="__('All branches')"
                                       :options="$options['branches']" :class="$field" wire:model.live="filters.branch" />
                    @endif
                    <x-form-input name="filters.minPrice" id="filter_min" type="number" :label="__('Min. €/day')" min="0"
                                  placeholder="0" :class="$field" wire:model.live.debounce.500ms="filters.minPrice" />
                    <x-form-input name="filters.maxPrice" id="filter_max" type="number" :label="__('Max. €/day')" min="0"
                                  placeholder="100" :class="$field" wire:model.live.debounce.500ms="filters.maxPrice" />
                    @if($isFleet)
                        <x-form-select name="filters.status" id="filter_status" :label="__('Status')" :placeholder="__('Any status')"
                                       :options="['published' => __('Published'), 'unpublished' => __('Unpublished')]"
                                       :class="$field" wire:model.live="filters.status" />
                    @endif
                    <x-form-select name="filters.sort" id="filter_sort" :label="__('Sort by')" :placeholder="false"
                                   :options="['latest' => __('Latest'), 'price_asc' => __('Price: low to high'), 'price_desc' => __('Price: high to low')]"
                                   :class="$field" wire:model.live="filters.sort" />
                </div>
            </fieldset>
        </div>
    </div>
</section>

{{-- ── COCHES ───────────────────────────────────────────────────────────────── --}}
<section id="car-results" @class([
    'scroll-mt-24',
    'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10' => $isHome,
    'pt-6' => !$isHome,
])>
    @if($cars->isEmpty())
        @php($filtered = $filters->isFiltering())
        <div class="text-center py-20">
            <div class="w-20 h-20 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-5">
                <svg class="h-10 w-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            @if($filtered)
                <p class="text-xl font-bold text-gray-900">{{ __('No results') }}</p>
                <p class="text-gray-500 text-sm mt-1">{{ __('Try a different search or change the filters') }}</p>
                <button type="button" wire:click="clearFilters" class="mt-5 btn-primary-sm font-semibold">{{ __('See all cars') }}</button>
            @elseif($isFleet)
                <p class="text-xl font-bold text-gray-900">{{ __('No vehicles in the fleet') }}</p>
                <p class="text-gray-500 text-sm mt-1">{{ __('Add a vehicle to start renting it') }}</p>
                @can('create', \App\Models\Car::class)
                    <a href="{{ route('cars.create') }}" class="mt-5 inline-flex btn-primary-sm font-bold">{{ __('Add to fleet') }}</a>
                @endcan
            @else
                <p class="text-xl font-bold text-gray-900">{{ __('No cars available') }}</p>
                <p class="text-gray-500 text-sm mt-1">{{ __('Check back soon.') }}</p>
            @endif
        </div>
    @else
        <div @class(['grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-5', 'xl:grid-cols-4' => !$isFleet])
             wire:loading.class="opacity-50" wire:target="{{ $reloads }}">
            @foreach($cars as $car)
                <x-car-card wire:key="car-{{ $car->id }}" :car="$car" :manage="$isFleet"
                            :favourite="in_array($car->id, $favouriteIds)" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $cars->links('livewire::tailwind', ['scrollTo' => $isHome ? '#car-search' : '#car-results']) }}
        </div>
    @endif
</section>

</div>
