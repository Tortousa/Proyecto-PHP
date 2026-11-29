<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

// Cambio de contraseña desde el perfil (actual + nueva + confirmación).
class UpdatePasswordRequest extends FormRequest
{
    // Bolsa de errores propia: la página de perfil tiene varios formularios
    // y cada uno muestra solo sus errores ($errors->updatePassword).
    protected $errorBag = 'updatePassword';

    public function authorize(): bool
    {
        return true; // solo usuarios autenticados llegan a la ruta
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', Password::defaults(), 'confirmed'],
        ];
    }
}
