<?php

use App\Http\Controllers\Tenant\TransferenciaController;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Transferencia;
use App\Services\MovimientoStockService;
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

    $schema->create('sucursales', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->boolean('principal')->default(false);
        $table->boolean('activa')->default(true);
        $table->timestamps();
    });

    $schema->create('productos', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('slug')->nullable();
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('sucursal_producto', function ($table) {
        $table->id();
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->foreignId('producto_id')->constrained('productos');
        $table->unsignedInteger('stock')->default(0);
        $table->timestamps();
        $table->unique(['sucursal_id', 'producto_id']);
    });

    $schema->create('transferencias', function ($table) {
        $table->id();
        $table->foreignId('sucursal_origen_id')->constrained('sucursales');
        $table->foreignId('sucursal_destino_id')->constrained('sucursales');
        $table->date('fecha');
        $table->unsignedBigInteger('user_id')->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('transferencia_detalles', function ($table) {
        $table->id();
        $table->foreignId('transferencia_id')->constrained('transferencias');
        $table->foreignId('producto_id')->constrained('productos');
        $table->unsignedInteger('cantidad');
        $table->timestamps();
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

    $this->origen = Sucursal::create([
        'nombre' => 'Sucursal origen',
        'principal' => true,
        'activa' => true,
    ]);

    $this->destino = Sucursal::create([
        'nombre' => 'Sucursal destino',
        'principal' => false,
        'activa' => true,
    ]);

    $this->producto = Producto::create([
        'nombre' => 'Producto de prueba',
        'slug' => 'producto-prueba',
        'estado' => true,
    ]);

    DB::table('sucursal_producto')->insert([
        [
            'sucursal_id' => $this->origen->id,
            'producto_id' => $this->producto->id,
            'stock' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'sucursal_id' => $this->destino->id,
            'producto_id' => $this->producto->id,
            'stock' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);
});

afterEach(function () {
    DB::disconnect('tenant_testing');
    DB::setDefaultConnection(config('database.default'));
});

test('registra la salida y la entrada de una transferencia en el historial', function () {
    $request = Request::create('/transferencias', 'POST', [
        'sucursal_origen_id' => $this->origen->id,
        'sucursal_destino_id' => $this->destino->id,
        'fecha' => now()->toDateString(),
        'observaciones' => 'Reposición de mercadería.',
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 4,
            ],
        ],
    ]);

    app(TransferenciaController::class)->store($request);

    $movimientos = DB::table('movimientos_stock')->orderBy('id')->get();

    expect((int) DB::table('sucursal_producto')
        ->where('sucursal_id', $this->origen->id)
        ->where('producto_id', $this->producto->id)
        ->value('stock'))->toBe(6)
        ->and((int) DB::table('sucursal_producto')
            ->where('sucursal_id', $this->destino->id)
            ->where('producto_id', $this->producto->id)
            ->value('stock'))->toBe(6)
        ->and($movimientos)->toHaveCount(2)
        ->and($movimientos[0]->sentido)->toBe('salida')
        ->and($movimientos[0]->stock_posterior)->toBe(6)
        ->and($movimientos[1]->sentido)->toBe('entrada')
        ->and($movimientos[1]->stock_posterior)->toBe(6)
        ->and($movimientos[0]->referencia_id)->toBe($movimientos[1]->referencia_id)
        ->and(Transferencia::count())->toBe(1);
});

test('no registra una transferencia ni movimientos cuando el origen no tiene stock suficiente', function () {
    $request = Request::create('/transferencias', 'POST', [
        'sucursal_origen_id' => $this->origen->id,
        'sucursal_destino_id' => $this->destino->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $this->producto->id,
                'cantidad' => 11,
            ],
        ],
    ]);

    expect(fn () => app(TransferenciaController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Transferencia::count())->toBe(0)
        ->and(DB::table('movimientos_stock')->count())->toBe(0)
        ->and((int) DB::table('sucursal_producto')
            ->where('sucursal_id', $this->origen->id)
            ->where('producto_id', $this->producto->id)
            ->value('stock'))->toBe(10);
});
