<?php

// CRUD de sucursales con Livewire (BranchManager + BranchForm) y efecto de desactivar una sucursal.

use App\Livewire\BranchManager;
use App\Models\Branch;
use App\Models\Car;
use App\Models\City;
use App\Models\Rental;
use App\Models\State;
use App\Models\User;
use App\Services\RentalService;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Event::fake();

    $this->state  = State::factory()->create(['name' => 'Valencia']);
    $this->city   = City::factory()->create(['state_id' => $this->state->id, 'name' => 'Gandía']);
    $this->branch = Branch::factory()->create(['code' => 'VLC01', 'city_id' => $this->city->id]);
    $this->other  = Branch::factory()->create([
        'code'    => 'MAD01',
        'city_id' => City::factory()->create(['state_id' => State::factory()->create(['name' => 'Madrid'])->id, 'name' => 'Madrid'])->id,
    ]);

    $this->admin   = User::factory()->admin()->create();
    $this->manager = User::factory()->manager()->create(['branch_id' => $this->branch->id]);
});

// ── Acceso ────────────────────────────────────────────────────────────────────

test('admin y gerente entran en Sucursales; el resto no la ve ni puede entrar', function () {
    $this->actingAs($this->admin)->get(route('branches.index'))->assertOk()->assertSeeLivewire(BranchManager::class);
    $this->actingAs($this->manager)->get(route('branches.index'))->assertOk();

    foreach ([User::factory()->create(), User::factory()->agent()->create(), User::factory()->mechanic()->create()] as $user) {
        $this->actingAs($user)->get(route('branches.index'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard'))->assertDontSee('href="' . route('branches.index') . '"', false);
    }
});

test('el admin ve todas las sucursales y puede buscar y filtrar', function () {
    $this->other->update(['is_active' => false]);

    Livewire::actingAs($this->admin)->test(BranchManager::class)
        ->assertSee('VLC01')->assertSee('MAD01')
        ->set('search', 'gandía')->assertSee('VLC01')->assertDontSee('MAD01')
        ->set('search', '')->set('status', 'inactive')->assertSee('MAD01')->assertDontSee('VLC01');
});

test('el gerente solo ve su sucursal', function () {
    Livewire::actingAs($this->manager)->test(BranchManager::class)
        ->assertSee('VLC01')->assertDontSee('MAD01');
});

// ── Alta ──────────────────────────────────────────────────────────────────────

test('el admin da de alta una sucursal con provincia y ciudad dependientes', function () {
    Livewire::actingAs($this->admin)->test(BranchManager::class)
        ->call('create')
        ->set('form.code', 'vlc02')
        ->set('form.name', 'Segunda Marcha Gandía Playa')
        ->set('form.state_id', $this->state->id)
        ->assertSee('Gandía')                       // el select de ciudades se carga con las de la provincia
        ->set('form.city_id', $this->city->id)
        ->set('form.address', 'Paseo Marítimo 1')
        ->set('form.phone', '962000000')
        ->set('form.opens_at', '08:30')
        ->set('form.closes_at', '21:00')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('editingId', null);

    $branch = Branch::where('code', 'VLC02')->firstOrFail();  // el código se guarda en mayúsculas
    expect($branch->city_id)->toBe($this->city->id)->and($branch->is_active)->toBeTrue();
});

test('la validación del alta: código único, ciudad de la provincia y cierre después de apertura', function () {
    $otherCity = City::factory()->create(['state_id' => State::factory()->create()->id]);

    Livewire::actingAs($this->admin)->test(BranchManager::class)
        ->call('create')
        ->set('form.code', 'VLC01')
        ->set('form.state_id', $this->state->id)
        ->set('form.city_id', $otherCity->id)
        ->set('form.opens_at', '20:00')
        ->set('form.closes_at', '09:00')
        ->call('save')
        ->assertHasErrors(['form.code' => 'unique', 'form.city_id', 'form.closes_at', 'form.name', 'form.address', 'form.phone']);

    expect(Branch::count())->toBe(2);
});

test('al cambiar de provincia se vacía la ciudad', function () {
    Livewire::actingAs($this->admin)->test(BranchManager::class)
        ->call('create')
        ->set('form.state_id', $this->state->id)
        ->set('form.city_id', $this->city->id)
        ->set('form.state_id', State::factory()->create()->id)
        ->assertSet('form.city_id', null);
});

test('el gerente no puede dar de alta sucursales', function () {
    Livewire::actingAs($this->manager)->test(BranchManager::class)
        ->assertDontSee('+ Nueva sucursal')
        ->call('create')
        ->assertForbidden();
});

// ── Edición ───────────────────────────────────────────────────────────────────

test('el gerente edita contacto y horario de su sucursal, pero no el código ni la ciudad', function () {
    Livewire::actingAs($this->manager)->test(BranchManager::class)
        ->call('edit', $this->branch->id)
        ->assertSet('form.coreLocked', true)
        ->set('form.phone', '960111222')
        ->set('form.closes_at', '22:00')
        ->set('form.code', 'HACK')                  // aunque lo fuerce, no se guarda
        ->set('form.is_active', false)
        ->call('save')
        ->assertHasNoErrors();

    $this->branch->refresh();
    expect($this->branch->phone)->toBe('960111222')
        ->and(substr($this->branch->closes_at, 0, 5))->toBe('22:00')
        ->and($this->branch->code)->toBe('VLC01')
        ->and($this->branch->is_active)->toBeTrue();
});

test('el gerente no puede editar otra sucursal', function () {
    Livewire::actingAs($this->manager)->test(BranchManager::class)
        ->call('edit', $this->other->id)
        ->assertForbidden();
});

test('el admin edita todos los campos', function () {
    Livewire::actingAs($this->admin)->test(BranchManager::class)
        ->call('edit', $this->branch->id)
        ->assertSet('form.coreLocked', false)
        ->assertSet('form.state_id', $this->state->id)
        ->set('form.name', 'Valencia Centro renovada')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->branch->fresh()->name)->toBe('Valencia Centro renovada');
});

// ── Activar / desactivar y baja ───────────────────────────────────────────────

test('desactivar una sucursal saca sus coches del catálogo y no deja reservarlos', function () {
    $car = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
    $customer = User::factory()->create();

    Livewire::actingAs($this->admin)->test(BranchManager::class)->call('toggleActive', $this->branch->id);
    expect($this->branch->fresh()->is_active)->toBeFalse()
        ->and(Car::published()->whereKey($car->id)->exists())->toBeFalse()
        ->and($car->fresh()->isBookable())->toBeFalse();

    expect(fn () => app(RentalService::class)->request($customer, $car, now()->addDay()->toDateString(), now()->addDays(2)->toDateString()))
        ->toThrow(ValidationException::class);

    $this->getJson('/api/cars')->assertJsonMissing(['id' => $car->id]);
    $this->actingAs($customer)->get(route('cars.show', $car))->assertOk()
        ->assertSee(__('This vehicle is not available for rental.'))
        ->assertDontSee('action="' . route('rentals.store', $car) . '"', false);

    // El personal sigue gestionando su flota
    $this->actingAs($this->manager)->get(route('cars.index'))->assertOk()->assertSee($car->model->name);

    // Al reactivarla vuelven al catálogo
    Livewire::actingAs($this->admin)->test(BranchManager::class)->call('toggleActive', $this->branch->id);
    expect(Car::published()->whereKey($car->id)->exists())->toBeTrue();
});

test('el gerente no puede activar ni desactivar su sucursal', function () {
    Livewire::actingAs($this->manager)->test(BranchManager::class)
        ->assertDontSee('Desactivar')
        ->call('toggleActive', $this->branch->id)
        ->assertForbidden();
});

test('solo se borra una sucursal vacía; con coches, reservas o personal hay que desactivarla', function () {
    $empty = Branch::factory()->create(['code' => 'EMP01']);
    $withCar = Branch::factory()->create(['code' => 'CAR01']);
    $car = Car::factory()->create(['branch_id' => $withCar->id]);
    $car->delete(); // incluso dado de baja, la clave foránea lo sigue usando
    $withRental = Branch::factory()->create(['code' => 'REN01']);
    // Coche con sucursal propia: CarFactory elige una al azar y podría caer en $empty
    Rental::factory()->create([
        'car_id'           => Car::factory()->create(['branch_id' => $this->other->id])->id,
        'return_branch_id' => $withRental->id,
    ]);

    foreach ([$withCar, $withRental, $this->branch /* tiene gerente */] as $branch) {
        Livewire::actingAs($this->admin)->test(BranchManager::class)
            ->assertDontSee('wire:click="delete(' . $branch->id . ')"', false)
            ->call('delete', $branch->id)
            ->assertForbidden();
    }
    expect(Branch::whereKey([$withCar->id, $withRental->id, $this->branch->id])->count())->toBe(3);

    Livewire::actingAs($this->admin)->test(BranchManager::class)->call('delete', $empty->id)->assertHasNoErrors();
    expect(Branch::whereKey($empty->id)->exists())->toBeFalse();
});
