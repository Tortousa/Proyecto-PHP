{{-- Vista del componente FavouritesList.
     wire:click llama al método PHP del componente sin recargar la página.
     wire:model vincula el textarea con la propiedad $editingNote en tiempo real. --}}
<div class="space-y-4">
    <h2 class="font-bold text-gray-900 text-base yellow-line">
        {{ __('My Favourites') }}
        @if($favourites->total())
            <span class="text-gray-400 font-medium tabular-nums">({{ $favourites->total() }})</span>
        @endif
    </h2>

    {{-- Alta: buscar un coche del catálogo y añadirlo con una nota --}}
    @if($adding)
        <div class="bg-gray-50 rounded-xl p-4 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form-input name="addSearch" id="fav_add_search" :label="__('Search the catalogue')"
                              :placeholder="__('Make or model, e.g. Seat')" wire:model.live.debounce.300ms="addSearch" />
                <x-form-input name="addNote" id="fav_add_note" :label="__('Note (optional)')"
                              :placeholder="__('Your personal note about this vehicle...')" maxlength="255" wire:model.blur="addNote" />
            </div>

            <p wire:loading wire:target="addSearch" class="text-xs text-gray-400">{{ __('Searching…') }}</p>

            @if(mb_strlen(trim($addSearch)) >= 2)
                @forelse($candidates as $candidate)
                    <div class="flex items-center justify-between gap-3 bg-white border border-gray-100 rounded-lg px-3 py-2" wire:key="fav-candidate-{{ $candidate->id }}">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900 text-sm truncate">{{ $candidate->maker->name }} {{ $candidate->model->name }}</p>
                            <p class="text-xs text-gray-400">{{ number_format($candidate->daily_rate, 0, ',', '.') }} €/{{ __('day') }} · {{ $candidate->branch->name }}</p>
                        </div>
                        <button type="button" wire:click="add({{ $candidate->id }})" wire:loading.attr="disabled" wire:target="add"
                                class="px-3 py-1 bg-yellow-400 hover:bg-yellow-300 text-gray-900 text-xs font-bold rounded-lg transition shrink-0 disabled:opacity-50">
                            {{ __('Add') }}
                        </button>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">{{ __('No vehicles found that are not already in your favourites.') }}</p>
                @endforelse
            @else
                <p class="text-xs text-gray-400">{{ __('Type at least 2 characters.') }}</p>
            @endif

            <button type="button" wire:click="cancelAdd" class="px-3 py-1 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-semibold rounded-lg transition">
                {{ __('Cancel') }}
            </button>
        </div>
    @else
        <div class="flex justify-end">
            <button type="button" wire:click="startAdd" class="text-sm font-semibold text-yellow-600 hover:text-yellow-700">
                {{ __('+ Add a car') }}
            </button>
        </div>
    @endif

    @if($favourites->isEmpty())
        <div class="text-center py-12 text-gray-400">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto mb-3 text-gray-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
            </svg>
            <p class="font-semibold">{{ __('You have no favourites yet') }}</p>
            <a href="{{ route('home') }}" class="mt-2 inline-block text-yellow-500 hover:text-yellow-600 text-sm font-semibold">
                {{ __('Browse vehicles') }} →
            </a>
        </div>
    @else
        <ul class="divide-y divide-gray-100">
            @foreach($favourites as $car)
                <li class="flex items-start gap-4 py-4" wire:key="fav-{{ $car->id }}" wire:loading.class="opacity-40" wire:target="remove({{ $car->id }})">

                    {{-- Miniatura --}}
                    <a href="{{ route('cars.show', $car) }}" class="shrink-0">
                        @if($car->primaryImage)
                            <img src="{{ $car->primaryImage->url }}"
                                 alt="{{ $car->maker->name }}"
                                 class="w-20 h-14 object-cover rounded-lg border border-gray-100">
                        @else
                            <div class="w-20 h-14 bg-gray-100 rounded-lg flex items-center justify-center text-gray-300">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14" />
                                </svg>
                            </div>
                        @endif
                    </a>

                    {{-- Datos del coche --}}
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('cars.show', $car) }}"
                           class="font-bold text-gray-900 hover:text-yellow-500 transition truncate block">
                            {{ $car->maker->name }} {{ $car->model->name }}
                        </a>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ number_format($car->daily_rate, 0, ',', '.') }} €/{{ __('day') }}
                            · {{ __('Added') }} {{ \Carbon\Carbon::parse($car->pivot->added_at)->diffForHumans() }}
                        </p>

                        {{-- Modo edición de nota --}}
                        @if($editingId === $car->id)
                            <div class="mt-2">
                                <textarea
                                    wire:model="editingNote"
                                    rows="2"
                                    placeholder="{{ __('Your personal note about this vehicle...') }}"
                                    class="w-full text-sm px-3 py-2 border border-yellow-300 rounded-lg focus:ring-2 focus:ring-yellow-400 outline-none resize-none">
                                </textarea>
                                @error('editingNote') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                                <div class="flex gap-2 mt-1.5">
                                    <button wire:click="saveNote" wire:loading.attr="disabled" wire:target="saveNote"
                                            class="px-3 py-1 bg-yellow-400 hover:bg-yellow-300 text-gray-900 text-xs font-bold rounded-lg transition">
                                        {{ __('Save') }}
                                    </button>
                                    <button wire:click="cancelEdit"
                                            class="px-3 py-1 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-semibold rounded-lg transition">
                                        {{ __('Cancel') }}
                                    </button>
                                </div>
                            </div>
                        @else
                            {{-- Muestra la nota si existe --}}
                            @if($car->pivot->notes)
                                <p class="text-xs text-gray-500 mt-1 italic">"{{ $car->pivot->notes }}"</p>
                            @endif
                        @endif
                    </div>

                    {{-- Acciones --}}
                    <div class="flex items-center gap-2 shrink-0">
                        @unless($editingId === $car->id)
                            <button wire:click="startEdit({{ $car->id }})"
                                    title="{{ __('Edit note') }}"
                                    class="p-1.5 text-gray-400 hover:text-yellow-500 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </button>
                        @endunless

                        <button wire:click="remove({{ $car->id }})" wire:loading.attr="disabled" wire:target="remove({{ $car->id }})"
                                wire:confirm="{{ __('Remove this vehicle from favourites?') }}"
                                title="{{ __('Remove favourite') }}"
                                class="p-1.5 text-gray-400 hover:text-red-500 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                </li>
            @endforeach
        </ul>

        @if($favourites->hasPages())
            <div>{{ $favourites->links('livewire::tailwind', ['scrollTo' => false]) }}</div>
        @endif
    @endif
</div>
