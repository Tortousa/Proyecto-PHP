{{--
    Desplegable con etiqueta y error.
    options admite:
      - una colección/array de modelos u objetos → value = id, texto = displayField
      - un array asociativo valor => texto (p. ej. User::ROLES)
    - placeholder: texto de la primera opción vacía; false para no mostrarla.
    - parentField: campo del option que se expone como data-parent (selects dependientes, p. ej. modelo → marca).
--}}
@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'displayField' => 'name',
    'required' => false,
    'parentField' => null,
    'placeholder' => null,
    // translate: pasa el texto de cada opción por __() (catálogos guardados en inglés: combustible, tipo...)
    'translate' => false,
    'id' => null,
    'bag' => 'default',
])

@php
    $id = $id ?? $name;
    $hasError = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag($bag)->has($name);
    $current = (string) old($name, $selected);
@endphp

<div class="space-y-1">
    @if($label)
        <x-form-label :for="$id" :value="$label" :required="$required" />
    @endif

    <select
        name="{{ $name }}"
        id="{{ $id }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors duration-200 ' . ($hasError ? 'border-red-500 bg-red-50' : 'border-gray-300')]) }}
    >
        @if($placeholder !== false)
            <option value="">{{ $placeholder ?? __('Select an option') }}</option>
        @endif
        @foreach($options as $key => $option)
            @php
                $isModel = is_object($option) || is_array($option);
                $value = $isModel ? data_get($option, 'id') : $key;
                $text = $isModel ? data_get($option, $displayField) : $option;
                $text = $translate ? __((string) $text) : $text;
            @endphp
            <option
                value="{{ $value }}"
                @if($parentField && $isModel) data-parent="{{ data_get($option, $parentField) }}" @endif
                @selected($current !== '' && $current === (string) $value)
            >
                {{ $text }}
            </option>
        @endforeach
    </select>

    <x-form-error :name="$name" :bag="$bag" />
</div>
