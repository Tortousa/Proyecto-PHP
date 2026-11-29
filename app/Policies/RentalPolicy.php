<?php

namespace App\Policies;

use App\Models\Rental;
use App\Models\User;

// Reservas. Una reserva pertenece a un cliente y se recoge/devuelve en una o dos sucursales:
// - admin: todas.
// - gerente y agente: gestionan las que se recogen o se devuelven en su sucursal
//   (confirmar o rechazar, entregar y recibir el vehículo).
// - cliente: solicita reservas, ve las suyas y cancela las que aún están pendientes.
// - mecánico: sin acceso a reservas (solo trabaja en el taller).
// El estado de la reserva (si se puede confirmar, entregar...) lo controla RentalService.
class RentalPolicy
{
    // Listado: cada uno ve lo suyo (lo filtra el scope Rental::visibleTo)
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Rental $rental): bool
    {
        return $rental->customer_id === $user->id || $this->manage($user, $rental);
    }

    // Solo los clientes reservan; el personal y el admin gestionan reservas, no las hacen
    public function create(User $user): bool
    {
        return $user->hasRole(User::CUSTOMER);
    }

    public function cancel(User $user, Rental $rental): bool
    {
        return $rental->customer_id === $user->id;
    }

    // Confirmar/rechazar, entrega y devolución
    public function manage(User $user, Rental $rental): bool
    {
        return $user->isAdmin()
            || ($user->hasAnyRole(User::MANAGER, User::AGENT) && $rental->involvesBranch($user->branch_id));
    }
}
