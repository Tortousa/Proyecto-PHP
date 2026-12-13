<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Cierre de cuentas (desde el perfil o desde el panel del admin).
// - Sin historial: la cuenta se borra del todo.
// - Con historial (reservas o partes de taller): se anonimiza. Las facturas deben conservarse
//   y las reservas y órdenes apuntan al usuario, así que se mantiene la fila pero sin datos
//   personales y sin forma de volver a entrar.
// - Con un vehículo en alquiler ahora mismo: no se puede cerrar hasta devolverlo.
class AccountService
{
    public const DELETED = 'deleted';
    public const ANONYMIZED = 'anonymized';

    // Lanza una ValidationException (clave 'account') si la cuenta no se puede cerrar todavía
    public function ensureCanClose(User $user): void
    {
        if ($user->rentals()->where('status', 'active')->exists()) {
            throw ValidationException::withMessages([
                'account' => __('This account has a vehicle currently rented: it can be closed once the vehicle is returned.'),
            ]);
        }
    }

    public function close(User $user): string
    {
        $this->ensureCanClose($user);

        return DB::transaction(function () use ($user) {
            // Las solicitudes y reservas que aún no han empezado se cancelan: el coche vuelve a estar libre
            $user->rentals()->whereIn('status', ['requested', 'confirmed'])->update(['status' => 'cancelled']);

            $user->favouriteCars()->detach();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $hasHistory = $user->rentals()->exists()
                || $user->workOrders()->exists();

            if (!$hasHistory) {
                $user->delete();

                return self::DELETED;
            }

            $this->anonymize($user);

            return self::ANONYMIZED;
        });
    }

    // Sustituye los datos personales; el email .invalid y la contraseña aleatoria impiden entrar
    // (ni con contraseña, ni con Google, ni pidiendo un enlace de recuperación).
    private function anonymize(User $user): void
    {
        $user->forceFill([
            'name'              => __('Deleted user'),
            'email'             => "deleted-{$user->id}@segundamarcha.invalid",
            'phone'             => null,
            'google_id'         => null,
            'facebook_id'       => null,
            'password'          => Str::password(40),
            'remember_token'    => null,
            'rol'               => User::CUSTOMER,
            'branch_id'         => null,
            'email_verified_at' => null,
            'anonymized_at'     => now(),
        ])->save();

        // Partes de taller asignados que siguen abiertos: quedan sin asignar para que otro los recoja
        $user->assignedWorkOrders()->where('status', '!=', 'completed')->update(['assigned_to_id' => null]);
    }
}
