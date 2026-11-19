<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Rental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Rental::with(['car.maker', 'car.model', 'customer']);

        if (!$user->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega')) {
            $query->where('customer_id', $user->id);
        } elseif (!$user->hasRole('admin')) {
            abort_unless($user->branch_city_id, 403);
            $query->whereHas('car', fn ($cars) => $cars->where('city_id', $user->branch_city_id));
        }

        return view('rentals.index', ['rentals' => $query->latest()->paginate(15)]);
    }

    public function store(Request $request, Car $car): RedirectResponse
    {
        $data = $request->validate([
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        DB::transaction(function () use ($request, $car, $data) {
            $lockedCar = Car::query()->lockForUpdate()->findOrFail($car->id);

            if (!$lockedCar->is_rentable || !$lockedCar->published_at || $lockedCar->user_id === $request->user()->id) {
                throw ValidationException::withMessages([
                    'car' => 'Este coche no está disponible para alquilar.',
                ]);
            }

            $hasConflict = Rental::query()
                ->where('car_id', $lockedCar->id)
                ->whereNotIn('status', ['rejected', 'cancelled'])
                ->where('start_date', '<=', $data['end_date'])
                ->where('end_date', '>=', $data['start_date'])
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'start_date' => 'El coche ya tiene una reserva en esas fechas.',
                ]);
            }

            $days = Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;
            $dailyRate = (float) $lockedCar->daily_rental_price;

            Rental::create([
                'car_id' => $lockedCar->id,
                'customer_id' => $request->user()->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'daily_rate' => $dailyRate,
                'total_price' => $dailyRate * $days,
            ]);
        });

        return redirect()->route('rentals.index')->with('success', 'Solicitud de alquiler enviada.');
    }

    public function cancel(Request $request, Rental $rental): RedirectResponse
    {
        abort_unless($rental->customer_id === $request->user()->id, 403);
        abort_unless($rental->status === 'requested', 409);

        $rental->update(['status' => 'cancelled']);

        return back()->with('success', 'Solicitud cancelada.');
    }

    public function contract(Request $request, Rental $rental): View
    {
        abort_unless($rental->contract_number, 404);
        $user = $request->user();
        abort_unless(
            $rental->customer_id === $user->id
            || ($user->hasAnyRole('admin', 'gerente_sucursal', 'agente_entrega')
                && ($user->hasRole('admin') || $rental->car->city_id === $user->branch_city_id)),
            403
        );

        $rental->load(['car.maker', 'car.model', 'customer']);

        return view('rentals.contract', compact('rental'));
    }

    public function decision(Request $request, Rental $rental): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:confirmed,rejected']]);
        $this->authorizeOffice($request, $rental);
        abort_unless($rental->status === 'requested', 409);

        $rental->update([
            'status' => $data['status'],
            'managed_by_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Solicitud actualizada.');
    }

    public function handover(Request $request, Rental $rental): RedirectResponse
    {
        $data = $request->validate([
            'customer_signature' => ['required', 'string', 'max:255'],
            'staff_signature' => ['required', 'string', 'max:255'],
            'start_mileage' => ['required', 'integer', 'min:0'],
        ]);
        $this->authorizeOffice($request, $rental);
        abort_unless($rental->status === 'confirmed', 409);

        $rental->update($data + [
            'status' => 'active',
            'managed_by_id' => $request->user()->id,
            'contract_number' => 'ALQ-' . now()->format('Ymd') . '-' . Str::padLeft((string) $rental->id, 6, '0'),
            'handed_over_at' => now(),
        ]);

        return back()->with('success', 'Entrega registrada y contrato firmado.');
    }

    public function returnVehicle(Request $request, Rental $rental): RedirectResponse
    {
        $data = $request->validate([
            'customer_signature' => ['required', 'string', 'max:255'],
            'staff_signature' => ['required', 'string', 'max:255'],
            'end_mileage' => ['required', 'integer', 'min:0'],
        ]);
        $this->authorizeOffice($request, $rental);
        abort_unless($rental->status === 'active', 409);

        if ($data['end_mileage'] < $rental->start_mileage) {
            throw ValidationException::withMessages([
                'end_mileage' => 'El kilometraje de devolución no puede ser menor al de entrega.',
            ]);
        }

        $rental->update([
            'return_customer_signature' => $data['customer_signature'],
            'return_staff_signature' => $data['staff_signature'],
            'end_mileage' => $data['end_mileage'],
            'status' => 'completed',
            'managed_by_id' => $request->user()->id,
            'returned_at' => now(),
        ]);

        return back()->with('success', 'Devolución registrada.');
    }

    private function authorizeOffice(Request $request, Rental $rental): void
    {
        $user = $request->user();
        abort_unless(
            $user->hasRole('admin')
            || ($user->branch_city_id !== null && $rental->car->city_id === $user->branch_city_id),
            403
        );
    }
}