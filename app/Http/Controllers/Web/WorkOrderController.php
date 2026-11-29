<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\WorkOrder\StoreWorkOrderRequest;
use App\Http\Requests\WorkOrder\UpdateWorkOrderRequest;
use App\Models\Car;
use App\Models\WorkOrder;
use App\Services\WorkOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Órdenes de trabajo de taller. El admin ve todas; gerente y mecánico, las de los coches de su sucursal.
// Quién puede hacer cada cosa → WorkOrderPolicy. Qué pasa en cada paso → WorkOrderService.
class WorkOrderController extends Controller
{
    public function __construct(private WorkOrderService $workOrders) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', WorkOrder::class);
        $user = $request->user();

        $orders = WorkOrder::visibleTo($user)
            ->with(['car.maker', 'car.model', 'reporter', 'mechanic'])
            ->latest()
            ->paginate(15);

        $cars = Car::with(['maker', 'model'])
            ->when(!$user->isAdmin(), fn ($query) => $query->atBranch($user->branch_id))
            ->orderBy('id')
            ->get();

        return view('work-orders.index', compact('orders', 'cars'));
    }

    public function store(StoreWorkOrderRequest $request): RedirectResponse
    {
        $car = Car::findOrFail($request->validated('car_id'));
        $this->authorize('create', [WorkOrder::class, $car]);

        $this->workOrders->open($request->user(), $car, $request->validated());

        return back()->with('success', __('Work order created.'));
    }

    public function update(UpdateWorkOrderRequest $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('update', $workOrder);

        $this->workOrders->progress($workOrder, $request->user(), $request->validated());

        return back()->with('success', __('Work order updated.'));
    }
}
