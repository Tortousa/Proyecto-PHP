<?php

namespace App\Policies;

use App\Models\Car;
use App\Models\User;

// Gestión de la flota. Los coches son de la empresa y pertenecen a una sucursal:
// - admin: toda la flota.
// - gerente: alta, edición y baja de los coches de su sucursal.
// - agente: consulta y edición (disponibilidad, km, publicación) de los de su sucursal.
// - mecánico y cliente: sin acceso a la gestión (el catálogo público no pasa por aquí).
class CarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->hasAnyRole(User::MANAGER, User::AGENT);
    }

    public function view(User $user, Car $car): bool
    {
        return $user->isAdmin() || ($user->isStaff() && $user->worksAt($car->branch_id));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || ($user->hasRole(User::MANAGER) && $user->branch_id !== null);
    }

    public function update(User $user, Car $car): bool
    {
        return $user->isAdmin()
            || ($user->hasAnyRole(User::MANAGER, User::AGENT) && $user->worksAt($car->branch_id));
    }

    public function delete(User $user, Car $car): bool
    {
        return $user->isAdmin()
            || ($user->hasRole(User::MANAGER) && $user->worksAt($car->branch_id));
    }
}
