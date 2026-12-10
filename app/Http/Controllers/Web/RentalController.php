<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rental\HandoverRentalRequest;
use App\Http\Requests\Rental\ReturnRentalRequest;
use App\Models\Car;
use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Ciclo de vida de una reserva: solicitud (cliente) → confirmación/rechazo → entrega → devolución (personal).
// Quién puede hacer cada cosa → RentalPolicy. Qué pasa en cada paso → RentalService.
class RentalController extends Controller
{
    public function __construct(private RentalService $rentals) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Rental::class);

        $rentals = Rental::visibleTo($request->user())
            ->with(['car.maker', 'car.model', 'customer', 'pickupBranch', 'invoice'])
            ->latest()
            ->paginate(15);

        return view('rentals.index', compact('rentals'));
    }

    public function store(Request $request, Car $car): RedirectResponse
    {
        $this->authorize('create', Rental::class);

        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $this->rentals->request($request->user(), $car, $data['start_date'], $data['end_date']);

        return redirect()->route('rentals.index')->with('success', __('Rental request sent.'));
    }

    public function cancel(Rental $rental): RedirectResponse
    {
        $this->authorize('cancel', $rental);

        $this->rentals->cancel($rental);

        return back()->with('success', __('Request cancelled.'));
    }

    public function contract(Rental $rental): View
    {
        abort_unless($rental->contract_number, 404);
        $this->authorize('view', $rental);

        $rental->load(['car.maker', 'car.model', 'customer', 'pickupBranch', 'returnBranch', 'insurance', 'extras']);

        return view('rentals.contract', compact('rental'));
    }

    public function decision(Request $request, Rental $rental): RedirectResponse
    {
        $this->authorize('manage', $rental);

        $data = $request->validate(['status' => ['required', 'in:confirmed,rejected']]);

        $this->rentals->decide($rental, $request->user(), $data['status']);

        return back()->with('success', __('Request updated.'));
    }

    public function handover(HandoverRentalRequest $request, Rental $rental): RedirectResponse
    {
        $this->authorize('manage', $rental);

        $this->rentals->handover($rental, $request->user(), $request->validated());

        return back()->with('success', __('Handover registered and contract signed.'));
    }

    public function returnVehicle(ReturnRentalRequest $request, Rental $rental): RedirectResponse
    {
        $this->authorize('manage', $rental);

        $this->rentals->returnVehicle($rental, $request->user(), $request->validated());

        return back()->with('success', __('Return registered.'));
    }
}
