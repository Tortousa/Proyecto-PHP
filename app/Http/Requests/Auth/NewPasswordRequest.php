<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

// Restablecer la contraseña desde el enlace del email (token + email + nueva contraseña).
class NewPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta es para invitados; el token se comprueba en Password::reset()
    }

    public function rules(): array
    {
        return [
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
