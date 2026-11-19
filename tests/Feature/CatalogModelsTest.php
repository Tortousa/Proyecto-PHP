<?php

// Tests de las relaciones de los modelos de catálogo (Maker, CarModel, CarType,
// FuelType, City, State, Branch, Feature, Extra, Insurance, WorkOrder). Verifican que cada relación apunta a la
// clave foránea correcta del esquema real.

use App\Models\Car;
use App\Models\Branch;
use App\Models\Extra;
use App\Models\Feature;
use App\Models\Insurance;
use App\Models\Rental;
use App\Models\RentalExtra;
use App\Models\WorkOrder;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\City;
use App\Models\FuelType;
use App\Models\Maker;
use App\Models\State;
use App\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();

    $this->maker    = Maker::factory()->create();
    $this->carModel = CarModel::factory()->create(['maker_id' => $this->maker->id]);
    $this->carType  = CarType::factory()->create();
    $this->fuelType = FuelType::factory()->create();
    $this->state    = State::factory()->create();
    $this->city     = City::factory()->create(['state_id' => $this->state->id]);
    $this->owner    = User::factory()->create();

    $this->car = Car::factory()->create([
        'maker_id'     => $this->maker->id,
        'model_id'     => $this->carModel->id,
        'car_type_id'  => $this->carType->id,
        'fuel_type_id' => $this->fuelType->id,
        'branch_id'      => \App\Models\Branch::factory()->create(['city_id' => $this->city->id])->id,
        'published_at' => now(),
    ]);
});

// ── Maker ───────────────────────────────────────────────────────────────────

test('Maker tiene muchos coches', function () {
    expect($this->maker->cars)->toHaveCount(1)
        ->and($this->maker->cars->first()->id)->toBe($this->car->id);
});

test('Maker tiene muchos modelos', function () {
    expect($this->maker->models)->toHaveCount(1)
        ->and($this->maker->models->first()->id)->toBe($this->carModel->id);
});

// ── CarModel ──────────────────────────────────────────────────────────────────

test('CarModel pertenece a un maker', function () {
    expect($this->carModel->maker->id)->toBe($this->maker->id);
});

test('CarModel tiene coches a través de la FK model_id', function () {
    expect($this->carModel->cars)->toHaveCount(1)
        ->and($this->carModel->cars->first()->id)->toBe($this->car->id);
});

// ── CarType ───────────────────────────────────────────────────────────────────

test('CarType tiene muchos coches', function () {
    expect($this->carType->cars)->toHaveCount(1)
        ->and($this->carType->cars->first()->id)->toBe($this->car->id);
});

// ── FuelType ──────────────────────────────────────────────────────────────────

test('FuelType tiene muchos coches', function () {
    expect($this->fuelType->cars)->toHaveCount(1)
        ->and($this->fuelType->cars->first()->id)->toBe($this->car->id);
});

// ── City ──────────────────────────────────────────────────────────────────────

test('City tiene muchos coches', function () {
    expect($this->city->cars)->toHaveCount(1)
        ->and($this->city->cars->first()->id)->toBe($this->car->id);
});

test('City pertenece a una provincia', function () {
    expect($this->city->state->id)->toBe($this->state->id);
});

// ── State ─────────────────────────────────────────────────────────────────────

test('State tiene muchas ciudades', function () {
    expect($this->state->cities)->toHaveCount(1)
        ->and($this->state->cities->first()->id)->toBe($this->city->id);
});

test('State tiene sucursales a través de la ciudad (hasManyThrough)', function () {
    expect($this->state->branches)->toHaveCount(1)
        ->and($this->state->branches->first()->id)->toBe($this->car->branch_id);
});

// ── Branch ────────────────────────────────────────────────────────────────────

test('Branch tiene ciudad, flota y personal', function () {
    $branch = $this->car->branch;
    $agent  = User::factory()->agent()->create(['branch_id' => $branch->id]);

    expect($branch->city->id)->toBe($this->city->id)
        ->and($branch->cars->pluck('id'))->toContain($this->car->id)
        ->and($branch->staff->pluck('id'))->toContain($agent->id)
        ->and($this->car->city->id)->toBe($this->city->id)
        ->and($agent->branch->id)->toBe($branch->id);
});

test('Branch::active excluye las sucursales cerradas', function () {
    Branch::factory()->inactive()->create();

    expect(Branch::active()->pluck('id')->all())->toBe([$this->car->branch_id]);
});

test('Branch conoce las reservas que se recogen y se devuelven en ella', function () {
    $other  = Branch::factory()->create();
    $rental = Rental::factory()->create(['car_id' => $this->car->id, 'return_branch_id' => $other->id]);

    expect($this->car->branch->pickups->pluck('id'))->toContain($rental->id)
        ->and($other->returns->pluck('id'))->toContain($rental->id)
        ->and($rental->pickupBranch->id)->toBe($this->car->branch_id)
        ->and($rental->returnBranch->id)->toBe($other->id);
});

// ── Equipamiento (Car n:n Feature) ────────────────────────────────────────────

test('Car y Feature se relacionan n:n a través de car_feature', function () {
    $features = Feature::factory()->count(2)->create();
    $this->car->features()->sync($features->pluck('id'));

    expect($this->car->fresh()->features)->toHaveCount(2)
        ->and($features->first()->cars->first()->id)->toBe($this->car->id);
});

test('la migración de equipamiento crea el catálogo base de características', function () {
    expect(Feature::where('slug', 'abs')->value('name'))->toBe('ABS')
        ->and(Feature::count())->toBeGreaterThanOrEqual(12);
});

// ── Extras y seguros contratados (Rental n:n Extra con columnas propias) ─────

test('Rental guarda cantidad, precio acordado y subtotal de cada extra en el pivote', function () {
    $rental = Rental::factory()->create(['car_id' => $this->car->id]);
    $extra  = Extra::factory()->create(['price' => 6, 'pricing_type' => 'per_day', 'max_quantity' => 2]);

    $rental->extras()->attach($extra->id, [
        'quantity' => 2, 'pricing_type' => 'per_day', 'unit_price' => 6,
        'subtotal' => $extra->priceFor(2, $rental->days),
    ]);
    $extra->update(['price' => 9]); // cambiar el catálogo no altera lo acordado

    $pivot = $rental->fresh()->extras->first()->pivot;
    expect($pivot)->toBeInstanceOf(RentalExtra::class)
        ->and($pivot->quantity)->toBe(2)
        ->and((float) $pivot->unit_price)->toBe(6.0)
        ->and((float) $pivot->subtotal)->toBe(36.0)
        ->and($extra->rentals->first()->id)->toBe($rental->id);
});

test('Extra::priceFor distingue tarifa por día y por alquiler', function () {
    $perDay    = Extra::factory()->make(['price' => 5]);
    $perRental = Extra::factory()->perRental()->make(['price' => 15]);

    expect($perDay->priceFor(1, 4))->toBe(20.0)
        ->and($perDay->priceFor(2, 4))->toBe(40.0)
        ->and($perRental->priceFor(1, 4))->toBe(15.0);
});

test('Rental pertenece a un seguro y el seguro lista sus reservas', function () {
    $insurance = Insurance::factory()->create(['daily_price' => 12, 'deductible' => 400]);
    $rental    = Rental::factory()->create([
        'car_id' => $this->car->id, 'insurance_id' => $insurance->id,
        'insurance_daily_rate' => 12, 'insurance_deductible' => 400,
    ]);

    expect($rental->insurance->id)->toBe($insurance->id)
        ->and($insurance->rentals->pluck('id'))->toContain($rental->id)
        ->and(Insurance::active()->count())->toBe(1)
        ->and(Extra::active()->count())->toBe(0);
});

test('WorkOrder tiene vehículo, quien la registra y mecánico asignado', function () {
    $mechanic = User::factory()->mechanic()->create();
    $order    = WorkOrder::factory()->create(['car_id' => $this->car->id, 'assigned_to_id' => $mechanic->id]);

    expect($order->car->id)->toBe($this->car->id)
        ->and($order->mechanic->id)->toBe($mechanic->id)
        ->and($order->reporter)->not->toBeNull()
        ->and($mechanic->assignedWorkOrders->pluck('id'))->toContain($order->id)
        ->and($this->car->workOrders)->toHaveCount(1);
});
