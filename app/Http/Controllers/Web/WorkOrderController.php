<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Órdenes de trabajo de taller. El admin ve todas; gerente y mecánico, las de los coches de su sucursal.
class WorkOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureBranchAssigned($user);

        $orders = WorkOrder::with(['car.maker', 'car.model', 'reporter', 'mechanic'])
            ->when(!$user->isAdmin(), fn ($query) => $query->whereHas(
                'car', fn ($cars) => $cars->atBranch($user->branch_id)
            ))
            ->latest()
            ->paginate(15);

        $cars = Car::with(['maker', 'model'])
            ->when(!$user->isAdmin(), fn ($query) => $query->atBranch($user->branch_id))
            ->orderBy('id')
            ->get();

        return view('work-orders.index', compact('orders', 'cars'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureBranchAssigned($user);
        $data = $request->validate([
            'car_id'      => ['required', 'integer', 'exists:cars,id'],
            'type'        => ['required', 'in:' . implode(',', array_keys(WorkOrder::TYPES))],
            'description' => ['required', 'string', 'max:5000'],
            'odometer'    => ['nullable', 'integer', 'min:0'],
            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $car = Car::findOrFail($data['car_id']);
        $this->authorizeBranch($user, $car);

        WorkOrder::create($data + [
            'start_date'     => $data['start_date'] ?? now()->toDateString(),
            'reported_by_id' => $user->id,
            'assigned_to_id' => $user->hasRole(User::MECHANIC) ? $user->id : null,
            'status'         => 'open',
        ]);

        return back()->with('success', __('Work order created.'));
    }

    public function update(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $user = $request->user();
        $this->ensureBranchAssigned($user);
        $this->authorizeBranch($user, $workOrder->car);
        $data = $request->validate([
            'status'   => ['required', 'in:in_progress,completed'],
            'findings' => ['nullable', 'string', 'max:5000'],
            'cost'     => ['nullable', 'numeric', 'min:0'],
        ]);

        $workOrder->update($data + [
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ]);

        return back()->with('success', __('Work order updated.'));
    }

    private function ensureBranchAssigned(User $user): void
    {
        abort_unless($user->isAdmin() || $user->branch_id !== null, 403);
    }

    private function authorizeBranch(User $user, Car $car): void
    {
        abort_unless($user->isAdmin() || $user->worksAt($car->branch_id), 403);
    }
}
