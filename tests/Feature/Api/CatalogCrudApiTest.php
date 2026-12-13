<?php

// CRUD de la API para sucursales, extras y seguros.
// Lectura pública (solo lo activo); escritura con token: extras y seguros solo admin,
// sucursales según BranchPolicy (admin todo, gerente contacto y horario de la suya).

use App\Models\Branch;
use App\Models\Car;
use App\Models\City;
use App\Models\Extra;
use App\Models\Insurance;
use App\Models\Rental;
use App\Models\State;
use App\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();
    $this->admin    = User::factory()->admin()->create();
    $this->customer = User::factory()->create();
});

// ── Sucursales ─────────────────────────────────────────────────────────────────

test('el listado público de sucursales solo muestra las activas', function () {
    Branch::factory()->create(['name' => 'Open branch', 'is_active' => true]);
    Branch::factory()->create(['name' => 'Closed branch', 'is_active' => false]);

    $this->getJson('/api/branches')
        ->assertOk()
        ->assertJsonFragment(['name' => 'Open branch'])
        ->assertJsonMissing(['name' => 'Closed branch']);
});

test('una sucursal inactiva da 404 al público pero la ve el admin', function () {
    $branch = Branch::factory()->create(['is_active' => false]);

    $this->getJson("/api/branches/{$branch->id}")->assertNotFound();
    $this->actingAs($this->admin, 'sanctum')->getJson("/api/branches/{$branch->id}")
        ->assertOk()->assertJsonPath('data.id', $branch->id);
});

test('el admin crea una sucursal y el código se guarda en mayúsculas', function () {
    $city = City::factory()->create(['state_id' => State::factory()->create()->id]);

    $this->actingAs($this->admin, 'sanctum')->postJson('/api/branches', [
        'code' => 'vlc9', 'name' => 'Valencia Port', 'city_id' => $city->id,
        'address' => 'Av. del Puerto 12', 'phone' => '963000000',
        'opens_at' => '08:00', 'closes_at' => '21:00',
    ])->assertCreated()->assertJsonPath('data.code', 'VLC9');

    $this->assertDatabaseHas('branches', ['code' => 'VLC9', 'name' => 'Valencia Port']);
});

test('crear una sucursal valida el horario y los campos obligatorios', function () {
    $this->actingAs($this->admin, 'sanctum')->postJson('/api/branches', [
        'opens_at' => '20:00', 'closes_at' => '09:00',
    ])->assertUnprocessable()->assertJsonValidationErrors(['code', 'name', 'city_id', 'closes_at']);
});

test('un cliente no puede crear sucursales y sin token da 401', function () {
    $this->postJson('/api/branches', [])->assertUnauthorized();
    $this->actingAs($this->customer, 'sanctum')->postJson('/api/branches', [
        'code' => 'X1', 'name' => 'X', 'city_id' => City::factory()->create(['state_id' => State::factory()->create()->id])->id,
        'address' => 'a', 'phone' => '1', 'opens_at' => '09:00', 'closes_at' => '20:00',
    ])->assertForbidden();
});

test('el gerente edita contacto y horario de su sucursal pero no el código ni el estado', function () {
    $branch  = Branch::factory()->create(['code' => 'OLD1', 'phone' => '111', 'is_active' => true]);
    $manager = User::factory()->manager()->create(['branch_id' => $branch->id]);

    $this->actingAs($manager, 'sanctum')->putJson("/api/branches/{$branch->id}", [
        'phone' => '222', 'code' => 'NEW1', 'is_active' => false,
    ])->assertOk()->assertJsonPath('data.phone', '222');

    expect($branch->fresh())
        ->phone->toBe('222')
        ->code->toBe('OLD1')
        ->is_active->toBeTrue();
});

test('el gerente no puede editar otra sucursal', function () {
    $other   = Branch::factory()->create();
    $manager = User::factory()->manager()->create();

    $this->actingAs($manager, 'sanctum')->putJson("/api/branches/{$other->id}", ['phone' => '999'])
        ->assertForbidden();
});

test('al editar solo el cierre se compara con la apertura guardada', function () {
    $branch = Branch::factory()->create(['opens_at' => '10:00', 'closes_at' => '20:00']);

    $this->actingAs($this->admin, 'sanctum')->putJson("/api/branches/{$branch->id}", ['closes_at' => '09:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('closes_at');
    $this->actingAs($this->admin, 'sanctum')->putJson("/api/branches/{$branch->id}", ['opens_at' => '21:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('opens_at');
});

test('el admin borra una sucursal vacía pero no una con coches', function () {
    $empty = Branch::factory()->create();
    $used  = Branch::factory()->create();
    Car::factory()->create(['branch_id' => $used->id]);

    $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/branches/{$empty->id}")->assertOk();
    $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/branches/{$used->id}")
        ->assertForbidden()
        ->assertJsonPath('message', __('This branch has vehicles, rentals or staff: deactivate it instead.'));

    $this->assertDatabaseMissing('branches', ['id' => $empty->id]);
    $this->assertDatabaseHas('branches', ['id' => $used->id]);
});

// ── Extras ─────────────────────────────────────────────────────────────────────

test('el listado público de extras solo muestra los activos', function () {
    Extra::factory()->create(['name' => 'Visible extra']);
    $hidden = Extra::factory()->create(['name' => 'Hidden extra', 'is_active' => false]);

    $this->getJson('/api/extras')->assertOk()
        ->assertJsonFragment(['name' => 'Visible extra'])
        ->assertJsonMissing(['name' => 'Hidden extra']);
    $this->getJson("/api/extras/{$hidden->id}")->assertNotFound();
    $this->actingAs($this->admin, 'sanctum')->getJson("/api/extras/{$hidden->id}")->assertOk();
});

test('el admin crea, edita y borra un extra', function () {
    $this->actingAs($this->admin, 'sanctum');

    $id = $this->postJson('/api/extras', [
        'code' => 'roof_box', 'name' => 'Roof box', 'pricing_type' => 'per_rental', 'price' => 25,
    ])->assertCreated()
        ->assertJsonPath('data.max_quantity', 1)
        ->assertJsonPath('data.pricing_label', 'Per rental')
        ->json('data.id');

    $this->putJson("/api/extras/{$id}", ['price' => 30, 'is_active' => false])
        ->assertOk()->assertJsonPath('data.price', 30)->assertJsonPath('data.is_active', false);

    $this->deleteJson("/api/extras/{$id}")->assertOk();
    $this->assertDatabaseMissing('extras', ['id' => $id]);
});

test('crear un extra valida el tipo de precio y el código único', function () {
    Extra::factory()->create(['code' => 'gps']);

    $this->actingAs($this->admin, 'sanctum')->postJson('/api/extras', [
        'code' => 'gps', 'name' => 'GPS', 'pricing_type' => 'per_week', 'price' => -1,
    ])->assertUnprocessable()->assertJsonValidationErrors(['code', 'pricing_type', 'price']);
});

test('un extra ya contratado no se puede borrar (409)', function () {
    $extra  = Extra::factory()->create();
    $rental = Rental::factory()->create();
    $rental->extras()->attach($extra->id, ['quantity' => 1, 'pricing_type' => 'per_day', 'unit_price' => 5, 'subtotal' => 5]);

    $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/extras/{$extra->id}")->assertStatus(409);
    $this->assertDatabaseHas('extras', ['id' => $extra->id]);
});

test('solo el admin puede escribir extras y seguros', function () {
    $extra     = Extra::factory()->create();
    $insurance = Insurance::factory()->create();

    $this->postJson('/api/extras', [])->assertUnauthorized();
    $this->actingAs($this->customer, 'sanctum');
    $this->postJson('/api/extras', [])->assertForbidden();
    $this->putJson("/api/extras/{$extra->id}", ['price' => 1])->assertForbidden();
    $this->deleteJson("/api/insurances/{$insurance->id}")->assertForbidden();
});

// ── Seguros ────────────────────────────────────────────────────────────────────

test('el listado público de seguros muestra los activos ordenados por precio', function () {
    Insurance::factory()->create(['name' => 'Full', 'daily_price' => 20]);
    Insurance::factory()->create(['name' => 'Basic', 'daily_price' => 0]);
    Insurance::factory()->create(['name' => 'Old', 'is_active' => false]);

    $this->getJson('/api/insurances')->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.name', 'Basic')
        ->assertJsonPath('data.1.name', 'Full');
});

test('el admin crea, edita y borra un seguro', function () {
    $this->actingAs($this->admin, 'sanctum');

    $id = $this->postJson('/api/insurances', [
        'code' => 'premium', 'name' => 'Premium', 'daily_price' => 18, 'deductible' => 0,
    ])->assertCreated()->assertJsonPath('data.is_active', true)->json('data.id');

    $this->getJson("/api/insurances/{$id}")->assertOk()->assertJsonPath('data.code', 'premium');
    $this->putJson("/api/insurances/{$id}", ['deductible' => 150])
        ->assertOk()->assertJsonPath('data.deductible', 150);

    $this->deleteJson("/api/insurances/{$id}")->assertOk();
    $this->assertDatabaseMissing('insurances', ['id' => $id]);
});

test('crear un seguro valida importes obligatorios', function () {
    $this->actingAs($this->admin, 'sanctum')->postJson('/api/insurances', ['code' => 'x', 'name' => 'X'])
        ->assertUnprocessable()->assertJsonValidationErrors(['daily_price', 'deductible']);
});

test('un seguro ya contratado no se puede borrar (409)', function () {
    $insurance = Insurance::factory()->create();
    Rental::factory()->create(['insurance_id' => $insurance->id]);

    $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/insurances/{$insurance->id}")->assertStatus(409);
    $this->assertDatabaseHas('insurances', ['id' => $insurance->id]);
});
