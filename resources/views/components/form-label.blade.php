{{-- Etiqueta de formulario. La usan todos los componentes x-form-* y puede usarse suelta. --}}
@props([
    'for' => null,
    'value' => null,
    'required' => false,
])

<label @if($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'block text-sm font-medium text-gray-700']) }}>
    {{ $value ?? $slot }}
    @if($required)
        <span class="text-red-500">*</span>
    @endif
</label>
