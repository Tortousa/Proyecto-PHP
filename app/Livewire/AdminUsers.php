<?php

namespace App\Livewire;

use App\Events\StaffAccountCreated;
use App\Livewire\Forms\UserForm;
use App\Models\Branch;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

// Panel de usuarios del admin (CRUD completo):
// - Crear: alta de personal; el empleado recibe un correo para elegir su contraseña.
// - Leer: listado con buscador.
// - Editar: nombre, email, rol y sucursal.
// - Borrar: cierra la cuenta; si tiene historial se anonimiza (AccountService).
// Cada acción se comprueba con UserPolicy, no solo con el middleware de la página.
class AdminUsers extends Component
{
    use WithPagination;

    public UserForm $form;

    public string $search = '';

    // null = sin formulario abierto; 0 = alta; id = edición
    public ?int $editingId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('create', User::class);

        $this->form->reset();
        $this->form->resetValidation();
        $this->editingId = 0;
    }

    public function edit(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->authorize('update', $user);

        $this->form->resetValidation();
        $this->form->load($user);
        $this->editingId = $user->id;
    }

    public function save(): void
    {
        if ($this->form->user) {
            $this->authorize('update', $this->form->user);
        } else {
            $this->authorize('create', User::class);
        }

        $isNew = !$this->form->user;
        $user  = $this->form->save();

        if ($isNew) {
            StaffAccountCreated::dispatch($user);
            session()->flash('users_success', __('User created. An email has been sent to :email to choose a password.', ['email' => $user->email]));
        } else {
            session()->flash('users_success', __('User saved: :name', ['name' => $user->name]));
        }

        $this->cancel();
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->form->reset();
        $this->form->resetValidation();
    }

    public function delete(int $userId, AccountService $accounts): void
    {
        $user = User::findOrFail($userId);
        $this->authorize('remove', $user);

        try {
            $result = $accounts->close($user);
        } catch (ValidationException $e) {
            session()->flash('users_error', $e->errors()['account'][0]);

            return;
        }

        session()->flash('users_success', $result === AccountService::ANONYMIZED
            ? __('The user had rentals or workshop orders: their personal data has been removed and the history kept.')
            : __('User deleted.'));
    }

    public function render()
    {
        $users = User::with('branch')->withCount('rentals')
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")))
            ->orderByRaw('anonymized_at is not null') // las cuentas cerradas, al final
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin-users', [
            'users'    => $users,
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }
}
