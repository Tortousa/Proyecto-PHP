<?php

namespace App\Livewire;

use App\Models\Car;
use App\Models\CarImages as CarImagesModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

// Componente Livewire — fotos de un coche (CRUD completo), en la edición del vehículo (cars/edit):
// - Crear: subir una foto nueva al elegirla o soltarla (se añade al final).
// - Leer: galería ordenada por posición (la primera es la principal).
// - Editar: elegir la principal, mover a izquierda/derecha y sustituir una foto por otra.
// - Borrar: elimina el registro y el archivo.
// Cada acción comprueba CarPolicy::update (el gerente solo toca los coches de su sucursal)
// y que la foto sea de este coche.
class CarImages extends Component
{
    use WithFileUploads;

    private const IMAGE_RULES = 'required|image|mimes:jpg,jpeg,png,gif,webp|max:5120';

    #[Locked]
    public Car $car;

    public $newImage;

    // Archivos de sustitución, indexados por id de foto (wire:model="replacements.{id}")
    public array $replacements = [];

    public function mount(Car $car): void
    {
        $this->car = $car;
    }

    // Al elegir o soltar un archivo se guarda directamente, sin botón de "Subir"
    public function updatedNewImage(): void
    {
        $this->uploadImage();
    }

    // No llamarlo upload(): $wire.upload() es una función propia de Livewire para subir archivos
    // y wire:click="upload" ejecutaría esa en vez de este método.
    public function uploadImage(): void
    {
        $this->authorize('update', $this->car);
        $this->validate(['newImage' => self::IMAGE_RULES]);

        $path = $this->newImage->store('cars', 'public');

        $this->car->images()->create([
            'image_path' => $path,
            'position'   => ($this->car->images()->max('position') ?? -1) + 1,
        ]);

        $this->newImage = null;
    }

    // La principal es la de menor posición: se pone la primera y el resto conserva su orden
    public function setPrimary(int $imageId): void
    {
        $this->authorize('update', $this->car);
        $image = $this->findImage($imageId);

        $ordered = $this->orderedIds()->reject(fn ($id) => $id === $image->id)->prepend($image->id);
        $this->savePositions($ordered->all());
    }

    // Mueve una foto un puesto a la izquierda (-1) o a la derecha (+1)
    public function move(int $imageId, int $direction): void
    {
        $this->authorize('update', $this->car);
        $image = $this->findImage($imageId);

        $ids   = $this->orderedIds()->values()->all();
        $from  = array_search($image->id, $ids, true);
        $to    = $from + ($direction < 0 ? -1 : 1);

        if ($to < 0 || $to >= count($ids)) {
            return;
        }

        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
        $this->savePositions($ids);
    }

    // Se ejecuta al elegir un archivo de sustitución: cambia la foto y conserva su posición
    public function updatedReplacements($file, $imageId): void
    {
        $this->authorize('update', $this->car);
        $image = $this->findImage((int) $imageId);

        $this->validate(
            ["replacements.{$image->id}" => self::IMAGE_RULES],
            [],
            ["replacements.{$image->id}" => __('image')],
        );

        $oldPath = $image->image_path;
        $image->update(['image_path' => $file->store('cars', 'public')]);
        $this->deleteFile($oldPath);

        unset($this->replacements[$image->id]);
    }

    public function delete(int $imageId): void
    {
        $this->authorize('update', $this->car);
        $image = $this->findImage($imageId);

        $this->deleteFile($image->image_path);
        $image->delete();

        $this->savePositions($this->orderedIds()->all());
    }

    public function render()
    {
        return view('livewire.car-images', [
            'images' => $this->car->images()->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    // Solo fotos de este coche: un id de otro coche da 404
    private function findImage(int $imageId): CarImagesModel
    {
        return $this->car->images()->whereKey($imageId)->firstOrFail();
    }

    private function orderedIds()
    {
        return $this->car->images()->orderBy('position')->orderBy('id')->pluck('id');
    }

    // Reescribe las posiciones 0, 1, 2... en el orden recibido (sin huecos ni empates)
    private function savePositions(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $position => $id) {
                CarImagesModel::whereKey($id)->update(['position' => $position]);
            }
        });
    }

    // Solo se borran archivos propios del disco (no URLs externas ni el placeholder generado)
    private function deleteFile(string $path): void
    {
        if (!str_starts_with($path, 'http') && $path !== 'placeholder') {
            Storage::disk('public')->delete($path);
        }
    }
}
