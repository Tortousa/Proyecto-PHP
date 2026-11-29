<?php

namespace App\Http\Requests\WorkOrder;

use Illuminate\Foundation\Http\FormRequest;

// Avance de una orden de taller: estado, trabajo realizado y coste.
class UpdateWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // que la orden sea de la sucursal del usuario se comprueba en WorkOrderController
    }

    public function rules(): array
    {
        return [
            'status'   => ['required', 'in:in_progress,completed'],
            'findings' => ['nullable', 'string', 'max:5000'],
            'cost'     => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
