// Confirmaciones con el estilo de la web, en lugar del confirm() del navegador.
// Uso, en cualquier botón (de un formulario o con wire:click):
//   <button data-confirm="Delete this branch?">Delete</button>
// El botón de aceptar repite el texto (o el title) del botón pulsado y sale en rojo;
// con data-confirm-safe sale en amarillo, para acciones que no borran ni quitan nada.
// El cuadro es el componente <x-confirm-dialog />, incluido en los layouts.

let accepted = null; // botón cuyo clic ya se ha confirmado

// Fase de captura: se ejecuta antes que Livewire y que el envío del formulario
document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-confirm]');
    const dialog = document.getElementById('confirm-dialog');

    if (!button || !dialog) return;

    if (button === accepted) {
        accepted = null;
        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    const accept = dialog.querySelector('[data-accept]');
    const safe = button.hasAttribute('data-confirm-safe');

    dialog.querySelector('[data-message]').textContent = button.dataset.confirm;
    accept.textContent = button.title || button.textContent.trim();
    accept.classList.toggle('btn-danger', !safe);
    accept.classList.toggle('btn-primary-sm', safe);

    accept.onclick = () => {
        dialog.close();
        // Si mientras tanto Livewire ha quitado el botón, ya no hay nada que confirmar
        if (!button.isConnected) return;
        accepted = button;
        button.click();
        accepted = null;
    };

    dialog.showModal();
}, true);
