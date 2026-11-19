<?php

namespace App\Http\Requests\Car;

use Illuminate\Validation\Rule;

// Edición de un vehículo: mismas reglas que el alta, pero la matrícula
// puede repetirse con la del propio coche.
class UpdateCarRequest extends StoreCarRequest
{
    protected function plateUniqueRule()
    {
        return Rule::unique('cars', 'plate')->ignore($this->route('car'));
    }
}
