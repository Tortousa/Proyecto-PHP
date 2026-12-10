<?php

namespace App\Http\Controllers\Web;

use App\Events\CarPublished;
use App\Http\Controllers\Controller;
use App\Http\Requests\Car\StoreCarRequest;
use App\Http\Requests\Car\UpdateCarRequest;
use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Maker;
use App\Models\User;
use App\Services\CarImageService;
use Illuminate\Http\Request;

// Gestión web de la flota. Permisos en CarPolicy:
// el admin gestiona toda la flota; gerente y agente solo la de su sucursal.
class CarController extends Controller
{
    public function __construct(private CarImageService $imageService) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Car::class);
        $user = $request->user();

        $query = Car::query()
            ->when(!$user->isAdmin(), fn ($q) => $q->atBranch($user->branch_id))
            ->when($request->filled('maker'), fn ($q) => $q->byMaker($request->maker))
            ->when($request->filled('fuel_type'), fn ($q) => $q->ofFuelType($request->fuel_type))
            ->when(
                $request->filled('min_price') && $request->filled('max_price'),
                fn ($q) => $q->priceBetween($request->min_price, $request->max_price)
            );

        $cars = $query->with(['maker', 'model', 'primaryImage', 'branch'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('cars.index', compact('cars'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Car::class);

        return view('cars.create', $this->formData($request->user()));
    }

    // Detalle público del vehículo
    public function show(Request $request, Car $car)
    {
        abort_unless($car->isVisibleTo($request->user()), 404);

        $car->load(['maker', 'model', 'carType', 'fuelType', 'branch.city', 'features', 'images']);

        return view('cars.show', compact('car'));
    }

    // Imagen genérica (marca, modelo y tipo) para vehículos sin foto propia
    public function placeholder(Car $car)
    {
        return response($this->imageService->render($car), 200, [
            'Content-Type'  => 'image/jpeg',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function store(StoreCarRequest $request)
    {
        $this->authorize('create', Car::class);

        $car = new Car($request->carAttributes());
        $car->branch_id    = $this->branchFor($request->user(), $request->input('branch_id'));
        $car->published_at = $request->boolean('published', true) ? now() : null;
        $car->save();

        $car->features()->sync($request->input('features', []));

        if ($request->hasFile('images')) {
            $this->imageService->save($car, (array) $request->file('images'));
        }

        if ($car->published_at) {
            CarPublished::dispatch($car);
        }

        return redirect()->route('cars.index')->with('success', __('Vehicle added to the fleet'));
    }

    public function edit(Request $request, Car $car)
    {
        $this->authorize('update', $car);
        $car->load('features');

        return view('cars.edit', ['car' => $car] + $this->formData($request->user()));
    }

    public function update(UpdateCarRequest $request, Car $car)
    {
        $this->authorize('update', $car);

        $attributes = $request->carAttributes();
        $attributes['branch_id'] = $request->user()->isAdmin()
            ? $request->input('branch_id', $car->branch_id)
            : $car->branch_id; // el personal de sucursal no puede mover coches a otra sucursal

        if ($request->has('published')) {
            $attributes['published_at'] = $request->boolean('published') ? ($car->published_at ?? now()) : null;
        }

        $car->update($attributes);
        $car->features()->sync($request->input('features', []));

        if ($request->hasFile('images')) {
            $this->imageService->save($car, (array) $request->file('images'));
        }

        return redirect()->route('cars.index')->with('success', __('Vehicle updated'));
    }

    // Baja lógica (soft delete): las reservas históricas siguen apuntando al vehículo
    public function destroy(Car $car)
    {
        $this->authorize('delete', $car);

        $car->delete();

        return redirect()->route('cars.index')->with('success', __('Vehicle removed from the fleet'));
    }

    private function branchFor(User $user, $requested): int
    {
        return $user->isAdmin() ? (int) $requested : $user->branch_id;
    }

    private function formData(User $user): array
    {
        return [
            'makers'    => Maker::orderBy('name')->get(),
            // Todos los modelos: el formulario los filtra por la marca elegida (select dependiente)
            'models'    => CarModel::orderBy('name')->get(),
            'carTypes'  => CarType::orderBy('name')->get(),
            'fuelTypes' => FuelType::orderBy('name')->get(),
            'features'  => Feature::orderBy('category')->orderBy('name')->get(),
            'branches'  => $user->isAdmin() ? Branch::orderBy('name')->get() : Branch::whereKey($user->branch_id)->get(),
        ];
    }
}
