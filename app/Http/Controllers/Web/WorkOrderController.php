<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $this->ensureBranchAssigned($user);

        $orders = WorkOrder::with(['car.maker', 'car.model', 'reporter'])
            ->when(!$user->hasRole('admin'), fn ($query) => $query->whereHas(
                'car', fn ($cars) => $cars->where('city_id', $user->branch_city_id)
            ))
            ->latest()
            ->paginate(15);

        $cars = Car::with(['maker', 'model'])
            ->when(!$user->hasRole('admin'), fn ($query) => $query->where('city_id', $user->branch_city_id))
            ->orderBy('id')
            ->get();

        return view('work-orders.index', compact('orders', 'cars'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureBranchAssigned($user);
        $data = $request->validate([
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'type' => ['required', 'in:' . implode(',', array_keys(WorkOrder::TYPES))],
            'description' => ['required', 'string', 'max:5000'],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'due_date' => ['nullable', 'date'],
        ]);
        $car = Car::findOrFail($data['car_id']);
        $this->authorizeBranch($user, $car);

        WorkOrder::create($data + [
            'reported_by_id' => $user->id,
            'status' => 'open',
        ]);

        return back()->with('success', 'Registro de taller creado.');
    }

    public function update(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $user = $request->user();
        $this->ensureBranchAssigned($user);
        $this->authorizeBranch($user, $workOrder->car);
        $data = $request->validate([
            'status' => ['required', 'in:in_progress,completed'],
            'findings' => ['nullable', 'string', 'max:5000'],
        ]);

        $workOrder->update($data + [
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ]);

        return back()->with('success', 'Registro de taller actualizado.');
    }

    private function ensureBranchAssigned($user): void
    {
        abort_unless($user->hasRole('admin') || $user->branch_city_id !== null, 403);
    }

    private function authorizeBranch($user, Car $car): void
    {
        abort_unless($user->hasRole('admin') || $car->city_id === $user->branch_city_id, 403);
    }
}