<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Auth\Access\Response;

// Gestión interna de una sucursal: el gerente administra su propio personal (agentes y mecánicos).
// - gerente: solo el de su sucursal, y nunca a sí mismo.
// - el resto de roles: sin acceso (el admin gestiona usuarios desde /admin/users).
class BranchPolicy
{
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
