<?php

// Fotos genéricas de los modelos: descarga de Wikimedia Commons (app:fetch-car-photos) y cuál se enseña.
// Http::fake: los tests no se conectan a internet. Storage::fake: no tocan public/images/cars.

use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\Maker;
use App\Services\CarImageService;
use App\Services\CarPhotoFetcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Event::fake();
    Sleep::fake();
    Http::preventStrayRequests();
    Storage::fake('car_photos');
    $this->disk = Storage::disk('car_photos');

    $maker = Maker::factory()->create(['name' => 'Seat']);
    $this->car = Car::factory()->published()->create([
        'branch_id'   => Branch::factory()->create()->id,
        'maker_id'    => $maker->id,
        'model_id'    => CarModel::factory()->create(['maker_id' => $maker->id, 'name' => 'León'])->id,
        'car_type_id' => CarType::factory()->create(['name' => 'Hovercraft'])->id,
    ]);
});

// Un resultado de la API de Commons
function commonsFile(string $title, int $index = 1, array $info = []): array
{
    return ['title' => "File:$title", 'index' => $index, 'imageinfo' => [$info + [
        'mime' => 'image/jpeg', 'width' => 3000, 'height' => 2000,
        'thumburl' => 'https://upload.test/' . rawurlencode($title), 'url' => 'https://upload.test/original.jpg',
        'descriptionurl' => 'https://commons.test/' . rawurlencode($title),
        'extmetadata' => [
            'Artist' => ['value' => '<a href="x">Ana &amp; Co</a>'],
            'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
            'LicenseUrl' => ['value' => 'https://creativecommons.org/licenses/by-sa/4.0'],
        ],
    ]]];
}

function fakeCommons(array $files): void
{
    Http::fake([
        'commons.wikimedia.org/*' => Http::response(['query' => ['pages' => $files]]),
        'upload.test/*'           => fn ($request) => Http::response('jpeg de ' . rawurldecode($request->url())),
    ]);
}

test('el comando elige la mejor foto, la guarda y apunta autor y licencia', function () {
    fakeCommons([
        commonsFile('Seat Leon interior 2024.jpg', 1),
        commonsFile('Seat Ibiza 2024 front.jpg', 2),                                   // otro modelo
        commonsFile('Seat Leon 2023 front.png', 3, ['mime' => 'image/png']),
        commonsFile('Seat Leon 2023 vertical.jpg', 4, ['width' => 2000, 'height' => 3000]),
        commonsFile('Seat Leon 2006.jpg', 5),
        commonsFile('2021 SEAT León front.jpg', 6),
    ]);

    $this->artisan('app:fetch-car-photos')
        ->expectsOutputToContain('seat-leon: 2021 SEAT León front (Ana & Co, CC BY-SA 4.0)')
        ->assertSuccessful();

    expect($this->disk->get('seat-leon.jpg'))->toContain('2021 SEAT León front.jpg')
        ->and(app(CarPhotoFetcher::class)->credits()['seat-leon'])->toMatchArray([
            'author' => 'Ana & Co', 'license' => 'CC BY-SA 4.0', 'source' => 'https://commons.test/' . rawurlencode('2021 SEAT León front.jpg'),
        ]);
});

test('no vuelve a descargar las fotos que ya están, salvo con --force', function () {
    fakeCommons([commonsFile('Seat Leon 2021.jpg')]);
    $this->disk->put('seat-leon.jpg', 'mi foto');

    $this->artisan('app:fetch-car-photos')->assertSuccessful();
    Http::assertNothingSent();
    expect($this->disk->get('seat-leon.jpg'))->toBe('mi foto');

    $this->artisan('app:fetch-car-photos', ['--force' => true])->assertSuccessful();
    expect($this->disk->get('seat-leon.jpg'))->not->toBe('mi foto');
});

test('con --only y --file se pone una foto concreta', function () {
    fakeCommons([commonsFile('La que yo quiero.jpg')]);

    $this->artisan('app:fetch-car-photos', ['--only' => 'seat-leon', '--file' => 'La que yo quiero.jpg'])->assertSuccessful();

    expect($this->disk->get('seat-leon.jpg'))->toContain('La que yo quiero.jpg');
    Http::assertSent(fn ($request) => ($request->data()['titles'] ?? null) === 'File:La que yo quiero.jpg');
});

test('avisa si no encuentra foto, si falla la red o si se usa mal', function () {
    fakeCommons([]);
    $this->artisan('app:fetch-car-photos')->assertFailed();
    $this->artisan('app:fetch-car-photos', ['--only' => 'no-existe'])->assertFailed();
    $this->artisan('app:fetch-car-photos', ['--file' => 'x.jpg'])->assertFailed();
    expect($this->disk->allFiles())->toBe([]);
});

test('un error de Wikimedia no rompe el comando', function () {
    Http::fake(['*' => Http::response('too many requests', 429)]);

    $this->artisan('app:fetch-car-photos')->assertFailed();
});

test('sin foto propia se usa la del modelo; si no hay, la del tipo; y si no, el cartel', function () {
    $service = app(CarImageService::class);
    expect($this->car->primaryImage->url)->toBe(route('cars.placeholder', $this->car));

    $this->disk->put('type-hovercraft.jpg', 'tipo');
    expect($this->car->primaryImage->url)->toContain('/images/cars/type-hovercraft.jpg?v=')
        ->and($service->genericImage($this->car))->toBe('tipo');

    $this->disk->put('seat-leon.jpg', 'modelo');
    expect($this->car->primaryImage->url)->toContain('/images/cars/seat-leon.jpg?v=')
        ->and($this->get(route('cars.placeholder', $this->car))->getContent())->toBe('modelo');
});

test('la foto subida por el personal manda sobre la genérica', function () {
    $this->disk->put('seat-leon.jpg', 'modelo');
    $this->car->images()->update(['image_path' => 'cars/mia.jpg']);

    expect($this->car->fresh()->primaryImage->url)->toEndWith('/storage/cars/mia.jpg');
});

test('pintar las fotos de una lista no hace consultas por cada coche', function () {
    $this->disk->put('seat-leon.jpg', 'modelo');
    Car::factory()->count(4)->create([
        'branch_id' => $this->car->branch_id, 'maker_id' => $this->car->maker_id, 'model_id' => $this->car->model_id,
    ]);
    $cars = Car::with(['maker', 'model', 'primaryImage'])->get();

    DB::enableQueryLog();
    $cars->each(fn (Car $car) => $car->primaryImage->url);
    expect(DB::getQueryLog())->toBe([]);
});

test('la página de créditos cita autor y licencia', function () {
    $this->disk->put(CarPhotoFetcher::CREDITS, json_encode(['seat-leon' => [
        'title' => 'Seat Leon 2021', 'author' => 'Ana & Co', 'license' => 'CC BY-SA 4.0', 'license_url' => 'https://cc.test', 'source' => 'https://commons.test/x',
    ]]));

    $this->get(route('photo-credits'))->assertOk()->assertSee('Ana & Co')->assertSee('CC BY-SA 4.0')->assertSee('https://commons.test/x');
});
