@extends('layouts.admin')

@section('title', 'Detalle de Compra')

@section('content')

    <div class="card shadow-sm">

        {{-- ENCABEZADO --}}
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">

            <h5 class="mb-0 fw-bold">
                <i class="bx bx-cart-download me-2 text-primary"></i>
                Detalle de Compra #{{ $compra->id }}
            </h5>

            <div class="d-flex gap-2">

                <a href="{{ url('/compras') }}" class="btn btn-outline-secondary">
                    <i class="bx bx-arrow-back me-1"></i> Volver
                </a>

                @if ($compra->estado)
                    <a href="{{ url('/compras/' . $compra->id . '/edit') }}" class="btn btn-warning">
                        <i class="bx bx-edit-alt me-1"></i> Editar
                    </a>
                @endif

            </div>

        </div>

        <hr class="m-0">

        <div class="card-body">

            {{-- ESTADO --}}
            <div class="mb-4">

                @if ($compra->estado)
                    <span class="badge bg-label-success fs-6">
                        <i class="bx bx-check-circle me-1"></i> Compra Confirmada
                    </span>
                @else
                    <span class="badge bg-label-danger fs-6">
                        <i class="bx bx-x-circle me-1"></i> Compra Anulada
                    </span>
                @endif

            </div>

            {{-- DATOS GENERALES --}}
            <h6 class="fw-bold text-primary mb-3">
                <i class="bx bx-info-circle me-1"></i>
                Información General
            </h6>

            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <label class="form-label text-muted">Sucursal de destino</label>
                    <div class="fw-bold">
                        <i class="bx bx-store me-1 text-primary"></i>
                        {{ $compra->sucursal->nombre ?? 'Sin sucursal asignada' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Proveedor</label>
                    <div class="fw-bold">
                        {{ $compra->proveedor->nombre ?? 'Proveedor eliminado' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Fecha</label>
                    <div class="fw-semibold">
                        {{ \Carbon\Carbon::parse($compra->fecha)->format('d/m/Y') }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Comprobante</label>
                    <div class="fw-semibold">
                        @if ($compra->numero_comprobante)
                            {{ $compra->tipo_comprobante }}
                            {{ $compra->numero_comprobante }}
                        @else
                            <span class="text-muted">Sin comprobante</span>
                        @endif
                    </div>
                </div>

            </div>

            <hr>

            {{-- DETALLE DE PRODUCTOS --}}
            <h6 class="fw-bold text-primary mb-3">
                <i class="bx bx-package me-1"></i>
                Productos de la Compra
            </h6>

            <div class="table-responsive mb-4">

                <table class="table table-striped table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Producto</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-end">Precio Unitario</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($compra->detalles as $detalle)
                            <tr>

                                <td class="text-muted">
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <span class="fw-bold">
                                        {{ $detalle->producto->nombre ?? 'Producto eliminado' }}
                                    </span>
                                </td>

                                <td class="text-center">
                                    {{ number_format($detalle->cantidad, 0, ',', '.') }}
                                </td>

                                <td class="text-end">
                                    $ {{ number_format($detalle->precio_unitario, 2, ',', '.') }}
                                </td>

                                <td class="text-end fw-bold">
                                    $ {{ number_format($detalle->subtotal, 2, ',', '.') }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No hay productos registrados en esta compra.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            <hr>

            {{-- RESUMEN ECONÓMICO --}}
            <div class="row justify-content-end">

                <div class="col-md-5 col-lg-4">

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal:</span>
                        <span class="fw-semibold">
                            $ {{ number_format($compra->subtotal, 2, ',', '.') }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Descuento:</span>
                        <span class="fw-semibold text-danger">
                            - $ {{ number_format($compra->descuento, 2, ',', '.') }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Impuestos:</span>
                        <span class="fw-semibold">
                            $ {{ number_format($compra->impuestos, 2, ',', '.') }}
                        </span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold fs-5">TOTAL:</span>
                        <span class="fw-bold text-success fs-4">
                            $ {{ number_format($compra->total, 2, ',', '.') }}
                        </span>
                    </div>

                </div>

            </div>


            @if ($compra->gestionar_pagos)
                <hr>
                <h6 class="fw-bold text-primary mb-3"><i class="bx bx-wallet me-1"></i> Pagos y saldo de la compra</h6>
                @php
                    $totalPagado = (float) $compra->pagos->sum('monto');
                    $totalCreditoAplicado = (float) $compra->aplicacionesCredito->sum('monto');
                    $saldoPendiente = max(0, round((float) $compra->total - $totalPagado - $totalCreditoAplicado, 2));
                @endphp
                <div class="row g-3 mb-4">
                    <div class="col-md-3"><div class="border rounded p-3"><small class="text-muted">Total de compra</small><div class="fs-5 fw-bold">$ {{ number_format($compra->total, 2, ',', '.') }}</div></div></div>
                    <div class="col-md-3"><div class="border rounded p-3"><small class="text-muted">Total pagado</small><div class="fs-5 fw-bold text-success">$ {{ number_format($totalPagado, 2, ',', '.') }}</div></div></div>
                    <div class="col-md-3"><div class="border rounded p-3"><small class="text-muted">Crédito aplicado</small><div class="fs-5 fw-bold text-info">$ {{ number_format($totalCreditoAplicado, 2, ',', '.') }}</div></div></div>
                    <div class="col-md-3"><div class="border rounded p-3"><small class="text-muted">Saldo pendiente</small><div class="fs-5 fw-bold {{ $saldoPendiente > 0 ? 'text-danger' : 'text-success' }}">$ {{ number_format($saldoPendiente, 2, ',', '.') }}</div></div></div>
                </div>

                @if ($compra->estado && $saldoPendiente > 0)
                    <div class="card border mb-4">
                        <div class="card-body">
                            <h6 class="fw-bold">Registrar pago</h6>
                            @if (!$apertura)
                                <div class="alert alert-warning mb-0">Para registrar un pago debe haber una caja abierta en esta sucursal.</div>
                            @else
                                <form method="POST" action="{{ route('compras.pagar', $compra) }}">
                                    @csrf
                                    <div class="row g-3">
                                        <div class="col-md-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" value="{{ old('fecha', now()->toDateString()) }}" required></div>
                                        <div class="col-md-3"><label class="form-label">Medio de pago</label><select name="medio_pago" class="form-select" required><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option><option value="tarjeta">Tarjeta</option></select></div>
                                        <div class="col-md-3"><label class="form-label">Importe</label><input type="number" name="monto" class="form-control" min="0.01" max="{{ number_format($saldoPendiente, 2, '.', '') }}" step="0.01" required></div>
                                        <div class="col-md-3"><label class="form-label">Observaciones</label><input type="text" name="observaciones" class="form-control" maxlength="1000"></div>
                                    </div>
                                    <button class="btn btn-primary mt-3" type="submit"><i class="bx bx-check me-1"></i> Registrar pago</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="table-responsive mb-4">
                    <table class="table table-sm table-striped align-middle">
                        <thead><tr><th>Fecha</th><th>Medio</th><th class="text-end">Importe</th><th>Observaciones</th><th>Caja / sucursal</th></tr></thead>
                        <tbody>
                            @forelse ($compra->pagos as $pago)
                                <tr>
                                    <td>{{ $pago->fecha->format('d/m/Y') }}</td>
                                    <td>{{ ucfirst($pago->medio_pago) }}</td>
                                    <td class="text-end">$ {{ number_format($pago->monto, 2, ',', '.') }}</td>
                                    <td>{{ $pago->observaciones ?: '—' }}</td>
                                    <td>{{ $pago->apertura?->caja?->nombre ?? 'Caja' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Todavía no se registraron pagos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($compra->estado && $saldoPendiente > 0 && $creditosDisponibles->isNotEmpty())
                    <div class="card border mb-4"><div class="card-body">
                        <h6 class="fw-bold">Aplicar crédito del proveedor</h6>
                        <p class="text-muted small">Reduce la deuda sin generar movimientos de caja.</p>
                        <form method="POST" action="{{ route('compras.aplicar-credito', $compra) }}">@csrf
                            <div class="row g-3">
                                <div class="col-md-5"><label class="form-label">Crédito disponible</label><select name="proveedor_credito_id" class="form-select" required><option value="">Seleccionar crédito</option>@foreach($creditosDisponibles as $credito)<option value="{{ $credito->id }}">Compra #{{ $credito->compra_id }} — $ {{ number_format($credito->saldo, 2, ',', '.') }}</option>@endforeach</select></div>
                                <div class="col-md-3"><label class="form-label">Importe</label><input type="number" name="monto" class="form-control" min="0.01" max="{{ number_format($saldoPendiente, 2, '.', '') }}" step="0.01" required></div>
                                <div class="col-md-2"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" value="{{ now()->toDateString() }}" required></div>
                                <div class="col-md-2"><label class="form-label">Observaciones</label><input type="text" name="observaciones" class="form-control" maxlength="1000"></div>
                            </div>
                            <button class="btn btn-info mt-3" type="submit">Aplicar crédito</button>
                        </form>
                    </div></div>
                @endif

                @if ($compra->estado && $totalPagado > 0 && !$compra->devolucion && $compra->aplicacionesCredito->isEmpty())
                    <div class="card border-danger mb-4"><div class="card-body">
                        <h6 class="fw-bold text-danger">Anular compra con pagos registrados</h6>
                        <p class="small text-muted">Dinero devuelto más crédito a favor debe sumar exactamente el total pagado: <strong>$ {{ number_format($totalPagado, 2, ',', '.') }}</strong>.</p>
                        @if (!$apertura)<div class="alert alert-warning">No hay caja abierta. Podés registrar el total como crédito a favor o abrir la caja para devolver dinero.</div>@endif
                        <form method="POST" action="{{ route('compras.anular-con-devolucion', $compra) }}">@csrf
                            <div class="row g-3">
                                <div class="col-md-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" value="{{ now()->toDateString() }}" required></div>
                                <div class="col-md-3"><label class="form-label">Dinero devuelto</label><input type="number" name="monto_devuelto" class="form-control" min="0" max="{{ number_format($totalPagado, 2, '.', '') }}" step="0.01" value="{{ number_format($totalPagado, 2, '.', '') }}" required></div>
                                <div class="col-md-3"><label class="form-label">Crédito a favor</label><input type="number" name="credito_generado" class="form-control" min="0" max="{{ number_format($totalPagado, 2, '.', '') }}" step="0.01" value="0.00" required></div>
                                <div class="col-md-3"><label class="form-label">Medio de devolución</label><select name="medio_pago" class="form-select"><option value="">No corresponde</option><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option><option value="tarjeta">Tarjeta</option></select></div>
                                <div class="col-12"><label class="form-label">Observaciones</label><input type="text" name="observaciones" class="form-control" maxlength="1000"></div>
                            </div>
                            <button class="btn btn-danger mt-3" type="submit">Registrar devolución y anular compra</button>
                            @if(!$apertura)<small class="text-muted d-block mt-2">Para devolver todo como crédito, ingresá el total en Crédito a favor y 0 en Dinero devuelto.</small>@endif
                        </form>
                    </div></div>
                @endif

                @if ($compra->estado && $compra->aplicacionesCredito->isNotEmpty())
                    <div class="alert alert-warning">Esta compra tiene créditos de proveedor aplicados. Para anularla primero debe revertirse esa compensación.</div>
                @endif

                @if ($compra->devolucion)
                    <div class="alert alert-secondary"><strong>Devolución registrada:</strong>
                        Dinero devuelto $ {{ number_format($compra->devolucion->monto_devuelto, 2, ',', '.') }}.
                        Crédito generado $ {{ number_format($compra->devolucion->credito_generado, 2, ',', '.') }}.
                        @if($compra->devolucion->apertura) Movimiento de caja en apertura #{{ $compra->devolucion->caja_apertura_id }}.
                        @else No se generó movimiento de caja. @endif
                    </div>
                @endif

                @if ($compra->aplicacionesCredito->isNotEmpty())
                    <h6 class="fw-bold">Créditos aplicados a esta compra</h6>
                    <div class="table-responsive mb-4"><table class="table table-sm"><thead><tr><th>Crédito origen</th><th>Fecha</th><th class="text-end">Importe</th></tr></thead><tbody>
                        @foreach($compra->aplicacionesCredito as $aplicacion)
                            <tr><td>Compra #{{ $aplicacion->credito->compra_id }}</td><td>{{ $aplicacion->fecha->format('d/m/Y') }}</td><td class="text-end">$ {{ number_format($aplicacion->monto, 2, ',', '.') }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                @endif
            @else
                <hr>
                <div class="alert alert-secondary mb-0">Compra histórica anterior al seguimiento de cuentas por pagar. No genera saldo ni movimientos retroactivos.</div>
            @endif

            {{-- OBSERVACIONES --}}
            @if ($compra->observaciones)
                <hr>

                <h6 class="fw-bold text-primary mb-2">
                    <i class="bx bx-note me-1"></i>
                    Observaciones
                </h6>

                <div class="bg-lighter rounded p-3">
                    {{ $compra->observaciones }}
                </div>
            @endif

        </div>

        <div class="card-footer text-muted small">
            Compra registrada el
            {{ $compra->created_at->format('d/m/Y H:i') }}
        </div>

    </div>

@endsection
