<?php

// Tests de la API de la flota (CRUD completo).
// El catálogo y el detalle son públicos; alta, edición y baja requieren Sanctum
// y respetan CarPolicy (admin toda la flota, personal solo su sucursal).

use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\City;
use App\Models\FuelType;
use App\Models\Maker;
use App\Models\State;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    // Interceptamos los eventos para que los jobs de email no se disparen durante los tests
    Event::fake();
    Storage::fake('public'); // las imágenes subidas en los tests no tocan storage/app/public

    $maker = Maker::factory()->create(['name' => 'Seat']);
    $this->ref = [
        'maker'    => $maker,
        'carModel' => CarModel::factory()->create(['maker_id' => $maker->id]),
        'carType'  => CarType::factory()->create(),
        'fuelType' => FuelType::factory()->create(),
    ];

    $this->branch  = Branch::factory()->create();
    $this->manager = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $this->car     = Car::factory()->published()->create([
        'branch_id'    => $this->branch->id,
        'maker_id'     => $maker->id,
        'model_id'     => $this->ref['carModel']->id,
        'fuel_type_id' => $this->ref['fuelType']->id,
        'daily_rate'   => 40,
    ]);
});

function apiCarPayload(array $ref, array $overrides = []): array
{
    return array_merge([
        'maker_id'     => $ref['maker']->id,
        'model_id'     => $ref['carModel']->id,
        'car_type_id'  => $ref['carType']->id,
        'fuel_type_id' => $ref['fuelType']->id,
        'year'         => 2023,
        'plate'        => '4321KLM',
        'vin'          => strtoupper(Str::random(17)),
        'mileage'      => 15000,
        'daily_rate'   => 45,
        'deposit'      => 300,
    ], $overrides);
}

// ── CATÁLOGO PÚBLICO ───────────────────────────────────────────────────────────

test('el listado público devuelve los vehículos publicados con tarifa y sucursal', function () {
    $this->getJson('/api/cars')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.tarifa_dia', 40)
        ->assertJsonPath('data.0.sucursal', $this->branch->name);
});

test('el listado no incluye vehículos fuera de catálogo', function () {
    Car::factory()->unpublished()->create(['branch_id' => $this->branch->id]);

    $this->getJson('/api/cars')->assertOk()->assertJsonCount(1, 'data');
});

test('se puede ver el detalle de un vehículo con tarifa, fianza y equipamiento', function () {
    $this->getJson("/api/cars/{$this->car->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $this->car->id)
        ->assertJsonPath('data.tarifa.daily_rate', 40)
        ->assertJsonPath('data.sucursal.code', $this->branch->code)
        ->assertJsonStructure(['data' => ['equipamiento', 'imagenes']]);
});

test('pedir el detalle de un vehículo que no existe devuelve 404', function () {
    $this->getJson('/api/cars/99999')->assertNotFound();
});

test('el índice API filtra por marca, tarifa, combustible, sucursal y tipo', function () {
    // Datos distintos en todo lo que se filtra, para que cada filtro deje uno dentro y otro fuera
    // (no se comprueba el orden: el listado ordena por fecha y no forma parte del contrato del filtro)
    $other = Car::factory()->published()->create([
        'branch_id'    => Branch::factory()->create()->id,
        'daily_rate'   => 90,
        'maker_id'     => Maker::factory()->create(['name' => 'Honda'])->id,
        'fuel_type_id' => FuelType::factory()->create()->id,
        'car_type_id'  => CarType::factory()->create()->id,
    ]);

    // IDs del listado para una consulta
    $ids = fn (string $query) => collect($this->getJson("/api/cars?{$query}")->assertOk()->json('data'))->pluck('id');

    expect($ids('maker=Seat'))->toContain($this->car->id)->not->toContain($other->id)
        ->and($ids('min_price=80&max_price=100'))->toContain($other->id)->not->toContain($this->car->id)
        ->and($ids("fuel_type={$this->ref['fuelType']->id}"))->toContain($this->car->id)->not->toContain($other->id)
        ->and($ids("fuel_type={$other->fuel_type_id}"))->toContain($other->id)->not->toContain($this->car->id)
        ->and($ids("branch={$this->branch->id}"))->toContain($this->car->id)->not->toContain($other->id)
        ->and($ids("car_type={$other->car_type_id}"))->toContain($other->id)->not->toContain($this->car->id);
});

test('el índice API filtra por provincia usando scopeInState', function () {
    $state  = State::factory()->create();
    $branch = Branch::factory()->create(['city_id' => City::factory()->create(['state_id' => $state->id])->id]);
    $inside = Car::factory()->published()->create(['branch_id' => $branch->id]);

    $this->getJson("/api/cars?state={$state->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inside->id);
});

// ── ALTA ───────────────────────────────────────────────────────────────────────

test('un gerente da de alta un vehículo en su sucursal', function () {
    $this->actingAs($this->manager, 'sanctum')
        ->postJson('/api/cars', apiCarPayload($this->ref))
        ->assertCreated()
        ->assertJsonPath('data.plate', '4321KLM')
        ->assertJsonPath('data.sucursal.id', $this->branch->id);

    Event::assertDispatched(\App\Events\CarPublished::class);
});

test('un cliente no puede dar de alta vehículos', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson('/api/cars', apiCarPayload($this->ref))
        ->assertForbidden();
});

test('no se puede dar de alta un vehículo sin autenticación', function () {
    $this->postJson('/api/cars', apiCarPayload($this->ref))->assertUnauthorized();
});

test('el alta falla si faltan campos obligatorios', function () {
    $this->actingAs($this->manager, 'sanctum')
        ->postJson('/api/cars', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['maker_id', 'plate', 'daily_rate', 'deposit']);
});

test('se puede dar de alta un vehículo con imagen vía API', function () {
    $this->actingAs($this->manager, 'sanctum')
        ->post('/api/cars', apiCarPayload($this->ref, ['images' => [UploadedFile::fake()->image('car.jpg')]]), ['Accept' => 'application/json'])
        ->assertCreated();

    expect(Car::where('plate', '4321KLM')->first()->images()->count())->toBeGreaterThanOrEqual(1);
});

// ── EDICIÓN ────────────────────────────────────────────────────────────────────

test('el personal de la sucursal puede editar el vehículo', function () {
    $agent = User::factory()->agent()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($agent, 'sanctum')
        ->putJson("/api/cars/{$this->car->id}", apiCarPayload($this->ref, [
            'plate' => $this->car->plate, 'vin' => $this->car->vin, 'daily_rate' => 52, 'published' => false,
        ]))
        ->assertOk()
        ->assertJsonPath('data.tarifa.daily_rate', 52)
        ->assertJsonPath('data.published_at', null);
});

test('el personal de otra sucursal no puede editar el vehículo', function () {
    $this->actingAs(User::factory()->manager()->create(), 'sanctum')
        ->putJson("/api/cars/{$this->car->id}", apiCarPayload($this->ref, ['plate' => $this->car->plate, 'vin' => $this->car->vin]))
        ->assertForbidden();
});

test('no se puede editar un vehículo sin autenticación', function () {
    $this->putJson("/api/cars/{$this->car->id}", apiCarPayload($this->ref))->assertUnauthorized();
});

// ── BAJA ───────────────────────────────────────────────────────────────────────

test('el gerente puede dar de baja un vehículo de su sucursal', function () {
    $this->actingAs($this->manager, 'sanctum')
        ->deleteJson("/api/cars/{$this->car->id}")
        ->assertOk();

    $this->assertSoftDeleted('cars', ['id' => $this->car->id]);
});

test('un cliente no puede dar de baja vehículos', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->deleteJson("/api/cars/{$this->car->id}")
        ->assertForbidden();
});

test('no se puede dar de baja un vehículo sin autenticación', function () {
    $this->deleteJson("/api/cars/{$this->car->id}")->assertUnauthorized();
});
