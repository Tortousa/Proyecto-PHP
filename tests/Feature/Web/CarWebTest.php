<?php

// Tests de la gestión web de la flota.
// Los coches pertenecen a una sucursal: el admin gestiona toda la flota,
// gerente y agente la de su sucursal, y el cliente solo ve el catálogo público.

use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Maker;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Event::fake();
    Storage::fake('public'); // las imágenes subidas en los tests no tocan storage/app/public

    $this->branch   = Branch::factory()->create();
    $this->manager  = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
    $this->agent    = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $this->admin    = User::factory()->admin()->create();
    $this->customer = User::factory()->create();

    $maker = Maker::factory()->create();
    $this->ref = [
        'maker'    => $maker,
        'carModel' => CarModel::factory()->create(['maker_id' => $maker->id]),
        'carType'  => CarType::factory()->create(),
        'fuelType' => FuelType::factory()->create(),
    ];

    $this->car = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
});

// Datos válidos del formulario de alta/edición
function webCarPayload(array $ref, array $overrides = []): array
{
    return array_merge([
        'maker_id'     => $ref['maker']->id,
        'model_id'     => $ref['carModel']->id,
        'car_type_id'  => $ref['carType']->id,
        'fuel_type_id' => $ref['fuelType']->id,
        'year'         => 2022,
        'plate'        => '1234 ABC',
        'vin'          => strtoupper(Str::random(17)),
        'mileage'      => 30000,
        'daily_rate'   => 49.90,
        'deposit'      => 300,
        'published'    => 1,
    ], $overrides);
}

// ── INDEX ──────────────────────────────────────────────────────────────────────

test('el gerente ve la flota de su sucursal y no la de otras', function () {
    $otherCar = Car::factory()->create(['branch_id' => Branch::factory()->create()->id]);

    $this->actingAs($this->manager)
        ->get(route('cars.index'))
        ->assertOk()
        ->assertViewHas('cars', fn ($cars) => $cars->contains($this->car) && !$cars->contains($otherCar));
});

test('el admin ve los vehículos de todas las sucursales', function () {
    $otherCar = Car::factory()->create(['branch_id' => Branch::factory()->create()->id]);

    $this->actingAs($this->admin)
        ->get(route('cars.index'))
        ->assertOk()
        ->assertViewHas('cars', fn ($cars) => $cars->contains($this->car) && $cars->contains($otherCar));
});

test('un cliente no puede entrar en la gestión de flota (403)', function () {
    $this->actingAs($this->customer)->get(route('cars.index'))->assertForbidden();
    $this->actingAs($this->customer)->get(route('cars.create'))->assertForbidden();
});

test('sin autenticación, la gestión de flota redirige al login', function () {
    $this->get(route('cars.index'))->assertRedirect('/login');
});

test('el índice de flota acepta filtros de marca, tarifa y combustible', function () {
    $this->actingAs($this->manager)
        ->get(route('cars.index', [
            'maker'     => $this->car->maker->name,
            'min_price' => 1,
            'max_price' => 999,
            'fuel_type' => $this->car->fuel_type_id,
        ]))
        ->assertOk()
        ->assertViewHas('cars', fn ($cars) => $cars->contains($this->car));
});

// ── CREATE / STORE ─────────────────────────────────────────────────────────────

test('el gerente ve el formulario de alta y solo su sucursal en el selector', function () {
    Branch::factory()->create(['name' => 'Sucursal ajena']);

    $this->actingAs($this->manager)
        ->get(route('cars.create'))
        ->assertOk()
        ->assertSee($this->branch->name)
        ->assertDontSee('Sucursal ajena');
});

test('el gerente da de alta un vehículo en su sucursal aunque envíe otra', function () {
    $features = Feature::factory()->count(2)->create();

    $this->actingAs($this->manager)
        ->post(route('cars.store'), webCarPayload($this->ref, [
            'branch_id' => Branch::factory()->create()->id,
            'features'  => $features->pluck('id')->all(),
        ]))
        ->assertRedirect(route('cars.index'));

    $car = Car::where('plate', '1234ABC')->firstOrFail();
    expect($car->branch_id)->toBe($this->branch->id)
        ->and((float) $car->daily_rate)->toBe(49.9)
        ->and($car->published_at)->not->toBeNull()
        ->and($car->features)->toHaveCount(2);
});

test('el admin debe indicar la sucursal al dar de alta un vehículo', function () {
    $this->actingAs($this->admin)
        ->post(route('cars.store'), webCarPayload($this->ref))
        ->assertSessionHasErrors('branch_id');

    $this->actingAs($this->admin)
        ->post(route('cars.store'), webCarPayload($this->ref, ['branch_id' => $this->branch->id]))
        ->assertRedirect(route('cars.index'));

    $this->assertDatabaseHas('cars', ['plate' => '1234ABC', 'branch_id' => $this->branch->id]);
});

test('un agente no puede dar de alta vehículos', function () {
    $this->actingAs($this->agent)
        ->post(route('cars.store'), webCarPayload($this->ref))
        ->assertForbidden();
});

test('la matrícula es única y el modelo debe pertenecer a la marca', function () {
    $this->car->update(['plate' => '9999ZZZ']);
    $otherModel = CarModel::factory()->create(['maker_id' => Maker::factory()->create()->id]);

    $this->actingAs($this->manager)
        ->post(route('cars.store'), webCarPayload($this->ref, ['plate' => '9999 ZZZ', 'model_id' => $otherModel->id]))
        ->assertSessionHasErrors(['plate', 'model_id']);
});

test('se puede dar de alta un vehículo fuera de catálogo y con imagen', function () {
    $this->actingAs($this->manager)
        ->post(route('cars.store'), webCarPayload($this->ref, [
            'published' => 0,
            'images'    => [UploadedFile::fake()->image('car.jpg', 640, 480)],
        ]))
        ->assertRedirect(route('cars.index'));

    $car = Car::where('plate', '1234ABC')->firstOrFail();
    expect($car->published_at)->toBeNull()
        ->and($car->images()->count())->toBeGreaterThanOrEqual(1);
    Event::assertNotDispatched(\App\Events\CarPublished::class);
});

test('una imagen PNG subida al dar de alta se guarda en el disco public', function () {
    $this->actingAs($this->manager)
        ->post(route('cars.store'), webCarPayload($this->ref, [
            'images' => [UploadedFile::fake()->image('coche.png', 640, 480)],
        ]))
        ->assertRedirect(route('cars.index'));

    $image = Car::where('plate', '1234ABC')->firstOrFail()->images()->firstOrFail();
    Storage::disk('public')->assertExists($image->image_path);
    expect($image->image_path)->toEndWith('.png')
        ->and($image->url)->toBe(Storage::disk('public')->url($image->image_path));
});

test('los botones del gestor de imágenes no envían el formulario de edición', function () {
    $html = $this->actingAs($this->manager)->get(route('cars.edit', $this->car))->assertOk()->getContent();

    // Un <button> sin type dentro de un <form> es submit: guardaría y saldría de la pantalla
    preg_match_all('/<button\b[^>]*wire:click[^>]*>/', $html, $buttons);
    expect($buttons[0])->not->toBeEmpty();
    foreach ($buttons[0] as $button) {
        expect($button)->toContain('type="button"');
    }
});

// ── SHOW ───────────────────────────────────────────────────────────────────────

test('un visitante ve la ficha pública con tarifa, fianza y sucursal', function () {
    $this->get(route('cars.show', $this->car))
        ->assertOk()
        ->assertSee($this->branch->name)
        ->assertSee(number_format($this->car->daily_rate, 2, ',', '.'))
        ->assertSee('Log in to rent');
});

test('el cliente ve el formulario de reserva en la ficha; el personal no', function () {
    $this->actingAs($this->customer)->get(route('cars.show', $this->car))->assertSee('Request rental');
    $this->actingAs($this->agent)->get(route('cars.show', $this->car))->assertDontSee('Request rental');
});

// ── EDIT / UPDATE ──────────────────────────────────────────────────────────────

test('el agente de la sucursal puede editar el vehículo; uno de otra sucursal no', function () {
    $foreignAgent = User::factory()->agent()->create();

    $this->actingAs($this->agent)->get(route('cars.edit', $this->car))->assertOk();
    $this->actingAs($foreignAgent)->get(route('cars.edit', $this->car))->assertForbidden();
});

test('el gerente actualiza tarifa y kilometraje sin poder cambiar de sucursal', function () {
    $this->actingAs($this->manager)
        ->put(route('cars.update', $this->car), webCarPayload($this->ref, [
            'plate'      => $this->car->plate,
            'vin'        => $this->car->vin,
            'daily_rate' => 61,
            'mileage'    => 55000,
            'branch_id'  => Branch::factory()->create()->id,
            'images'     => [UploadedFile::fake()->image('update.jpg')],
        ]))
        ->assertRedirect(route('cars.index'));

    $this->car->refresh();
    expect((float) $this->car->daily_rate)->toBe(61.0)
        ->and($this->car->mileage)->toBe(55000)
        ->and($this->car->branch_id)->toBe($this->branch->id);
});

test('el admin puede mover un vehículo a otra sucursal y sacarlo del catálogo', function () {
    $target = Branch::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('cars.update', $this->car), webCarPayload($this->ref, [
            'plate'     => $this->car->plate,
            'vin'       => $this->car->vin,
            'branch_id' => $target->id,
            'published' => 0,
        ]))
        ->assertRedirect(route('cars.index'));

    $this->car->refresh();
    expect($this->car->branch_id)->toBe($target->id)
        ->and($this->car->published_at)->toBeNull();
});

// ── DESTROY ────────────────────────────────────────────────────────────────────

test('el gerente da de baja un vehículo de su sucursal (soft delete)', function () {
    $this->actingAs($this->manager)
        ->delete(route('cars.destroy', $this->car))
        ->assertRedirect(route('cars.index'));

    $this->assertSoftDeleted('cars', ['id' => $this->car->id]);
});

test('ni el agente ni un cliente pueden dar de baja vehículos (403)', function () {
    $this->actingAs($this->agent)->delete(route('cars.destroy', $this->car))->assertForbidden();
    $this->actingAs($this->customer)->delete(route('cars.destroy', $this->car))->assertForbidden();

    $this->assertNotSoftDeleted('cars', ['id' => $this->car->id]);
});
