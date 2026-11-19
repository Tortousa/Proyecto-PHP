<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Ciclo de vida de una reserva: solicitud (cliente) → confirmación/rechazo → entrega → devolución (personal).
// El personal solo gestiona las reservas que se recogen o devuelven en su sucursal.
class RentalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Rental::with(['car.maker', 'car.model', 'customer', 'pickupBranch']);

        if (!$user->hasAnyRole(User::ADMIN, User::MANAGER, User::AGENT)) {
            $query->where('customer_id', $user->id);
        } elseif (!$user->isAdmin()) {
            abort_unless($user->branch_id, 403);
            $query->where(fn ($q) => $q->where('pickup_branch_id', $user->branch_id)
                ->orWhere('return_branch_id', $user->branch_id));
        }

        return view('rentals.index', ['rentals' => $query->latest()->paginate(15)]);
    }

    public function store(Request $request, Car $car): RedirectResponse
    {
        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        DB::transaction(function () use ($request, $car, $data) {
            // Bloqueo de la fila del coche: dos solicitudes simultáneas no pueden reservar el mismo hueco
            $lockedCar = Car::query()->lockForUpdate()->findOrFail($car->id);

            if (!$lockedCar->published_at || !$request->user()->hasRole(User::CUSTOMER)) {
                throw ValidationException::withMessages([
                    'car' => __('This vehicle is not available for rental.'),
                ]);
            }

            $hasConflict = Rental::query()
                ->where('car_id', $lockedCar->id)
                ->whereIn('status', Rental::BLOCKING_STATUSES)
                ->where('start_date', '<=', $data['end_date'])
                ->where('end_date', '>=', $data['start_date'])
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'start_date' => __('The vehicle is already booked for those dates.'),
                ]);
            }

            $days       = Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;
            $dailyRate  = (float) $lockedCar->daily_rate;
            $baseAmount = round($dailyRate * $days, 2);

            Rental::create([
                'car_id'           => $lockedCar->id,
                'customer_id'      => $request->user()->id,
                'pickup_branch_id' => $lockedCar->branch_id,
                'return_branch_id' => $lockedCar->branch_id,
                'start_date'       => $data['start_date'],
                'end_date'         => $data['end_date'],
                'days'             => $days,
                'daily_rate'       => $dailyRate,
                'base_amount'      => $baseAmount,
                'total_price'      => $baseAmount,
                'deposit_amount'   => $lockedCar->deposit,
            ]);
        });

        return redirect()->route('rentals.index')->with('success', __('Rental request sent.'));
    }

    public function cancel(Request $request, Rental $rental): RedirectResponse
    {
        abort_unless($rental->customer_id === $request->user()->id, 403);
        abort_unless($rental->status === 'requested', 409);

        $rental->update(['status' => 'cancelled']);

        return back()->with('success', __('Request cancelled.'));
    }

    public function contract(Request $request, Rental $rental): View
    {
        abort_unless($rental->contract_number, 404);
        $user = $request->user();
        abort_unless(
            $rental->customer_id === $user->id
            || ($user->hasAnyRole(User::ADMIN, User::MANAGER, User::AGENT)
                && ($user->isAdmin() || $this->worksAtRentalBranch($user, $rental))),
            403
        );

        $rental->load(['car.maker', 'car.model', 'customer', 'pickupBranch', 'returnBranch', 'insurance', 'extras']);

        return view('rentals.contract', compact('rental'));
    }

    public function decision(Request $request, Rental $rental): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:confirmed,rejected']]);
        $this->authorizeOffice($request, $rental);
        abort_unless($rental->status === 'requested', 409);

        $rental->update([
            'status'        => $data['status'],
            'managed_by_id' => $request->user()->id,
        ]);

        return back()->with('success', __('Request updated.'));
    }

    public function handover(Request $request, Rental $rental): RedirectResponse
    {
        $data = $request->validate([
            'customer_signature' => ['required', 'string', 'max:255'],
            'staff_signature'    => ['required', 'string', 'max:255'],
            'start_mileage'      => ['required', 'integer', 'min:0'],
        ]);
        $this->authorizeOffice($request, $rental);
        abort_unless($rental->status === 'confirmed', 409);

        $rental->update($data + [
            'status'          => 'active',
            'deposit_status'  => 'held',
            'managed_by_id'   => $request->user()->id,
            'contract_number' => 'ALQ-' . now()->format('Ymd') . '-' . Str::padLeft((string) $rental->id, 6, '0'),
            'handed_over_at'  => now(),
        ]);

        return back()->with('success', __('Handover registered and contract signed.'));
    }

    public function returnVehicle(Request $request, Rental $rental): RedirectResponse
    {
        $data = $request->validate([
            'customer_signature' => ['required', 'string', 'max:255'],
            'staff_signature'    => ['required', 'string', 'max:255'],
            'end_mileage'        => ['required', 'integer', 'min:0'],
        ]);
        $this->authorizeOffice($request, $rental);
        abort_unless($rental->status === 'active', 409);

        if ($data['end_mileage'] < $rental->start_mileage) {
            throw ValidationException::withMessages([
                'end_mileage' => __('Return mileage cannot be lower than the handover mileage.'),
            ]);
        }

        DB::transaction(function () use ($rental, $data, $request) {
            $rental->update([
                'return_customer_signature' => $data['customer_signature'],
                'return_staff_signature'    => $data['staff_signature'],
                'end_mileage'               => $data['end_mileage'],
                'status'                    => 'completed',
                'managed_by_id'             => $request->user()->id,
                'returned_at'               => now(),
            ]);

            // El vehículo queda en la sucursal de devolución con el kilometraje actualizado
            $rental->car->update([
                'mileage'   => max($rental->car->mileage, $data['end_mileage']),
                'branch_id' => $rental->return_branch_id ?? $rental->car->branch_id,
            ]);
        });

        return back()->with('success', __('Return registered.'));
    }

    private function authorizeOffice(Request $request, Rental $rental): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $this->worksAtRentalBranch($user, $rental), 403);
    }

    // El personal gestiona las reservas que se recogen o se devuelven en su sucursal
    private function worksAtRentalBranch(User $user, Rental $rental): bool
    {
        return $user->worksAt($rental->pickup_branch_id) || $user->worksAt($rental->return_branch_id);
    }
}
