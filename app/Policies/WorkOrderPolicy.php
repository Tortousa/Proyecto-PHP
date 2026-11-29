<?php

namespace App\Policies;

use App\Models\Car;
use App\Models\User;
use App\Models\WorkOrder;

// Órdenes de taller (averías, revisiones, inspecciones):
// - admin: todas.
// - gerente y mecánico: las de los coches de su sucursal.
// - agente y cliente: sin acceso al taller.
class WorkOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $this->isWorkshopStaff($user);
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        return $this->worksOnCar($user, $workOrder->car);
    }

    // Se comprueba contra el coche al que se abre la orden
    public function create(User $user, Car $car): bool
    {
        return $this->worksOnCar($user, $car);
    }

    public function update(User $user, WorkOrder $workOrder): bool
    {
        return $workOrder->status !== 'completed' && $this->worksOnCar($user, $workOrder->car);
    }

    private function worksOnCar(User $user, Car $car): bool
    {
        return $user->isAdmin() || ($this->isWorkshopStaff($user) && $user->worksAt($car->branch_id));
    }

    // Gerente o mecánico con sucursal asignada
    private function isWorkshopStaff(User $user): bool
    {
        return $user->hasAnyRole(User::MANAGER, User::MECHANIC) && $user->branch_id !== null;
    }
}
