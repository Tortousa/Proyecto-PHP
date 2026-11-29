<?php

namespace App\Services;

use App\Events\RentalDecided;
use App\Events\RentalRequested;
use App\Events\RentalReturned;
use App\Models\Car;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

// Servicio con el ciclo de vida de una reserva:
// solicitud (cliente) → confirmación o rechazo → entrega → devolución (personal), o cancelación.
// Los controladores solo autorizan (RentalPolicy) y validan (FormRequest); las reglas de negocio
// (disponibilidad, importes congelados, transiciones de estado, factura) están aquí.
// Si una acción no corresponde al estado actual de la reserva se responde 409 (conflicto).
// Cada paso lanza su evento (RentalRequested, RentalDecided, RentalReturned) una vez guardado:
// de ahí cuelgan los avisos por email, que se envían en cola.
class RentalService
{
    // Crea una solicitud congelando la tarifa diaria y la fianza del coche en ese momento.
    // Bloquea la fila del coche para que dos solicitudes simultáneas no reserven el mismo hueco.
    public function request(User $customer, Car $car, string $start, string $end): Rental
    {
        $rental = DB::transaction(function () use ($customer, $car, $start, $end) {
            $car = Car::query()->lockForUpdate()->findOrFail($car->id);

            $this->ensureBookable($car, $start, $end);

            $days       = Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;
            $dailyRate  = (float) $car->daily_rate;
            $baseAmount = round($dailyRate * $days, 2);

            // refresh(): carga los valores por defecto de la BD (status, payment_status...)
            return Rental::create([
                'car_id'           => $car->id,
                'customer_id'      => $customer->id,
                'pickup_branch_id' => $car->branch_id,
                'return_branch_id' => $car->branch_id,
                'start_date'       => $start,
                'end_date'         => $end,
                'days'             => $days,
                'daily_rate'       => $dailyRate,
                'base_amount'      => $baseAmount,
                'total_price'      => $baseAmount,
                'deposit_amount'   => $car->deposit,
            ])->refresh();
        });

        RentalRequested::dispatch($rental);

        return $rental;
    }

    // El personal confirma o rechaza una solicitud pendiente
    public function decide(Rental $rental, User $staff, string $status): Rental
    {
        $this->ensureStatus($rental, 'requested');

        $rental->update([
            'status'        => $status,
            'managed_by_id' => $staff->id,
        ]);

        RentalDecided::dispatch($rental);

        return $rental;
    }

    // El cliente cancela su solicitud mientras sigue pendiente
    public function cancel(Rental $rental): Rental
    {
        $this->ensureStatus($rental, 'requested');

        $rental->update(['status' => 'cancelled']);

        return $rental;
    }

    // Entrega del vehículo: firmas, km de salida, retención de la fianza y número de contrato
    public function handover(Rental $rental, User $staff, array $data): Rental
    {
        $this->ensureStatus($rental, 'confirmed');

        $rental->update([
            'customer_signature' => $data['customer_signature'],
            'staff_signature'    => $data['staff_signature'],
            'start_mileage'      => $data['start_mileage'],
            'status'             => 'active',
            'deposit_status'     => 'held',
            'managed_by_id'      => $staff->id,
            'contract_number'    => $this->contractNumber($rental),
            'handed_over_at'     => now(),
        ]);

        return $rental;
    }

    // Devolución: cierra la reserva, devuelve la fianza, deja el coche en la sucursal de devolución
    // con el kilometraje actualizado y emite la factura (igual que hace el seeder con las completadas).
    public function returnVehicle(Rental $rental, User $staff, array $data): Rental
    {
        $this->ensureStatus($rental, 'active');

        DB::transaction(function () use ($rental, $staff, $data) {
            $rental->update([
                'return_customer_signature' => $data['customer_signature'],
                'return_staff_signature'    => $data['staff_signature'],
                'end_mileage'               => $data['end_mileage'],
                'status'                    => 'completed',
                'deposit_status'            => 'returned',
                'managed_by_id'             => $staff->id,
                'returned_at'               => now(),
            ]);

            $rental->car->update([
                'mileage'   => max($rental->car->mileage, $data['end_mileage']),
                'branch_id' => $rental->return_branch_id ?? $rental->car->branch_id,
            ]);

            Invoice::issueFor($rental->fresh());
        });

        $rental->refresh();
        RentalReturned::dispatch($rental);

        return $rental;
    }

    // El coche debe estar en el catálogo (publicado y de una sucursal activa)
    // y libre en esas fechas (ni reservado ni en el taller)
    private function ensureBookable(Car $car, string $start, string $end): void
    {
        if (!$car->isBookable()) {
            throw ValidationException::withMessages([
                'car' => __('This vehicle is not available for rental.'),
            ]);
        }

        if ($car->rentals()->overlapping($start, $end)->exists()) {
            throw ValidationException::withMessages([
                'start_date' => __('The vehicle is already booked for those dates.'),
            ]);
        }

        if ($car->workOrders()->blockingBetween($start, $end)->exists()) {
            throw ValidationException::withMessages([
                'start_date' => __('The vehicle is in the workshop on those dates.'),
            ]);
        }
    }

    private function ensureStatus(Rental $rental, string $expected): void
    {
        if ($rental->status !== $expected) {
            throw new ConflictHttpException(__('This action is not allowed for the current rental status.'));
        }
    }

    // ALQ-{fecha}-{id de 6 dígitos}
    private function contractNumber(Rental $rental): string
    {
        return 'ALQ-' . now()->format('Ymd') . '-' . Str::padLeft((string) $rental->id, 6, '0');
    }
}
