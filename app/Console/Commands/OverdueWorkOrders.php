<?php

namespace App\Console\Commands;

use App\Models\WorkOrder;
use Illuminate\Console\Command;

// Órdenes de taller abiertas o en curso que han pasado su fecha prevista de fin.
// Mientras sigan abiertas el coche no se puede reservar (WorkOrder::blockingBetween).
class OverdueWorkOrders extends Command
{
    protected $signature = 'app:overdue-work-orders';
    protected $description = 'Lists open work orders that have passed their expected end date';

    public function handle(): int
    {
        $orders = WorkOrder::blocking()
            ->with(['car.maker', 'car.model', 'car.branch', 'mechanic'])
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', now()->toDateString())
            ->orderBy('end_date')
            ->get();

        if ($orders->isEmpty()) {
            $this->info(__('There are no overdue work orders.'));

            return self::SUCCESS;
        }

        $this->table([__('Order'), __('Vehicle'), __('Branch'), __('Type'), __('Status'), __('Expected end'), __('Mechanic')], $orders->map(fn (WorkOrder $o) => [
            $o->id,
            $o->car->maker->name . ' ' . $o->car->model->name . ' · ' . $o->car->plate,
            $o->car->branch?->code,
            __(WorkOrder::TYPES[$o->type] ?? $o->type),
            __(WorkOrder::STATUSES[$o->status] ?? $o->status),
            $o->end_date->format('d/m/Y'),
            $o->mechanic?->name ?? __('Unassigned'),
        ]));
        $this->warn(__(':count overdue work orders.', ['count' => $orders->count()]));

        return self::SUCCESS;
    }
}
