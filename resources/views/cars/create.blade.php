@extends('layouts.app')

@section('title', __('New vehicle') . ' — Segunda Marcha')

@section('header')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ __('New fleet vehicle') }}</h1>
            <p class="text-gray-400 text-sm mt-0.5">{{ __('Vehicle, rate and branch details') }}</p>
        </div>
        <a href="{{ route('cars.index') }}"
           class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm font-semibold rounded-lg transition">
            ← {{ __('Cancel') }}
        </a>
    </div>
@endsection

@section('content')

    @if($errors->any())
        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
            ⚠ {{ __('Check the highlighted fields and try again.') }}
        </div>
    @endif

    <form action="{{ route('cars.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            {{-- Formulario principal --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Vehículo --}}
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-base font-bold text-gray-900 mb-4">{{ __('Vehicle details') }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form-select name="maker_id" :label="__('Make')" :options="$makers" :selected="old('maker_id')" />
                        <x-form-select name="model_id" :label="__('Model')" :options="$models" :selected="old('model_id')" parent-field="maker_id" data-depends-on="maker_id" />
                        <x-form-select name="car_type_id" :label="__('Vehicle type')" :options="$carTypes" :translate="true" :selected="old('car_type_id')" />
                        <x-form-select name="fuel_type_id" :label="__('Fuel')" :options="$fuelTypes" :translate="true" :selected="old('fuel_type_id')" />
                        <x-form-input name="year" :label="__('Year')" type="number" :value="old('year', 2024)" />
                        <x-form-input name="mileage" :label="__('Mileage (km)')" type="number" :value="old('mileage')" placeholder="50000" />
                        <x-form-input name="vin" :label="__('VIN number')" :value="old('vin')" :required="true" />
                    </div>
                </div>

                @include("cars.partials.fleet-fields")

                {{-- Descripción --}}
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-base font-bold text-gray-900 mb-4">{{ __('Description') }} <span class="text-gray-400 font-normal text-sm">({{ __('optional') }})</span></h2>
                    <x-form-textarea name="description" label="" :value="old('description')" :rows="4" />
                </div>

            </div>

            {{-- Sidebar fotos + acción --}}
            <div class="space-y-6">

                {{-- Fotos con drag & drop --}}
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-base font-bold text-gray-900 mb-1">{{ __('Photos') }} <span class="text-gray-400 font-normal text-sm">({{ __('optional') }})</span></h2>
                    <p class="text-xs text-gray-400 mb-3">jpg, png, webp · {{ __('max 5 MB per image') }}</p>

                    <div id="dropzone"
                         class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-200 rounded-xl cursor-pointer hover:border-yellow-400 hover:bg-yellow-50 transition"
                         onclick="document.getElementById('imageInput').click()">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span id="dropzone-label" class="text-sm text-gray-400">{{ __('Drag images here or click') }}</span>
                    </div>
                    <input type="file" id="imageInput" name="images[]" accept="image/*" multiple class="hidden">

                    {{-- Miniaturas de preview --}}
                    <div id="preview-grid" class="grid grid-cols-3 gap-2 mt-3"></div>
                </div>

                {{-- Botón publicar --}}
                <div class="bg-gray-900 rounded-2xl p-6">
                    <p class="text-gray-400 text-sm mb-4">{{ __('If marked as visible, it will appear in the public catalogue.') }}</p>
                    <button type="submit"
                            class="w-full py-3 bg-yellow-400 hover:bg-yellow-300 text-gray-900 font-black text-base rounded-xl transition">
                        {{ __('Add to fleet') }}
                    </button>
                </div>

            </div>
        </div>
    </form>

@endsection

@push('scripts')
<script>
    // Referencias al área de drop, el input oculto, el texto de estado y la cuadrícula de previews
    const dropzone    = document.getElementById('dropzone');
    const input       = document.getElementById('imageInput');
    const label       = document.getElementById('dropzone-label');
    const previewGrid = document.getElementById('preview-grid');

    // Muestra miniaturas de los archivos seleccionados y actualiza el texto del dropzone
    function renderPreviews(files) {
        previewGrid.innerHTML = '';
        label.textContent = files.length + ' ' + (files.length > 1 ? @js(__('images selected')) : @js(__('image selected')));
        [...files].forEach(file => {
            const reader = new FileReader();
            // FileReader lee el archivo como Data URL para mostrarlo sin subirlo aún
            reader.onload = e => {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'w-full h-20 object-cover rounded-lg border border-gray-200';
                previewGrid.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    }

    // Cuando el usuario selecciona archivos con el explorador de archivos
    input.addEventListener('change', () => renderPreviews(input.files));

    // Resalta el dropzone mientras el usuario arrastra un archivo encima
    dropzone.addEventListener('dragover', e => {
        e.preventDefault(); // necesario para que el evento 'drop' funcione
        dropzone.classList.add('border-yellow-400', 'bg-yellow-50');
    });

    // Quita el resaltado cuando el archivo sale del área sin soltarlo
    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('border-yellow-400', 'bg-yellow-50');
    });

    // Cuando el usuario suelta los archivos en el dropzone
    dropzone.addEventListener('drop', e => {
        e.preventDefault();
        dropzone.classList.remove('border-yellow-400', 'bg-yellow-50');
        // DataTransfer permite asignar los archivos arrastrados al input de forma programática
        const dt = new DataTransfer();
        [...e.dataTransfer.files].forEach(f => dt.items.add(f));
        input.files = dt.files;
        renderPreviews(input.files);
    });
</script>
@endpush
