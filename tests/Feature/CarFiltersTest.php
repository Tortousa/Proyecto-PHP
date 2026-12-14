<?php

// Buscador de coches (Livewire CarSearch + CarFilters), el mismo en portada, dashboard y flota.

use App\Livewire\CarSearch;
use App\Livewire\FavouritesList;
use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\Feature;
use App\Models\Maker;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    Event::fake();
    $this->branch = Branch::factory()->create();
    $this->other  = Branch::factory()->create();

    $seat  = Maker::factory()->create(['name' => 'Seat']);
    $ford  = Maker::factory()->create(['name' => 'Ford']);
    $ibiza = CarModel::factory()->create(['maker_id' => $seat->id, 'name' => 'Ibiza']);
    $focus = CarModel::factory()->create(['maker_id' => $ford->id, 'name' => 'Focus']);

    $this->ibiza = Car::factory()->published()->create([
        'branch_id' => $this->branch->id, 'maker_id' => $seat->id, 'model_id' => $ibiza->id,
        'year' => 2023, 'mileage' => 20000, 'daily_rate' => 35,
    ]);
    $this->focus = Car::factory()->published()->create([
        'branch_id' => $this->other->id, 'maker_id' => $ford->id, 'model_id' => $focus->id,
        'year' => 2019, 'mileage' => 90000, 'daily_rate' => 60,
    ]);
});

// Comprueba qué coches (y en qué orden) enseña el buscador
function shows(array $cars): Closure
{
    return fn ($page) => $page->pluck('id')->all() === array_map(fn (Car $car) => $car->id, $cars);
}

test('cada filtro de datos del coche y de precio funciona por separado', function (string $filter, string $value) {
    Livewire::test(CarSearch::class)
        ->set("filters.$filter", $value)
        ->assertViewHas('cars', shows([$this->ibiza]));
})->with([
    'marca y modelo a la vez' => ['search', 'seat ibiza'],
    'año desde'               => ['minYear', '2022'],
    'km máximos'              => ['maxMileage', '50000'],
    'solo precio máximo'      => ['maxPrice', '40'],
]);

test('el precio mínimo funciona sin el máximo', function () {
    Livewire::test(CarSearch::class)->set('filters.minPrice', '50')->assertViewHas('cars', shows([$this->focus]));
});

test('los desplegables de marca, modelo, tipo, combustible y sucursal filtran el catálogo', function () {
    foreach (['make' => 'maker_id', 'model' => 'model_id', 'branch' => 'branch_id'] as $filter => $column) {
        Livewire::test(CarSearch::class)
            ->set("filters.$filter", (string) $this->focus->$column)
            ->assertViewHas('cars', shows([$this->focus]));
    }

    foreach (['type' => 'car_type_id', 'fuel' => 'fuel_type_id'] as $filter => $column) {
        Livewire::test(CarSearch::class)
            ->set("filters.$filter", (string) $this->focus->$column)
            ->assertViewHas('cars', fn ($cars) => $cars->contains($this->focus) && $cars->every(fn ($c) => $c->$column === $this->focus->$column));
    }
});

test('los modelos dependen de la marca y al cambiarla se quita el modelo elegido', function () {
    Livewire::test(CarSearch::class)
        ->assertViewHas('options', fn ($o) => $o['models']->isEmpty())
        ->set('filters.make', (string) $this->ibiza->maker_id)
        ->assertViewHas('options', fn ($o) => $o['models']->pluck('name')->all() === ['Ibiza'])
        ->set('filters.model', (string) $this->ibiza->model_id)
        ->set('filters.make', (string) $this->focus->maker_id)
        ->assertSet('filters.model', '')
        ->assertViewHas('cars', shows([$this->focus]));
});

test('el coche debe tener todo el equipamiento marcado, no solo una parte', function () {
    [$abs, $gps] = Feature::factory()->count(2)->create();
    $this->ibiza->features()->attach([$abs->id, $gps->id]);
    $this->focus->features()->attach($abs->id);

    Livewire::test(CarSearch::class)
        ->set('filters.features', [(string) $abs->id])
        ->assertViewHas('cars', fn ($cars) => $cars->total() === 2)
        ->set('filters.features', [(string) $abs->id, (string) $gps->id])
        ->assertViewHas('cars', shows([$this->ibiza]));
});

test('con las dos fechas solo salen los coches libres: ni reservados ni en el taller', function () {
    $free = Car::factory()->published()->create(['branch_id' => $this->branch->id]);
    Rental::factory()->create([
        'car_id' => $this->ibiza->id, 'status' => 'confirmed',
        'start_date' => today()->addDays(3), 'end_date' => today()->addDays(6),
    ]);
    WorkOrder::factory()->create([
        'car_id' => $this->focus->id, 'status' => 'in_progress', 'start_date' => today(), 'end_date' => null,
    ]);

    Livewire::test(CarSearch::class)
        ->set('filters.from', today()->addDays(5)->toDateString())
        ->assertViewHas('cars', fn ($cars) => $cars->total() === 3)
        ->assertSee(__('Choose both dates to see which vehicles are free.'))
        ->set('filters.to', today()->addDays(8)->toDateString())
        ->assertViewHas('cars', shows([$free]))
        ->assertDontSee(__('Choose both dates to see which vehicles are free.'));
});

test('unas fechas al revés o pasadas no filtran y se explica por qué', function (int $from, int $to) {
    Livewire::test(CarSearch::class)
        ->set('filters.from', today()->addDays($from)->toDateString())
        ->set('filters.to', today()->addDays($to)->toDateString())
        ->assertViewHas('cars', fn ($cars) => $cars->total() === 2)
        ->assertSee(__('The return date must be on or after the pickup date, and neither can be in the past.'));
})->with(['al revés' => [5, 2], 'pasadas' => [-5, -2]]);

test('cada filtro aplicado tiene su etiqueta y se quita por separado', function () {
    $abs = Feature::factory()->create();
    $this->ibiza->features()->attach($abs->id);

    Livewire::test(CarSearch::class)
        ->set('filters.make', (string) $this->ibiza->maker_id)
        ->set('filters.model', (string) $this->ibiza->model_id)
        ->set('filters.maxPrice', '50')
        ->set('filters.features', [(string) $abs->id])
        ->assertViewHas('chips', ['make' => 'Seat', 'model' => 'Ibiza', "features.{$abs->id}" => $abs->name, 'maxPrice' => 'Up to 50 €/day'])
        ->call('removeFilter', "features.{$abs->id}")
        ->assertSet('filters.features', [])
        ->assertSet('filters.maxPrice', '50')
        ->call('removeFilter', 'make') // se lleva también el modelo
        ->assertSet('filters.model', '')
        ->call('removeFilter', 'loquesea') // una clave inventada no hace nada
        ->assertViewHas('chips', ['maxPrice' => 'Up to 50 €/day']);
});

test('los filtros se leen de la URL', function () {
    Livewire::withQueryParams(['make' => $this->ibiza->maker_id, 'max' => 40, 'sort' => 'price_asc'])
        ->test(CarSearch::class)
        ->assertSet('filters.make', (string) $this->ibiza->maker_id)
        ->assertViewHas('cars', shows([$this->ibiza]));
});

test('una URL manipulada no rompe la página', function (string $query) {
    $this->get('/?' . $query)->assertOk();
})->with([
    'make[]=x', 'features=abc', 'features[]=x&features[][a]=1', 'from=hoy&to=2026-99-99', 'km=1e999&min=-5&max=abc',
    'sort=loquesea&status=otro', 'q[]=a', 'make=999999&model=abc', 'q=%25%27%22%5C',
]);

test('filtrar vuelve a la primera página', function () {
    Car::factory()->published()->count(13)->create(['branch_id' => $this->branch->id]);

    Livewire::test(CarSearch::class)
        ->call('gotoPage', 2)
        ->set('filters.search', 'seat')
        ->assertSet('paginators.page', 1)
        ->assertViewHas('cars', fn ($cars) => $cars->isNotEmpty());
});

// ── Catálogo y flota ──────────────────────────────────────────────────────────

test('el catálogo no enseña coches sin publicar aunque se pida en la URL', function () {
    $this->focus->update(['published_at' => null]);

    Livewire::withQueryParams(['status' => 'unpublished'])->test(CarSearch::class)
        ->assertViewHas('cars', shows([$this->ibiza]));
});

test('no se puede pasar del catálogo a la flota desde el navegador', function () {
    Livewire::test(CarSearch::class)->set('context', CarSearch::FLEET);
})->throws(CannotUpdateLockedPropertyException::class);

test('la flota es solo para el personal que la gestiona', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(CarSearch::class, ['context' => CarSearch::FLEET])
        ->assertForbidden();
});

test('el gerente solo ve su sucursal, aunque ponga otra en la URL, y no tiene desplegable de sucursal', function () {
    $manager = User::factory()->manager()->create(['branch_id' => $this->branch->id]);

    Livewire::actingAs($manager)->test(CarSearch::class, ['context' => CarSearch::FLEET])
        ->assertViewHas('cars', shows([$this->ibiza]))
        ->assertDontSee('filter_branch')
        ->set('filters.branch', (string) $this->other->id)
        ->assertViewHas('cars', fn ($cars) => $cars->isEmpty());
});

test('el admin filtra la flota por sucursal y por estado de publicación', function () {
    $this->focus->update(['published_at' => null]);

    Livewire::actingAs(User::factory()->admin()->create())->test(CarSearch::class, ['context' => CarSearch::FLEET])
        ->assertViewHas('cars', fn ($cars) => $cars->total() === 2)
        ->assertSee(route('cars.edit', $this->focus))
        ->set('filters.status', 'unpublished')
        ->assertViewHas('cars', shows([$this->focus]))
        ->set('filters.status', 'published')
        ->assertViewHas('cars', shows([$this->ibiza]))
        ->set('filters.status', '')
        ->set('filters.branch', (string) $this->other->id)
        ->assertViewHas('cars', shows([$this->focus]));
});

test('al cambiar los favoritos desde la lista se avisa al buscador', function () {
    $user = User::factory()->create();
    $user->favouriteCars()->attach($this->ibiza->id, ['added_at' => now()]);

    Livewire::actingAs($user)->test(FavouritesList::class)
        ->call('remove', $this->ibiza->id)
        ->assertDispatched('favouritesChanged');
});

test('la API acepta un solo límite de precio', function () {
    $this->getJson('/api/cars?max_price=40')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->ibiza->id);
    $this->getJson('/api/cars?min_price=40')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->focus->id);
});

test('la paginación marca la página actual y comparte diseño en Livewire y en las páginas normales', function () {
    Car::factory()->published()->count(13)->create(['branch_id' => $this->branch->id]);
    $mark = fn (int $page) => '/aria-current="page" class="[^"]*bg-yellow-400[^"]*">' . $page . '</';

    $html = Livewire::test(CarSearch::class)->call('nextPage')->assertSet('paginators.page', 2)->html();
    expect($html)->toMatch($mark(2))->toContain("gotoPage(1, 'page')");

    $links = (string) Car::paginate(5, page: 2)->links('pagination::tailwind');
    expect($links)->toMatch($mark(2))->toContain('page=1')->toContain('page=3')->not->toContain('wire:click');
});

test('las etiquetas de precio y km usan el formato de cada idioma', function (string $locale, array $chips) {
    app()->setLocale($locale);

    Livewire::test(CarSearch::class)
        ->set('filters.maxMileage', '80000')
        ->set('filters.maxPrice', '49.5')
        ->assertViewHas('chips', $chips);
})->with([
    'inglés'  => ['en', ['maxMileage' => 'Up to 80,000 km', 'maxPrice' => 'Up to 49.50 €/day']],
    'español' => ['es', ['maxMileage' => 'Hasta 80.000 km', 'maxPrice' => 'Hasta 49,50 €/día']],
]);
