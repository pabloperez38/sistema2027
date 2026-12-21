@extends('layouts.admin')

@section('title', 'Movimientos de Caja')

@section('content')

    @php
        // Resumen individual por medio de pago.
        $mediosPago = [
            'efectivo' => [
                'nombre' => 'Efectivo',
                'descripcion' => 'Dinero físico disponible en la caja.',
                'icono' => 'bx-money',
                'color' => 'success',
            ],
            'transferencia' => [
                'nombre' => 'Transferencias',
                'descripcion' => 'Dinero recibido o devuelto mediante transferencia bancaria.',
                'icono' => 'bx-transfer',
                'color' => 'info',
            ],
            'tarjeta' => [
                'nombre' => 'Tarjetas',
                'descripcion' => 'Pagos y devoluciones realizados con tarjeta.',
                'icono' => 'bx-credit-card',
                'color' => 'primary',
            ],
        ];

        $resumenMedios = [];

        foreach ($mediosPago as $medio => $datos) {
            $ingresosMedio = $movimientos->where('medio_pago', $medio)->where('tipo', 'ingreso')->sum('monto');

            $egresosMedio = $movimientos->where('medio_pago', $medio)->where('tipo', 'egreso')->sum('monto');

            $resumenMedios[$medio] = [
                'ingresos' => $ingresosMedio,
                'egresos' => $egresosMedio,
                'saldo' => $ingresosMedio - $egresosMedio,
            ];
        }

        // Efectivo esperado en caja.
        $montoInicial = (float) $apertura->monto_inicial;

        $efectivoEsperado = $montoInicial + $resumenMedios['efectivo']['saldo'];

        // Total bruto: ventas confirmadas más ventas posteriormente anuladas.
        $totalVendidoBruto = $totalVentas + $totalVentasAnuladas;

        // Ventas netas: importe que permanece vigente.
        $totalVendidoNeto = $totalVentas;

        // Total efectivamente cobrado durante esta apertura.
        $totalCobrado =
            $resumenMedios['efectivo']['ingresos'] +
            $resumenMedios['transferencia']['ingresos'] +
            $resumenMedios['tarjeta']['ingresos'];
    @endphp

    <div class="card shadow-sm">

        {{-- Encabezado --}}
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">

            <div>
                <h5 class="mb-1">
                    <i class="bx bx-list-ul me-1"></i>
                    Movimientos de Caja
                </h5>

                <small class="text-muted">
                    Detalle de los movimientos de una apertura.
                </small>
            </div>

            <a href="{{ route('caja.historial') }}" class="btn btn-secondary btn-sm">
                <i class="bx bx-arrow-back me-1"></i>
                Volver al historial
            </a>

        </div>

        <hr class="m-0">

        <div class="card-body">

            {{-- Información de la apertura --}}
            <div class="card border mb-4">

                <div class="card-header py-3 d-flex justify-content-between align-items-center">

                    <h6 class="mb-0">
                        <i class="bx bx-info-circle me-1"></i>
                        Información de la apertura
                    </h6>

                    @if ($apertura->fecha_cierre)
                        <span class="badge bg-label-secondary">Cerrada</span>
                    @else
                        <span class="badge bg-label-success">Abierta</span>
                    @endif

                </div>

                <div class="card-body">

                    <div class="row g-3">

                        <div class="col-md-3">
                            <small class="text-muted d-block">Fecha de apertura</small>
                            <strong>
                                {{ $apertura->fecha_apertura->format('d/m/Y H:i') }}
                            </strong>
                        </div>

                        <div class="col-md-3">
                            <small class="text-muted d-block">Fecha de cierre</small>
                            <strong>
                                {{ $apertura->fecha_cierre ? $apertura->fecha_cierre->format('d/m/Y H:i') : 'Pendiente' }}
                            </strong>
                        </div>

                        <div class="col-md-3">
                            <small class="text-muted d-block">Monto inicial</small>
                            <strong>
                                $ {{ number_format($apertura->monto_inicial, 2, ',', '.') }}
                            </strong>
                        </div>

                        <div class="col-md-3">
                            <small class="text-muted d-block">Total de movimientos</small>
                            <strong>{{ $movimientos->count() }}</strong>
                        </div>

                    </div>

                    @if ($apertura->fecha_cierre)

                        <hr>

                        <div class="row g-3">

                            <div class="col-md-4">
                                <small class="text-muted d-block">Monto esperado</small>
                                <strong>
                                    $ {{ number_format($apertura->monto_esperado, 2, ',', '.') }}
                                </strong>
                            </div>

                            <div class="col-md-4">
                                <small class="text-muted d-block">Monto contado</small>
                                <strong>
                                    $ {{ number_format($apertura->monto_real, 2, ',', '.') }}
                                </strong>
                            </div>

                            <div class="col-md-4">
                                <small class="text-muted d-block">Diferencia</small>

                                <strong
                                    class="{{ $apertura->diferencia < 0 ? 'text-danger' : ($apertura->diferencia > 0 ? 'text-success' : '') }}">
                                    $ {{ number_format($apertura->diferencia, 2, ',', '.') }}
                                </strong>
                            </div>

                        </div>

                        @if ($apertura->observaciones)
                            <hr>
                            <small class="text-muted d-block">Observaciones del cierre</small>
                            <p class="mb-0">{{ $apertura->observaciones }}</p>
                        @endif

                    @endif

                </div>
            </div>

            {{-- Resumen general --}}
            <h6 class="mb-3">
                <i class="bx bx-bar-chart-alt-2 me-1"></i>
                Resumen general de movimientos
            </h6>

            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="card bg-label-success h-100">
                        <div class="card-body">
                            <small class="d-block">Total de ingresos</small>
                            <h4 class="mb-0 text-success">
                                $ {{ number_format($totalIngresos, 2, ',', '.') }}
                            </h4>
                            <small>Todos los medios de pago</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-label-danger h-100">
                        <div class="card-body">
                            <small class="d-block">Total de egresos</small>
                            <h4 class="mb-0 text-danger">
                                $ {{ number_format($totalEgresos, 2, ',', '.') }}
                            </h4>
                            <small>Todos los medios de pago</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-label-info h-100">
                        <div class="card-body">
                            <small class="d-block">Saldo neto de movimientos</small>
                            <h4 class="mb-0 text-info">
                                $ {{ number_format($saldoMovimientos, 2, ',', '.') }}
                            </h4>
                            <small>Ingresos menos egresos</small>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Recaudación efectiva --}}
            <div class="card border-success shadow-sm mb-4">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">

                        <div>
                            <h6 class="mb-1 text-success">
                                <i class="bx bx-wallet me-1"></i>
                                Recaudación de esta apertura
                            </h6>

                            <small class="text-muted">
                                Dinero efectivamente recibido y registrado en los movimientos de caja.
                            </small>
                        </div>

                        <div class="text-end">
                            <small class="text-muted d-block">Total cobrado</small>

                            <h3 class="mb-0 text-success">
                                $ {{ number_format($totalCobrado, 2, ',', '.') }}
                            </h3>
                        </div>

                    </div>

                    <hr>

                    <div class="row g-3">

                        <div class="col-md-4">
                            <div class="p-3 rounded bg-label-success h-100">
                                <small class="d-block mb-2">
                                    <i class="bx bx-money me-1"></i>
                                    Efectivo cobrado
                                </small>

                                <h5 class="mb-0 text-success">
                                    $ {{ number_format($resumenMedios['efectivo']['ingresos'], 2, ',', '.') }}
                                </h5>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded bg-label-info h-100">
                                <small class="d-block mb-2">
                                    <i class="bx bx-transfer me-1"></i>
                                    Transferencias cobradas
                                </small>

                                <h5 class="mb-0 text-info">
                                    $ {{ number_format($resumenMedios['transferencia']['ingresos'], 2, ',', '.') }}
                                </h5>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded bg-label-primary h-100">
                                <small class="d-block mb-2">
                                    <i class="bx bx-credit-card me-1"></i>
                                    Tarjetas cobradas
                                </small>

                                <h5 class="mb-0 text-primary">
                                    $ {{ number_format($resumenMedios['tarjeta']['ingresos'], 2, ',', '.') }}
                                </h5>
                            </div>
                        </div>

                    </div>

                </div>
            </div>

            {{-- Resumen de ventas --}}
            <h6 class="mb-3">
                <i class="bx bx-shopping-bag me-1"></i>
                Resumen de ventas de esta apertura
            </h6>

            <div class="row g-3 mb-3">

                <div class="col-md-4">
                    <div class="card bg-label-primary h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <small>Total vendido</small>
                                <i class="bx bx-cart fs-3 text-primary"></i>
                            </div>

                            <h4 class="mb-1 text-primary">
                                $ {{ number_format($totalVendidoBruto, 2, ',', '.') }}
                            </h4>

                            <small>Incluye las ventas posteriormente anuladas.</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-label-danger h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <small>Ventas anuladas</small>
                                <i class="bx bx-x-circle fs-3 text-danger"></i>
                            </div>

                            <h4 class="mb-1 text-danger">
                                $ {{ number_format($totalVentasAnuladas, 2, ',', '.') }}
                            </h4>

                            <small>Importe de ventas que fueron anuladas.</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-label-success h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <small>Ventas netas</small>
                                <i class="bx bx-check-circle fs-3 text-success"></i>
                            </div>

                            <h4 class="mb-1 text-success">
                                $ {{ number_format($totalVendidoNeto, 2, ',', '.') }}
                            </h4>

                            <small>Ventas que permanecen confirmadas.</small>
                        </div>
                    </div>
                </div>

            </div>

            <div class="alert alert-info mb-4">
                <i class="bx bx-info-circle me-1"></i>
                <strong>Importante:</strong>
                el total vendido contempla las ventas realizadas durante esta apertura,
                incluso aquellas que quedaron pendientes de cobro.
                Los cobros recibidos se reflejan en los movimientos de caja y pueden
                corresponder a ventas de aperturas anteriores.
            </div>

            {{-- Resumen por medio de pago --}}
            <h6 class="mb-3">
                <i class="bx bx-wallet me-1"></i>
                Resumen por medio de pago
            </h6>

            <div class="row g-3 mb-4">

                @foreach ($mediosPago as $medio => $datos)
                    <div class="col-lg-4 col-md-6">

                        <div class="card border h-100">

                            <div class="card-header d-flex align-items-center gap-2 py-3">

                                <div class="avatar">
                                    <span class="avatar-initial rounded bg-label-{{ $datos['color'] }}">
                                        <i class="bx {{ $datos['icono'] }} fs-4"></i>
                                    </span>
                                </div>

                                <div>
                                    <h6 class="mb-0">{{ $datos['nombre'] }}</h6>
                                    <small class="text-muted">
                                        {{ $datos['descripcion'] }}
                                    </small>
                                </div>

                            </div>

                            <div class="card-body">

                                <div class="d-flex justify-content-between mb-3">
                                    <span class="text-muted">Ingresos</span>
                                    <strong class="text-success">
                                        + $ {{ number_format($resumenMedios[$medio]['ingresos'], 2, ',', '.') }}
                                    </strong>
                                </div>

                                <div class="d-flex justify-content-between mb-3">
                                    <span class="text-muted">Egresos</span>
                                    <strong class="text-danger">
                                        - $ {{ number_format($resumenMedios[$medio]['egresos'], 2, ',', '.') }}
                                    </strong>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-between align-items-center">
                                    <strong>Saldo neto</strong>
                                    <h5
                                        class="mb-0 {{ $resumenMedios[$medio]['saldo'] < 0 ? 'text-danger' : 'text-success' }}">
                                        $ {{ number_format($resumenMedios[$medio]['saldo'], 2, ',', '.') }}
                                    </h5>
                                </div>

                            </div>

                        </div>

                    </div>
                @endforeach
            </div>

            {{-- Efectivo esperado en caja --}}
            <div class="row mb-4">
                <div class="col-md-5 col-lg-4">

                    <div class="card h-100 border-0 shadow"
                        style="background: linear-gradient(135deg, #263449, #405878);">

                        <div class="card-body p-4">

                            <div class="d-flex justify-content-between align-items-center mb-3">

                                <div>
                                    <small class="text-white opacity-75 d-block">
                                        RESULTADO DEL ARQUEO
                                    </small>

                                    <h6 class="text-white mb-0 mt-1">
                                        Efectivo esperado en caja
                                    </h6>
                                </div>

                                <div class="avatar">
                                    <span class="avatar-initial rounded-circle bg-white text-dark">
                                        <i class="bx bx-wallet fs-3"></i>
                                    </span>
                                </div>

                            </div>

                            <h2 class="text-white fw-bold mb-2">
                                $ {{ number_format($efectivoEsperado, 2, ',', '.') }}
                            </h2>

                            <div class="border-top border-white opacity-25 my-3"></div>

                            <small class="text-white opacity-75">
                                <i class="bx bx-info-circle me-1"></i>
                                Monto inicial + ingresos en efectivo - egresos en efectivo.
                            </small>

                        </div>
                    </div>

                </div>
            </div>

            {{-- Aclaración del arqueo --}}
            <div class="alert alert-info mb-4">

                <h6 class="alert-heading mb-2">
                    <i class="bx bx-info-circle me-1"></i>
                    ¿Cómo se interpretan estos importes?
                </h6>

                <p class="mb-2">
                    El resumen general y el resumen por medio de pago incluyen
                    todos los ingresos y egresos registrados.
                </p>

                <ul class="mb-2">
                    <li>
                        <strong>Efectivo:</strong> dinero físico que debería haber en el cajón.
                    </li>
                    <li>
                        <strong>Transferencias:</strong> operaciones realizadas mediante transferencias bancarias.
                    </li>
                    <li>
                        <strong>Tarjetas:</strong> operaciones realizadas mediante tarjetas de pago.
                    </li>
                </ul>

                <p class="mb-0">
                    <strong>Importante:</strong> el arqueo de caja considera únicamente
                    el monto inicial más los ingresos en efectivo menos los egresos en efectivo.
                    Las transferencias y tarjetas no forman parte del dinero físico contado.
                </p>

            </div>

            {{-- Tabla de movimientos --}}
            <h6 class="mb-3">
                <i class="bx bx-transfer-alt me-1"></i>
                Detalle de movimientos
            </h6>

            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Concepto</th>
                            <th>Medio de pago</th>
                            <th class="text-end">Importe</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($movimientos as $movimiento)
                            <tr>

                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    {{ $movimiento->created_at->format('d/m/Y H:i') }}
                                </td>

                                <td>
                                    @if ($movimiento->tipo === 'ingreso')
                                        <span class="badge bg-label-success">
                                            <i class="bx bx-plus-circle me-1"></i>
                                            Ingreso
                                        </span>
                                    @else
                                        <span class="badge bg-label-danger">
                                            <i class="bx bx-minus-circle me-1"></i>
                                            Egreso
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <strong>{{ $movimiento->concepto }}</strong>
                                </td>

                                <td>
                                    @switch($movimiento->medio_pago)
                                        @case('efectivo')
                                            <span class="badge bg-label-success">
                                                <i class="bx bx-money me-1"></i>
                                                Efectivo
                                            </span>
                                        @break

                                        @case('transferencia')
                                            <span class="badge bg-label-info">
                                                <i class="bx bx-transfer me-1"></i>
                                                Transferencia
                                            </span>
                                        @break

                                        @case('tarjeta')
                                            <span class="badge bg-label-primary">
                                                <i class="bx bx-credit-card me-1"></i>
                                                Tarjeta
                                            </span>
                                        @break

                                        @default
                                            {{ $movimiento->medio_pago ?? 'No especificado' }}
                                    @endswitch
                                </td>

                                <td class="text-end">
                                    <strong
                                        class="{{ $movimiento->tipo === 'ingreso' ? 'text-success' : 'text-danger' }}">
                                        {{ $movimiento->tipo === 'ingreso' ? '+' : '-' }}
                                        $ {{ number_format($movimiento->monto, 2, ',', '.') }}
                                    </strong>
                                </td>

                                <td>
                                    {{ $movimiento->observaciones ?? '-' }}
                                </td>

                            </tr>

                            @empty

                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="bx bx-info-circle fs-3 d-block mb-2"></i>
                                        Esta apertura no tiene movimientos registrados.
                                    </td>
                                </tr>
                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    @endsection
