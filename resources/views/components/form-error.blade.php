{{-- Mensaje de error de un campo. bag: bolsa de errores con nombre (p. ej. updatePassword). --}}
@props([
    'name',
    'bag' => 'default',
])

@php($fieldErrors = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag))
@if($fieldErrors->has($name))
    <p {{ $attributes->merge(['class' => 'mt-1 text-sm text-red-600']) }}>{{ $fieldErrors->first($name) }}</p>
@endif
