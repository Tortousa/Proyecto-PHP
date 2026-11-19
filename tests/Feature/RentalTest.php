<?php

use App\Models\Car;
use App\Models\CarType;
use App\Models\City;
use App\Models\FuelType;
use App\Models\Maker;
use App\Models\Rental;
use App\Models\State;
use App\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();

    $this->owner = User::factory()->create();
    $this->customer = User::factory()->create();
    $maker = Maker::factory()->create();
    $model = \App\Models\CarModel::factory()->create(['maker_id' => $maker->id]);
    $state = State::factory()->create();
    $city = City::factory()->create(['state_id' => $state->id]);

    $this->car = Car::factory()->create([
        'user_id' => $this->owner->id,
        'maker_id' => $maker->id,
        'model_id' => $model->id,
        'car_type_id' => CarType::factory()->create()->id,
        'fuel_type_id' => FuelType::factory()->create()->id,
        'city_id' => $city->id,
        'published_at' => now(),
        'is_rentable' => true,
        'daily_rental_price' => 55,
    ]);
});

test('cliente crea una solicitud con tarifa diaria congelada y total por días inclusivos', function () {
    $start = now()->addDays(10)->toDateString();
    $end = now()->addDays(12)->toDateString();

    $this->actingAs($this->customer)
        ->post(route('rentals.store', $this->car), ['start_date' => $start, 'end_date' => $end])
        ->assertRedirect(route('rentals.index'));

    $rental = Rental::firstOrFail();
    expect((float) $rental->daily_rate)->toBe(55.0)
        ->and((float) $rental->total_price)->toBe(165.0)
        ->and($rental->status)->toBe('requested');

    $this->get(route('cars.show', $this->car))
        ->assertOk()
        ->assertSee('Solicitar alquiler');
});

test('rechaza una solicitud cuando las fechas se solapan con otra reserva', function () {
    $start = now()->addDays(10)->toDateString();
    $end = now()->addDays(12)->toDateString();

    Rental::create([
        'car_id' => $this->car->id,
        'customer_id' => $this->customer->id,
        'start_date' => $start,
        'end_date' => $end,
        'daily_rate' => 55,
        'total_price' => 165,
        'status' => 'confirmed',
    ]);

    $anotherCustomer = User::factory()->create();
    $this->actingAs($anotherCustomer)
        ->from(route('cars.show', $this->car))
        ->post(route('rentals.store', $this->car), ['start_date' => $start, 'end_date' => $end])
        ->assertSessionHasErrors('start_date');

    expect(Rental::count())->toBe(1);
});

test('solo los perfiles operativos autorizados pueden gestionar solicitudes', function () {
    $rental = Rental::create([
        'car_id' => $this->car->id,
        'customer_id' => $this->customer->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(11)->toDateString(),
        'daily_rate' => 55,
        'total_price' => 110,
        'status' => 'requested',
    ]);

    $mechanic = User::factory()->create(['rol' => 'mecanico_taller']);
    $this->actingAs($mechanic)
        ->patch(route('rentals.decision', $rental), ['status' => 'confirmed'])
        ->assertForbidden();
});

test('mecánico puede registrar una inspección de su oficina, pero no de otra oficina', function () {
    $mechanic = User::factory()->create([
        'rol' => 'mecanico_taller',
        'branch_city_id' => $this->car->city_id,
    ]);

    $this->actingAs($mechanic)
        ->post(route('work-orders.store'), [
            'car_id' => $this->car->id,
            'type' => 'inspection',
            'description' => 'Inspección de seguridad periódica',
            'odometer' => 60000,
        ])
        ->assertSessionHasNoErrors();

    $this->get(route('work-orders.index'))->assertOk()->assertSee('Taller y mantenimiento');

    expect(\App\Models\WorkOrder::count())->toBe(1);

    $remoteCity = City::factory()->create(['state_id' => State::factory()->create()->id]);
    $remoteCar = Car::factory()->create([
        'user_id' => $this->owner->id,
        'maker_id' => $this->car->maker_id,
        'model_id' => $this->car->model_id,
        'car_type_id' => $this->car->car_type_id,
        'fuel_type_id' => $this->car->fuel_type_id,
        'city_id' => $remoteCity->id,
    ]);

    $this->post(route('work-orders.store'), [
        'car_id' => $remoteCar->id,
        'type' => 'breakdown',
        'description' => 'Avería fuera de oficina',
    ])->assertForbidden();

    expect(\App\Models\WorkOrder::count())->toBe(1);
});

test('gerente reasigna el rol de personal solo dentro de su oficina', function () {
    $manager = User::factory()->create([
        'rol' => 'gerente_sucursal',
        'branch_city_id' => $this->car->city_id,
    ]);
    $staff = User::factory()->create([
        'rol' => 'user',
        'branch_city_id' => $this->car->city_id,
    ]);
    $remoteStaff = User::factory()->create([
        'rol' => 'user',
        'branch_city_id' => City::factory()->create(['state_id' => State::factory()->create()->id])->id,
    ]);

    $this->actingAs($manager)
        ->patch(route('office.staff.role', $staff), ['rol' => 'agente_entrega'])
        ->assertRedirect();
    expect($staff->fresh()->rol)->toBe('agente_entrega');
    $this->get(route('office.staff.index'))->assertOk()->assertSee($staff->name);

    $this->patch(route('office.staff.role', $remoteStaff), ['rol' => 'mecanico_taller'])
        ->assertNotFound();
    expect($remoteStaff->fresh()->rol)->toBe('user');
});

test('gerente completa aprobación, entrega con contrato y devolución', function () {
    $manager = User::factory()->create([
        'rol' => 'gerente_sucursal',
        'branch_city_id' => $this->car->city_id,
    ]);
    $rental = Rental::create([
        'car_id' => $this->car->id,
        'customer_id' => $this->customer->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(11)->toDateString(),
        'daily_rate' => 55,
        'total_price' => 110,
        'status' => 'requested',
    ]);

    $this->actingAs($manager)
        ->patch(route('rentals.decision', $rental), ['status' => 'confirmed'])
        ->assertRedirect();
    $this->patch(route('rentals.handover', $rental), [
        'customer_signature' => 'Cliente de prueba',
        'staff_signature' => 'Agente de prueba',
        'start_mileage' => 60000,
    ])->assertRedirect();

    $rental->refresh();
    expect($rental->status)->toBe('active')
        ->and($rental->contract_number)->toStartWith('ALQ-')
        ->and($rental->customer_signature)->toBe('Cliente de prueba');

    $this->actingAs($this->customer)
        ->get(route('rentals.contract', $rental))
        ->assertOk()
        ->assertSee($rental->contract_number)
        ->assertSee('Cliente de prueba');

    $this->actingAs($manager)
        ->patch(route('rentals.return', $rental), [
            'customer_signature' => 'Cliente al devolver',
            'staff_signature' => 'Agente de devolución',
            'end_mileage' => 60120,
        ])->assertRedirect();

    expect($rental->fresh()->status)->toBe('completed')
        ->and($rental->fresh()->end_mileage)->toBe(60120)
        ->and($rental->fresh()->staff_signature)->toBe('Agente de prueba')
        ->and($rental->fresh()->return_customer_signature)->toBe('Cliente al devolver')
        ->and($rental->fresh()->return_staff_signature)->toBe('Agente de devolución');
});