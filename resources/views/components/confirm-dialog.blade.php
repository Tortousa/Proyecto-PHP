{{-- Cuadro de confirmación, uno por página (va en los layouts). Lo abre resources/js/confirm.js
     al pulsar cualquier botón con data-confirm="mensaje". <dialog> ya trae el fondo, el foco y la tecla Esc.
     Se cierra también al pulsar fuera. El foco empieza en Cancelar: un Intro sin querer no borra nada. --}}
<dialog id="confirm-dialog" aria-labelledby="confirm-dialog-message" onclick="if (event.target === this) this.close()"
        class="w-[calc(100%-2rem)] max-w-sm p-0 rounded-2xl shadow-xl backdrop:bg-gray-900/60 backdrop:backdrop-blur-sm">
    <div class="p-6 text-center">
        <div class="w-12 h-12 mx-auto mb-4 rounded-full bg-yellow-100 flex items-center justify-center" aria-hidden="true">
            <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
            </svg>
        </div>
        <p id="confirm-dialog-message" data-message class="text-base font-semibold text-gray-900"></p>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" autofocus onclick="this.closest('dialog').close()" class="btn-secondary-sm font-semibold">{{ __('Cancel') }}</button>
            <button type="button" data-accept class="font-semibold"></button>
        </div>
    </div>
</dialog>
