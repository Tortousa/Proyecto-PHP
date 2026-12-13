<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\BranchRequest;
use App\Http\Resources\BranchResource;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Group;

// API de sucursales: listado y detalle públicos (solo activas); alta, edición y baja con token + BranchPolicy.
// Igual que en el panel Livewire: el admin lo gestiona todo y el gerente solo contacto y horario de la suya.
#[Group('Branches', 'Active branches (public). Admin manages everything; a branch manager only edits contact details and opening hours of their own branch.')]
class BranchController extends Controller
{
    use ApiResponses;

    private const CONTACT_FIELDS = ['address', 'phone', 'email', 'opens_at', 'closes_at'];

    public function index(): JsonResponse
    {
        $branches = Branch::active()->with('city')->orderBy('name')->get();

        return $this->success(BranchResource::collection($branches), ['total' => $branches->count()]);
    }

    public function show(Request $request, Branch $branch): JsonResponse
    {
        // Una sucursal desactivada solo la ven quienes pueden gestionarla
        $user = $request->user('sanctum');
        abort_unless($branch->is_active || ($user && $user->can('update', $branch)), 404);

        return $this->success(new BranchResource($branch->load('city')));
    }

    #[Authenticated]
    public function store(BranchRequest $request): JsonResponse
    {
        $this->authorize('create', Branch::class);

        $branch = Branch::create($request->validated());

        return $this->success(new BranchResource($branch->load('city')), ['message' => __('Branch created.')], 201);
    }

    #[Authenticated]
    public function update(BranchRequest $request, Branch $branch): JsonResponse
    {
        $this->authorize('update', $branch);

        // El gerente no puede cambiar código, nombre, ciudad ni si está activa: esos campos se ignoran
        $data = $request->user()->can('updateCore', $branch)
            ? $request->validated()
            : $request->safe()->only(self::CONTACT_FIELDS);

        $branch->update($data);

        return $this->success(new BranchResource($branch->load('city')), ['message' => __('Branch updated.')]);
    }

    #[Authenticated]
    public function destroy(Branch $branch): JsonResponse
    {
        // BranchPolicy deniega (403 con motivo) si tiene coches, reservas o personal
        $this->authorize('delete', $branch);

        $branch->delete();

        return $this->success(null, ['message' => __('Branch deleted.')]);
    }
}
