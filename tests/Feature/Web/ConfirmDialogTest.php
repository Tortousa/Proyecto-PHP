<?php

// Las confirmaciones usan el cuadro de la web (data-confirm + <x-confirm-dialog>), no el del navegador.

use App\Models\User;

test('los layouts incluyen el cuadro de confirmación', function () {
    $this->get('/')->assertOk()->assertSee('id="confirm-dialog"', false);
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertSee('id="confirm-dialog"', false);
});

test('ninguna vista usa el confirm() ni el wire:confirm del navegador', function () {
    $views = collect(\Illuminate\Support\Facades\File::allFiles(resource_path('views')))
        ->filter(fn ($file) => preg_match('/wire:confirm|\bconfirm\(|\balert\(/', $file->getContents()))
        ->map(fn ($file) => $file->getRelativePathname());

    expect($views->values()->all())->toBe([]);
});
