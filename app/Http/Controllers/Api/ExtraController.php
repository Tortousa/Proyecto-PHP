<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ExtraRequest;
use App\Http\Resources\ExtraResource;
use App\Models\Extra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Group;

// API de extras (GPS, silla infantil...): listado y detalle públicos de los activos;
// alta, edición y baja solo para el admin (rutas con auth:sanctum + rol:admin).
#[Group('Extras', 'Add-ons customers can book with a rental (public list). Writing requires an admin token.')]
class ExtraController extends Controller
{
    use ApiResponses;

    public function index(): JsonResponse
    {
        $extras = Extra::active()->orderBy('name')->get();

        return $this->success(ExtraResource::collection($extras), ['total' => $extras->count()]);
    }

    public function show(Request $request, Extra $extra): JsonResponse
    {
        abort_unless($extra->is_active || $request->user('sanctum')?->isAdmin(), 404);

        return $this->success(new ExtraResource($extra));
    }

    #[Authenticated]
    public function store(ExtraRequest $request): JsonResponse
    {
        $extra = Extra::create($request->validated());

        return $this->success(new ExtraResource($extra->refresh()), ['message' => __('Extra created.')], 201);
    }

    #[Authenticated]
    public function update(ExtraRequest $request, Extra $extra): JsonResponse
    {
        // El precio acordado de las reservas hechas está congelado en rental_extra: cambiarlo aquí no les afecta
        $extra->update($request->validated());

        return $this->success(new ExtraResource($extra), ['message' => __('Extra updated.')]);
    }

    #[Authenticated]
    public function destroy(Extra $extra): JsonResponse
    {
        // Las reservas lo referencian (restrictOnDelete): si ya se ha contratado, se desactiva en vez de borrarlo
        if ($extra->rentals()->exists()) {
            return response()->json(['message' => __('This extra is used in rentals: deactivate it instead.')], 409);
        }

        $extra->delete();

        return $this->success(null, ['message' => __('Extra deleted.')]);
    }
}
