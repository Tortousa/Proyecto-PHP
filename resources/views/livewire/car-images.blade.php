<div class="space-y-4">

    <h3 class="text-sm font-semibold text-gray-700">{{ __('Vehicle images') }}</h3>

    {{-- Galería: la primera es la principal; se puede reordenar, sustituir y borrar --}}
    @if($images->isNotEmpty())
        <div class="grid grid-cols-3 gap-3">
            @foreach($images as $image)
                <div class="relative group" wire:key="car-image-{{ $image->id }}">
                    <img src="{{ $image->url }}" class="w-full h-28 object-cover rounded-lg border {{ $loop->first ? 'border-yellow-400 ring-2 ring-yellow-300' : 'border-gray-200' }}">

                    @if($loop->first)
                        <span class="absolute bottom-1 left-1 bg-yellow-400 text-gray-900 rounded px-1.5 text-[10px] font-bold">★ {{ __('Main image') }}</span>
                    @endif

                    {{-- Acciones: visibles al pasar el ratón --}}
                    <div class="absolute inset-0 hidden group-hover:flex flex-col justify-between p-1">
                        <div class="flex justify-between">
                            @unless($loop->first)
                                <button type="button" wire:click="setPrimary({{ $image->id }})" title="{{ __('Set as main image') }}"
                                        class="bg-yellow-400 text-gray-900 rounded-full w-6 h-6 text-xs flex items-center justify-center font-bold">★</button>
                            @else
                                <span></span>
                            @endunless
                            <button type="button" wire:click="delete({{ $image->id }})" wire:confirm="{{ __('Delete this image?') }}"
                                    title="{{ __('Delete') }}"
                                    class="bg-red-600 text-white rounded-full w-6 h-6 text-xs flex items-center justify-center">✕</button>
                        </div>
                        <div class="flex justify-between items-center">
                            <button type="button" wire:click="move({{ $image->id }}, -1)" title="{{ __('Move left') }}"
                                    @disabled($loop->first)
                                    class="bg-white/90 text-gray-700 rounded-full w-6 h-6 text-xs flex items-center justify-center disabled:opacity-30">←</button>
                            <label title="{{ __('Replace image') }}"
                                   class="bg-white/90 text-gray-700 rounded-full w-6 h-6 text-xs flex items-center justify-center cursor-pointer">
                                ⟳
                                <input type="file" wire:model="replacements.{{ $image->id }}" accept="image/*" class="hidden">
                            </label>
                            <button type="button" wire:click="move({{ $image->id }}, 1)" title="{{ __('Move right') }}"
                                    @disabled($loop->last)
                                    class="bg-white/90 text-gray-700 rounded-full w-6 h-6 text-xs flex items-center justify-center disabled:opacity-30">→</button>
                        </div>
                    </div>

                    <div wire:loading wire:target="replacements.{{ $image->id }}"
                         class="absolute inset-0 bg-white/70 rounded-lg flex items-center justify-center text-xs text-gray-500">{{ __('Uploading...') }}</div>
                </div>
                @error('replacements.' . $image->id)
                    <p class="col-span-3 text-red-500 text-xs">{{ $message }}</p>
                @enderror
            @endforeach
        </div>
        <p class="text-xs text-gray-400">{{ __('Hover over an image to set it as main, move it, replace it or delete it.') }}</p>
    @else
        <p class="text-sm text-gray-400">{{ __('No images yet.') }}</p>
    @endif
    {{-- Dropzone: al elegir o soltar una imagen se guarda directamente (CarImages::updatedNewImage) --}}
    <label for="lw-input" id="lw-dropzone"
           class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-200 rounded-xl cursor-pointer hover:border-gray-900 hover:bg-gray-50 transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-300 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        <span wire:loading.remove wire:target="newImage" class="text-xs text-gray-400">{{ __('Drag an image here or click') }}</span>
        <span wire:loading wire:target="newImage" class="text-xs font-semibold text-gray-900">{{ __('Uploading...') }}</span>
    </label>

    {{-- Input real vinculado a Livewire — oculto, lo abre el dropzone (label) --}}
    <input type="file" id="lw-input" wire:model="newImage" accept="image/*" class="hidden">

    @error('newImage')
        <p class="text-red-500 text-xs">{{ $message }}</p>
    @enderror

    <script>
        (function () {
            const dropzone = document.getElementById('lw-dropzone');
            const input    = document.getElementById('lw-input');
            const active   = ['border-gray-900', 'bg-gray-50'];

            // Resalta el área mientras se arrastra encima
            dropzone.addEventListener('dragover', e => {
                e.preventDefault();
                dropzone.classList.add(...active);
            });

            dropzone.addEventListener('dragleave', () => dropzone.classList.remove(...active));

            // Al soltar: se asigna al input y el evento change hace que Livewire lo suba y lo guarde
            dropzone.addEventListener('drop', e => {
                e.preventDefault();
                dropzone.classList.remove(...active);
                if (!e.dataTransfer.files.length) return;
                const dt = new DataTransfer();
                dt.items.add(e.dataTransfer.files[0]); // solo la primera imagen
                input.files = dt.files;
                input.dispatchEvent(new Event('change'));
            });
        })();
    </script>

</div>
