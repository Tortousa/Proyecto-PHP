<?php

namespace App\Livewire;

use Livewire\Attributes\Locked;
use Livewire\Component;

// Componente Livewire — botón de favorito en tiempo real.
// Al hacer clic añade o quita el coche de favoritos sin recargar la página.
// Si el usuario no está autenticado lo redirige al login.
class FavouriteButton extends Component
{
    // #[Locked]: el navegador no puede cambiar de qué coche es el botón
    #[Locked]
    public int $carId;

    // Solo para pintar el botón; la decisión de añadir o quitar se toma con la BD (User::toggleFavourite)
    public bool $isFavourite = false;

    // mount() se ejecuta una vez al inicializar el componente
    // y recibe las props que pasamos desde el Blade padre (:car-id="$car->id")
    public function mount(int $carId): void
    {
        $this->carId = $carId;

        $this->isFavourite = auth()->check()
            ? auth()->user()->favouriteCars()->whereKey($carId)->exists()
            : false;
    }

    public function toggle(): void
    {
        if (!auth()->check()) {
            $this->redirectRoute('login');

            return;
        }

        $state = auth()->user()->toggleFavourite($this->carId);

        if ($state !== null) {
            $this->isFavourite = $state;
            $this->dispatch('favouriteToggled');
        }
    }

    public function render()
    {
        return view('livewire.favourite-button');
    }
}
