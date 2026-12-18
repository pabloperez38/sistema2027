
<?php

use App\Http\Controllers\Tenant\CajaController;
use App\Models\Caja;
use App\Models\CajaApertura;
use App\Models\CajaMovimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Validation\ValidationException;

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

    $schema = DB::connection('tenant_testing')->getSchemaBuilder();

    // Cajas
    $schema->create('cajas', function (Blueprint $table) {
        $table->id();
        $table->string('nombre')->default('Caja principal');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    // Aperturas y cierres
    $schema->create('caja_aperturas', function (Blueprint $table) {
        $table->id();
        $table->foreignId('caja_id')->constrained('cajas')->restrictOnDelete();
        $table->dateTime('fecha_apertura');
        $table->decimal('monto_inicial', 12, 2)->default(0);
        $table->dateTime('fecha_cierre')->nullable();
        $table->decimal('monto_esperado', 12, 2)->nullable();
        $table->decimal('monto_real', 12, 2)->nullable();
        $table->decimal('diferencia', 12, 2)->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    // Movimientos
    $schema->create('caja_movimientos', function (Blueprint $table) {
        $table->id();
        $table->foreignId('caja_apertura_id')
            ->constrained('caja_aperturas')
            ->restrictOnDelete();
        $table->string('tipo');
        $table->string('concepto');
        $table->string('medio_pago')->nullable();
        $table->decimal('monto', 12, 2);
        $table->string('referencia_tipo')->nullable();
        $table->unsignedBigInteger('referencia_id')->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    // Ventas: necesarias para consultar los movimientos de una apertura.
    $schema->create('ventas', function (Blueprint $table) {
        $table->id();
        $table->string('numero')->unique();
        $table->unsignedBigInteger('cliente_id');
        $table->dateTime('fecha');
        $table->decimal('subtotal', 12, 2)->default(0);
        $table->decimal('descuento_porcentaje', 5, 2)->default(0);
        $table->decimal('descuento', 12, 2)->default(0);
        $table->decimal('impuestos', 12, 2)->default(0);
        $table->decimal('total', 12, 2)->default(0);
        $table->text('observaciones')->nullable();
        $table->string('estado')->default('pendiente');
        $table->timestamps();
    });

    // Caja principal para las pruebas.
    $this->caja = Caja::create([
        'nombre' => 'Caja principal',
        'estado' => true,
    ]);

    // Helper para crear una apertura.
    $this->crearCajaAbierta = function ($monto = 1000) {
        return CajaApertura::create([
            'caja_id' => $this->caja->id,
            'fecha_apertura' => now(),
            'monto_inicial' => $monto,
        ]);
    };
});

afterEach(function () {
    DB::disconnect('tenant_testing');
    DB::setDefaultConnection(config('database.default'));
});

// ======================================================
// VISUALIZACIÓN
// ======================================================

it('muestra la pantalla principal de caja', function () {

    $response = app(CajaController::class)->index();

    expect($response->name())->toBe('tenant.caja.index')
        ->and($response->getData()['caja']->nombre)->toBe('Caja principal')
        ->and($response->getData()['apertura'])->toBeNull()
        ->and($response->getData()['movimientos'])->toBeEmpty();
});

it('muestra la apertura activa y sus movimientos en la pantalla principal', function () {

    $apertura = ($this->crearCajaAbierta)();

    CajaMovimiento::create([
        'caja_apertura_id' => $apertura->id,
        'tipo' => 'ingreso',
        'concepto' => 'Ingreso inicial',
        'medio_pago' => 'efectivo',
        'monto' => 200,
    ]);

    $response = app(CajaController::class)->index();

    expect($response->getData()['apertura']->id)->toBe($apertura->id)
        ->and($response->getData()['movimientos'])->toHaveCount(1);
});

// ======================================================
// APERTURA DE CAJA
// ======================================================

it('abre la caja correctamente', function () {

    $request = Request::create('/caja/abrir', 'POST', [
        'monto_inicial' => 1500,
    ]);

    $response = app(CajaController::class)->abrir($request);

    $apertura = CajaApertura::first();

    expect($apertura)->not->toBeNull()
        ->and((float) $apertura->monto_inicial)->toBe(1500.0)
        ->and($apertura->fecha_cierre)->toBeNull()
        ->and($response->getSession()->get('success'))
        ->toBe('Caja abierta correctamente.');
});

it('rechaza abrir la caja con un monto inicial negativo', function () {

    $request = Request::create('/caja/abrir', 'POST', [
        'monto_inicial' => -100,
    ]);

    expect(fn() => app(CajaController::class)->abrir($request))
        ->toThrow(ValidationException::class);

    expect(CajaApertura::count())->toBe(0);
});

it('rechaza abrir la caja sin informar el monto inicial', function () {

    $request = Request::create('/caja/abrir', 'POST', []);

    expect(fn() => app(CajaController::class)->abrir($request))
        ->toThrow(ValidationException::class);

    expect(CajaApertura::count())->toBe(0);
});

it('rechaza abrir una caja que ya está abierta', function () {

    ($this->crearCajaAbierta)();

    $request = Request::create('/caja/abrir', 'POST', [
        'monto_inicial' => 2000,
    ]);

    expect(fn() => app(CajaController::class)->abrir($request))
        ->toThrow(ValidationException::class);

    expect(CajaApertura::count())->toBe(1);
});

it('permite volver a abrir la caja después de cerrarla', function () {

    $apertura = ($this->crearCajaAbierta)();

    $apertura->update([
        'fecha_cierre' => now(),
    ]);

    $request = Request::create('/caja/abrir', 'POST', [
        'monto_inicial' => 500,
    ]);

    app(CajaController::class)->abrir($request);

    expect(CajaApertura::count())->toBe(2)
        ->and(CajaApertura::whereNull('fecha_cierre')->count())->toBe(1);
});

// ======================================================
// CIERRE DE CAJA
// ======================================================

it('cierra la caja correctamente cuando no hay movimientos', function () {

    $apertura = ($this->crearCajaAbierta)(1000);

    $request = Request::create('/caja/cerrar', 'POST', [
        'monto_real' => 1000,
        'observaciones' => 'Cierre sin diferencias',
    ]);

    $response = app(CajaController::class)->cerrar($request);

    $apertura = $apertura->fresh();

    expect($apertura->fecha_cierre)->not->toBeNull()
        ->and((float) $apertura->monto_esperado)->toBe(1000.0)
        ->and((float) $apertura->monto_real)->toBe(1000.0)
        ->and((float) $apertura->diferencia)->toBe(0.0)
        ->and($apertura->observaciones)->toBe('Cierre sin diferencias')
        ->and($response->getSession()->get('success'))
        ->toBe('Caja cerrada correctamente.');
});

it('calcula el monto esperado considerando solamente movimientos en efectivo', function () {

    $apertura = ($this->crearCajaAbierta)(1000);

    // Ingreso en efectivo.
    CajaMovimiento::create([
        'caja_apertura_id' => $apertura->id,
        'tipo' => 'ingreso',
        'concepto' => 'Venta en efectivo',
        'medio_pago' => 'efectivo',
        'monto' => 500,
    ]);

    // Egreso en efectivo.
    CajaMovimiento::create([
        'caja_apertura_id' => $apertura->id,
        'tipo' => 'egreso',
        'concepto' => 'Gasto en efectivo',
        'medio_pago' => 'efectivo',
        'monto' => 100,
    ]);

    // Transferencia: no debe afectar el efectivo esperado.
    CajaMovimiento::create([
        'caja_apertura_id' => $apertura->id,
        'tipo' => 'ingreso',
        'concepto' => 'Ingreso por transferencia',
        'medio_pago' => 'transferencia',
        'monto' => 300,
    ]);

    // Tarjeta: tampoco debe afectar el efectivo esperado.
    CajaMovimiento::create([
        'caja_apertura_id' => $apertura->id,
        'tipo' => 'ingreso',
        'concepto' => 'Ingreso por tarjeta',
        'medio_pago' => 'tarjeta',
        'monto' => 200,
    ]);

    $request = Request::create('/caja/cerrar', 'POST', [
        'monto_real' => 1450,
    ]);

    app(CajaController::class)->cerrar($request);

    $apertura = $apertura->fresh();

    // 1000 inicial + 500 ingreso - 100 egreso.
    expect((float) $apertura->monto_esperado)->toBe(1400.0)
        ->and((float) $apertura->monto_real)->toBe(1450.0)
        ->and((float) $apertura->diferencia)->toBe(50.0);
});

it('calcula correctamente una diferencia negativa en el cierre', function () {

    $apertura = ($this->crearCajaAbierta)(1000);

    $request = Request::create('/caja/cerrar', 'POST', [
        'monto_real' => 900,
    ]);

    app(CajaController::class)->cerrar($request);

    expect((float) $apertura->fresh()->monto_esperado)->toBe(1000.0)
        ->and((float) $apertura->fresh()->diferencia)->toBe(-100.0);
});

it('rechaza cerrar una caja cuando no hay una apertura activa', function () {

    $request = Request::create('/caja/cerrar', 'POST', [
        'monto_real' => 1000,
    ]);

    expect(fn() => app(CajaController::class)->cerrar($request))
        ->toThrow(ValidationException::class);
});

it('rechaza cerrar la caja con un monto real negativo', function () {

    ($this->crearCajaAbierta)();

    $request = Request::create('/caja/cerrar', 'POST', [
        'monto_real' => -100,
    ]);

    expect(fn() => app(CajaController::class)->cerrar($request))
        ->toThrow(ValidationException::class);
});

it('rechaza cerrar la caja sin informar el monto real', function () {

    ($this->crearCajaAbierta)();

    $request = Request::create('/caja/cerrar', 'POST', []);

    expect(fn() => app(CajaController::class)->cerrar($request))
        ->toThrow(ValidationException::class);
});

// ======================================================
// MOVIMIENTOS MANUALES
// ======================================================

it('registra un ingreso manual correctamente', function () {

    $apertura = ($this->crearCajaAbierta)();

    $request = Request::create('/caja/movimiento', 'POST', [
        'tipo' => 'ingreso',
        'concepto' => 'Ingreso de dinero',
        'medio_pago' => 'efectivo',
        'monto' => 500,
        'observaciones' => 'Ingreso de prueba',
    ]);

    $response = app(CajaController::class)->movimiento($request);

    $movimiento = CajaMovimiento::first();

    expect($movimiento)->not->toBeNull()
        ->and($movimiento->tipo)->toBe('ingreso')
        ->and($movimiento->concepto)->toBe('Ingreso de dinero')
        ->and($movimiento->medio_pago)->toBe('efectivo')
        ->and((float) $movimiento->monto)->toBe(500.0)
        ->and($movimiento->observaciones)->toBe('Ingreso de prueba')
        ->and($movimiento->caja_apertura_id)->toBe($apertura->id)
        ->and($response->getSession()->get('success'))
        ->toBe('Ingreso registrado correctamente.');
});

it('registra un egreso manual correctamente', function () {

    ($this->crearCajaAbierta)();

    $request = Request::create('/caja/movimiento', 'POST', [
        'tipo' => 'egreso',
        'concepto' => 'Compra de insumos',
        'medio_pago' => 'efectivo',
        'monto' => 250,
    ]);

    $response = app(CajaController::class)->movimiento($request);

    $movimiento = CajaMovimiento::first();

    expect($movimiento->tipo)->toBe('egreso')
        ->and($movimiento->concepto)->toBe('Compra de insumos')
        ->and((float) $movimiento->monto)->toBe(250.0)
        ->and($response->getSession()->get('success'))
        ->toBe('Egreso registrado correctamente.');
});

it('permite registrar movimientos con transferencia y tarjeta', function () {

    ($this->crearCajaAbierta)();

    foreach (['transferencia', 'tarjeta'] as $medio) {

        $request = Request::create('/caja/movimiento', 'POST', [
            'tipo' => 'ingreso',
            'concepto' => 'Ingreso por ' . $medio,
            'medio_pago' => $medio,
            'monto' => 100,
        ]);

        app(CajaController::class)->movimiento($request);
    }

    expect(CajaMovimiento::count())->toBe(2)
        ->and(CajaMovimiento::where('medio_pago', 'transferencia')->exists())->toBeTrue()
        ->and(CajaMovimiento::where('medio_pago', 'tarjeta')->exists())->toBeTrue();
});

it('rechaza registrar un movimiento si no existe la caja principal', function () {

    Caja::query()->delete();

    $request = Request::create('/caja/movimiento', 'POST', [
        'tipo' => 'ingreso',
        'concepto' => 'Ingreso de prueba',
        'medio_pago' => 'efectivo',
        'monto' => 100,
    ]);

    expect(fn() => app(CajaController::class)->movimiento($request))
        ->toThrow(ValidationException::class);

    expect(CajaMovimiento::count())->toBe(0);
});

it('rechaza registrar movimientos cuando la caja está cerrada', function () {

    $apertura = ($this->crearCajaAbierta)();

    $apertura->update([
        'fecha_cierre' => now(),
    ]);

    $request = Request::create('/caja/movimiento', 'POST', [
        'tipo' => 'ingreso',
        'concepto' => 'Ingreso de prueba',
        'medio_pago' => 'efectivo',
        'monto' => 100,
    ]);

    expect(fn() => app(CajaController::class)->movimiento($request))
        ->toThrow(ValidationException::class);

    expect(CajaMovimiento::count())->toBe(0);
});

it('rechaza un tipo de movimiento inválido', function () {

    ($this->crearCajaAbierta)();

    $request = Request::create('/caja/movimiento', 'POST', [
        'tipo' => 'otro',
        'concepto' => 'Movimiento inválido',
        'medio_pago' => 'efectivo',
        'monto' => 100,
    ]);

    expect(fn() => app(CajaController::class)->movimiento($request))
        ->toThrow(ValidationException::class);

    expect(CajaMovimiento::count())->toBe(0);
});

it('rechaza un medio de pago inválido', function () {

    ($this->crearCajaAbierta)();

    $request = Request::create('/caja/movimiento', 'POST', [
        'tipo' => 'ingreso',
        'concepto' => 'Movimiento inválido',
        'medio_pago' => 'cheque',
        'monto' => 100,
    ]);

    expect(fn() => app(CajaController::class)->movimiento($request))
        ->toThrow(ValidationException::class);

    expect(CajaMovimiento::count())->toBe(0);
});

it('rechaza registrar un movimiento con monto cero o negativo', function () {

    ($this->crearCajaAbierta)();

    foreach ([0, -100] as $monto) {

        $request = Request::create('/caja/movimiento', 'POST', [
            'tipo' => 'ingreso',
            'concepto' => 'Movimiento inválido',
            'medio_pago' => 'efectivo',
            'monto' => $monto,
        ]);

        expect(fn() => app(CajaController::class)->movimiento($request))
            ->toThrow(ValidationException::class);
    }

    expect(CajaMovimiento::count())->toBe(0);
});

it('rechaza registrar un movimiento sin concepto', function () {

    ($this->crearCajaAbierta)();

    $request = Request::create('/caja/movimiento', 'POST', [
        'tipo' => 'ingreso',
        'medio_pago' => 'efectivo',
        'monto' => 100,
    ]);

    expect(fn() => app(CajaController::class)->movimiento($request))
        ->toThrow(ValidationException::class);

    expect(CajaMovimiento::count())->toBe(0);
});

// ======================================================
// HISTORIAL
// ======================================================

it('muestra el historial de aperturas y cierres', function () {

    ($this->crearCajaAbierta)(1000);

    $response = app(CajaController::class)->historial();

    expect($response->name())->toBe('tenant.caja.historial')
        ->and($response->getData()['historial'])->toHaveCount(1);
});

it('muestra el historial vacío cuando no existen aperturas', function () {

    $response = app(CajaController::class)->historial();

    expect($response->name())->toBe('tenant.caja.historial')
        ->and($response->getData()['historial'])->toHaveCount(0);
});

// ======================================================
// CONSULTA DE MOVIMIENTOS Y VENTAS
// ======================================================

it('muestra los movimientos y calcula sus totales', function () {

    $apertura = ($this->crearCajaAbierta)();

    CajaMovimiento::create([
        'caja_apertura_id' => $apertura->id,
        'tipo' => 'ingreso',
        'concepto' => 'Ingreso 1',
        'medio_pago' => 'efectivo',
        'monto' => 500,
    ]);

    CajaMovimiento::create([
        'caja_apertura_id' => $apertura->id,
        'tipo' => 'ingreso',
        'concepto' => 'Ingreso 2',
        'medio_pago' => 'transferencia',
        'monto' => 200,
    ]);

    CajaMovimiento::create([
        'caja_apertura_id' => $apertura->id,
        'tipo' => 'egreso',
        'concepto' => 'Egreso 1',
        'medio_pago' => 'efectivo',
        'monto' => 150,
    ]);

    $response = app(CajaController::class)->movimientos($apertura->id);

    $data = $response->getData();

    expect($response->name())->toBe('tenant.caja.movimientos')
        ->and($data['movimientos'])->toHaveCount(3)
        ->and((float) $data['totalIngresos'])->toBe(700.0)
        ->and((float) $data['totalEgresos'])->toBe(150.0)
        ->and((float) $data['saldoMovimientos'])->toBe(550.0);
});

it('calcula las ventas confirmadas y anuladas dentro del período de apertura', function () {

    $apertura = ($this->crearCajaAbierta)();

    $fechaApertura = now()->subDays(2);

    $apertura->update([
        'fecha_apertura' => $fechaApertura,
    ]);

    // Venta confirmada dentro del período.
    DB::table('ventas')->insert([
        'numero' => 'V-001',
        'cliente_id' => 1,
        'fecha' => now()->subDay(),
        'subtotal' => 1000,
        'total' => 1000,
        'estado' => 'confirmada',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Venta anulada dentro del período.
    DB::table('ventas')->insert([
        'numero' => 'V-002',
        'cliente_id' => 1,
        'fecha' => now()->subDay(),
        'subtotal' => 500,
        'total' => 500,
        'estado' => 'anulada',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Venta pendiente: no debe sumarse.
    DB::table('ventas')->insert([
        'numero' => 'V-003',
        'cliente_id' => 1,
        'fecha' => now()->subDay(),
        'subtotal' => 300,
        'total' => 300,
        'estado' => 'pendiente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = app(CajaController::class)->movimientos($apertura->id);

    $data = $response->getData();

    expect((float) $data['totalVentas'])->toBe(1000.0)
        ->and((float) $data['totalVentasAnuladas'])->toBe(500.0)
        ->and((float) $data['ventasNetas'])->toBe(1000.0);
});

it('rechaza consultar movimientos de una apertura de otra caja', function () {

    $otraCaja = Caja::create([
        'nombre' => 'Otra caja',
        'estado' => true,
    ]);

    $otraApertura = CajaApertura::create([
        'caja_id' => $otraCaja->id,
        'fecha_apertura' => now(),
        'monto_inicial' => 500,
    ]);

    expect(fn() => app(CajaController::class)->movimientos($otraApertura->id))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
});
