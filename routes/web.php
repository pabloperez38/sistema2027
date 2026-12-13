<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PlanController;

foreach (config('tenancy.central_domains') as $domain) {
    Route::domain($domain)->group(function () {
        Route::get('/', function () {
            return view('welcome');
        });

        Route::get('/dashboard', function () {
            return view('dashboard');
        })->middleware(['auth', 'verified'])->name('dashboard');

        Route::middleware('auth')->group(function () {
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        });

        require __DIR__ . '/auth.php';

        Route::get('admin/tenants', [TenantController::class, 'index'])->name('admin.tenants.index')->middleware('auth');
        Route::get('admin/tenants/create', [TenantController::class, 'create'])->name('admin.tenants.create')->middleware('auth');
        Route::post('admin/tenants', [TenantController::class, 'store'])->name('admin.tenants.store')->middleware('auth');
        Route::get('/tenants/check-subdomain', [TenantController::class, 'checkSubdomain'])
            ->name('admin.tenants.check-subdomain');
        Route::get('admin/tenants/{tenant}', [TenantController::class, 'show'])->name('admin.tenants.show')->middleware('auth');
        Route::get('admin/tenants/{tenant}/edit', [TenantController::class, 'edit'])->name('admin.tenants.edit')->middleware('auth');
        Route::put('admin/tenants/{tenant}', [TenantController::class, 'update'])->name('admin.tenants.update')->middleware('auth');
        Route::delete('admin/tenants/{tenant}', [TenantController::class, 'destroy'])->name('admin.tenants.destroy')->middleware('auth');
    });

    // Planes SaaS
    Route::middleware('auth')->group(function () {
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

        Route::post('/admin/tenants/{tenant}/renovar', [TenantController::class, 'renovar'])
            ->name('admin.tenants.renovar');
    });
}
