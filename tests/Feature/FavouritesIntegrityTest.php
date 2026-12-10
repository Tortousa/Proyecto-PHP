<?php

// Favoritos con Livewire: el servidor no se fía de lo que envía el navegador.
// carId está bloqueado, el estado real se consulta en la BD y el coche se revalida.

use App\Livewire\CarSearch;
use App\Livewire\FavouriteButton;
use App\Models\Branch;
use App\Models\Car;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    Event::fake();
    $this->user  = User::factory()->create();
    $this->car   = Car::factory()->published()->create(['branch_id' => Branch::factory()->create()->id]);
    $this->draft = Car::factory()->unpublished()->create(['branch_id' => $this->car->branch_id]);
});

test('el carId del botón no se puede cambiar desde el navegador', function () {
    Livewire::actingAs($this->user)
        ->test(FavouriteButton::class, ['carId' => $this->car->id])
        ->set('carId', $this->draft->id);
})->throws(CannotUpdateLockedPropertyException::class);

test('si el navegador manipula isFavourite, el botón usa el estado real de la BD', function () {
    $this->user->favouriteCars()->attach($this->car->id, ['added_at' => now()]);

    // El navegador dice "no es favorito" aunque sí lo es: al pulsar debe quitarlo, no duplicarlo
    Livewire::actingAs($this->user)
        ->test(FavouriteButton::class, ['carId' => $this->car->id])
        ->set('isFavourite', false)
        ->call('toggle')
        ->assertSet('isFavourite', false);

    expect($this->user->favouriteCars()->count())->toBe(0);
});

test('pulsar dos veces deja el coche como estaba', function () {
    $component = Livewire::actingAs($this->user)->test(FavouriteButton::class, ['carId' => $this->car->id]);

    $component->call('toggle')->assertSet('isFavourite', true);
    expect($this->user->favouriteCars()->whereKey($this->car->id)->exists())->toBeTrue();

    $component->call('toggle')->assertSet('isFavourite', false);
    expect($this->user->favouriteCars()->count())->toBe(0);
});

test('desde el buscador no se puede añadir un coche inexistente ni uno fuera del catálogo', function () {
    Livewire::actingAs($this->user)->test(CarSearch::class)
        ->call('toggleFavourite', 999999)
        ->call('toggleFavourite', $this->draft->id)
        ->assertNotDispatched('favouriteToggled');

    expect($this->user->favouriteCars()->count())->toBe(0);
});

test('desde el buscador, el estado manipulado tampoco engaña', function () {
    $this->user->favouriteCars()->attach($this->car->id, ['added_at' => now()]);

    Livewire::actingAs($this->user)->test(CarSearch::class)
        ->set('favouriteIds', [])                    // el navegador dice que no hay favoritos
        ->call('toggleFavourite', $this->car->id)    // se quita (estaba), no se intenta duplicar
        ->assertDispatched('favouriteToggled')
        ->assertSet('favouriteIds', []);

    expect($this->user->favouriteCars()->count())->toBe(0);
});

test('un coche que deja el catálogo se puede quitar de favoritos', function () {
    $this->user->favouriteCars()->attach($this->car->id, ['added_at' => now()]);
    $this->car->update(['published_at' => null]);

    expect($this->user->toggleFavourite($this->car->id))->toBeFalse()
        ->and($this->user->favouriteCars()->count())->toBe(0);
});
