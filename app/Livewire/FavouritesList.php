<?php

namespace App\Livewire;

use App\Models\Car;
use Livewire\Attributes\On;
use Livewire\Component;

// Componente Livewire — favoritos del usuario autenticado (CRUD completo sobre el pivote favourite_cars):
// - Crear: buscador "Add a car" para añadir un coche del catálogo con una nota opcional.
// - Leer: listado con la nota y la fecha en que se añadió.
// - Editar: cambiar la nota personal.
// - Borrar: quitar el coche de favoritos.
class FavouritesList extends Component
{
    // Alta
    public bool $adding = false;
    public string $addSearch = '';
    public string $addNote = '';

    // ID del favorito que se está editando en este momento (null = ninguno)
    public ?int $editingId   = null;
    public string $editingNote = '';

    #[On('favouriteToggled')]
    public function refresh(): void {}

    public function startAdd(): void
    {
        $this->adding = true;
        $this->reset('addSearch', 'addNote');
        $this->resetValidation();
    }

    public function cancelAdd(): void
    {
        $this->adding = false;
        $this->reset('addSearch', 'addNote');
        $this->resetValidation();
    }

    // Añade un coche con la nota escrita. Mismas reglas que el corazón del catálogo:
    // solo coches que el usuario puede ver (publicados y de sucursal activa) y sin duplicados.
    public function add(int $carId): void
    {
        $this->validate(['addNote' => ['nullable', 'string', 'max:255']], [], ['addNote' => __('note')]);

        $user = auth()->user();
        $car  = Car::find($carId);

        if (!$car || !$car->isVisibleTo($user) || $user->favouriteCars()->whereKey($carId)->exists()) {
            $this->addError('addSearch', __('This vehicle cannot be added to your favourites.'));

            return;
        }

        $user->favouriteCars()->attach($carId, [
            'notes'    => trim($this->addNote) ?: null,
            'added_at' => now(),
        ]);

        $this->cancelAdd();
        $this->dispatch('favouriteToggled');
    }

    // Abre el modo edición para un coche concreto y carga la nota actual
    public function startEdit(int $carId): void
    {
        $favourite = auth()->user()->favouriteCars()->whereKey($carId)->first();
        if (!$favourite) {
            return;
        }

        $this->editingId   = $carId;
        $this->editingNote = $favourite->pivot->notes ?? '';
        $this->resetValidation();
    }

    // Cancela la edición sin guardar
    public function cancelEdit(): void
    {
        $this->editingId = null;
    }

    // Guarda la nota personal en la tabla pivote favourite_cars
    public function saveNote(): void
    {
        $this->validate(['editingNote' => ['nullable', 'string', 'max:255']], [], ['editingNote' => __('note')]);

        auth()->user()->favouriteCars()->updateExistingPivot($this->editingId, [
            'notes' => trim($this->editingNote) ?: null,
        ]);

        $this->editingId = null;
    }

    // Elimina el coche de favoritos (detach en la tabla pivote)
    public function remove(int $carId): void
    {
        auth()->user()->favouriteCars()->detach($carId);
    }

    public function render()
    {
        $user = auth()->user();

        // Cargamos los favoritos con los datos del coche y los del pivote (nota + fecha)
        $favourites = $user->favouriteCars()
            ->with(['maker', 'model', 'primaryImage'])
            ->withPivot(['notes', 'added_at'])
            ->orderByPivot('added_at', 'desc')
            ->get();

        // Resultados del buscador de alta: coches del catálogo que aún no son favoritos
        $candidates = collect();
        if ($this->adding && mb_strlen(trim($this->addSearch)) >= 2) {
            $term = '%' . trim($this->addSearch) . '%';
            $candidates = Car::published()
                ->whereNotIn('id', $favourites->pluck('id'))
                ->where(fn ($q) => $q
                    ->whereHas('maker', fn ($m) => $m->where('name', 'like', $term))
                    ->orWhereHas('model', fn ($m) => $m->where('name', 'like', $term)))
                ->with(['maker', 'model', 'branch'])
                ->limit(6)
                ->get();
        }

        return view('livewire.favourites-list', compact('favourites', 'candidates'));
    }
}
