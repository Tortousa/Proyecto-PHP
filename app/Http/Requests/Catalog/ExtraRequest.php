<?php

namespace App\Http\Requests\Catalog;

use App\Models\Extra;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Alta (POST) y edición (PUT, campos opcionales) de un extra del catálogo de alquiler.
class ExtraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // solo el admin llega aquí (middleware rol:admin)
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'code'         => [$required, 'string', 'max:30', 'alpha_dash', Rule::unique('extras', 'code')->ignore($this->route('extra')?->id)],
            'name'         => [$required, 'string', 'max:255'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'pricing_type' => [$required, Rule::in(array_keys(Extra::PRICING_TYPES))],
            'price'        => [$required, 'numeric', 'min:0', 'max:99999999'],
            'max_quantity' => ['sometimes', 'integer', 'min:1', 'max:255'],
            'is_active'    => ['sometimes', 'boolean'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'code'         => ['description' => 'Unique code.', 'example' => 'roof_box'],
            'name'         => ['description' => 'Name shown to customers.', 'example' => 'Roof box'],
            'description'  => ['description' => 'Short description.', 'example' => 'Extra luggage space.'],
            'pricing_type' => ['description' => 'per_day or per_rental.', 'example' => 'per_day'],
            'price'        => ['description' => 'Catalogue price in euros.', 'example' => 8.5],
            'max_quantity' => ['description' => 'Maximum units per rental.', 'example' => 1],
            'is_active'    => ['description' => 'Whether customers can book it.', 'example' => true],
        ];
    }
}
