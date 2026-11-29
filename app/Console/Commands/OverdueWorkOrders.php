<?php

namespace App\Console\Commands;

use App\Models\WorkOrder;
use Illuminate\Console\Command;

// Órdenes de taller abiertas o en curso que han pasado su fecha prevista de fin.
// Mientras sigan abiertas el coche no se puede reservar (WorkOrder::blockingBetween).
class OverdueWorkOrders extends Command
{
    protected $signature = 'app:overdue-work-orders';
    protected $description = 'Lista las órdenes de taller sin cerrar que han pasado su fecha prevista';

    public function handle(): int
    {
        $orders = WorkOrder::blocking()
            ->with(['car.maker', 'car.model', 'car.branch', 'mechanic'])
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', now()->toDateString())
            ->orderBy('end_date')
            ->get();

        if ($orders->isEmpty()) {
            $this->info('No hay órdenes de taller retrasadas.');

            return self::SUCCESS;
        }

        $this->table(['Orden', 'Vehículo', 'Sucursal', 'Tipo', 'Estado', 'Fin previsto', 'Mecánico'], $orders->map(fn (WorkOrder $o) => [
            $o->id,
            $o->car->maker->name . ' ' . $o->car->model->name . ' · ' . $o->car->plate,
            $o->car->branch?->code,
            WorkOrder::TYPES[$o->type] ?? $o->type,
            WorkOrder::STATUSES[$o->status] ?? $o->status,
            $o->end_date->format('d/m/Y'),
            $o->mechanic?->name ?? 'Sin asignar',
        ]));
        $this->warn("{$orders->count()} órdenes retrasadas.");

        return self::SUCCESS;
    }
}
