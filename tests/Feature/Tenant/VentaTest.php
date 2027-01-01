
<?php

use App\Http\Controllers\Tenant\VentaController;
use App\Http\Controllers\Tenant\ClienteController;
use App\Models\Caja;
use App\Models\CajaApertura;
use App\Models\CajaMovimiento;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Venta;
use App\Models\VentaDetalle;
use App\Models\VentaPago;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    // =====================================================
    // SUCURSALES
    // =====================================================

    $schema->create('sucursales', function (Blueprint $table) {
        $table->id();
        $table->string('nombre', 150);
        $table->string('direccion')->nullable();
        $table->string('telefono', 30)->nullable();
        $table->string('email')->nullable();
        $table->boolean('principal')->default(false);
        $table->boolean('activa')->default(true);
        $table->timestamps();
    });

    $this->sucursal = Sucursal::create([
        'nombre' => 'Sucursal Principal',
        'principal' => true,
        'activa' => true,
    ]);

    session([
        'sucursal_activa' => $this->sucursal->id,
    ]);

    // =====================================================
    // CATEGORÍAS
    // =====================================================

    $schema->create('categorias', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');
        $table->string('slug');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    // =====================================================
    // PROVEEDORES
    // =====================================================

    $schema->create('proveedores', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');
        $table->timestamps();
    });

    // =====================================================
    // LISTAS DE PRECIOS
    // =====================================================

    $schema->create('listas_precios', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');
        $table->text('descripcion')->nullable();
        $table->boolean('predeterminada')->default(false);
        $table->boolean('activa')->default(true);
        $table->timestamps();
    });

    $this->listaPrecio = DB::table('listas_precios')->insertGetId([
        'nombre' => 'Minorista',
        'descripcion' => null,
        'predeterminada' => true,
        'activa' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // =====================================================
    // PRODUCTOS
    // =====================================================

    $schema->create('productos', function (Blueprint $table) {
        $table->id();

        $table->foreignId('categoria_id')
            ->constrained('categorias');

        $table->string('codigo')->nullable();
        $table->string('nombre');
        $table->string('slug');

        $table->foreignId('proveedor_id')
            ->nullable()
            ->constrained('proveedores');

        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    // =====================================================
    // PRECIOS POR LISTA
    // =====================================================

    $schema->create('lista_precio_producto', function (Blueprint $table) {
        $table->id();

        $table->foreignId('lista_precio_id')
            ->constrained('listas_precios')
            ->cascadeOnDelete();

        $table->foreignId('producto_id')
            ->constrained('productos')
            ->cascadeOnDelete();

        $table->decimal('precio', 10, 2);

        $table->timestamps();

        $table->unique(['lista_precio_id', 'producto_id']);
    });

    // =====================================================
    // STOCK POR SUCURSAL
    // =====================================================

    $schema->create('sucursal_producto', function (Blueprint $table) {
        $table->id();

        $table->foreignId('sucursal_id')
            ->constrained('sucursales')
            ->cascadeOnDelete();

        $table->foreignId('producto_id')
            ->constrained('productos')
            ->cascadeOnDelete();

        $table->unsignedInteger('stock')->default(0);
        $table->timestamps();

        $table->unique(['sucursal_id', 'producto_id']);
    });

    $schema->create('movimientos_stock', function ($table) {
        $table->id();
        $table->foreignId('producto_id')->constrained('productos');
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('tipo', 50);
        $table->string('sentido', 10);
        $table->unsignedInteger('cantidad');
        $table->unsignedInteger('stock_anterior');
        $table->unsignedInteger('stock_posterior');
        $table->string('referencia_type')->nullable();
        $table->unsignedBigInteger('referencia_id')->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    // =====================================================
    // CLIENTES
    // =====================================================

    $schema->create('clientes', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');
        $table->string('telefono')->nullable();
        $table->string('direccion')->nullable();

        $table->foreignId('lista_precio_id')
            ->nullable()
            ->constrained('listas_precios')
            ->nullOnDelete();

        $table->boolean('es_consumidor_final')->default(false);
        $table->timestamps();
    });

    // =====================================================
    // VENTAS
    // =====================================================

    $schema->create('ventas', function (Blueprint $table) {
        $table->id();
        $table->string('numero')->unique();

        $table->foreignId('sucursal_id')
            ->nullable()
            ->constrained('sucursales')
            ->restrictOnDelete();

        $table->foreignId('cliente_id')
            ->constrained('clientes')
            ->restrictOnDelete();

        $table->dateTime('fecha');
        $table->decimal('subtotal', 12, 2)->default(0);
        $table->decimal('descuento_porcentaje', 5, 2)->default(0);
        $table->decimal('descuento', 12, 2)->default(0);
        $table->decimal('impuestos', 12, 2)->default(0);
        $table->decimal('total', 12, 2)->default(0);
        $table->text('observaciones')->nullable();

        $table->string('estado')->default('confirmada');

        $table->timestamps();
    });

    // =====================================================
    // DETALLES DE VENTA
    // =====================================================

    $schema->create('venta_detalles', function (Blueprint $table) {
        $table->id();

        $table->foreignId('venta_id')
            ->constrained('ventas')
            ->cascadeOnDelete();

        $table->foreignId('producto_id')
            ->constrained('productos')
            ->restrictOnDelete();

        $table->string('producto_nombre')->nullable();

        $table->integer('cantidad');
        $table->decimal('precio_unitario', 12, 2);
        $table->decimal('subtotal', 12, 2);
        $table->timestamps();
    });

    // =====================================================
    // CAJAS
    // =====================================================

    $schema->create('cajas', function (Blueprint $table) {
        $table->id();

        $table->foreignId('sucursal_id')
            ->constrained('sucursales')
            ->restrictOnDelete();

        $table->string('nombre')->default('Caja principal');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    // =====================================================
    // APERTURAS DE CAJA
    // =====================================================

    $schema->create('caja_aperturas', function (Blueprint $table) {
        $table->id();

        $table->foreignId('caja_id')
            ->constrained('cajas')
            ->restrictOnDelete();

        $table->dateTime('fecha_apertura');
        $table->decimal('monto_inicial', 12, 2)->default(0);
        $table->dateTime('fecha_cierre')->nullable();
        $table->decimal('monto_esperado', 12, 2)->nullable();
        $table->decimal('monto_real', 12, 2)->nullable();
        $table->decimal('diferencia', 12, 2)->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    // =====================================================
    // COBROS
    // =====================================================

    $schema->create('cobros', function (Blueprint $table) {
        $table->id();
        $table->string('numero')->unique();

        $table->foreignId('sucursal_id')
            ->nullable()
            ->constrained('sucursales')
            ->restrictOnDelete();

        $table->foreignId('cliente_id')
            ->constrained('clientes')
            ->restrictOnDelete();

        $table->dateTime('fecha');
        $table->decimal('total', 12, 2)->default(0);
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    // =====================================================
    // PAGOS DE VENTAS
    // =====================================================

    $schema->create('venta_pagos', function (Blueprint $table) {
        $table->id();

        $table->foreignId('venta_id')
            ->constrained('ventas')
            ->cascadeOnDelete();

        $table->foreignId('cobro_id')
            ->nullable()
            ->constrained('cobros')
            ->restrictOnDelete();

        $table->dateTime('fecha');
        $table->string('medio_pago');
        $table->decimal('monto', 12, 2);
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    // =====================================================
    // MOVIMIENTOS DE CAJA
    // =====================================================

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

    // =====================================================
    // DATOS COMUNES
    // =====================================================

    $categoria = DB::table('categorias')->insertGetId([
        'nombre' => 'General',
        'slug' => 'general',
        'estado' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $proveedor = DB::table('proveedores')->insertGetId([
        'nombre' => 'Proveedor de prueba',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // =====================================================
    // CLIENTES
    // =====================================================

    // El ID 1 está reservado para Consumidor Final.
    // Se crea primero para respetar la estructura real.
    DB::table('clientes')->insert([
        'id' => 1,
        'nombre' => 'Consumidor Final',
        'telefono' => null,
        'direccion' => null,
        'lista_precio_id' => null,
        'es_consumidor_final' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Cliente comercial de prueba.
    // Su ID será diferente de 1.
    $this->cliente = Cliente::create([
        'nombre' => 'Cliente de prueba',
        'es_consumidor_final' => false,
    ]);

    DB::table('clientes')
        ->where('id', $this->cliente->id)
        ->update([
            'lista_precio_id' => $this->listaPrecio,
        ]);

    $this->cliente->refresh();

    // =====================================================
    // CAJA
    // =====================================================

    $caja = Caja::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Caja principal',
        'estado' => true,
    ]);

    CajaApertura::create([
        'caja_id' => $caja->id,
        'fecha_apertura' => now(),
        'monto_inicial' => 1000,
        'fecha_cierre' => null,
    ]);

    // =====================================================
    // PRODUCTO DE PRUEBA
    // =====================================================

    $this->producto = Producto::create([
        'categoria_id' => $categoria,
        'proveedor_id' => $proveedor,
        'nombre' => 'Producto de prueba',
        'slug' => 'producto-prueba',
        'estado' => true,
    ]);

    // Precio del producto en la lista Minorista.
    DB::table('lista_precio_producto')->insert([
        'lista_precio_id' => $this->listaPrecio,
        'producto_id' => $this->producto->id,
        'precio' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Stock operativo: 20 unidades en la sucursal principal.
    DB::table('sucursal_producto')->insert([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'stock' => 20,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Helper para consultar el stock real de la sucursal.
    $this->stockSucursal = function () {
        return (int) DB::table('sucursal_producto')
            ->where('sucursal_id', $this->sucursal->id)
            ->where('producto_id', $this->producto->id)
            ->value('stock');
    };

    $this->crearCajaAbierta = function () {
        return CajaApertura::whereNull('fecha_cierre')->first();
    };
});

afterEach(function () {
    DB::disconnect('tenant_testing');
    DB::setDefaultConnection(config('database.default'));
});

/*
|--------------------------------------------------------------------------
| REGISTRO DE VENTAS
|--------------------------------------------------------------------------
*/

test('registra una venta correctamente y descuenta el stock', function () {

    $request = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 2,
            ],
        ],
    ]);

    app(VentaController::class)->store($request);

    $venta = Venta::first();

    expect($venta)->not->toBeNull()
        ->and($venta->estado)->toBe('confirmada')
        ->and($venta->sucursal_id)->toBe($this->sucursal->id)
        ->and((float) $venta->subtotal)->toBe(200.0)
        ->and((float) $venta->total)->toBe(200.0);

    expect(($this->stockSucursal)())->toBe(18);
    expect(DB::table('movimientos_stock')->where('tipo', 'venta')->count())->toBe(1);
    expect((int) DB::table('movimientos_stock')->where('tipo', 'venta')->value('stock_posterior'))->toBe(18);

    $this->producto->update(['nombre' => 'Producto modificado']);

    $detalle = VentaDetalle::where('venta_id', $venta->id)->first();

    expect($detalle->producto_nombre)->toBe('Producto de prueba')
        ->and($detalle->producto->nombre)->toBe('Producto modificado');
});

test('calcula correctamente el descuento general', function () {

    $request = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 10,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 2,
            ],
        ],
    ]);

    app(VentaController::class)->store($request);

    $venta = Venta::first();

    expect((float) $venta->subtotal)->toBe(200.0)
        ->and((float) $venta->descuento)->toBe(20.0)
        ->and((float) $venta->total)->toBe(180.0);
});

test('no aplica impuestos a las ventas', function () {

    $request = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 21,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 1,
            ],
        ],
    ]);

    app(VentaController::class)->store($request);

    $venta = Venta::first();

    expect((float) $venta->subtotal)->toBe(100.0)
        ->and((float) $venta->impuestos)->toBe(0.0)
        ->and((float) $venta->total)->toBe(100.0);
});

/*
|--------------------------------------------------------------------------
| STOCK
|--------------------------------------------------------------------------
*/

test('rechaza una venta cuando no hay stock suficiente', function () {

    DB::table('sucursal_producto')
        ->where('sucursal_id', $this->sucursal->id)
        ->where('producto_id', $this->producto->id)
        ->update(['stock' => 1]);

    $request = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 2,
            ],
        ],
    ]);

    expect(fn () => app(VentaController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Venta::count())->toBe(0)
        ->and(($this->stockSucursal)())->toBe(1);
});

test('mantiene el stock cuando dos solicitudes alcanzan el limite disponible', function () {

    $primeraSolicitud = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 12,
            ],
        ],
    ]);

    app(VentaController::class)->store($primeraSolicitud);

    $segundaSolicitud = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 9,
            ],
        ],
    ]);

    expect(fn () => app(VentaController::class)->store($segundaSolicitud))
        ->toThrow(ValidationException::class);

    expect(Venta::count())->toBe(1)
        ->and(($this->stockSucursal)())->toBe(8);
});

/*
|--------------------------------------------------------------------------
| PAGOS Y CAJA
|--------------------------------------------------------------------------
*/

test('registra una venta con pago en efectivo y movimiento de caja', function () {

    $apertura = ($this->crearCajaAbierta)();

    $request = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 1,
            ],
        ],
        'pagos' => [
            [
                'medio_pago' => 'efectivo',
                'monto' => 100,
            ],
        ],
    ]);

    app(VentaController::class)->store($request);

    $venta = Venta::first();

    expect(VentaPago::where('venta_id', $venta->id)->count())->toBe(1)
        ->and((float) VentaPago::first()->monto)->toBe(100.0);

    expect(
        CajaMovimiento::where('caja_apertura_id', $apertura->id)
            ->where('tipo', 'ingreso')
            ->count()
    )->toBe(1);
});

test('rechaza pagos si no existe una apertura de caja', function () {

    CajaApertura::query()->update([
        'fecha_cierre' => now(),
    ]);

    $request = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 1,
            ],
        ],
        'pagos' => [
            [
                'medio_pago' => 'efectivo',
                'monto' => 100,
            ],
        ],
    ]);

    expect(fn () => app(VentaController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Venta::count())->toBe(0)
        ->and(VentaPago::count())->toBe(0)
        ->and(($this->stockSucursal)())->toBe(20);
});

/*
|--------------------------------------------------------------------------
| ANULACIÓN
|--------------------------------------------------------------------------
*/

test('anula una venta y recupera el stock', function () {

    $request = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 3,
            ],
        ],
    ]);

    app(VentaController::class)->store($request);

    $venta = Venta::first();

    app(VentaController::class)->anular($venta);

    expect($venta->fresh()->estado)->toBe('anulada')
        ->and(($this->stockSucursal)())->toBe(20)
        ->and(DB::table('movimientos_stock')->where('tipo', 'venta')->count())->toBe(1)
        ->and(DB::table('movimientos_stock')->where('tipo', 'anulacion_venta')->count())->toBe(1);
});

test('no permite anular una venta que ya está anulada', function () {

    $request = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 1,
            ],
        ],
    ]);

    app(VentaController::class)->store($request);

    $venta = Venta::first();

    app(VentaController::class)->anular($venta);

    expect(fn () => app(VentaController::class)->anular($venta->fresh()))
        ->toThrow(ValidationException::class);

    expect(($this->stockSucursal)())->toBe(20);
});

/*
|--------------------------------------------------------------------------
| PAGOS DE VENTAS
|--------------------------------------------------------------------------
*/

test('registra un pago parcial de una venta', function () {

    $requestVenta = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 2,
            ],
        ],
    ]);

    app(VentaController::class)->store($requestVenta);

    $venta = Venta::first();

    $requestPago = Request::create(
        '/ventas/'.$venta->id.'/registrar-pago',
        'POST',
        [
            'pagos' => [
                [
                    'medio_pago' => 'efectivo',
                    'monto' => 50,
                ],
            ],
        ]
    );

    app(VentaController::class)->registrarPagoVenta($requestPago, $venta);

    expect(VentaPago::where('venta_id', $venta->id)->count())->toBe(1)
        ->and((float) VentaPago::where('venta_id', $venta->id)->sum('monto'))->toBe(50.0)
        ->and(Cobro::count())->toBe(1)
        ->and(CajaMovimiento::where('tipo', 'ingreso')->count())->toBe(1);
});

test('permite completar el pago de una venta', function () {

    $requestVenta = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 1,
            ],
        ],
    ]);

    app(VentaController::class)->store($requestVenta);

    $venta = Venta::first();

    $requestPago = Request::create(
        '/ventas/'.$venta->id.'/registrar-pago',
        'POST',
        [
            'pagos' => [
                [
                    'medio_pago' => 'efectivo',
                    'monto' => 100,
                ],
            ],
        ]
    );

    app(VentaController::class)->registrarPagoVenta($requestPago, $venta);

    expect((float) VentaPago::where('venta_id', $venta->id)->sum('monto'))->toBe(100.0)
        ->and((float) Cobro::first()->total)->toBe(100.0)
        ->and(VentaPago::where('venta_id', $venta->id)->count())->toBe(1);
});

test('rechaza un pago superior al saldo pendiente de una venta', function () {

    $requestVenta = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 1,
            ],
        ],
    ]);

    app(VentaController::class)->store($requestVenta);

    $venta = Venta::first();

    $requestPago = Request::create(
        '/ventas/'.$venta->id.'/registrar-pago',
        'POST',
        [
            'pagos' => [
                [
                    'medio_pago' => 'efectivo',
                    'monto' => 150,
                ],
            ],
        ]
    );

    expect(fn () => app(VentaController::class)->registrarPagoVenta($requestPago, $venta))
        ->toThrow(ValidationException::class);

    expect(VentaPago::count())->toBe(0)
        ->and(Cobro::count())->toBe(0)
        ->and(CajaMovimiento::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| ANULACIÓN DE VENTAS CON PAGOS
|--------------------------------------------------------------------------
*/

test('al anular una venta con pago recupera el stock y registra un egreso', function () {

    $requestVenta = Request::create('/ventas', 'POST', [
        'cliente_id' => $this->cliente->id,
        'fecha' => now()->format('Y-m-d H:i:s'),
        'descuento_porcentaje' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 2,
            ],
        ],
    ]);

    app(VentaController::class)->store($requestVenta);

    $venta = Venta::first();

    $requestPago = Request::create(
        '/ventas/'.$venta->id.'/registrar-pago',
        'POST',
        [
            'pagos' => [
                [
                    'medio_pago' => 'efectivo',
                    'monto' => 200,
                ],
            ],
        ]
    );

    app(VentaController::class)->registrarPagoVenta($requestPago, $venta);

    app(VentaController::class)->anular($venta->fresh());

    expect($venta->fresh()->estado)->toBe('anulada')
        ->and(($this->stockSucursal)())->toBe(20)
        ->and(CajaMovimiento::where('tipo', 'ingreso')->count())->toBe(1)
        ->and(CajaMovimiento::where('tipo', 'egreso')->count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| CUENTA CORRIENTE
|--------------------------------------------------------------------------
*/

it('consulta la cuenta corriente y calcula correctamente los saldos', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente Cuenta Corriente',
        'es_consumidor_final' => false,
    ]);

    $venta1 = Venta::create([
        'numero' => 'V-CC-001',
        'cliente_id' => $cliente->id,
        'fecha' => now()->subDays(2),
        'subtotal' => 1000,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 1000,
        'estado' => 'confirmada',
    ]);

    $venta2 = Venta::create([
        'numero' => 'V-CC-002',
        'cliente_id' => $cliente->id,
        'fecha' => now()->subDay(),
        'subtotal' => 500,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 500,
        'estado' => 'confirmada',
    ]);

    $venta1->pagos()->create([
        'fecha' => now(),
        'medio_pago' => 'efectivo',
        'monto' => 400,
    ]);

    $request = Request::create('/ventas/cliente/'.$cliente->id.'/cuenta-corriente', 'GET');

    $response = app(VentaController::class)
        ->cuentaCorriente($request, $cliente);

    expect($response->name())->toBe('tenant.ventas.cuenta-corriente');

    expect($response->getData()['totalVentas'])->toBe(1500.0);
    expect($response->getData()['totalPagado'])->toBe(400.0);
    expect($response->getData()['saldoCuenta'])->toBe(1100.0);
});

it('no permite consultar cuenta corriente para consumidor final', function () {

    // Se utiliza el Consumidor Final reservado con ID 1.
    $cliente = Cliente::findOrFail(1);

    $request = Request::create('/ventas/cliente/'.$cliente->id.'/cuenta-corriente', 'GET');

    $response = app(VentaController::class)
        ->cuentaCorriente($request, $cliente);

    expect($response->getSession()->get('error'))
        ->toBe('Consumidor Final no puede tener cuenta corriente.');

    expect($response->getTargetUrl())
        ->toContain(route('clientes.index', [], false));
});

it('permite saldar la deuda de una sola venta', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente Pago Total',
        'es_consumidor_final' => false,
    ]);

    $venta = Venta::create([
        'numero' => 'V-CC-003',
        'cliente_id' => $cliente->id,
        'fecha' => now(),
        'subtotal' => 500,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 500,
        'estado' => 'confirmada',
    ]);

    $request = Request::create('/ventas/saldar-cuenta', 'POST', [
        'pagos' => [
            [
                'medio_pago' => 'efectivo',
                'monto' => 500,
            ],
        ],
        'observaciones' => 'Cancelación de deuda',
    ]);

    app(VentaController::class)->saldarCuenta($request, $cliente);

    expect((float) $venta->pagos()->sum('monto'))->toBe(500.0);

    expect(Cobro::where('cliente_id', $cliente->id)->count())->toBe(1);

    expect(Cobro::where('cliente_id', $cliente->id)->first()->total)
        ->toBe('500.00');

    expect(
        CajaMovimiento::where('referencia_tipo', 'cobro')
            ->where('tipo', 'ingreso')
            ->count()
    )->toBe(1);
});

it('distribuye el pago entre varias ventas desde la más antigua', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente Varias Ventas',
        'es_consumidor_final' => false,
    ]);

    $ventaAntigua = Venta::create([
        'numero' => 'V-CC-004',
        'cliente_id' => $cliente->id,
        'fecha' => now()->subDays(2),
        'subtotal' => 300,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 300,
        'estado' => 'confirmada',
    ]);

    $ventaNueva = Venta::create([
        'numero' => 'V-CC-005',
        'cliente_id' => $cliente->id,
        'fecha' => now()->subDay(),
        'subtotal' => 400,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 400,
        'estado' => 'confirmada',
    ]);

    $request = Request::create('/ventas/saldar-cuenta', 'POST', [
        'pagos' => [
            [
                'medio_pago' => 'efectivo',
                'monto' => 500,
            ],
        ],
    ]);

    app(VentaController::class)->saldarCuenta($request, $cliente);

    expect((float) $ventaAntigua->pagos()->sum('monto'))->toBe(300.0);
    expect((float) $ventaNueva->pagos()->sum('monto'))->toBe(200.0);

    expect(Cobro::where('cliente_id', $cliente->id)->first()->total)
        ->toBe('500.00');

    expect(
        CajaMovimiento::where('referencia_tipo', 'cobro')
            ->where('tipo', 'ingreso')
            ->count()
    )->toBe(1);
});

it('rechaza un cobro superior a la deuda total del cliente', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente Deuda Insuficiente',
        'es_consumidor_final' => false,
    ]);

    Venta::create([
        'numero' => 'V-CC-006',
        'cliente_id' => $cliente->id,
        'fecha' => now(),
        'subtotal' => 300,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 300,
        'estado' => 'confirmada',
    ]);

    $request = Request::create('/ventas/saldar-cuenta', 'POST', [
        'pagos' => [
            [
                'medio_pago' => 'efectivo',
                'monto' => 400,
            ],
        ],
    ]);

    try {
        app(VentaController::class)->saldarCuenta($request, $cliente);
        test()->fail('Se esperaba una ValidationException.');
    } catch (ValidationException $e) {
        expect($e->errors()['pagos'][0])
            ->toBe('El importe ingresado supera la deuda total del cliente.');
    }

    expect(Cobro::where('cliente_id', $cliente->id)->count())->toBe(0);
    expect(VentaPago::count())->toBe(0);
    expect(CajaMovimiento::count())->toBe(0);
});

it('rechaza saldar una cuenta cuando el cliente no tiene deudas', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente Sin Deuda',
        'es_consumidor_final' => false,
    ]);

    $request = Request::create('/ventas/saldar-cuenta', 'POST', [
        'pagos' => [
            [
                'medio_pago' => 'efectivo',
                'monto' => 100,
            ],
        ],
    ]);

    try {
        app(VentaController::class)->saldarCuenta($request, $cliente);
        test()->fail('Se esperaba una ValidationException.');
    } catch (ValidationException $e) {
        expect($e->errors()['pagos'][0])
            ->toBe('El cliente no tiene deudas pendientes.');
    }

    expect(Cobro::where('cliente_id', $cliente->id)->count())->toBe(0);
});

it('no permite saldar cuenta corriente para consumidor final', function () {

    // Se utiliza el Consumidor Final reservado con ID 1.
    $cliente = Cliente::findOrFail(1);

    $request = Request::create('/ventas/saldar-cuenta', 'POST', [
        'pagos' => [
            [
                'medio_pago' => 'efectivo',
                'monto' => 100,
            ],
        ],
    ]);

    try {
        app(VentaController::class)->saldarCuenta($request, $cliente);
        test()->fail('Se esperaba una ValidationException.');
    } catch (ValidationException $e) {
        expect($e->errors()['cliente'][0])
            ->toBe('Consumidor Final no puede tener cuenta corriente.');
    }

    expect(Cobro::where('cliente_id', $cliente->id)->count())->toBe(0);
});

it('rechaza saldar cuenta corriente cuando la caja está cerrada', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente Caja Cerrada',
        'es_consumidor_final' => false,
    ]);

    Venta::create([
        'numero' => 'V-CC-007',
        'cliente_id' => $cliente->id,
        'fecha' => now(),
        'subtotal' => 200,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 200,
        'estado' => 'confirmada',
    ]);

    CajaApertura::query()->update([
        'fecha_cierre' => now(),
    ]);

    $request = Request::create('/ventas/saldar-cuenta', 'POST', [
        'pagos' => [
            [
                'medio_pago' => 'efectivo',
                'monto' => 200,
            ],
        ],
    ]);

    try {
        app(VentaController::class)->saldarCuenta($request, $cliente);
        test()->fail('Se esperaba una ValidationException.');
    } catch (ValidationException $e) {
        expect($e->errors())->not->toBeEmpty();
    }

    expect(Cobro::where('cliente_id', $cliente->id)->count())->toBe(0);
    expect(VentaPago::count())->toBe(0);
});


it('filtra el historial por fechas sin alterar el resumen global de la cuenta', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente Filtro Fechas',
        'es_consumidor_final' => false,
    ]);

    $ventaAntigua = Venta::create([
        'numero' => 'V-FILTRO-001',
        'cliente_id' => $cliente->id,
        'sucursal_id' => $this->sucursal->id,
        'fecha' => now()->subDays(10),
        'subtotal' => 1000,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 1000,
        'estado' => 'confirmada',
    ]);

    $ventaReciente = Venta::create([
        'numero' => 'V-FILTRO-002',
        'cliente_id' => $cliente->id,
        'sucursal_id' => $this->sucursal->id,
        'fecha' => now()->subDay(),
        'subtotal' => 500,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 500,
        'estado' => 'confirmada',
    ]);

    $ventaAntigua->pagos()->create([
        'fecha' => now()->subDays(9),
        'medio_pago' => 'efectivo',
        'monto' => 200,
    ]);

    $request = Request::create('/ventas/cliente/'.$cliente->id.'/cuenta-corriente', 'GET', [
        'desde' => now()->subDays(2)->toDateString(),
        'hasta' => now()->toDateString(),
    ]);

    $response = app(VentaController::class)->cuentaCorriente($request, $cliente);

    expect($response->name())->toBe('tenant.ventas.cuenta-corriente')
        ->and($response->getData()['ventasCliente']->pluck('id')->all())->toBe([$ventaReciente->id])
        ->and($response->getData()['totalVentas'])->toBe(1500.0)
        ->and($response->getData()['totalPagado'])->toBe(200.0)
        ->and($response->getData()['saldoCuenta'])->toBe(1300.0);
});

it('rechaza un rango de fechas inválido en la cuenta corriente', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente Rango Inválido',
        'es_consumidor_final' => false,
    ]);

    $request = Request::create('/ventas/cliente/'.$cliente->id.'/cuenta-corriente', 'GET', [
        'desde' => now()->toDateString(),
        'hasta' => now()->subDay()->toDateString(),
    ]);

    expect(fn () => app(VentaController::class)->cuentaCorriente($request, $cliente))
        ->toThrow(ValidationException::class);
});

it('no permite eliminar clientes que tienen ventas o cobros registrados', function () {

    $cliente = Cliente::create([
        'nombre' => 'Cliente con Historial',
        'es_consumidor_final' => false,
    ]);

    Venta::create([
        'numero' => 'V-CLIENTE-HIST',
        'cliente_id' => $cliente->id,
        'sucursal_id' => $this->sucursal->id,
        'fecha' => now(),
        'subtotal' => 100,
        'descuento_porcentaje' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 100,
        'estado' => 'confirmada',
    ]);

    $response = app(ClienteController::class)->destroy($cliente);

    expect($response->getSession()->get('swal')['title'])
        ->toBe('Cliente con movimientos')
        ->and(Cliente::whereKey($cliente->id)->exists())->toBeTrue();
});
