<?php

// CRUD completos de Livewire: alta de personal y cierre de cuentas (AdminUsers + AccountService),
// fotos del coche (CarImages: reordenar y sustituir) y favoritos (FavouritesList: añadir con nota).

use App\Events\StaffAccountCreated;
use App\Jobs\SendStaffInvitationEmailJob;
use App\Livewire\AdminUsers;
use App\Livewire\CarImages;
use App\Livewire\FavouritesList;
use App\Mail\StaffInvitationMail;
use App\Models\Branch;
use App\Models\Car;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin  = User::factory()->admin()->create();
    $this->branch = Branch::factory()->create();
});

// ── AdminUsers: alta de personal ───────────────────────────────────────────────

test('el admin da de alta a un empleado y se lanza la invitación', function () {
    Event::fake([StaffAccountCreated::class]);

    Livewire::actingAs($this->admin)->test(AdminUsers::class)
        ->call('create')
        ->assertSet('editingId', 0)
        ->set('form.name', 'Ana Agent')
        ->set('form.email', '  ANA@Example.com ')
        ->set('form.rol', User::AGENT)
        ->set('form.branch_id', $this->branch->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('editingId', null);

    $user = User::where('email', 'ana@example.com')->firstOrFail();
    expect($user->rol)->toBe(User::AGENT)
        ->and($user->branch_id)->toBe($this->branch->id)
        ->and($user->hasVerifiedEmail())->toBeTrue();

    Event::assertDispatched(StaffAccountCreated::class, fn ($e) => $e->user->is($user));
});

test('el alta va a la cola y el correo lleva el enlace para elegir contraseña', function () {
    Queue::fake();

    Livewire::actingAs($this->admin)->test(AdminUsers::class)
        ->call('create')
        ->set('form.name', 'Admin Two')
        ->set('form.email', 'admin2@example.com')
        ->set('form.rol', User::ADMIN)
        ->call('save');

    Queue::assertPushed(SendStaffInvitationEmailJob::class);

    // Ejecutamos el job para comprobar el correo
    Mail::fake();
    $user = User::where('email', 'admin2@example.com')->firstOrFail();
    (new SendStaffInvitationEmailJob($user))->handle();

    Mail::assertSent(StaffInvitationMail::class, function ($mail) use ($user) {
        return $mail->hasTo($user->email)
            && str_contains($mail->url, '/reset-password/')
            && str_contains($mail->url, urlencode($user->email));
    });
    expect(\DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeTrue();
});

test('el admin no puede dar de alta clientes y el personal de sucursal necesita sucursal', function () {
    Event::fake([StaffAccountCreated::class]);

    Livewire::actingAs($this->admin)->test(AdminUsers::class)
        ->call('create')
        ->set('form.name', 'X')
        ->set('form.email', 'x@example.com')
        ->set('form.rol', User::CUSTOMER)
        ->call('save')
        ->assertHasErrors(['form.rol'])
        ->set('form.rol', User::MECHANIC)
        ->call('save')
        ->assertHasErrors(['form.branch_id']);

    Event::assertNotDispatched(StaffAccountCreated::class);
});

test('quien no es admin no puede crear ni editar usuarios desde el componente', function () {
    $manager = User::factory()->manager()->create();

    Livewire::actingAs($manager)->test(AdminUsers::class)->call('create')->assertForbidden();
    Livewire::actingAs($manager)->test(AdminUsers::class)->call('edit', $this->admin->id)->assertForbidden();
});

test('el admin no puede cambiarse el rol a sí mismo', function () {
    Livewire::actingAs($this->admin)->test(AdminUsers::class)
        ->call('edit', $this->admin->id)
        ->set('form.rol', User::CUSTOMER)
        ->call('save')
        ->assertHasErrors(['form.rol']);

    expect($this->admin->fresh()->rol)->toBe(User::ADMIN);
});

// ── Cierre de cuentas (AccountService) ─────────────────────────────────────────

test('borrar un usuario sin historial lo elimina', function () {
    $user = User::factory()->create();
    $user->favouriteCars()->attach(Car::factory()->create()->id, ['added_at' => now()]);

    Livewire::actingAs($this->admin)->test(AdminUsers::class)->call('delete', $user->id);

    expect(User::find($user->id))->toBeNull();
    $this->assertDatabaseMissing('favourite_cars', ['user_id' => $user->id]);
});

test('borrar un usuario con reservas facturadas lo anonimiza y conserva el historial', function () {
    $invoice  = Invoice::factory()->create();
    $customer = $invoice->rental->customer;
    $pending  = Rental::factory()->create(['customer_id' => $customer->id]); // requested
    $email    = $customer->email;

    Livewire::actingAs($this->admin)->test(AdminUsers::class)
        ->call('delete', $customer->id)
        ->assertSee(__('Closed account'));

    $customer->refresh();
    expect($customer->isAnonymized())->toBeTrue()
        ->and($customer->email)->not->toBe($email)
        ->and($customer->email)->toEndWith('.invalid')
        ->and($customer->name)->toBe(__('Deleted user'))
        ->and($customer->phone)->toBeNull()
        ->and($pending->fresh()->status)->toBe('cancelled');

    $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    $this->assertDatabaseHas('rentals', ['id' => $invoice->rental_id, 'customer_id' => $customer->id]);

    // Ya no puede entrar: ni con su antiguo email ni con el nuevo
    expect(auth()->guard('web')->validate(['email' => $email, 'password' => 'password']))->toBeFalse()
        ->and(auth()->guard('web')->validate(['email' => $customer->email, 'password' => 'password']))->toBeFalse();
});

test('un mecánico con partes de taller se anonimiza y sus partes asignados abiertos quedan libres', function () {
    $mechanic = User::factory()->mechanic()->create(['branch_id' => $this->branch->id]);
    $reported = WorkOrder::factory()->create(['reported_by_id' => $mechanic->id]);
    $assigned = WorkOrder::factory()->create(['assigned_to_id' => $mechanic->id]);

    Livewire::actingAs($this->admin)->test(AdminUsers::class)->call('delete', $mechanic->id);

    expect($mechanic->fresh()->isAnonymized())->toBeTrue()
        ->and($mechanic->fresh()->branch_id)->toBeNull()
        ->and($reported->fresh()->reported_by_id)->toBe($mechanic->id)
        ->and($assigned->fresh()->assigned_to_id)->toBeNull();
});

test('no se puede cerrar una cuenta con un vehículo alquilado ahora mismo', function () {
    $rental = Rental::factory()->status('active')->create();

    Livewire::actingAs($this->admin)->test(AdminUsers::class)
        ->call('delete', $rental->customer_id)
        ->assertSee(__('This account has a vehicle currently rented: it can be closed once the vehicle is returned.'));

    expect($rental->customer->fresh()->isAnonymized())->toBeFalse();
});

test('el admin no puede borrarse a sí mismo ni tocar una cuenta ya cerrada', function () {
    $closed = User::factory()->create(['anonymized_at' => now()]);

    Livewire::actingAs($this->admin)->test(AdminUsers::class)->call('delete', $this->admin->id)->assertForbidden();
    Livewire::actingAs($this->admin)->test(AdminUsers::class)->call('delete', $closed->id)->assertForbidden();
    Livewire::actingAs($this->admin)->test(AdminUsers::class)->call('edit', $closed->id)->assertForbidden();

    expect($this->admin->fresh())->not->toBeNull();
});

test('un cliente con reservas puede cerrar su cuenta desde el perfil y se anonimiza', function () {
    $rental   = Rental::factory()->status('completed')->create();
    $customer = $rental->customer;

    $this->actingAs($customer)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertGuest();
    expect($customer->fresh()->isAnonymized())->toBeTrue();
});

test('desde el perfil no se puede cerrar la cuenta con un alquiler en curso', function () {
    $rental = Rental::factory()->status('active')->create();

    $this->actingAs($rental->customer)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrorsIn('userDeletion', ['password']);

    $this->assertAuthenticated();
});

// ── CarImages ──────────────────────────────────────────────────────────────────

function carWithImages(int $count): Car
{
    $car = Car::factory()->create();
    $car->images()->delete(); // la factory añade un placeholder
    foreach (range(0, $count - 1) as $i) {
        $car->images()->create(['image_path' => "cars/img{$i}.jpg", 'position' => $i]);
    }

    return $car;
}

function imagePaths(Car $car): array
{
    return $car->images()->orderBy('position')->pluck('image_path')->all();
}

test('CarImages mueve una foto a izquierda y derecha', function () {
    $car = carWithImages(3);
    $ids = $car->images()->orderBy('position')->pluck('id');

    Livewire::actingAs($this->admin)->test(CarImages::class, ['car' => $car])
        ->call('move', $ids[2], -1);
    expect(imagePaths($car))->toBe(['cars/img0.jpg', 'cars/img2.jpg', 'cars/img1.jpg']);

    Livewire::actingAs($this->admin)->test(CarImages::class, ['car' => $car])
        ->call('move', $ids[0], 1)
        ->call('move', $ids[0], 1)
        ->call('move', $ids[0], 1); // ya es la última: no hace nada
    expect(imagePaths($car))->toBe(['cars/img2.jpg', 'cars/img1.jpg', 'cars/img0.jpg']);
});

test('CarImages elige la principal y conserva el orden del resto sin huecos', function () {
    $car = carWithImages(3);
    $last = $car->images()->orderByDesc('position')->first();

    Livewire::actingAs($this->admin)->test(CarImages::class, ['car' => $car])->call('setPrimary', $last->id);

    expect(imagePaths($car))->toBe(['cars/img2.jpg', 'cars/img0.jpg', 'cars/img1.jpg'])
        ->and($car->images()->orderBy('position')->pluck('position')->all())->toBe([0, 1, 2])
        ->and($car->fresh()->primaryImage->id)->toBe($last->id);
});

test('CarImages sustituye una foto conservando su posición y borra el archivo antiguo', function () {
    Storage::fake('public');
    $car = carWithImages(2);
    Storage::disk('public')->put('cars/img1.jpg', 'old');
    $image = $car->images()->where('position', 1)->first();

    Livewire::actingAs($this->admin)->test(CarImages::class, ['car' => $car])
        ->set("replacements.{$image->id}", UploadedFile::fake()->image('new.png'))
        ->assertHasNoErrors();

    $image->refresh();
    expect($image->position)->toBe(1)
        ->and($image->image_path)->not->toBe('cars/img1.jpg');
    Storage::disk('public')->assertExists($image->image_path);
    Storage::disk('public')->assertMissing('cars/img1.jpg');
});

test('CarImages rechaza sustituir por un archivo que no es imagen', function () {
    Storage::fake('public');
    $car   = carWithImages(1);
    $image = $car->images()->first();

    Livewire::actingAs($this->admin)->test(CarImages::class, ['car' => $car])
        ->set("replacements.{$image->id}", UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'))
        ->assertHasErrors(["replacements.{$image->id}"]);

    expect($image->fresh()->image_path)->toBe('cars/img0.jpg');
});

test('CarImages: un cliente o un gerente de otra sucursal no pueden tocar las fotos', function () {
    $car      = carWithImages(2);
    $image    = $car->images()->first();
    $customer = User::factory()->create();
    $manager  = User::factory()->manager()->create(); // otra sucursal

    foreach ([$customer, $manager] as $user) {
        Livewire::actingAs($user)->test(CarImages::class, ['car' => $car])->call('delete', $image->id)->assertForbidden();
        Livewire::actingAs($user)->test(CarImages::class, ['car' => $car])->call('move', $image->id, 1)->assertForbidden();
    }

    expect($car->images()->count())->toBe(2);
});

test('CarImages no deja borrar una foto de otro coche', function () {
    $car   = carWithImages(1);
    $other = carWithImages(1);

    // En la web real se convierte en un 404
    expect(fn () => Livewire::actingAs($this->admin)->test(CarImages::class, ['car' => $car])
        ->call('delete', $other->images()->first()->id))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

    expect($other->images()->count())->toBe(1);
});

test('el gerente gestiona las fotos de los coches de su sucursal', function () {
    $car     = carWithImages(2);
    $manager = User::factory()->manager()->create(['branch_id' => $car->branch_id]);
    $second  = $car->images()->where('position', 1)->first();

    Livewire::actingAs($manager)->test(CarImages::class, ['car' => $car])->call('setPrimary', $second->id);

    expect($car->fresh()->primaryImage->id)->toBe($second->id);
});

// ── FavouritesList: añadir ─────────────────────────────────────────────────────

test('FavouritesList busca coches del catálogo que aún no son favoritos', function () {
    $user    = User::factory()->create();
    $visible = Car::factory()->published()->create();
    $hidden  = Car::factory()->unpublished()->create(['maker_id' => $visible->maker_id, 'model_id' => $visible->model_id]);
    $already = Car::factory()->published()->create(['maker_id' => $visible->maker_id, 'model_id' => $visible->model_id]);
    $user->favouriteCars()->attach($already->id, ['added_at' => now()]);

    $component = Livewire::actingAs($user)->test(FavouritesList::class)
        ->call('startAdd')
        ->set('addSearch', $visible->maker->name);

    $ids = $component->viewData('candidates')->pluck('id');
    expect($ids)->toContain($visible->id)
        ->not->toContain($hidden->id)
        ->not->toContain($already->id);
});

test('FavouritesList añade un coche con nota', function () {
    $user = User::factory()->create();
    $car  = Car::factory()->published()->create();

    Livewire::actingAs($user)->test(FavouritesList::class)
        ->call('startAdd')
        ->set('addNote', 'For the summer trip')
        ->call('add', $car->id)
        ->assertHasNoErrors()
        ->assertSet('adding', false)
        ->assertDispatched('favouriteToggled');

    $favourite = $user->favouriteCars()->whereKey($car->id)->first();
    expect($favourite)->not->toBeNull()
        ->and($favourite->pivot->notes)->toBe('For the summer trip')
        ->and($favourite->pivot->added_at)->not->toBeNull();
});

test('FavouritesList no añade coches fuera de catálogo ni duplicados', function () {
    $user     = User::factory()->create();
    $hidden   = Car::factory()->unpublished()->create();
    $existing = Car::factory()->published()->create();
    $user->favouriteCars()->attach($existing->id, ['added_at' => now()]);

    Livewire::actingAs($user)->test(FavouritesList::class)
        ->call('startAdd')
        ->call('add', $hidden->id)
        ->assertHasErrors(['addSearch'])
        ->call('add', $existing->id)
        ->assertHasErrors(['addSearch']);

    expect($user->favouriteCars()->count())->toBe(1);
});

test('FavouritesList valida la longitud de la nota al añadir y al editar', function () {
    $user = User::factory()->create();
    $car  = Car::factory()->published()->create();
    $user->favouriteCars()->attach($car->id, ['added_at' => now()]);

    Livewire::actingAs($user)->test(FavouritesList::class)
        ->call('startAdd')
        ->set('addNote', str_repeat('a', 256))
        ->call('add', Car::factory()->published()->create()->id)
        ->assertHasErrors(['addNote'])
        ->call('startEdit', $car->id)
        ->set('editingNote', str_repeat('a', 256))
        ->call('saveNote')
        ->assertHasErrors(['editingNote']);
});

// ── FavouritesList: paginación ─────────────────────────────────────────────────

function userWithFavourites(int $count): User
{
    $user = User::factory()->create();
    foreach (range(1, $count) as $i) {
        // Misma fecha en todos: comprueba también que el desempate no repite coches entre páginas
        $user->favouriteCars()->attach(Car::factory()->published()->create()->id, ['added_at' => now()->subDay()->startOfDay()]);
    }

    return $user;
}

test('FavouritesList pagina de 5 en 5 sin repetir ni perder coches', function () {
    $user = userWithFavourites(7);
    $list = Livewire::actingAs($user)->test(FavouritesList::class)->assertSee('(7)');

    $first  = $list->viewData('favourites')->pluck('id');
    $second = $list->call('nextPage', 'favouritesPage')->viewData('favourites')->pluck('id');

    expect($first)->toHaveCount(5)
        ->and($second)->toHaveCount(2)
        ->and($first->merge($second)->sort()->values()->all())
        ->toBe($user->favouriteCars()->pluck('cars.id')->sort()->values()->all());
});

test('FavouritesList pasa a la página anterior al quitar el último coche de una página', function () {
    $user = userWithFavourites(6);
    $list = Livewire::actingAs($user)->test(FavouritesList::class)->call('nextPage', 'favouritesPage');

    $list->call('remove', $list->viewData('favourites')->first()->id);

    expect($list->viewData('favourites')->currentPage())->toBe(1)
        ->and($list->viewData('favourites'))->toHaveCount(5);
});

test('FavouritesList vuelve a la primera página al añadir y no ofrece favoritos de otras páginas', function () {
    $user = userWithFavourites(6);
    $new  = Car::factory()->published()->create();
    $list = Livewire::actingAs($user)->test(FavouritesList::class)->call('nextPage', 'favouritesPage');

    $onFirstPage = $user->favouriteCars()->orderByDesc('cars.id')->with('maker')->first();
    $list->call('startAdd')->set('addSearch', $onFirstPage->maker->name);
    expect($list->viewData('candidates')->pluck('id'))->not->toContain($onFirstPage->id);

    $list->call('add', $new->id)->assertHasNoErrors()->dispatch('favouriteToggled');
    expect($list->viewData('favourites')->currentPage())->toBe(1)
        ->and($list->viewData('favourites')->first()->id)->toBe($new->id);
});

test('la paginación de favoritos sale en español al cambiar de idioma', function () {
    app()->setLocale('es');

    Livewire::actingAs(userWithFavourites(6))->test(FavouritesList::class)
        ->assertSee('Mostrando')
        ->assertSee('Siguiente')
        ->assertDontSee('Showing');
});
