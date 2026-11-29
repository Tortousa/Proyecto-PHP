{{-- Área de texto con etiqueta y error. --}}
@props([
    'name',
    'label' => null,
    'value' => null,
    'rows' => 4,
    'required' => false,
    'id' => null,
    'bag' => 'default',
])

@php
    $id = $id ?? $name;
    $hasError = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag)->has($name);
@endphp

<div class="space-y-1">
    @if($label)
        <x-form-label :for="$id" :value="$label" :required="$required" />
    @endif

    <textarea
        name="{{ $name }}"
        id="{{ $id }}"
        rows="{{ $rows }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors duration-200 resize-y ' . ($hasError ? 'border-red-500 bg-red-50' : 'border-gray-300')]) }}
    >{{ old($name, $value) }}</textarea>

    <x-form-error :name="$name" :bag="$bag" />
</div>
