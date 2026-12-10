<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Auth\Access\Response;

// Sucursales:
// - admin: alta, edición completa, activar/desactivar y baja (solo si la sucursal está vacía).
// - gerente: ve su sucursal y edita los datos de contacto y el horario (no el código, la ciudad
//   ni si está activa); además administra su propio personal (agentes y mecánicos).
// - el resto de roles: sin acceso (el admin gestiona usuarios desde /admin/users).
class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || ($user->hasRole(User::MANAGER) && $user->branch_id !== null);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    // Contacto y horario
    public function update(User $user, Branch $branch): bool
    {
        return $user->isAdmin() || ($user->hasRole(User::MANAGER) && $user->worksAt($branch));
    }

    // Código, ciudad y estado activo/inactivo
    public function updateCore(User $user, Branch $branch): bool
    {
        return $user->isAdmin();
    }

    // La base de datos no deja borrar una sucursal con coches o reservas (restrictOnDelete),
    // y si tuviera personal sus empleados se quedarían sin sucursal: en esos casos se desactiva.
    public function delete(User $user, Branch $branch): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        $inUse = Car::withTrashed()->where('branch_id', $branch->id)->exists()
            || Rental::where('pickup_branch_id', $branch->id)->orWhere('return_branch_id', $branch->id)->exists()
            || $branch->staff()->exists();

        return $inUse
            ? Response::deny(__('This branch has vehicles, rentals or staff: deactivate it instead.'))
            : Response::allow();
    }

    // Informes de actividad (panel de informes y PDF):
    // el admin ve cualquier sucursal y el global (sin sucursal); el gerente, solo la suya.
    public function viewAnyReports(User $user): bool
    {
        return $user->isAdmin() || ($user->hasRole(User::MANAGER) && $user->branch_id !== null);
    }

    public function viewReports(User $user, ?Branch $branch = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $branch !== null && $user->hasRole(User::MANAGER) && $user->worksAt($branch);
    }

    public function manageStaff(User $user, Branch $branch): bool
    {
        return $user->hasRole(User::MANAGER) && $user->worksAt($branch);
    }

    // Cambiar el rol de un empleado concreto. Si no es de su sucursal responde 404:
    // para el gerente ese empleado "no existe" (no se revela que trabaja en otra sucursal).
    public function changeRole(User $user, Branch $branch, User $employee): Response
    {
        if (!$this->manageStaff($user, $branch) || !$employee->worksAt($branch)) {
            return Response::denyAsNotFound();
        }

        return $employee->id === $user->id
            ? Response::deny(__('You cannot change your own role.'))
            : Response::allow();
    }
}
