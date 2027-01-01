<?php

use App\Http\Controllers\Tenant\GastoController;
use App\Models\Caja;
use App\Models\CajaApertura;
use App\Models\CajaMovimiento;
use App\Models\CategoriaGasto;
use App\Models\Gasto;
use App\Models\GastoPago;
use App\Models\Sucursal;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config([
        'database.connections.tenant_testing' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    DB::purge('tenant_testing');
    DB::setDefaultConnection('tenant_testing');

    $schema = Schema::connection('tenant_testing');

    $schema->create('sucursales', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->boolean('activa')->default(true);
        $table->timestamps();
    });

    $schema->create('proveedores', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->timestamps();
    });

    $schema->create('categorias_gastos', function ($table) {
        $table->id();
        $table->string('nombre')->unique();
        $table->text('descripcion')->nullable();
        $table->boolean('activa')->default(true);
        $table->timestamps();
    });

    $schema->create('cajas', function ($table) {
        $table->id();
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->string('nombre');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('caja_aperturas', function ($table) {
        $table->id();
        $table->foreignId('caja_id')->constrained('cajas');
        $table->dateTime('fecha_apertura');
        $table->decimal('monto_inicial', 12, 2)->default(0);
        $table->dateTime('fecha_cierre')->nullable();
        $table->decimal('monto_esperado', 12, 2)->nullable();
        $table->decimal('monto_real', 12, 2)->nullable();
        $table->decimal('diferencia', 12, 2)->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('gastos', function ($table) {
        $table->id();
        $table->foreignId('categoria_gasto_id')->constrained('categorias_gastos');
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->unsignedBigInteger('proveedor_id')->nullable();
        $table->unsignedBigInteger('usuario_id')->nullable();
        $table->date('fecha');
        $table->date('fecha_vencimiento')->nullable();
        $table->string('concepto');
        $table->string('numero_comprobante')->nullable();
        $table->text('observaciones')->nullable();
        $table->decimal('importe_total', 12, 2);
        $table->string('estado', 20)->default('pendiente');
        $table->timestamps();
    });

    $schema->create('gasto_pagos', function ($table) {
        $table->id();
        $table->foreignId('gasto_id')->constrained('gastos');
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->foreignId('caja_apertura_id')->constrained('caja_aperturas');
        $table->unsignedBigInteger('usuario_id')->nullable();
        $table->date('fecha');
        $table->string('medio_pago', 30);
        $table->decimal('monto', 12, 2);
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('caja_movimientos', function ($table) {
        $table->id();
        $table->foreignId('caja_apertura_id')->constrained('caja_aperturas');
        $table->string('tipo');
        $table->string('concepto');
        $table->string('medio_pago');
        $table->decimal('monto', 12, 2);
        $table->string('referencia_tipo')->nullable();
        $table->unsignedBigInteger('referencia_id')->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $this->sucursal = Sucursal::create([
        'nombre' => 'Sucursal de prueba',
        'activa' => true,
    ]);
    session(['sucursal_activa' => $this->sucursal->id]);

    $this->categoria = CategoriaGasto::create([
        'nombre' => 'Servicios',
        'activa' => true,
    ]);

    $this->caja = Caja::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Caja principal',
        'estado' => true,
    ]);

    $this->apertura = CajaApertura::create([
        'caja_id' => $this->caja->id,
        'fecha_apertura' => now(),
        'monto_inicial' => 5000,
    ]);

    $this->crearGasto = function (float $importe = 100000.00) {
        return Gasto::create([
            'categoria_gasto_id' => $this->categoria->id,
            'sucursal_id' => $this->sucursal->id,
            'fecha' => today(),
            'concepto' => 'Servicio de prueba',
            'importe_total' => $importe,
            'estado' => 'pendiente',
        ]);
    };
});

afterEach(function () {
    DB::disconnect('tenant_testing');
    DB::setDefaultConnection(config('database.default'));
});

it('crea un gasto pendiente sin generar movimientos de caja', function () {
    $request = Request::create('/gastos', 'POST', [
        'categoria_gasto_id' => $this->categoria->id,
        'fecha' => today()->toDateString(),
        'concepto' => 'Servicio de electricidad',
        'importe_total' => 100000,
    ]);

    (new GastoController)->store($request);

    $gasto = Gasto::first();

    expect($gasto)->not->toBeNull()
        ->and($gasto->estado)->toBe('pendiente')
        ->and((float) $gasto->importe_total)->toBe(100000.0)
        ->and(GastoPago::count())->toBe(0)
        ->and(CajaMovimiento::count())->toBe(0);
});

it('registra un pago parcial y actualiza el saldo pendiente', function () {
    $gasto = ($this->crearGasto)(50000);

    (new GastoController)->pagar(Request::create('/gastos/'.$gasto->id.'/pagar', 'POST', [
        'fecha' => today()->toDateString(),
        'medio_pago' => 'efectivo',
        'monto' => 30000,
    ]), $gasto);

    $gasto->refresh();

    expect($gasto->estado)->toBe('parcial')
        ->and($gasto->total_pagado)->toBe(30000.0)
        ->and($gasto->saldo_pendiente)->toBe(20000.0)
        ->and(GastoPago::count())->toBe(1);
});

it('rechaza desde el servidor un pago superior al saldo sin registrar cambios', function () {
    $gasto = ($this->crearGasto)(50000);

    (new GastoController)->pagar(Request::create('/gastos/'.$gasto->id.'/pagar', 'POST', [
        'fecha' => today()->toDateString(),
        'medio_pago' => 'efectivo',
        'monto' => 30000,
    ]), $gasto);

    $gasto->refresh();

    expect(fn () => (new GastoController)->pagar(
        Request::create('/gastos/'.$gasto->id.'/pagar', 'POST', [
            'fecha' => today()->toDateString(),
            'medio_pago' => 'transferencia',
            'monto' => 30000,
        ]),
        $gasto
    ))->toThrow(\Illuminate\Validation\ValidationException::class);

    $gasto->refresh();

    expect(GastoPago::count())->toBe(1)
        ->and(CajaMovimiento::count())->toBe(1)
        ->and($gasto->estado)->toBe('parcial')
        ->and($gasto->saldo_pendiente)->toBe(20000.0);
});

it('genera un egreso de caja vinculado a cada pago del gasto', function () {
    $gasto = ($this->crearGasto)(100000);

    (new GastoController)->pagar(Request::create('/gastos/'.$gasto->id.'/pagar', 'POST', [
        'fecha' => today()->toDateString(),
        'medio_pago' => 'efectivo',
        'monto' => 30000,
        'observaciones' => 'Primer pago',
    ]), $gasto);

    (new GastoController)->pagar(Request::create('/gastos/'.$gasto->id.'/pagar', 'POST', [
        'fecha' => today()->toDateString(),
        'medio_pago' => 'transferencia',
        'monto' => 70000,
        'observaciones' => 'Segundo pago',
    ]), $gasto);

    $pagos = GastoPago::orderBy('id')->get();
    $movimientos = CajaMovimiento::orderBy('id')->get();

    expect($pagos)->toHaveCount(2)
        ->and($movimientos)->toHaveCount(2)
        ->and($movimientos[0]->tipo)->toBe('egreso')
        ->and($movimientos[0]->medio_pago)->toBe('efectivo')
        ->and((float) $movimientos[0]->monto)->toBe(30000.0)
        ->and($movimientos[0]->referencia_tipo)->toBe('gasto_pago')
        ->and((int) $movimientos[0]->referencia_id)->toBe($pagos[0]->id)
        ->and($movimientos[1]->medio_pago)->toBe('transferencia')
        ->and((float) $movimientos[1]->monto)->toBe(70000.0)
        ->and((int) $movimientos[1]->referencia_id)->toBe($pagos[1]->id)
        ->and($gasto->fresh()->estado)->toBe('pagado');
});

it('impide anular un gasto que ya tiene pagos registrados', function () {
    $gasto = ($this->crearGasto)(50000);
    GastoPago::create([
        'gasto_id' => $gasto->id,
        'sucursal_id' => $this->sucursal->id,
        'caja_apertura_id' => $this->apertura->id,
        'fecha' => today(),
        'medio_pago' => 'efectivo',
        'monto' => 10000,
    ]);

    (new GastoController)->anular($gasto);

    expect($gasto->fresh()->estado)->toBe('pendiente');
});

it('anula un gasto pendiente que todavía no tiene pagos', function () {
    $gasto = ($this->crearGasto)(25000);

    (new GastoController)->anular($gasto);

    expect($gasto->fresh()->estado)->toBe('anulado')
        ->and(GastoPago::count())->toBe(0)
        ->and(CajaMovimiento::count())->toBe(0);
});

it('impide acceder a un gasto perteneciente a otra sucursal', function () {
    $gasto = ($this->crearGasto)(25000);
    $otraSucursal = Sucursal::create([
        'nombre' => 'Otra sucursal',
        'activa' => true,
    ]);
    session(['sucursal_activa' => $otraSucursal->id]);

    expect(fn () => (new GastoController)->show($gasto))
        ->toThrow(\\Symfony\\Component\\HttpKernel\\Exception\\HttpException::class);
});

it('revierte el pago si no puede crear el movimiento de caja', function () {
    $gasto = ($this->crearGasto)(50000);

    DB::statement("CREATE TRIGGER rechazar_movimiento_caja BEFORE INSERT ON caja_movimientos
        BEGIN SELECT RAISE(ABORT, 'Fallo simulado al crear movimiento'); END");

    expect(fn () => (new GastoController)->pagar(
        Request::create('/gastos/'.$gasto->id.'/pagar', 'POST', [
            'fecha' => today()->toDateString(),
            'medio_pago' => 'efectivo',
            'monto' => 10000,
        ]),
        $gasto
    ))->toThrow(QueryException::class);

    expect(GastoPago::count())->toBe(0)
        ->and(CajaMovimiento::count())->toBe(0)
        ->and($gasto->fresh()->estado)->toBe('pendiente');
});
