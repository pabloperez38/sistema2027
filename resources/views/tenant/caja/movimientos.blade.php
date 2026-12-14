@extends('layouts.admin')

@section('title', 'Movimientos de Caja')

@section('content')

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

        <hr class="m-0" />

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

            {{-- Resumen de movimientos --}}
            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <div class="card bg-label-success h-100">
                        <div class="card-body">
                            <small class="d-block">Total de ingresos</small>
                            <h4 class="mb-0 text-success">
                                $ {{ number_format($totalIngresos, 2, ',', '.') }}
                            </h4>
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
                        </div>
                    </div>
                </div>

            </div>

            <div class="alert alert-info">
                <i class="bx bx-info-circle me-1"></i>
                Los totales incluyen todos los medios de pago registrados.
                El arqueo de efectivo se calcula exclusivamente con los movimientos
                realizados en efectivo.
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

                        @forelse($movimientos as $movimiento)
                            <tr>

                                <td>
                                    {{ $loop->iteration }}
                                </td>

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
                                            <span class="badge bg-label-success">Efectivo</span>
                                        @break

                                        @case('transferencia')
                                            <span class="badge bg-label-info">Transferencia</span>
                                        @break

                                        @case('tarjeta')
                                            <span class="badge bg-label-primary">Tarjeta</span>
                                        @break

                                        @default
                                            {{ $movimiento->medio_pago ?? '-' }}
                                    @endswitch
                                </td>

                                <td class="text-end">
                                    <strong class="{{ $movimiento->tipo === 'ingreso' ? 'text-success' : 'text-danger' }}">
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
