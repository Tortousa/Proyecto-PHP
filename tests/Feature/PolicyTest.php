<?php

// Tests unitarios de las políticas (CarPolicy y UserPolicy).

use App\Models\Branch;
use App\Models\Car;
use App\Models\CarType;
use App\Models\City;
use App\Models\FuelType;
use App\Models\Maker;
use App\Models\State;
use App\Models\User;
use App\Policies\CarPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();
    $this->admin = User::factory()->create(['rol' => 'admin']);
    $this->user  = User::factory()->create(['rol' => 'user']);
    $this->other = User::factory()->create(['rol' => 'user']);

    // Datos mínimos para crear coches
    $maker    = Maker::factory()->create();
    $carModel = \App\Models\CarModel::factory()->create(['maker_id' => $maker->id]);
    $carType  = CarType::factory()->create();
    $fuelType = FuelType::factory()->create();
    $state    = State::factory()->create();
    $city     = City::factory()->create(['state_id' => $state->id]);

    $this->car = Car::factory()->create([
        'maker_id'     => $maker->id,
        'model_id'     => $carModel->id,
        'car_type_id'  => $carType->id,
        'fuel_type_id' => $fuelType->id,
        'branch_id'    => Branch::factory()->create(['city_id' => $city->id])->id,
    ]);
});

// ── CarPolicy ─────────────────────────────────────────────────────────────────

test('CarPolicy viewAny — admin, gerente y agente gestionan flota; cliente y mecánico no', function () {
    $policy = new CarPolicy();

    expect($policy->viewAny($this->admin))->toBeTrue()
        ->and($policy->viewAny(User::factory()->manager()->create()))->toBeTrue()
        ->and($policy->viewAny(User::factory()->agent()->create()))->toBeTrue()
        ->and($policy->viewAny(User::factory()->mechanic()->create()))->toBeFalse()
        ->and($policy->viewAny($this->user))->toBeFalse();
});

test('CarPolicy create — solo admin y gerente con sucursal pueden dar de alta vehículos', function () {
    $policy = new CarPolicy();

    expect($policy->create($this->admin))->toBeTrue()
        ->and($policy->create(User::factory()->manager()->create()))->toBeTrue()
        ->and($policy->create(User::factory()->create(['rol' => User::MANAGER, 'branch_id' => null])))->toBeFalse()
        ->and($policy->create(User::factory()->agent()->create()))->toBeFalse()
        ->and($policy->create($this->user))->toBeFalse();
});

test('CarPolicy update/delete — personal de la sucursal del coche; nunca un cliente', function () {
    $policy  = new CarPolicy();
    $manager = User::factory()->manager()->create(['branch_id' => $this->car->branch_id]);
    $agent   = User::factory()->agent()->create(['branch_id' => $this->car->branch_id]);

    expect($policy->update($this->admin, $this->car))->toBeTrue()
        ->and($policy->update($manager, $this->car))->toBeTrue()
        ->and($policy->update($agent, $this->car))->toBeTrue()
        ->and($policy->update($this->user, $this->car))->toBeFalse()
        ->and($policy->view($agent, $this->car))->toBeTrue()
        ->and($policy->view($this->user, $this->car))->toBeFalse()
        ->and($policy->delete($this->admin, $this->car))->toBeTrue()
        ->and($policy->delete($manager, $this->car))->toBeTrue()
        ->and($policy->delete($agent, $this->car))->toBeFalse()
        ->and($policy->delete($this->user, $this->car))->toBeFalse();
});

test('el gerente solo puede editar coches de su sucursal', function () {
    $manager  = User::factory()->manager()->create(['branch_id' => $this->car->branch_id]);
    $otherCar = Car::factory()->create(['branch_id' => Branch::factory()->create()->id]);
    $policy   = new CarPolicy();

    expect($policy->update($manager, $this->car))->toBeTrue()
        ->and($policy->update($manager, $otherCar))->toBeFalse()
        ->and($policy->delete($manager, $otherCar))->toBeFalse();
});

test('User::worksAt e isStaff reflejan la sucursal del empleado', function () {
    $branch = Branch::factory()->create();
    $agent  = User::factory()->agent()->create(['branch_id' => $branch->id]);

    expect($agent->isStaff())->toBeTrue()
        ->and($agent->worksAt($branch))->toBeTrue()
        ->and($agent->worksAt($branch->id))->toBeTrue()
        ->and($agent->worksAt(Branch::factory()->create()))->toBeFalse()
        ->and($agent->worksAt(null))->toBeFalse()
        ->and($this->user->isStaff())->toBeFalse()
        ->and($this->user->worksAt($branch))->toBeFalse()
        ->and(User::staff()->count())->toBe(1)
        ->and(User::ofBranch($branch)->count())->toBe(1);
});

// ── UserPolicy ────────────────────────────────────────────────────────────────

test('UserPolicy viewAny — solo el admin puede listar usuarios', function () {
    $policy = new UserPolicy();

    expect($policy->viewAny($this->admin))->toBeTrue()
        ->and($policy->viewAny($this->user))->toBeFalse();
});

test('User usa los roles operativos propios sin cambiar la comprobación existente', function () {
    $manager = new User(['rol' => 'gerente_sucursal']);
    $deliveryAgent = new User(['rol' => 'agente_entrega']);
    $mechanic = new User(['rol' => 'mecanico_taller']);

    expect($manager->hasRole('gerente_sucursal'))->toBeTrue()
        ->and($deliveryAgent->hasAnyRole('admin', 'agente_entrega'))->toBeTrue()
        ->and($mechanic->hasAnyRole('gerente_sucursal', 'mecanico_taller'))->toBeTrue()
        ->and($this->admin->hasRole('admin'))->toBeTrue()
        ->and($this->user->hasRole('user'))->toBeTrue();
});

test('UserPolicy view/update/delete — el admin a todos; el usuario solo a sí mismo', function () {
    $policy = new UserPolicy();

    expect($policy->view($this->admin, $this->user))->toBeTrue()
        ->and($policy->view($this->user, $this->user))->toBeTrue()
        ->and($policy->view($this->user, $this->other))->toBeFalse()
        ->and($policy->update($this->user, $this->other))->toBeFalse()
        ->and($policy->delete($this->user, $this->other))->toBeFalse();
});

test('UserPolicy create — solo el admin puede crear usuarios', function () {
    $policy = new UserPolicy();

    expect($policy->create($this->admin))->toBeTrue();
    expect($policy->create($this->user))->toBeFalse();
});

test('UserPolicy restore — nadie puede restaurar usuarios', function () {
    $policy = new UserPolicy();

    expect($policy->restore($this->admin, $this->user))->toBeFalse();
    expect($policy->restore($this->user, $this->other))->toBeFalse();
});

test('UserPolicy forceDelete — nadie puede borrar permanentemente usuarios', function () {
    $policy = new UserPolicy();

    expect($policy->forceDelete($this->admin, $this->user))->toBeFalse();
});
