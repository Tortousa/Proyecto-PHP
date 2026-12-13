<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\InsuranceRequest;
use App\Http\Resources\InsuranceResource;
use App\Models\Insurance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Group;

// API de seguros: listado y detalle públicos de las coberturas activas;
// alta, edición y baja solo para el admin (rutas con auth:sanctum + rol:admin).
#[Group('Insurances', 'Insurance covers (public list). Writing requires an admin token.')]
class InsuranceController extends Controller
{
    use ApiResponses;

    public function index(): JsonResponse
    {
        $insurances = Insurance::active()->orderBy('daily_price')->get();

        return $this->success(InsuranceResource::collection($insurances), ['total' => $insurances->count()]);
    }

    public function show(Request $request, Insurance $insurance): JsonResponse
    {
        abort_unless($insurance->is_active || $request->user('sanctum')?->isAdmin(), 404);

        return $this->success(new InsuranceResource($insurance));
    }

    #[Authenticated]
    public function store(InsuranceRequest $request): JsonResponse
    {
        $insurance = Insurance::create($request->validated());

        return $this->success(new InsuranceResource($insurance->refresh()), ['message' => __('Insurance created.')], 201);
    }

    #[Authenticated]
    public function update(InsuranceRequest $request, Insurance $insurance): JsonResponse
    {
        // Las reservas guardan su propia copia de precio y franquicia: cambiarlos aquí no les afecta
        $insurance->update($request->validated());

        return $this->success(new InsuranceResource($insurance), ['message' => __('Insurance updated.')]);
    }

    #[Authenticated]
    public function destroy(Insurance $insurance): JsonResponse
    {
        // Borrarla dejaría reservas sin seguro (nullOnDelete): si ya se ha contratado, se desactiva
        if ($insurance->rentals()->exists()) {
            return response()->json(['message' => __('This insurance is used in rentals: deactivate it instead.')], 409);
        }

        $insurance->delete();

        return $this->success(null, ['message' => __('Insurance deleted.')]);
    }
}
