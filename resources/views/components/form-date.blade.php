{{-- Campo de fecha (Y-m-d) con etiqueta y error. selected admite string, Carbon o null. --}}
@props([
    'name',
    'label' => null,
    'selected' => null,
    'required' => false,
    'id' => null,
    'bag' => 'default',
])

@php
    $id = $id ?? $name;
    $hasError = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag)->has($name);
    // Si la fecha no es válida se muestra tal cual (la validación marcará el error) en vez de romper la página
    try {
        $formatted = $selected ? \Carbon\Carbon::parse($selected)->format('Y-m-d') : '';
    } catch (\Throwable) {
        $formatted = (string) $selected;
    }
    $current = old($name, $formatted);
@endphp

<div class="space-y-1">
    @if($label)
        <x-form-label :for="$id" :value="$label" :required="$required" />
    @endif

    <input
        type="date"
        name="{{ $name }}"
        id="{{ $id }}"
        value="{{ $current }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors duration-200 ' . ($hasError ? 'border-red-500 bg-red-50' : 'border-gray-300')]) }}
    >

    <x-form-error :name="$name" :bag="$bag" />
</div>
