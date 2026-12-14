{{-- Tarjeta de un coche.
     - manage: botones de editar y retirar (flota), según la policy.
     - favourite: true/false cuando la tarjeta está dentro de CarSearch, que ya sabe cuáles son favoritos;
       null (por defecto) en el resto de páginas: el corazón es su propio componente Livewire. --}}
@props(['car', 'manage' => false, 'favourite' => null])

<article {{ $attributes->merge(['class' => 'card-hover group overflow-hidden flex flex-col relative']) }}>

    {{-- Favourite --}}
    <div class="absolute top-2 right-2 sm:top-3 sm:right-3 z-10">
        @if(is_null($favourite))
            <livewire:favourite-button :car-id="$car->id" :key="'card-fav-'.$car->id" />
        @else
            @auth
                <button type="button" wire:click="toggleFavourite({{ $car->id }})"
                        wire:loading.class="animate-pulse" wire:loading.attr="disabled" wire:target="toggleFavourite({{ $car->id }})"
                        title="{{ $favourite ? __('Remove from favourites') : __('Add to favourites') }}"
                        class="p-1.5 rounded-full bg-white/80 backdrop-blur-sm shadow-sm hover:scale-110 transition-transform">
                    <svg class="h-5 w-5 transition-colors {{ $favourite ? 'text-red-500 fill-red-500' : 'text-gray-400' }}"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </button>
            @endauth
        @endif
    </div>

    <a href="{{ route('cars.show', $car) }}" class="block flex-1">

        {{-- Image --}}
        <div class="aspect-video overflow-hidden bg-gray-100 relative">
            @if($car->primaryImage)
                <img src="{{ $car->primaryImage->url }}"
                     alt="{{ $car->maker->name }} {{ $car->model->name }}"
                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                     loading="lazy">
            @else
                <div class="w-full h-full flex items-center justify-center bg-gray-100">
                    <svg class="h-12 w-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            @endif

            @if($car->fuelType)
                <span class="absolute bottom-2 left-2 badge-dark text-xs">
                    {{ __($car->fuelType->name) }}
                </span>
            @endif

            @if($manage && !$car->published_at)
                <span class="absolute top-2 left-2 badge-yellow text-xs">{{ __('Unpublished') }}</span>
            @endif
        </div>

        {{-- Info --}}
        <div class="p-3 sm:p-4">
            <h4 class="font-bold text-gray-900 text-sm truncate leading-snug">
                {{ $car->maker->name }} {{ $car->model->name }}
            </h4>
            <p class="text-xs text-gray-400 mt-0.5 flex items-center gap-1.5">
                <span>{{ $car->year }}</span>
                <span class="w-0.5 h-0.5 rounded-full bg-gray-300"></span>
                <span>{{ number_format($car->mileage) }} km</span>
                @if($car->city ?? null)
                    <span class="w-0.5 h-0.5 rounded-full bg-gray-300"></span>
                    <span class="truncate">{{ $car->city->name }}</span>
                @endif
            </p>
            <div class="flex items-center justify-between mt-3.5 pt-3.5 border-t border-gray-100">
                <span class="price-tag text-base sm:text-xl">
                    {{ number_format($car->daily_rate, 0, ',', '.') }} €/{{ __('day') }}
                </span>
                <span class="text-xs text-gray-400 group-hover:text-yellow-500
                             transition-colors duration-150 font-medium hidden sm:flex items-center gap-0.5">
                    {{ __('View') }}
                    <svg class="h-3 w-3 transition-transform duration-150 group-hover:translate-x-0.5"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            </div>
        </div>
    </a>

    @if($manage)
        <div class="px-3 pb-3 sm:px-4 sm:pb-4 flex flex-col sm:flex-row gap-2">
            @can('update', $car)
                <a href="{{ route('cars.edit', $car) }}"
                   class="flex-1 btn-secondary-sm text-xs font-semibold text-center justify-center">
                    {{ __('Edit') }}
                </a>
            @endcan
            @can('delete', $car)
                <form action="{{ route('cars.destroy', $car) }}" method="POST" class="flex-1">
                    @csrf @method('DELETE')
                    <button type="submit"
                            data-confirm="{{ __('Remove this vehicle from the fleet?') }}"
                            class="w-full btn-danger text-xs font-semibold">
                        {{ __('Remove from fleet') }}
                    </button>
                </form>
            @endcan
        </div>
    @endif
</article>
