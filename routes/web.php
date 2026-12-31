<?php

use App\Http\Controllers\TenantController;
use App\Http\Controllers\PlanController;
use Illuminate\Support\Facades\Route;
use App\Models\Plan;

foreach (config('tenancy.central_domains') as $domain) {

    Route::domain($domain)->group(function () {

        // Página principal
        Route::get('/', function () {

            $planes = Plan::where('activo', true)
                ->orderBy('precio')
                ->get();

            // Separar el plan destacado
            $destacado = $planes->firstWhere('destacado', true);

            // Obtener los demás planes
            $restantes = $planes->reject(function ($plan) {
                return $plan->destacado;
            })->values();

            // Insertar el destacado en el medio
            if ($destacado) {
                $posicion = intdiv($restantes->count(), 2);
                $restantes->splice($posicion, 0, [$destacado]);
            }

            $planes = $restantes;

            return view('index', compact('planes'));
        });

        // Dashboard central
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->middleware(['auth', 'verified'])->name('dashboard');

        // Autenticación
        require __DIR__ . '/auth.php';

        // Administración exclusiva del administrador principal
        Route::middleware(['auth', 'verified', 'central.admin'])->group(function () {

            // Administración de comercios
            Route::get('admin/tenants', [TenantController::class, 'index'])
                ->name('admin.tenants.index');

            Route::get('admin/tenants/create', [TenantController::class, 'create'])
                ->name('admin.tenants.create');

            Route::post('admin/tenants', [TenantController::class, 'store'])
                ->name('admin.tenants.store');

            Route::get('/tenants/check-subdomain', [TenantController::class, 'checkSubdomain'])
                ->name('admin.tenants.check-subdomain');

            Route::get('admin/tenants/{tenant}', [TenantController::class, 'show'])
                ->name('admin.tenants.show');

            Route::get('admin/tenants/{tenant}/edit', [TenantController::class, 'edit'])
                ->name('admin.tenants.edit');

            Route::put('admin/tenants/{tenant}', [TenantController::class, 'update'])
                ->name('admin.tenants.update');

            Route::post('admin/tenants/{tenant}/enviar-invitacion', [TenantController::class, 'enviarInvitacion'])
                ->name('admin.tenants.invitation');

            Route::delete('admin/tenants/{tenant}', [TenantController::class, 'destroy'])
                ->name('admin.tenants.destroy');

            Route::post('/admin/tenants/{tenant}/renovar', [TenantController::class, 'renovar'])
                ->name('admin.tenants.renovar');


            // Administración de planes
            Route::get('admin/planes', [PlanController::class, 'index'])
                ->name('admin.planes.index');

            Route::get('admin/planes/create', [PlanController::class, 'create'])
                ->name('admin.planes.create');

            Route::post('admin/planes', [PlanController::class, 'store'])
                ->name('admin.planes.store');

            Route::get('admin/planes/{plan}/edit', [PlanController::class, 'edit'])
                ->name('admin.planes.edit');

            Route::put('admin/planes/{plan}', [PlanController::class, 'update'])
                ->name('admin.planes.update');

            Route::delete('admin/planes/{plan}', [PlanController::class, 'destroy'])
                ->name('admin.planes.destroy');
        });
    });
}
