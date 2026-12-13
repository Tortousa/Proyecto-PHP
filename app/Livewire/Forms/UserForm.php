<?php

namespace App\Livewire\Forms;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Form;

// Formulario de alta y edición de usuarios del panel del admin (AdminUsers).
// - Alta: solo personal (admin, gerente, agente, mecánico); los clientes se registran solos.
//   No se pide contraseña: el empleado recibe un correo para elegirla (StaffAccountCreated).
// - Edición: cualquier rol, salvo cambiarse el propio rol (el admin perdería el acceso al panel).
class UserForm extends Form
{
    public ?User $user = null;

    public string $name = '';
    public string $email = '';
    public string $rol = User::AGENT;
    public ?int $branch_id = null;

    public function rules(): array
    {
        $roles = $this->user ? array_keys(User::ROLES) : User::STAFF_ROLES;

        // El propio admin no puede cambiar su rol
        if ($this->user && $this->user->is(auth()->user())) {
            $roles = [$this->user->rol];
        }

        return [
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user?->id)],
            'rol'       => ['required', Rule::in($roles)],
            'branch_id' => [Rule::requiredIf(fn () => in_array($this->rol, User::BRANCH_ROLES, true)), 'nullable', 'integer', 'exists:branches,id'],
        ];
    }

    public function validationAttributes(): array
    {
        return ['name' => __('name'), 'email' => __('email'), 'rol' => __('role'), 'branch_id' => __('branch')];
    }

    public function load(User $user): void
    {
        $this->user = $user;
        $this->fill([
            'name'      => $user->name,
            'email'     => $user->email,
            'rol'       => $user->rol,
            'branch_id' => $user->branch_id,
        ]);
    }

    // Devuelve el usuario guardado y si es nuevo (para lanzar la invitación)
    public function save(): User
    {
        $this->email = Str::lower(trim($this->email));
        $this->validate();

        $user = $this->user ?? new User;
        $user->fill([
            'name'      => $this->name,
            'email'     => $this->email,
            'rol'       => $this->rol,
            // Clientes y admin no pertenecen a una sucursal
            'branch_id' => in_array($this->rol, User::BRANCH_ROLES, true) ? $this->branch_id : null,
        ]);

        if (!$user->exists) {
            // Contraseña aleatoria que nadie conoce hasta que el empleado elija la suya.
            // El correo ya está comprobado: lo ha escrito el admin y el enlace de la invitación llega a él.
            $user->password = Str::password(40);
            $user->email_verified_at = now();
        }

        $user->save();

        return $user;
    }
}
