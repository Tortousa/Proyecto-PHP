<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;

use App\Http\Requests\User\ProfileUpdateRequest;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Gestión del perfil propio del usuario autenticado.
// 'me'     → vista de resumen con sus coches y favoritos (solo lectura)
// 'edit'   → formulario de edición de datos personales
// 'update' → guarda los cambios (resetea email_verified_at si cambia el email)
// 'destroy'→ cierra la cuenta tras confirmar la contraseña (se borra o se anonimiza: AccountService)
class ProfileController extends Controller
{
    // Carga relaciones con eager loading para evitar N+1 queries en la vista
    public function me(Request $request): View
    {
        $user = $request->user()->load([
            'branch',
            'rentals.car.maker',
            'rentals.car.model',
            'favouriteCars.maker',
            'favouriteCars.model',
            'favouriteCars.primaryImage',
        ]);

        return view('profile.me', compact('user'));
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $this->authorize('update', $request->user());

        $request->user()->fill($request->validated());

        // Si el email cambia, hay que re-verificar — se anula la verificación anterior
        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request, AccountService $accounts): RedirectResponse
    {
        $this->authorize('delete', $request->user());

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        try {
            $accounts->ensureCanClose($user);
        } catch (ValidationException $e) {
            // Mismo bag que la contraseña para que el mensaje salga dentro del modal de confirmación
            throw ValidationException::withMessages(['password' => $e->errors()['account']])->errorBag('userDeletion');
        }

        // Primero se cierra la sesión: logout() guarda el remember_token del usuario
        // y, si ya estuviera borrado, lo volvería a crear
        Auth::logout();

        $accounts->close($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}


