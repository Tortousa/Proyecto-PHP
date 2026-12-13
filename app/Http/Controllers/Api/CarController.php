<?php

namespace App\Http\Controllers\Api;

use App\Events\CarPublished;
use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Car\StoreCarRequest;
use App\Http\Requests\Car\UpdateCarRequest;
use App\Http\Resources\CarResource;
use App\Http\Resources\CarSummaryResource;
use App\Models\Car;
use App\Services\CarImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Group;

// API de la flota: catálogo público con filtros y detalle; alta/edición/baja protegidas con Sanctum + CarPolicy.
#[Group('Cars', 'Fleet catalogue (public) and vehicle management (staff, token required).')]
class CarController extends Controller
{
    // Importa el método $this->success() que envuelve toda respuesta en {data, meta}
    use ApiResponses;

    public function __construct(private CarImageService $imageService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Car::published()
            ->when($request->input('branch'), fn ($q, $branch) => $q->atBranch((int) $branch))
            ->when($request->input('car_type'), fn ($q, $type) => $q->where('car_type_id', $type));

        if ($request->input('maker')) {
            $query->byMaker($request->input('maker'));
        }

        if ($request->input('fuel_type')) {
            $query->ofFuelType($request->input('fuel_type'));
        }

        if ($request->input('min_price') && $request->input('max_price')) {
            $query->priceBetween($request->input('min_price'), $request->input('max_price'));
        }

        if ($request->input('state')) {
            $query->inState($request->input('state'));
        }

        // Solo coches libres en esas fechas (sin reservas ni taller). Si viene una fecha, vienen las dos.
        if ($request->hasAny(['start_date', 'end_date'])) {
            $dates = $request->validate([
                'start_date' => ['required', 'date'],
                'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            ]);
            $query->availableBetween($dates['start_date'], $dates['end_date']);
        }

        $cars = $query->with(['maker', 'model', 'carType', 'branch.city', 'primaryImage'])
            ->latest()
            ->paginate(15);

        // La paginación de Laravel ya genera automáticamente {data, links, meta}
        // por eso no usamos $this->success() aquí — el formato ya es correcto
        return CarSummaryResource::collection($cars)->response();
    }

    public function show(Request $request, Car $car): JsonResponse
    {
        // La ruta es pública: si viene un token de Sanctum, el personal puede ver sus coches fuera de catálogo
        abort_unless($car->isVisibleTo($request->user('sanctum')), 404);

        // load() carga las relaciones para que CarResource pueda incluirlas en la respuesta
        $car->load(['maker', 'model', 'carType', 'fuelType', 'branch.city', 'features', 'primaryImage', 'images']);

        // data → coche completo transformado por CarResource (incluye marca, modelo, imágenes...)
        return $this->success(new CarResource($car));
    }

    #[Authenticated]
    public function store(StoreCarRequest $request): JsonResponse
    {
        $this->authorize('create', Car::class);

        $car = new Car($request->carAttributes());
        $car->branch_id    = $request->user()->isAdmin() ? (int) $request->input('branch_id') : $request->user()->branch_id;
        $car->published_at = $request->boolean('published', true) ? now() : null;
        $car->save();
        $car->features()->sync($request->input('features', []));

        if ($request->hasFile('images')) {
            $this->imageService->save($car, (array) $request->file('images'));
        }

        $car->load(['maker', 'model', 'carType', 'fuelType', 'branch.city', 'features', 'images']);

        // El evento dispara NotifyCarPublished → SendCarPublishedEmailJob (cola)
        if ($car->published_at) {
            CarPublished::dispatch($car);
        }

        // data → coche recién creado, meta → mensaje confirmación, 201 → HTTP Created
        return $this->success(new CarResource($car), ['message' => __('Vehicle added to the fleet')], 201);
    }

    #[Authenticated]
    public function update(UpdateCarRequest $request, Car $car): JsonResponse
    {
        $this->authorize('update', $car);

        $attributes = $request->carAttributes();
        if (!$request->user()->isAdmin()) {
            $attributes['branch_id'] = $car->branch_id;
        }
        if ($request->has('published')) {
            $attributes['published_at'] = $request->boolean('published') ? ($car->published_at ?? now()) : null;
        }
        $car->update($attributes);
        if ($request->has('features')) {
            $car->features()->sync($request->input('features', []));
        }

        if ($request->hasFile('images')) {
            $this->imageService->save($car, (array) $request->file('images'));
        }

        $car->load(['maker', 'model', 'carType', 'fuelType', 'branch.city', 'features', 'images']);

        // data → coche actualizado con sus nuevos valores
        return $this->success(new CarResource($car));
    }

    #[Authenticated]
    public function destroy(Car $car): JsonResponse
    {
        $this->authorize('delete', $car);

        $car->delete();

        // data → null porque el coche ya no existe; meta → confirmación del borrado
        return $this->success(null, ['message' => __('Vehicle removed from the fleet')]);
    }
}
