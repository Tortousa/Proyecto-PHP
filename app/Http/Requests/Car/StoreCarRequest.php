<?php

namespace App\Http\Requests\Car;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Alta de un vehículo en la flota. La autorización la aplica CarPolicy desde el controlador.
// branch_id solo lo elige el admin; al gerente se le fuerza su propia sucursal en el controlador.
class StoreCarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id'    => [Rule::requiredIf(fn () => $this->user()?->isAdmin()), 'nullable', 'integer', 'exists:branches,id'],
            'maker_id'     => ['required', 'exists:makers,id'],
            'model_id'     => ['required', Rule::exists('models', 'id')->where('maker_id', $this->input('maker_id'))],
            'car_type_id'  => ['required', 'exists:car_types,id'],
            'fuel_type_id' => ['required', 'exists:fuel_types,id'],
            'year'         => ['required', 'integer', 'min:1990', 'max:' . (date('Y') + 1)],
            'plate'        => ['required', 'string', 'max:10', $this->plateUniqueRule()],
            'vin'          => ['required', 'string', 'size:17'],
            'mileage'      => ['required', 'integer', 'min:0'],
            'daily_rate'   => ['required', 'numeric', 'gt:0', 'max:9999'],
            'deposit'      => ['required', 'numeric', 'min:0', 'max:99999'],
            'description'  => ['nullable', 'string', 'max:5000'],
            'published'    => ['sometimes', 'boolean'],
            'features'     => ['nullable', 'array'],
            'features.*'   => ['integer', 'exists:features,id'],
            'images'       => ['nullable', 'array'],
            'images.*'     => ['image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'model_id.exists' => __('The selected model does not belong to the selected make.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('plate')) {
            $this->merge(['plate' => strtoupper(str_replace([' ', '-'], '', $this->input('plate')))]);
        }
    }

    protected function plateUniqueRule()
    {
        return Rule::unique('cars', 'plate');
    }

    // Atributos del modelo (sin imágenes, equipamiento ni el flag de publicación)
    public function carAttributes(): array
    {
        return collect($this->validated())->except(['images', 'features', 'published'])->all();
    }

    // Describe cada campo del body para la documentación generada por Scribe.
    public function bodyParameters(): array
    {
        return [
            'branch_id'    => ['description' => 'Branch the vehicle belongs to (required for admin).', 'example' => 1],
            'maker_id'     => ['description' => 'Make ID.', 'example' => 1],
            'model_id'     => ['description' => 'Model ID (must belong to the given make).', 'example' => 1],
            'car_type_id'  => ['description' => 'Vehicle type ID (car, SUV, van, motorbike).', 'example' => 1],
            'fuel_type_id' => ['description' => 'Fuel type ID.', 'example' => 1],
            'year'         => ['description' => 'Registration year.', 'example' => 2023],
            'plate'        => ['description' => 'Plate (unique).', 'example' => '1234KLM'],
            'vin'          => ['description' => 'VIN (17 characters).', 'example' => 'WVWZZZ1KZAW000001'],
            'mileage'      => ['description' => 'Current mileage.', 'example' => 25000],
            'daily_rate'   => ['description' => 'Daily rate in euros.', 'example' => 45],
            'deposit'      => ['description' => 'Deposit in euros (not revenue, it is refunded).', 'example' => 300],
            'description'  => ['description' => 'Vehicle description.', 'example' => 'Compact car, ideal for the city.'],
            'published'    => ['description' => 'Whether it is visible in the public catalogue.', 'example' => true],
            'features'     => ['description' => 'IDs of the standard equipment.', 'example' => [1, 2]],
            'images'       => ['description' => 'Vehicle images (optional).'],
            'images.*'     => ['description' => 'Each image: jpg, jpeg, png, gif or webp (max 5 MB).'],
        ];
    }
}
