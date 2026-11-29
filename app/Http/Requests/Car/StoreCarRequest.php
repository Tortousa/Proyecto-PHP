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
            'branch_id'    => ['description' => 'Sucursal a la que pertenece el vehículo (obligatorio para admin).', 'example' => 1],
            'maker_id'     => ['description' => 'ID de la marca.', 'example' => 1],
            'model_id'     => ['description' => 'ID del modelo (debe ser de la marca indicada).', 'example' => 1],
            'car_type_id'  => ['description' => 'ID del tipo de vehículo (turismo, SUV, furgoneta, moto).', 'example' => 1],
            'fuel_type_id' => ['description' => 'ID del tipo de combustible.', 'example' => 1],
            'year'         => ['description' => 'Año de matriculación.', 'example' => 2023],
            'plate'        => ['description' => 'Matrícula (única).', 'example' => '1234KLM'],
            'vin'          => ['description' => 'Número de bastidor (17 caracteres).', 'example' => 'WVWZZZ1KZAW000001'],
            'mileage'      => ['description' => 'Kilometraje actual.', 'example' => 25000],
            'daily_rate'   => ['description' => 'Tarifa diaria en euros.', 'example' => 45],
            'deposit'      => ['description' => 'Fianza en euros (no es ingreso, se devuelve).', 'example' => 300],
            'description'  => ['description' => 'Descripción del vehículo.', 'example' => 'Turismo compacto, ideal para ciudad.'],
            'published'    => ['description' => 'Si es visible en el catálogo público.', 'example' => true],
            'features'     => ['description' => 'IDs del equipamiento de serie.', 'example' => [1, 2]],
            'images'       => ['description' => 'Listado de imágenes del vehículo (opcional).'],
            'images.*'     => ['description' => 'Cada imagen: jpg, jpeg, png, gif o webp (máx. 5 MB).'],
        ];
    }
}
