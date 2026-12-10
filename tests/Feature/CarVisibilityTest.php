<?php

// Visibilidad del detalle de un vehículo (ficha web, API y PDF).
// Un coche fuera del catálogo (sin publicar o de una sucursal inactiva) solo lo ve quien lo gestiona;
// para el resto responde 404 y no se filtra ningún dato (p. ej. el VIN).

use App\Models\Branch;
use App\Models\Car;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Event::fake();

    $this->branch = Branch::factory()->create();
    $this->other  = Branch::factory()->create();

    $this->draft    = Car::factory()->unpublished()->create(['branch_id' => $this->branch->id, 'vin' => 'VINBORRADOR000001']);
    $this->inactive = Car::factory()->published()->create([
        'branch_id' => Branch::factory()->create(['is_active' => false])->id,
        'vin'       => 'VININACTIVA000001',
    ]);
    $this->listed   = Car::factory()->published()->create(['branch_id' => $this->branch->id, 'vin' => 'VINPUBLICO0000001']);
});

// Usuarios por papel; null = invitado
function visibilityUser(string $who, Branch $branch, Branch $other): ?User
{
    return match ($who) {
        'invitado'        => null,
        'cliente'         => User::factory()->create(),
        'admin'           => User::factory()->admin()->create(),
        'gerente'         => User::factory()->manager()->create(['branch_id' => $branch->id]),
        'agente'          => User::factory()->agent()->create(['branch_id' => $branch->id]),
        'agente de otra'  => User::factory()->agent()->create(['branch_id' => $other->id]),
    };
}

// ── Borrador (sin publicar) ───────────────────────────────────────────────────

test('ficha web de un borrador', function (string $who, int $status) {
    $user = visibilityUser($who, $this->branch, $this->other);
    if ($user) {
        $this->actingAs($user);
    }

    $response = $this->get(route('cars.show', $this->draft))->assertStatus($status);
    if ($status === 404) {
        $response->assertDontSee('VINBORRADOR000001');
    }
})->with([
    ['invitado', 404], ['cliente', 404], ['agente de otra', 404],
    ['gerente', 200], ['agente', 200], ['admin', 200],
]);

test('API de un borrador: 404 para invitados y clientes, 200 con token del personal', function (string $who, int $status) {
    $user = visibilityUser($who, $this->branch, $this->other);
    if ($user) {
        Sanctum::actingAs($user);
    }

    $response = $this->getJson("/api/cars/{$this->draft->id}")->assertStatus($status);
    $status === 404
        ? $response->assertJsonMissing(['vin' => 'VINBORRADOR000001'])
        : $response->assertJsonPath('data.vin', 'VINBORRADOR000001');
})->with([
    ['invitado', 404], ['cliente', 404], ['agente de otra', 404],
    ['gerente', 200], ['admin', 200],
]);

test('PDF de la ficha de un borrador: solo para quien lo gestiona', function () {
    $this->get(route('cars.pdf', $this->draft))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('cars.pdf', $this->draft))->assertNotFound();

    $this->actingAs(visibilityUser('gerente', $this->branch, $this->other))
        ->get(route('cars.pdf', $this->draft))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

// ── Sucursal inactiva ─────────────────────────────────────────────────────────

test('un coche publicado de una sucursal inactiva tampoco se ve en público', function () {
    $this->get(route('cars.show', $this->inactive))->assertNotFound();
    $this->getJson("/api/cars/{$this->inactive->id}")->assertNotFound()->assertJsonMissing(['vin' => 'VININACTIVA000001']);
    $this->get(route('cars.pdf', $this->inactive))->assertNotFound();

    $this->actingAs(User::factory()->admin()->create())->get(route('cars.show', $this->inactive))->assertOk();
});

// ── Coche del catálogo ────────────────────────────────────────────────────────

test('un coche del catálogo se ve sin sesión en la web, la API y el PDF', function () {
    $this->get(route('cars.show', $this->listed))->assertOk();
    $this->getJson("/api/cars/{$this->listed->id}")->assertOk()->assertJsonPath('data.id', $this->listed->id);
    $this->get(route('cars.pdf', $this->listed))->assertOk();
});
