{{--
    Campo de texto (text, email, password, number, tel...) con etiqueta y error.
    - id: por defecto igual que name; úsalo cuando haya varios formularios iguales en la página.
    - label: null para no mostrar etiqueta (se añade aria-label con el placeholder).
    - bag: bolsa de errores con nombre (p. ej. updatePassword).
--}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'id' => null,
    'bag' => 'default',
])

@php
    $id = $id ?? $name;
    $hasError = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag)->has($name);
    // Las contraseñas nunca se rellenan con el valor anterior
    $current = $type === 'password' ? null : old($name, $value);
@endphp

<div class="space-y-1">
    @if($label)
        <x-form-label :for="$id" :value="$label" :required="$required" />
    @endif

    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $id }}"
        @if(!is_null($current)) value="{{ $current }}" @endif
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors duration-200 ' . ($hasError ? 'border-red-500 bg-red-50' : 'border-gray-300')]) }}
    >

    <x-form-error :name="$name" :bag="$bag" />
</div>
