{{-- Casilla de verificación con etiqueta a la derecha y error. --}}
@props([
    'name',
    'label',
    'checked' => false,
    'value' => '1',
    'id' => null,
    'bag' => 'default',
])

@php($id = $id ?? $name)

<div class="space-y-1">
    <div class="flex items-center">
        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $id }}"
            value="{{ $value }}"
            @checked(old($name, $checked))
            {{ $attributes->merge(['class' => 'w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-2 focus:ring-blue-500 transition-colors duration-200']) }}
        >
        <x-form-label :for="$id" :value="$label" class="ml-2" />
    </div>

    <x-form-error :name="$name" :bag="$bag" />
</div>
