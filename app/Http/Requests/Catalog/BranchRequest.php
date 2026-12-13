<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Alta (POST) y edición (PUT) de una sucursal desde la API.
// En la edición todos los campos son opcionales: solo se cambia lo que se envía.
// Los permisos (admin todo, gerente solo contacto y horario) los decide BranchPolicy en el controlador.
class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';
        $branch   = $this->route('branch');

        // Si en una edición solo llega una de las dos horas, se compara con la que ya tiene la sucursal
        $opens  = [$required, 'date_format:H:i'];
        $closes = [$required, 'date_format:H:i', 'after:opens_at'];
        if ($branch && !$this->filled('opens_at')) {
            $closes[2] = 'after:'.substr((string) $branch->opens_at, 0, 5);
        }
        if ($branch && !$this->filled('closes_at')) {
            $opens[] = 'before:'.substr((string) $branch->closes_at, 0, 5);
        }

        return [
            'code'      => [$required, 'string', 'max:10', 'alpha_num', Rule::unique('branches', 'code')->ignore($branch?->id)],
            'name'      => [$required, 'string', 'max:255'],
            'city_id'   => [$required, 'integer', 'exists:cities,id'],
            'address'   => [$required, 'string', 'max:255'],
            'phone'     => [$required, 'string', 'max:45'],
            'email'     => ['nullable', 'email', 'max:255'],
            'opens_at'  => $opens,
            'closes_at' => $closes,
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'code'      => ['description' => 'Unique alphanumeric code (stored in upper case).', 'example' => 'VLC2'],
            'name'      => ['description' => 'Branch name.', 'example' => 'Valencia Port'],
            'city_id'   => ['description' => 'City ID (see the cities table).', 'example' => 1],
            'address'   => ['description' => 'Street address.', 'example' => 'Av. del Puerto 12'],
            'phone'     => ['description' => 'Contact phone.', 'example' => '963000000'],
            'email'     => ['description' => 'Contact email.', 'example' => 'port@segundamarcha.test'],
            'opens_at'  => ['description' => 'Opening time (HH:MM).', 'example' => '09:00'],
            'closes_at' => ['description' => 'Closing time (HH:MM), after the opening time.', 'example' => '20:00'],
            'is_active' => ['description' => 'Whether the branch is open for rentals. Admin only.', 'example' => true],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }
}
