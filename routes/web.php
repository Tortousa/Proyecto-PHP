<?php

// Rutas web de Segunda Marcha (alquiler de vehículos con sucursales).
// Ordenadas por zona: pública → privada común → personal de sucursal → administración.
// Cada ruta apunta a un controlador; la autorización fina está en policies y controladores.
// Las rutas de autenticación (login, registro, contraseñas, verificación) están en routes/auth.php.

use App\Http\Controllers\Web\AdminToolsController;
use App\Http\Controllers\Web\CarController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\OfficeStaffController;
use App\Http\Controllers\Web\PdfController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\RentalController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\WorkOrderController;
use Illuminate\Support\Facades\Route;

// ═══════════════════════════════════════════════════════════════
// 1. ZONA PÚBLICA — sin autenticación
// GET  /                          → home con el catálogo de vehículos publicados
// GET  /lang/{locale}             → cambia el idioma de la sesión (es / en)
// GET  /photo-credits             → autores y licencias de las fotos de los modelos
// GET  /cars/{car}                → ficha pública del vehículo
// GET  /cars/{car}/pdf            → ficha del vehículo en PDF
// GET  /cars/{car}/placeholder.jpg→ imagen genérica para vehículos sin foto
// ═══════════════════════════════════════════════════════════════

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/photo-credits', [HomeController::class, 'photoCredits'])->name('photo-credits');
Route::get('lang/{locale}', [LocaleController::class, 'switch'])->name('lang.switch');

Route::get('/cars/{car}', [CarController::class, 'show'])->name('cars.show')->whereNumber('car');
Route::get('/cars/{car}/pdf', [PdfController::class, 'carDetail'])->name('cars.pdf')->whereNumber('car');
Route::get('/cars/{car}/placeholder.jpg', [CarController::class, 'placeholder'])->name('cars.placeholder')->whereNumber('car');

// ═══════════════════════════════════════════════════════════════
// 2. ZONA PRIVADA — autenticado + email verificado (todos los roles)
// ═══════════════════════════════════════════════════════════════

Route::middleware(['auth', 'verified'])->group(function () {

    // ── Panel y perfil propio ─────────────────────────────────────
    // GET    /dashboard   → panel según el rol
    // GET    /profile/me  → resumen del perfil propio
    // GET    /profile     → formulario de edición del perfil
    // PATCH  /profile     → guarda cambios del perfil (UserPolicy)
    // DELETE /profile     → elimina la cuenta propia (UserPolicy)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile/me', [ProfileController::class, 'me'])->name('profile.me');
    Route::get('/profile',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── Reservas (cliente y personal) ─────────────────────────────
    // GET   /rentals                   → mis reservas (cliente) o las de mi sucursal (personal)
    // GET   /rentals/{rental}/contract → contrato firmado (cliente propio o personal de la sucursal)
    // POST  /cars/{car}/rentals        → solicitar reserva (solo cliente; se comprueba en el controlador)
    // PATCH /rentals/{rental}/cancel   → cancelar una solicitud propia
    Route::get('/rentals', [RentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/{rental}/contract', [RentalController::class, 'contract'])->name('rentals.contract');
    Route::post('/cars/{car}/rentals', [RentalController::class, 'store'])->name('rentals.store');
    Route::patch('/rentals/{rental}/cancel', [RentalController::class, 'cancel'])->name('rentals.cancel');

    // PDFs de una reserva (cliente propio o personal que la gestiona; RentalPolicy::view)
    // GET /rentals/{rental}/contract.pdf → contrato firmado en la entrega
    // GET /rentals/{rental}/invoice.pdf  → factura tras la devolución
    Route::get('/rentals/{rental}/contract.pdf', [PdfController::class, 'contract'])->name('rentals.contract.pdf');
    Route::get('/rentals/{rental}/invoice.pdf', [PdfController::class, 'invoice'])->name('rentals.invoice.pdf');

    // ── Informes (Livewire ReportsPanel + PDF; BranchPolicy::viewReports) ──
    // GET /reports            → panel: admin todas las sucursales, gerente la suya
    // GET /reports/branch.pdf → informe de actividad en PDF (?branch=&from=&to=)
    Route::view('/reports', 'reports.index')->name('reports.index')
        ->middleware('can:viewAnyReports,' . \App\Models\Branch::class);
    Route::get('/reports/branch.pdf', [PdfController::class, 'branchReport'])->name('reports.branch.pdf');

    // ═══════════════════════════════════════════════════════════
    // 3. PERSONAL DE SUCURSAL
    // ═══════════════════════════════════════════════════════════

    // ── Flota (CarPolicy: admin todo; gerente su sucursal; agente edita) ──
    // GET    /cars             → flota gestionable
    // GET    /cars/create      → alta de vehículo
    // POST   /cars             → guarda el vehículo
    // GET    /cars/{car}/edit  → edición
    // PUT    /cars/{car}       → guarda cambios
    // DELETE /cars/{car}       → baja (soft delete)
    Route::resource('cars', CarController::class)->except(['show']);

    // ── Gestión de reservas: admin, gerente y agente de entrega ──
    // PATCH /rentals/{rental}/decision → confirmar o rechazar una solicitud
    // PATCH /rentals/{rental}/handover → entrega del vehículo (firmas + km)
    // PATCH /rentals/{rental}/return   → devolución del vehículo (firmas + km)
    Route::middleware('rol:admin,gerente_sucursal,agente_entrega')->group(function () {
        Route::patch('/rentals/{rental}/decision', [RentalController::class, 'decision'])->name('rentals.decision');
        Route::patch('/rentals/{rental}/handover', [RentalController::class, 'handover'])->name('rentals.handover');
        Route::patch('/rentals/{rental}/return', [RentalController::class, 'returnVehicle'])->name('rentals.return');
    });

    // ── Taller: admin, gerente y mecánico ──
    // GET   /work-orders             → órdenes de la sucursal
    // POST  /work-orders             → nueva orden de taller
    // PATCH /work-orders/{workOrder} → avance / cierre de la orden
    Route::middleware('rol:admin,gerente_sucursal,mecanico_taller')->group(function () {
        Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
        Route::post('/work-orders', [WorkOrderController::class, 'store'])->name('work-orders.store');
        Route::patch('/work-orders/{workOrder}', [WorkOrderController::class, 'update'])->name('work-orders.update');
    });

    // ── Sucursales (Livewire BranchManager; permisos en BranchPolicy) ──
    // GET /branches → admin: CRUD completo; gerente: su sucursal (contacto y horario)
    Route::view('/branches', 'branches.index')->name('branches.index')
        ->middleware('can:viewAny,' . \App\Models\Branch::class);

    // ── Oficina: solo gerente de sucursal ──
    // GET   /office/staff              → personal de su sucursal
    // PATCH /office/staff/{user}/role  → cambia el rol de un empleado
    Route::middleware('rol:gerente_sucursal')->prefix('office')->name('office.')->group(function () {
        Route::get('/staff', [OfficeStaffController::class, 'index'])->name('staff.index');
        Route::patch('/staff/{user}/role', [OfficeStaffController::class, 'updateRole'])->name('staff.role');
    });
});

// ═══════════════════════════════════════════════════════════════
// 4. ADMINISTRACIÓN — autenticado + verificado + rol admin
// Prefijo /admin, nombres admin.*
// GET    /admin/users             → listado de usuarios
// GET    /admin/users/{user}      → detalle de un usuario
// GET    /admin/users/{user}/edit → formulario de edición
// PUT    /admin/users/{user}      → guarda cambios (UserPolicy)
// DELETE /admin/users/{user}      → elimina usuario (UserPolicy)
// GET    /admin/cars/report/pdf   → informe PDF de la flota
// ═══════════════════════════════════════════════════════════════

Route::middleware(['auth', 'verified', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Sin create/store: los usuarios se registran solos y el admin asigna el rol
    Route::resource('users', UserController::class)->except(['create', 'store']);

    Route::get('/cars/report/pdf', [PdfController::class, 'carsReport'])->name('cars.report.pdf');

    // Ejecuta al momento una tarea programada (stats | expire | reminders) con Artisan::call
    Route::post('/tools/{tool}', [AdminToolsController::class, 'run'])->name('tools.run');

    // Envíos en cola que han fallado (tabla failed_jobs): reintentar o descartar
    Route::post('/failed-jobs/{uuid}/retry', [AdminToolsController::class, 'retryFailed'])->name('failed-jobs.retry');
    Route::delete('/failed-jobs/{uuid}', [AdminToolsController::class, 'forgetFailed'])->name('failed-jobs.forget');
});

require __DIR__.'/auth.php';
