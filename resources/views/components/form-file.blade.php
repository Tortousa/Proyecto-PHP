{{-- Selector de archivos con etiqueta y error. multiple añade [] al name. --}}
@props([
    'name',
    'label' => null,
    'required' => false,
    'multiple' => false,
    'accept' => 'image/*',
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

    <input
        type="file"
        name="{{ $multiple ? $name . '[]' : $name }}"
        id="{{ $id }}"
        accept="{{ $accept }}"
        @if($required) required @endif
        @if($multiple) multiple @endif
        {{ $attributes->merge(['class' => 'w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors duration-200 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 ' . ($hasError ? 'border-red-500 bg-red-50' : 'border-gray-300')]) }}
    >

    @if($multiple)
        <p class="mt-1 text-xs text-gray-500">{{ __('You can select multiple files') }}</p>
    @endif

    <x-form-error :name="$name" :bag="$bag" />
</div>
