<?php

// Rutas web del proyecto Segunda Marcha.
// Cada ruta apunta a un controlador — aquí no hay lógica de negocio.

use App\Http\Controllers\Web\CarController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\PdfController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\RentalController;
use App\Http\Controllers\Web\WorkOrderController;
use App\Http\Controllers\Web\OfficeStaffController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

// ═══════════════════════════════════════════════════════════════
// PÚBLICAS — accesibles sin autenticación
// GET  /                   → home con listado de coches publicados
// GET  /lang/{locale}      → cambia el idioma de la sesión (es / en)
// ═══════════════════════════════════════════════════════════════

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('lang/{locale}', [LocaleController::class, 'switch'])->name('lang.switch');

// Detalle y PDF de un coche — públicos para que cualquier visitante pueda verlos
Route::get('/cars/{car}', [CarController::class, 'show'])->name('cars.show')->whereNumber('car');
Route::get('/cars/{car}/pdf', [PdfController::class, 'carDetail'])->name('cars.pdf')->whereNumber('car');
Route::get('/cars/{car}/placeholder.jpg', [CarController::class, 'placeholder'])->name('cars.placeholder')->whereNumber('car');

// ═══════════════════════════════════════════════════════════════
// AUTENTICADO + EMAIL VERIFICADO
// GET  /dashboard          → panel con anuncios de otros usuarios
// GET  /profile/me         → resumen del perfil propio
// GET  /profile            → formulario de edición del perfil
// PATCH /profile           → guarda cambios del perfil
// DELETE /profile          → elimina la cuenta propia
// GET  /cars/create        → formulario nuevo anuncio
// POST /cars               → guarda nuevo anuncio
// GET  /cars/{car}/edit    → formulario editar anuncio (CarPolicy)
// PUT  /cars/{car}         → guarda cambios del anuncio (CarPolicy)
// DELETE /cars/{car}       → elimina anuncio (CarPolicy)
// ═══════════════════════════════════════════════════════════════

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Perfil propio del usuario
    Route::get('/profile/me', [ProfileController::class, 'me'])->name('profile.me');
    Route::get('/profile',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // CRUD de anuncios — show y pdf son públicos (definidos arriba)
    Route::resource('cars', CarController::class)->except(['show']);

    Route::get('/rentals', [RentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/{rental}/contract', [RentalController::class, 'contract'])->name('rentals.contract');
    Route::post('/cars/{car}/rentals', [RentalController::class, 'store'])->name('rentals.store');
    Route::patch('/rentals/{rental}/cancel', [RentalController::class, 'cancel'])->name('rentals.cancel');

    Route::middleware('rol:admin,gerente_sucursal,mecanico_taller')->group(function () {
        Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
        Route::post('/work-orders', [WorkOrderController::class, 'store'])->name('work-orders.store');
        Route::patch('/work-orders/{workOrder}', [WorkOrderController::class, 'update'])->name('work-orders.update');
    });

    Route::middleware('rol:gerente_sucursal')->prefix('office')->name('office.')->group(function () {
        Route::get('/staff', [OfficeStaffController::class, 'index'])->name('staff.index');
        Route::patch('/staff/{user}/role', [OfficeStaffController::class, 'updateRole'])->name('staff.role');
    });

    Route::middleware('rol:admin,gerente_sucursal,agente_entrega')->group(function () {
        Route::patch('/rentals/{rental}/decision', [RentalController::class, 'decision'])->name('rentals.decision');
        Route::patch('/rentals/{rental}/handover', [RentalController::class, 'handover'])->name('rentals.handover');
        Route::patch('/rentals/{rental}/return', [RentalController::class, 'returnVehicle'])->name('rentals.return');
    });
});

// ═══════════════════════════════════════════════════════════════
// SOLO ADMINISTRADOR — middleware rol:admin
// Prefijo /admin, nombres admin.*
// GET    /admin/users             → listado de todos los usuarios
// GET    /admin/users/{user}      → detalle de un usuario
// GET    /admin/users/{user}/edit → formulario editar usuario
// PUT    /admin/users/{user}      → guarda cambios del usuario
// DELETE /admin/users/{user}      → elimina usuario (UserPolicy)
// GET    /admin/cars/report/pdf   → informe PDF de todos los coches
// ═══════════════════════════════════════════════════════════════

Route::middleware(['auth', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Gestión de usuarios — create/store no están: los usuarios se registran solos
    Route::resource('users', UserController::class)->except(['create', 'store']);

    // Informe completo del sistema en PDF
    Route::get('/cars/report/pdf', [PdfController::class, 'carsReport'])->name('cars.report.pdf');
});

require __DIR__.'/auth.php';