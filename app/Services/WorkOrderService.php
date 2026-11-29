<?php

namespace App\Services;

use App\Models\Car;
use App\Models\User;
use App\Models\WorkOrder;

// Servicio de taller: apertura y avance de las órdenes de trabajo.
// La autorización (coche de la sucursal del usuario) la hace WorkOrderPolicy en el controlador.
class WorkOrderService
{
    // Abre una orden para un coche. Si la abre un mecánico, queda asignada a él;
    // si no se indica fecha de inicio, el coche entra en el taller hoy.
    public function open(User $reporter, Car $car, array $data): WorkOrder
    {
        return WorkOrder::create([
            'car_id'         => $car->id,
            'type'           => $data['type'],
            'description'    => $data['description'],
            'odometer'       => $data['odometer'] ?? null,
            'start_date'     => $data['start_date'] ?? now()->toDateString(),
            'end_date'       => $data['end_date'] ?? null,
            'reported_by_id' => $reporter->id,
            'assigned_to_id' => $reporter->hasRole(User::MECHANIC) ? $reporter->id : null,
            'status'         => 'open',
        ]);
    }

    // Pasa la orden a "en curso" o la cierra; al completarla el coche deja de estar retenido
    // (deja de contar en WorkOrder::blockingBetween y vuelve a poder reservarse).
    public function progress(WorkOrder $workOrder, User $mechanic, array $data): WorkOrder
    {
        $workOrder->update([
            'status'         => $data['status'],
            'findings'       => $data['findings'] ?? $workOrder->findings,
            'cost'           => $data['cost'] ?? $workOrder->cost,
            'assigned_to_id' => $workOrder->assigned_to_id
                ?? ($mechanic->hasRole(User::MECHANIC) ? $mechanic->id : null),
            'completed_at'   => $data['status'] === 'completed' ? now() : null,
        ]);

        return $workOrder;
    }
}
