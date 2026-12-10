<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Car;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Cifras de actividad de una sucursal (o de todas) en un periodo.
// Las usan el panel de informes (Livewire ReportsPanel) y el PDF del informe de sucursal,
// así los dos muestran siempre lo mismo.
//
// Criterios:
// - Una reserva cuenta en la sucursal donde se recoge y en el periodo en que empieza.
// - Ingresos = facturas emitidas en el periodo (lo realmente facturado, IVA incluido).
// - Ocupación = días alquilados dentro del periodo / (coches de la flota × días del periodo).
class ReportService
{
    // Estados que ocupan el coche de verdad (una solicitud pendiente todavía no)
    private const OCCUPYING = ['confirmed', 'active', 'completed'];

    // Estados de reservas que no salieron adelante
    private const DISCARDED = ['cancelled', 'rejected'];

    // Último día permitido para un informe que empieza en $from (máximo un año).
    // Si $from no es una fecha válida devuelve hoy + 1 año: la regla 'date' ya marcará el error,
    // pero así la validación no revienta al calcular el límite.
    public static function maxEndDate(?string $from): string
    {
        try {
            $start = Carbon::parse($from ?: 'today');
        } catch (\Throwable) {
            $start = now();
        }

        return $start->addYear()->toDateString();
    }

    public function branchActivity(?Branch $branch, Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to   = $to->copy()->startOfDay();
        $days = (int) $from->diffInDays($to) + 1;

        $rentals = $this->rentalsQuery($branch)
            ->whereDate('start_date', '>=', $from->toDateString())
            ->whereDate('start_date', '<=', $to->toDateString())
            ->with(['car.maker', 'car.model'])
            ->get();

        $valid    = $rentals->whereNotIn('status', self::DISCARDED);
        $invoices = $this->invoicesQuery($branch)
            ->whereDate('issued_at', '>=', $from->toDateString())
            ->whereDate('issued_at', '<=', $to->toDateString())
            ->get();

        $fleet      = $this->fleetSize($branch);
        $rentedDays = $this->rentedDays($branch, $from, $to);

        return [
            'branch'    => $branch,
            'from'      => $from,
            'to'        => $to,
            'days'      => $days,
            'rentals'   => [
                'total'     => $rentals->count(),
                'by_status' => collect(Rental::STATUSES)->map(fn ($label, $status) => [
                    'status' => $status,
                    'label'  => $label,
                    'count'  => $rentals->where('status', $status)->count(),
                ])->values(),
                'avg_days'  => round((float) $valid->avg('days'), 1),
                'booked'    => round((float) $valid->sum('total_price'), 2),
            ],
            'revenue'   => [
                'invoices'   => $invoices->count(),
                'base'       => round((float) $invoices->sum('base_amount'), 2),
                'tax'        => round((float) $invoices->sum('tax_amount'), 2),
                'total'      => round((float) $invoices->sum('total'), 2),
                'avg_ticket' => $invoices->isEmpty() ? 0.0 : round((float) $invoices->avg('total'), 2),
            ],
            'occupancy' => [
                'fleet'       => $fleet,
                'rented_days' => $rentedDays,
                'capacity'    => $fleet * $days,
                'percent'     => $fleet === 0 ? 0.0 : round($rentedDays * 100 / ($fleet * $days), 1),
            ],
            'top_cars'  => $this->topCars($valid),
            'workshop'  => $this->workshop($branch, $from, $to),
            'branches'  => $branch ? collect() : $this->perBranch($from, $to),
        ];
    }

    // Reservas que se recogen en la sucursal (todas si no hay sucursal)
    private function rentalsQuery(?Branch $branch): Builder
    {
        return Rental::query()->when($branch, fn (Builder $q) => $q->where('pickup_branch_id', $branch->id));
    }

    private function invoicesQuery(?Branch $branch): Builder
    {
        return Invoice::query()->when($branch, fn (Builder $q) => $q->whereHas(
            'rental', fn (Builder $r) => $r->where('pickup_branch_id', $branch->id)
        ));
    }

    private function fleetSize(?Branch $branch): int
    {
        return Car::query()->when($branch, fn (Builder $q) => $q->atBranch($branch))->count();
    }

    // Días de alquiler que caen dentro del periodo (una reserva que empieza antes o acaba después
    // solo cuenta la parte solapada)
    private function rentedDays(?Branch $branch, Carbon $from, Carbon $to): int
    {
        return (int) $this->rentalsQuery($branch)
            ->whereIn('status', self::OCCUPYING)
            ->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString())
            ->get(['start_date', 'end_date'])
            ->sum(function (Rental $rental) use ($from, $to) {
                $start = $rental->start_date->max($from);
                $end   = $rental->end_date->min($to);

                return (int) $start->diffInDays($end) + 1;
            });
    }

    // Los 5 coches con más reservas en el periodo
    private function topCars(Collection $rentals): Collection
    {
        return $rentals->groupBy('car_id')
            ->map(fn (Collection $group) => [
                'car'     => $group->first()->car,
                'rentals' => $group->count(),
                'days'    => (int) $group->sum('days'),
                'amount'  => round((float) $group->sum('total_price'), 2),
            ])
            ->sortByDesc('rentals')
            ->take(5)
            ->values();
    }

    private function workshop(?Branch $branch, Carbon $from, Carbon $to): array
    {
        $orders = WorkOrder::query()
            ->when($branch, fn (Builder $q) => $q->whereHas('car', fn (Builder $c) => $c->atBranch($branch)))
            ->whereDate('start_date', '>=', $from->toDateString())
            ->whereDate('start_date', '<=', $to->toDateString())
            ->get();

        return [
            'opened'    => $orders->count(),
            'completed' => $orders->where('status', 'completed')->count(),
            'cost'      => round((float) $orders->sum('cost'), 2),
        ];
    }

    // Resumen por sucursal (solo en el informe global del admin)
    private function perBranch(Carbon $from, Carbon $to): Collection
    {
        return Branch::active()->orderBy('code')->get()->map(function (Branch $branch) use ($from, $to) {
            $days     = (int) $from->diffInDays($to) + 1;
            $fleet    = $this->fleetSize($branch);
            $rented   = $this->rentedDays($branch, $from, $to);
            $revenue  = (float) $this->invoicesQuery($branch)
                ->whereDate('issued_at', '>=', $from->toDateString())
                ->whereDate('issued_at', '<=', $to->toDateString())
                ->sum('total');

            return [
                'branch'    => $branch,
                'rentals'   => $this->rentalsQuery($branch)
                    ->whereDate('start_date', '>=', $from->toDateString())
                    ->whereDate('start_date', '<=', $to->toDateString())
                    ->count(),
                'revenue'   => round($revenue, 2),
                'fleet'     => $fleet,
                'occupancy' => $fleet === 0 ? 0.0 : round($rented * 100 / ($fleet * $days), 1),
            ];
        });
    }
}
