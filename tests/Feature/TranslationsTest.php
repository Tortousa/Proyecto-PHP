<?php

// La aplicación está escrita en inglés (idioma por defecto) y se traduce al español con lang/es.json.
// Estos tests evitan que se cuele un texto sin traducir o escrito directamente en español.

use App\Models\Branch;
use App\Models\Car;
use App\Models\User;
use Illuminate\Support\Facades\Event;

// Claves __('...'), trans_choice('...') y @lang('...') usadas en app/ y resources/views
function usedTranslationKeys(): array
{
    $files = collect(['app', 'resources/views'])
        ->flatMap(fn ($dir) => \Illuminate\Support\Facades\File::allFiles(base_path($dir)))
        ->filter(fn ($file) => str_ends_with($file->getFilename(), '.php') && !str_contains($file->getPathname(), 'scribe'));

    $keys = [];
    foreach ($files as $file) {
        preg_match_all("/(?:__|trans_choice|@lang)\(\s*'((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $matches);
        foreach ($matches[1] as $key) {
            $keys[str_replace("\\'", "'", $key)][] = $file->getRelativePathname();
        }
    }

    return $keys;
}

test('la aplicación arranca en inglés', function () {
    expect(config('app.locale'))->toBe('en');
});

test('todas las claves de traducción usadas tienen su versión en español', function () {
    $es = json_decode(file_get_contents(lang_path('es.json')), true);

    $missing = collect(usedTranslationKeys())
        ->reject(fn ($files, $key) => array_key_exists($key, $es))
        ->reject(fn ($files, $key) => preg_match('/^[a-z_]+\.[a-z_.]+$/', $key)) // validation.x, auth.failed... (lang/es/*.php)
        ->map(fn ($files) => implode(', ', array_unique($files)));

    expect($missing->all())->toBe([], 'Claves sin traducir: ' . $missing->keys()->implode(' | '));
});

test('es.json es un JSON válido y sin traducciones vacías', function () {
    $es = json_decode(file_get_contents(lang_path('es.json')), true, 512, JSON_THROW_ON_ERROR);

    expect(collect($es)->filter(fn ($value) => trim((string) $value) === '')->keys()->all())->toBe([]);
});

test('las páginas principales salen en inglés por defecto y en español al cambiar de idioma', function () {
    Event::fake();
    $branch = Branch::factory()->create();
    $car    = Car::factory()->published()->create(['branch_id' => $branch->id]);
    $admin  = User::factory()->admin()->create();

    $pages = [
        fn () => $this->get(route('home')),
        fn () => $this->get(route('cars.show', $car)),
        fn () => $this->actingAs($admin)->get(route('rentals.index')),
        fn () => $this->actingAs($admin)->get(route('admin.users.index')),
        fn () => $this->actingAs($admin)->get(route('reports.index')),
        fn () => $this->actingAs($admin)->get(route('branches.index')),
    ];

    // En inglés: no aparecen textos de la interfaz en español
    foreach ($pages as $page) {
        $html = $page()->assertOk()->getContent();
        foreach (['Reservas', 'Sucursales', 'Informes', 'Guardar', 'Cancelar', 'Tarifa diaria', 'Envíos fallidos'] as $spanish) {
            expect($html)->not->toContain('>' . $spanish . '<');
        }
    }

    // En español: el menú y los títulos cambian
    $this->get(route('lang.switch', 'es'));
    $this->actingAs($admin)->get(route('reports.index'))->assertSee('Informes')->assertSee('Ocupación de la flota');
    $this->actingAs($admin)->get(route('branches.index'))->assertSee('Ubicación, horario y estado de cada sucursal');
    $this->actingAs($admin)->get(route('admin.users.index'))->assertSee('Envíos fallidos')->assertSee('Tareas automáticas');
});

test('los datos de catálogo se traducen al mostrarse', function () {
    Event::fake();
    $fuel = \App\Models\FuelType::factory()->create(['name' => 'Petrol']);
    $car  = Car::factory()->published()->create(['branch_id' => Branch::factory()->create()->id, 'fuel_type_id' => $fuel->id]);

    $this->get(route('cars.show', $car))->assertSee('Petrol');

    $this->get(route('lang.switch', 'es'));
    $this->get(route('cars.show', $car))->assertSee('Gasolina');
});
