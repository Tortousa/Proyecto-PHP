<?php

// Página de inicio: textos de alquiler (no de compraventa) y cifras reales de la flota.

use App\Models\Branch;
use App\Models\Car;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    Event::fake();
});

test('la home muestra las cifras reales de vehículos y sucursales', function () {
    $branch = Branch::factory()->create();
    Car::factory()->published()->count(3)->create(['branch_id' => $branch->id]);
    Car::factory()->unpublished()->create(['branch_id' => $branch->id]); // fuera del catálogo: no cuenta
    Branch::factory()->create(['is_active' => false]);                  // inactiva: no cuenta

    $this->get(route('home'))
        ->assertOk()
        ->assertViewHas('stats', fn ($stats) => $stats['cars'] === 3 && $stats['branches'] === 1 && $stats['cities'] === 1);
});

test('ni la home ni el login hablan de comprar, vender o publicar anuncios', function (string $locale) {
    $this->withSession(['locale' => $locale]);

    $pages = [
        $this->get(route('home'))->assertOk()->getContent(),
        $this->get(route('login'))->assertOk()->getContent(),
    ];

    foreach ($pages as $html) {
        $text = mb_strtolower(strip_tags($html));
        foreach (['marketplace', 'vende', 'compra y', 'anuncio', 'publicar', 'sell', 'listing', 'buyers', 'drivego'] as $word) {
            expect($text)->not->toContain($word);
        }
    }
})->with(['es', 'en']);
