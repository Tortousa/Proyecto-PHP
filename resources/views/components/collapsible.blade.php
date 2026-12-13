{{-- Bloque plegable: una barra con título (y contador opcional) que muestra u oculta su contenido.
     Uso: <x-collapsible :title="__('Filters')" :count="2"> ...contenido... </x-collapsible>
     Empieza cerrado. El icono es opcional: <x-slot:icon> con el <path> del SVG. --}}
@props(['title', 'count' => 0])

<div x-data="{ open: false }"
     {{ $attributes->merge(['class' => 'p-4 bg-white border border-gray-200 rounded-2xl shadow-sm']) }}>

    <button type="button" @click="open = !open" aria-expanded="false" :aria-expanded="open.toString()"
            class="w-full flex items-center justify-between text-sm font-semibold text-gray-700">
        <span class="flex items-center gap-2">
            @isset($icon)
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">{{ $icon }}</svg>
            @endisset
            {{ $title }}
            @if($count)
                <span class="px-1.5 rounded-full bg-yellow-400 text-gray-900 text-xs font-bold tabular-nums">{{ $count }}</span>
            @endif
        </span>
        <svg class="h-4 w-4 text-gray-400 transition-transform duration-200" :class="open && 'rotate-180'"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    {{-- "hidden" va escrito en el HTML para que no parpadee abierto antes de cargar Alpine --}}
    <div class="hidden mt-4" :class="{ 'hidden': !open }">
        {{ $slot }}
    </div>
</div>
