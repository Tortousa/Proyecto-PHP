<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;

use App\Http\Requests\User\UserUpdateRequest;
use App\Models\User;
use App\Models\Branch;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// CRUD de usuarios — solo accesible para administradores (middleware rol:admin)
class UserController extends Controller
{
    // Lista todos los usuarios paginados con su número de reservas
    public function index(): View
    {
        $users = User::with('branch')->withCount('rentals')->latest()->paginate(15);
        $failedJobs = AdminToolsController::recentFailures();

        return view('admin.index', compact('users', 'failedJobs'));
    }

    // Muestra el perfil de un usuario con sus reservas y vehículos guardados
    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load([
            'branch', 'rentals.car.maker', 'rentals.car.model',
            'favouriteCars.maker', 'favouriteCars.model', 'favouriteCars.primaryImage',
        ]);

        return view('admin.show', compact('user'));
    }

    // Formulario de edición del usuario
    public function edit(User $user): View
    {
        $this->authorize('update', $user);
        $branches = Branch::orderBy('name')->get();

        return view('admin.edit', compact('user', 'branches'));
    }

    // Actualiza datos y rol del usuario — validación delegada a UserUpdateRequest
    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $user->fill($request->safe()->except('password'));
        if (!in_array($user->rol, User::BRANCH_ROLES, true)) {
            $user->branch_id = null; // clientes y admin no pertenecen a una sucursal
        }

        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
        }

        $user->save();

        return redirect()->route('admin.users.show', $user)->with('status', 'user-updated');
    }

    // Elimina el usuario
    // Se borra o se anonimiza según tenga historial (AccountService)
    public function destroy(User $user, AccountService $accounts): RedirectResponse
    {
        $this->authorize('remove', $user);

        $accounts->close($user);

        return redirect()->route('admin.users.index')->with('status', 'user-deleted');
    }
}


