<?php

namespace App\Http\Requests\Rental;

use Illuminate\Foundation\Http\FormRequest;

// Entrega del vehículo al cliente: firmas de ambas partes y kilometraje de salida.
class HandoverRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la autorización (personal de la sucursal) se comprueba en RentalController
    }

    public function rules(): array
    {
        return [
            'customer_signature' => ['required', 'string', 'max:255'],
            'staff_signature'    => ['required', 'string', 'max:255'],
            'start_mileage'      => ['required', 'integer', 'min:0'],
        ];
    }
}
