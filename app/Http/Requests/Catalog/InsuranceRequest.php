<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Alta (POST) y edición (PUT, campos opcionales) de una cobertura de seguro.
class InsuranceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // solo el admin llega aquí (middleware rol:admin)
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'code'        => [$required, 'string', 'max:30', 'alpha_dash', Rule::unique('insurances', 'code')->ignore($this->route('insurance')?->id)],
            'name'        => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'daily_price' => [$required, 'numeric', 'min:0', 'max:99999999'],
            'deductible'  => [$required, 'numeric', 'min:0', 'max:99999999'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'code'        => ['description' => 'Unique code.', 'example' => 'premium'],
            'name'        => ['description' => 'Name shown to customers.', 'example' => 'Premium'],
            'description' => ['description' => 'What the cover includes.', 'example' => 'Zero excess.'],
            'daily_price' => ['description' => 'Price per day in euros.', 'example' => 18],
            'deductible'  => ['description' => 'Excess paid by the customer in euros.', 'example' => 0],
            'is_active'   => ['description' => 'Whether customers can choose it.', 'example' => true],
        ];
    }
}
