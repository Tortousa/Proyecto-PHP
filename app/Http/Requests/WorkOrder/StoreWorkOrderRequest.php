<?php

namespace App\Http\Requests\WorkOrder;

use App\Models\WorkOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Alta de una orden de taller (avería, revisión, inspección...) para un coche de la flota.
class StoreWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // que el coche sea de la sucursal del usuario se comprueba en WorkOrderController
    }

    public function rules(): array
    {
        return [
            'car_id'      => ['required', 'integer', 'exists:cars,id'],
            'type'        => ['required', Rule::in(array_keys(WorkOrder::TYPES))],
            'description' => ['required', 'string', 'max:5000'],
            'odometer'    => ['nullable', 'integer', 'min:0'],
            'start_date'  => ['nullable', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }
}
