<?php

// Acceso a las zonas de la web: pública, privada común, personal de sucursal y administración.
// Cada ruta GET se prueba como invitado y con cada uno de los cinco roles.

use App\Models\Branch;
use App\Models\Car;
use App\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();

    $this->branch = Branch::factory()->create();
    $this->car    = Car::factory()->published()->create(['branch_id' => $this->branch->id]);

    $this->users = [
        'customer' => User::factory()->create(),
        'admin'    => User::factory()->admin()->create(),
        'manager'  => User::factory()->manager()->create(['branch_id' => $this->branch->id]),
        'agent'    => User::factory()->agent()->create(['branch_id' => $this->branch->id]),
        'mechanic' => User::factory()->mechanic()->create(['branch_id' => $this->branch->id]),
    ];
});

// ── ZONA PÚBLICA ───────────────────────────────────────────────────────────────

test('la zona pública se ve sin autenticación', function (string $route) {
    $this->get(route($route, ['car' => $this->car]))->assertOk();
})->with(['home', 'photo-credits', 'cars.show', 'login', 'register', 'password.request']);

test('un usuario autenticado no vuelve a ver login ni registro', function (string $route) {
    $this->actingAs($this->users['customer'])->get(route($route))->assertRedirect();
})->with(['login', 'register']);

// ── ZONA PRIVADA: INVITADOS ────────────────────────────────────────────────────

test('un invitado que entra en la zona privada va al login', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with([
    'dashboard', 'profile.me', 'profile.edit', 'rentals.index',
    'cars.index', 'cars.create', 'work-orders.index', 'office.staff.index',
    'admin.users.index', 'admin.cars.report.pdf',
]);

test('un invitado no puede enviar formularios privados', function (string $method, string $route) {
    $this->{$method}(route($route, ['car' => $this->car, 'rental' => 1, 'workOrder' => 1, 'user' => 1]))
        ->assertRedirect(route('login'));
})->with([
    'reservar'          => ['post', 'rentals.store'],
    'entrega'           => ['patch', 'rentals.handover'],
    'devolución'        => ['patch', 'rentals.return'],
    'nueva orden'       => ['post', 'work-orders.store'],
    'actualizar orden'  => ['patch', 'work-orders.update'],
    'alta de vehículo'  => ['post', 'cars.store'],
    'cambio de rol'     => ['patch', 'office.staff.role'],
    'editar usuario'    => ['put', 'admin.users.update'],
]);

// ── ZONA PRIVADA: EMAIL SIN VERIFICAR ──────────────────────────────────────────

test('sin email verificado se pide la verificación, también en administración', function (string $role, string $route) {
    $factory = $role === 'customer' ? User::factory() : User::factory()->{$role}();
    $user = $factory->unverified()->create(['branch_id' => $role === 'manager' ? $this->branch->id : null]);

    $this->actingAs($user)->get(route($route))->assertRedirect(route('verification.notice'));
})->with([
    'cliente → panel'     => ['customer', 'dashboard'],
    'cliente → reservas'  => ['customer', 'rentals.index'],
    'gerente → flota'     => ['manager', 'cars.index'],
    'admin → usuarios'    => ['admin', 'admin.users.index'],
    'admin → informe PDF' => ['admin', 'admin.cars.report.pdf'],
]);

// ── MATRIZ DE ROLES ────────────────────────────────────────────────────────────
// true = 200, false = 403

dataset('zonas por rol', [
    //                        customer admin  manager agent  mechanic
    'panel'              => ['dashboard',          [true,  true,  true,  true,  true]],
    'perfil'             => ['profile.me',         [true,  true,  true,  true,  true]],
    'editar perfil'      => ['profile.edit',       [true,  true,  true,  true,  true]],
    'reservas'           => ['rentals.index',      [true,  true,  true,  true,  true]],
    'flota'              => ['cars.index',         [false, true,  true,  true,  false]],
    'alta de vehículo'   => ['cars.create',        [false, true,  true,  false, false]],
    'taller'             => ['work-orders.index',  [false, true,  true,  false, true]],
    'personal oficina'   => ['office.staff.index', [false, false, true,  false, false]],
    'admin usuarios'     => ['admin.users.index',  [false, true,  false, false, false]],
    'admin informe PDF'  => ['admin.cars.report.pdf', [false, true, false, false, false]],
]);

test('cada rol solo entra en su zona', function (string $route, array $allowed) {
    foreach (array_keys($this->users) as $i => $role) {
        $status = $this->actingAs($this->users[$role])->get(route($route))->status();

        expect($status)->toBe($allowed[$i] ? 200 : 403, "{$role} en {$route}");
    }
})->with('zonas por rol');

// ── ACCIONES PROTEGIDAS POR ROL ────────────────────────────────────────────────

test('un cliente no puede gestionar reservas, taller ni personal', function (string $method, string $route) {
    $params = [
        'rental'    => \App\Models\Rental::factory()->create(['car_id' => $this->car->id])->id,
        'workOrder' => \App\Models\WorkOrder::factory()->create(['car_id' => $this->car->id])->id,
        'user'      => $this->users['agent']->id,
    ];

    $this->actingAs($this->users['customer'])->{$method}(route($route, $params))->assertForbidden();
})->with([
    'decidir reserva'  => ['patch', 'rentals.decision'],
    'entrega'          => ['patch', 'rentals.handover'],
    'devolución'       => ['patch', 'rentals.return'],
    'nueva orden'      => ['post', 'work-orders.store'],
    'actualizar orden' => ['patch', 'work-orders.update'],
    'cambio de rol'    => ['patch', 'office.staff.role'],
]);

test('el mecánico no gestiona reservas y el agente no entra en el taller', function () {
    $rental = \App\Models\Rental::factory()->create(['car_id' => $this->car->id]);

    $this->actingAs($this->users['mechanic'])
        ->patch(route('rentals.decision', $rental), ['status' => 'confirmed'])
        ->assertForbidden();

    $this->actingAs($this->users['agent'])
        ->post(route('work-orders.store'), [])
        ->assertForbidden();
});
