<?php

namespace App\Livewire\Forms;

use App\Models\Branch;
use Illuminate\Validation\Rule;
use Livewire\Form;

// Formulario de alta/edición de una sucursal (Form object de Livewire: reglas y datos juntos).
// Cuando lo edita un gerente solo se validan y guardan contacto y horario ($coreLocked).
class BranchForm extends Form
{
    public ?Branch $branch = null;
    public bool $coreLocked = false;

    public string $code = '';
    public string $name = '';
    public ?int $state_id = null;
    public ?int $city_id = null;
    public string $address = '';
    public string $phone = '';
    public string $email = '';
    public string $opens_at = '09:00';
    public string $closes_at = '20:00';
    public bool $is_active = true;

    public function rules(): array
    {
        $contact = [
            'address'   => ['required', 'string', 'max:255'],
            'phone'     => ['required', 'string', 'max:45'],
            'email'     => ['nullable', 'email', 'max:255'],
            'opens_at'  => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
        ];

        if ($this->coreLocked) {
            return $contact;
        }

        return $contact + [
            'code'      => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('branches', 'code')->ignore($this->branch?->id)],
            'name'      => ['required', 'string', 'max:255'],
            'state_id'  => ['required', 'integer', 'exists:states,id'],
            'city_id'   => ['required', 'integer', Rule::exists('cities', 'id')->where('state_id', $this->state_id)],
            'is_active' => ['boolean'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            'code' => __('code'), 'name' => __('name'), 'state_id' => __('province'), 'city_id' => __('city'),
            'address' => __('address'), 'phone' => __('phone'), 'email' => __('email'),
            'opens_at' => __('opening time'), 'closes_at' => __('closing time'),
        ];
    }

    public function load(Branch $branch, bool $coreLocked): void
    {
        $this->branch     = $branch;
        $this->coreLocked = $coreLocked;
        $this->fill([
            'code'      => $branch->code,
            'name'      => $branch->name,
            'state_id'  => $branch->city?->state_id,
            'city_id'   => $branch->city_id,
            'address'   => $branch->address,
            'phone'     => $branch->phone,
            'email'     => (string) $branch->email,
            'opens_at'  => substr((string) $branch->opens_at, 0, 5),
            'closes_at' => substr((string) $branch->closes_at, 0, 5),
            'is_active' => $branch->is_active,
        ]);
    }

    public function save(): Branch
    {
        $this->code = strtoupper(trim($this->code));
        $this->validate();

        $data = [
            'address'   => $this->address,
            'phone'     => $this->phone,
            'email'     => $this->email ?: null,
            'opens_at'  => $this->opens_at,
            'closes_at' => $this->closes_at,
        ];

        if (!$this->coreLocked) {
            $data += [
                'code'      => $this->code,
                'name'      => $this->name,
                'city_id'   => $this->city_id,
                'is_active' => $this->is_active,
            ];
        }

        $branch = $this->branch ?? new Branch;
        $branch->fill($data)->save();

        return $branch;
    }
}
