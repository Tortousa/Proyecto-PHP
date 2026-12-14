<?php

// La interfaz solo enseña a cada rol lo que puede hacer: ningún enlace que ve lleva a un 403
// y los botones de gestión de reservas salen solo a quien la policy deja usarlos.

use App\Models\Branch;
use App\Models\Car;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();

    $this->branch = Branch::factory()->create();
    $this->other  = Branch::factory()->create();
    $this->car    = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
    WorkOrder::factory()->create(['car_id' => $this->car->id]);
});

// Enlaces internos (GET) de una página, sin logout, cambio de idioma, PDFs ni anclas
function internalLinks(string $html): array
{
    preg_match_all('/<a\s[^>]*href="([^"#]+)"/i', $html, $m);

    return collect($m[1])
        ->map(fn ($href) => html_entity_decode($href))
        ->filter(fn ($href) => str_starts_with($href, url('/')) || str_starts_with($href, '/'))
        ->map(fn ($href) => '/' . ltrim(str_replace(url('/'), '', $href), '/'))
        ->reject(fn ($path) => preg_match('#^/(lang/|logout|storage/|docs)|/pdf$|placeholder\.jpg$#', $path))
        ->unique()->values()->all();
}

test('ningún enlace visible lleva a un 403', function (string $role) {
    $user = match ($role) {
        'customer' => User::factory()->create(),
        'admin'    => User::factory()->admin()->create(),
        default    => User::factory()->{$role}()->create(['branch_id' => $this->branch->id]),
    };
    $this->actingAs($user);

    $pages = ['/', route('dashboard', absolute: false), route('rentals.index', absolute: false), route('cars.show', $this->car, false)];
    $links = collect($pages)->flatMap(fn ($page) => internalLinks($this->get($page)->assertOk()->getContent()))->unique();

    expect($links)->not->toBeEmpty();
    foreach ($links as $path) {
        expect($this->get($path)->status())->not->toBe(403, "{$role} ve un enlace a {$path} que le da 403");
    }
})->with(['customer', 'admin', 'manager', 'agent', 'mechanic']);

test('cada rol ve en el menú solo sus secciones', function () {
    $customer = User::factory()->create();
    $agent    = User::factory()->agent()->create(['branch_id' => $this->branch->id]);
    $mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $manager  = User::factory()->manager()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($customer)->get(route('dashboard'))
        ->assertDontSee('href="' . route('cars.index') . '"', false)->assertDontSee('href="' . route('cars.create') . '"', false)
        ->assertDontSee('href="' . route('work-orders.index') . '"', false)->assertDontSee('href="' . route('admin.users.index') . '"', false);

    $this->actingAs($agent)->get(route('cars.index'))
        ->assertSee('href="' . route('cars.index') . '"', false)->assertDontSee('href="' . route('cars.create') . '"', false)->assertDontSee('href="' . route('work-orders.index') . '"', false);

    $this->actingAs($mechanic)->get(route('dashboard'))
        ->assertSee('href="' . route('work-orders.index') . '"', false)->assertDontSee('href="' . route('cars.index') . '"', false);

    $this->actingAs($manager)->get(route('dashboard'))
        ->assertSee('href="' . route('cars.create') . '"', false)->assertSee('href="' . route('office.staff.index') . '"', false)->assertDontSee('href="' . route('admin.users.index') . '"', false);
});

test('el formulario de reserva solo lo ve el cliente', function () {
    $this->actingAs(User::factory()->create())->get(route('cars.show', $this->car))->assertSee(route('rentals.store', $this->car));

    foreach (['admin', 'manager', 'agent', 'mechanic'] as $state) {
        $this->actingAs(User::factory()->{$state}()->create())
            ->get(route('cars.show', $this->car))
            ->assertDontSee(route('rentals.store', $this->car));
    }
});

test('una solicitud de cliente solo la ven y gestionan el personal de su sucursal y el admin', function () {
    $customer = User::factory()->create();
    $rental   = Rental::factory()->create(['car_id' => $this->car->id, 'customer_id' => $customer->id]);
    $decision = route('rentals.decision', $rental);

    // El cliente la ve y puede cancelarla, pero no confirmarla
    $this->actingAs($customer)->get(route('rentals.index'))
        ->assertSee(route('rentals.cancel', $rental))->assertDontSee($decision);

    // Gerente y agente de la sucursal, y el admin: la ven con los botones de gestión
    foreach ([User::factory()->manager(), User::factory()->agent()] as $factory) {
        $this->actingAs($factory->create(['branch_id' => $this->branch->id]))
            ->get(route('rentals.index'))->assertSee($decision)->assertDontSee(route('rentals.cancel', $rental));
    }
    $this->actingAs(User::factory()->admin()->create())->get(route('rentals.index'))->assertSee($decision);

    // Otro cliente, el personal de otra sucursal y el mecánico: ni la ven ni pueden gestionarla
    $outsiders = [
        User::factory()->create(),
        User::factory()->agent()->create(['branch_id' => $this->other->id]),
        User::factory()->manager()->create(['branch_id' => $this->other->id]),
        User::factory()->mechanic()->create(['branch_id' => $this->branch->id]),
    ];
    foreach ($outsiders as $user) {
        $this->actingAs($user)->get(route('rentals.index'))->assertDontSee($decision);
        $this->actingAs($user)->patch($decision, ['status' => 'confirmed'])->assertForbidden();
    }

    expect($rental->fresh()->status)->toBe('requested');
});

test('los filtros de coches salen plegados y con el número de filtros aplicados', function () {
    $user = \App\Models\User::factory()->create();

    $this->actingAs($user)->get(route('dashboard', ['min' => 10, 'sort' => 'price_asc']))
        ->assertOk()
        ->assertSeeInOrder([__('Filters'), 'tabular-nums">2</span>', 'class="hidden mt-4', 'name="filters.make"', 'name="filters.fuel"'], false);
});
