<?php

namespace App\Http\Requests\Rental;

use Illuminate\Foundation\Http\FormRequest;

// Devolución del vehículo: firmas de ambas partes y kilometraje de llegada,
// que no puede ser menor que el registrado en la entrega.
class ReturnRentalRequest extends FormRequest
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
            'end_mileage'        => ['required', 'integer', 'min:' . (int) $this->route('rental')?->start_mileage],
        ];
    }

    public function messages(): array
    {
        return [
            'end_mileage.min' => __('Return mileage cannot be lower than the handover mileage.'),
        ];
    }
}
