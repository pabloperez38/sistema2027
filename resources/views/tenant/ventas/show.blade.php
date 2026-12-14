@extends('layouts.admin')

@section('title', 'Detalle de Venta')

@section('content')

    <div class="container-xxl flex-grow-1 container-p-y">

        {{-- Encabezado --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Detalle de Venta</h4>
                <p class="text-muted mb-0">
                    Comprobante {{ $venta->numero }}
                </p>
            </div>

            <div class="d-flex gap-2">
                @if ($venta->estado === 'pendiente')
                    <a href="{{ route('ventas.edit', $venta) }}" class="btn btn-primary btn-sm">
                        <i class="bx bx-edit me-1"></i> Editar
                    </a>
                @endif

                <a href="{{ route('ventas.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bx bx-arrow-back me-1"></i> Volver
                </a>
            </div>
        </div>

        {{-- Datos generales --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header py-3">
                <h5 class="mb-0">Información de la venta</h5>
            </div>

            <hr class="m-0" />

            <div class="card-body">
                <div class="row g-3">

                    <div class="col-md-3">
                        <small class="text-muted d-block">Número</small>
                        <span class="badge bg-label-primary fs-6">
                            {{ $venta->numero }}
                        </span>
                    </div>

                    <div class="col-md-3">
                        <small class="text-muted d-block">Fecha</small>
                        <strong>
                            {{ $venta->fecha->format('d/m/Y H:i') }}
                        </strong>
                    </div>

                    <div class="col-md-3">
                        <small class="text-muted d-block">Estado</small>

                        @if ($venta->estado === 'confirmada')
                            <span class="badge bg-label-success">Confirmada</span>
                        @elseif ($venta->estado === 'pendiente')
                            <span class="badge bg-label-warning">Pendiente</span>
                        @else
                            <span class="badge bg-label-danger">Anulada</span>
                        @endif
                    </div>

                    <div class="col-md-3">
                        <small class="text-muted d-block">Cliente</small>
                        <strong>{{ $venta->cliente->nombre }}</strong>

                        @if ($venta->cliente->es_consumidor_final)
                            <span class="badge bg-label-info ms-1">
                                Consumidor Final
                            </span>
                        @endif
                    </div>

                </div>

                @if ($venta->observaciones)
                    <hr>
                    <small class="text-muted d-block">Observaciones</small>
                    <p class="mb-0">{{ $venta->observaciones }}</p>
                @endif
            </div>
        </div>

        {{-- Productos --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header py-3">
                <h5 class="mb-0">Productos vendidos</h5>
            </div>

            <hr class="m-0" />

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-end">Precio unitario</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($venta->detalles as $detalle)
                            <tr>
                                <td>
                                    <strong>
                                        {{ $detalle->producto->nombre ?? 'Producto no disponible' }}
                                    </strong>
                                </td>

                                <td class="text-center">
                                    {{ $detalle->cantidad }}
                                </td>

                                <td class="text-end">
                                    ${{ number_format($detalle->precio_unitario, 2, ',', '.') }}
                                </td>

                                <td class="text-end fw-semibold">
                                    ${{ number_format($detalle->subtotal, 2, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Totales --}}
            <div class="card-body">
                <div class="row justify-content-end">
                    <div class="col-md-5 col-lg-4">

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal:</span>
                            <strong>
                                ${{ number_format($venta->subtotal, 2, ',', '.') }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">
                                Descuento ({{ number_format($venta->descuento_porcentaje, 2, ',', '.') }}%):
                            </span>
                            <span class="text-danger">
                                - ${{ number_format($venta->descuento, 2, ',', '.') }}
                            </span>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Impuestos:</span>
                            <strong>
                                ${{ number_format($venta->impuestos, 2, ',', '.') }}
                            </strong>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between">
                            <h5 class="mb-0">Total:</h5>
                            <h5 class="text-success mb-0">
                                ${{ number_format($venta->total, 2, ',', '.') }}
                            </h5>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- Pagos de esta venta --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Pagos de esta venta</h5>
                <span class="badge bg-label-info">
                    {{ $venta->pagos->count() }} pagos
                </span>
            </div>

            <hr class="m-0" />

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Medio de pago</th>
                            <th class="text-end">Importe aplicado</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($venta->pagos as $pago)
                            <tr>
                                <td>
                                    {{ $pago->fecha->format('d/m/Y H:i') }}
                                </td>

                                <td>
                                    @if ($pago->medio_pago === 'efectivo')
                                        <span class="badge bg-label-success">Efectivo</span>
                                    @elseif ($pago->medio_pago === 'transferencia')
                                        <span class="badge bg-label-info">Transferencia</span>
                                    @else
                                        <span class="badge bg-label-primary">Tarjeta</span>
                                    @endif
                                </td>

                                <td class="text-end fw-semibold">
                                    ${{ number_format($pago->monto, 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    Esta venta todavía no tiene pagos registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-body">
                <div class="row justify-content-end">
                    <div class="col-md-5 col-lg-4">

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total de la venta:</span>
                            <strong>
                                ${{ number_format($venta->total, 2, ',', '.') }}
                            </strong>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total abonado:</span>
                            <strong class="text-success">
                                ${{ number_format($totalPagadoVenta, 2, ',', '.') }}
                            </strong>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Saldo pendiente:</h5>

                            <h5 class="mb-0 {{ $saldoVenta > 0 ? 'text-danger' : 'text-success' }}">
                                ${{ number_format($saldoVenta, 2, ',', '.') }}
                            </h5>
                        </div>

                    </div>
                </div>
            </div>

            {{-- Registrar pago de esta venta --}}
            @if ($venta->estado === 'confirmada' && $saldoVenta > 0)
                <hr class="m-0" />

                <div class="card-header py-3">
                    <h5 class="mb-0">Registrar pago</h5>
                    <small class="text-muted">
                        Registrar un pago parcial o cancelar el saldo de esta venta.
                    </small>
                </div>

                <div class="card-body">
                    <form action="{{ route('ventas.registrar-pago', $venta) }}" method="POST" class="form-pagos"
                        data-saldo="{{ number_format($saldoVenta, 2, '.', '') }}">
                        @csrf

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong>Medios de pago</strong>

                            <button type="button" class="btn btn-outline-primary btn-sm agregar-pago">
                                <i class="bx bx-plus me-1"></i> Agregar medio
                            </button>
                        </div>

                        <div class="contenedor-pagos">
                            <div class="row g-2 align-items-end fila-pago mb-3">
                                <div class="col-md-5">
                                    <label class="form-label">Medio de pago</label>
                                    <select name="pagos[0][medio_pago]" class="form-select" required>
                                        <option value="efectivo">Efectivo</option>
                                        <option value="transferencia">Transferencia</option>
                                        <option value="tarjeta">Tarjeta</option>
                                    </select>
                                </div>

                                <div class="col-md-5">
                                    <label class="form-label">Importe</label>
                                    <input type="number" name="pagos[0][monto]" class="form-control" min="0.01"
                                        step="0.01" max="{{ number_format($saldoVenta, 2, '.', '') }}"
                                        placeholder="0.00" required>
                                </div>

                                <div class="col-md-2">
                                    <button type="button" class="btn btn-outline-danger btn-sm w-100 quitar-pago"
                                        disabled>
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm completar-saldo">
                                <i class="bx bx-check-circle me-1"></i> Saldar deuda
                            </button>

                            <div class="text-end">
                                <small class="text-muted d-block">Saldo a cancelar</small>
                                <h5 class="text-danger mb-0">
                                    ${{ number_format($saldoVenta, 2, ',', '.') }}
                                </h5>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-success">
                                <i class="bx bx-money me-1"></i> Registrar pago
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        {{-- Cuenta corriente del cliente --}}
        @if (!$venta->cliente->es_consumidor_final)

            <div class="card shadow-sm mb-4">

                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">Cuenta corriente del cliente</h5>
                        <small class="text-muted">
                            Historial de ventas y saldos pendientes
                        </small>
                    </div>

                    <span class="badge bg-label-primary">
                        {{ $venta->cliente->nombre }}
                    </span>
                </div>

                <hr class="m-0" />

                {{-- Resumen de cuenta --}}
                <div class="card-body">
                    <div class="row g-3">

                        <div class="col-md-4">
                            <div class="card bg-label-primary h-100">
                                <div class="card-body">
                                    <small class="d-block mb-1">Total de ventas</small>
                                    <h4 class="mb-0">
                                        ${{ number_format($totalVentas, 2, ',', '.') }}
                                    </h4>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card bg-label-success h-100">
                                <div class="card-body">
                                    <small class="d-block mb-1">Total abonado</small>
                                    <h4 class="mb-0">
                                        ${{ number_format($totalPagado, 2, ',', '.') }}
                                    </h4>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card bg-label-danger h-100">
                                <div class="card-body">
                                    <small class="d-block mb-1">Deuda total</small>
                                    <h4 class="mb-0">
                                        ${{ number_format($saldoCuenta, 2, ',', '.') }}
                                    </h4>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Saldar toda la cuenta --}}
                @if ($saldoCuenta > 0)
                    <hr class="m-0" />

                    <div class="card-header py-3">
                        <h5 class="mb-0">Saldar toda la cuenta</h5>
                        <small class="text-muted">
                            El importe se distribuirá entre las deudas más antiguas del cliente.
                        </small>
                    </div>

                    <div class="card-body">
                        <form action="{{ route('ventas.saldar-cuenta', $venta->cliente) }}" method="POST"
                            class="form-pagos" data-saldo="{{ number_format($saldoCuenta, 2, '.', '') }}">
                            @csrf

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <strong>Medios de pago</strong>

                                <button type="button" class="btn btn-outline-primary btn-sm agregar-pago">
                                    <i class="bx bx-plus me-1"></i> Agregar medio
                                </button>
                            </div>

                            <div class="contenedor-pagos">
                                <div class="row g-2 align-items-end fila-pago mb-3">
                                    <div class="col-md-5">
                                        <label class="form-label">Medio de pago</label>
                                        <select name="pagos[0][medio_pago]" class="form-select" required>
                                            <option value="efectivo">Efectivo</option>
                                            <option value="transferencia">Transferencia</option>
                                            <option value="tarjeta">Tarjeta</option>
                                        </select>
                                    </div>

                                    <div class="col-md-5">
                                        <label class="form-label">Importe</label>
                                        <input type="number" name="pagos[0][monto]" class="form-control" min="0.01"
                                            step="0.01" max="{{ number_format($saldoCuenta, 2, '.', '') }}"
                                            placeholder="0.00" required>
                                    </div>

                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-outline-danger btn-sm w-100 quitar-pago"
                                            disabled>
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                                <button type="button" class="btn btn-outline-secondary btn-sm completar-saldo">
                                    <i class="bx bx-check-circle me-1"></i> Completar deuda total
                                </button>

                                <div class="text-end">
                                    <small class="text-muted d-block">Deuda total</small>
                                    <h5 class="text-danger mb-0">
                                        ${{ number_format($saldoCuenta, 2, ',', '.') }}
                                    </h5>
                                </div>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-success">
                                    <i class="bx bx-money me-1"></i> Saldar toda la cuenta
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                <hr class="m-0" />

                {{-- Historial de ventas del cliente --}}
                <div class="card-header py-3">
                    <h6 class="mb-0">Historial de movimientos por venta</h6>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">

                        <thead>
                            <tr>
                                <th>Comprobante</th>
                                <th>Fecha</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Abonado</th>
                                <th class="text-end">Saldo</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Acción</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($ventasCliente as $ventaCliente)
                                @php
                                    $abonado = $ventaCliente->pagos->sum('monto');
                                    $saldo = round($ventaCliente->total - $abonado, 2);
                                @endphp

                                <tr>
                                    <td>
                                        <span class="badge bg-label-primary">
                                            {{ $ventaCliente->numero }}
                                        </span>
                                    </td>

                                    <td>
                                        {{ $ventaCliente->fecha->format('d/m/Y') }}
                                    </td>

                                    <td class="text-end">
                                        ${{ number_format($ventaCliente->total, 2, ',', '.') }}
                                    </td>

                                    <td class="text-end text-success">
                                        ${{ number_format($abonado, 2, ',', '.') }}
                                    </td>

                                    <td class="text-end fw-semibold {{ $saldo > 0 ? 'text-danger' : 'text-success' }}">
                                        ${{ number_format($saldo, 2, ',', '.') }}
                                    </td>

                                    <td class="text-center">
                                        @if ($saldo > 0)
                                            <span class="badge bg-label-warning">Con deuda</span>
                                        @else
                                            <span class="badge bg-label-success">Pagada</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <a href="{{ route('ventas.show', $ventaCliente) }}"
                                            class="btn btn-sm btn-icon btn-outline-primary" title="Ver venta">
                                            <i class="bx bx-show"></i>
                                        </a>
                                    </td>
                                </tr>

                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        No hay ventas registradas para este cliente.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

            </div>

        @endif

    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // Inicializar formularios de pagos
            document.querySelectorAll('.form-pagos').forEach(function(form) {

                const contenedor = form.querySelector('.contenedor-pagos');
                const botonAgregar = form.querySelector('.agregar-pago');
                const botonCompletar = form.querySelector('.completar-saldo');
                const saldo = parseFloat(form.dataset.saldo);

                let indice = 1;

                // Agregar medio de pago
                botonAgregar.addEventListener('click', function() {

                    const fila = document.createElement('div');

                    fila.className = 'row g-2 align-items-end fila-pago mb-3';

                    fila.innerHTML = `
                        <div class="col-md-5">
                            <label class="form-label">Medio de pago</label>
                            <select name="pagos[${indice}][medio_pago]" class="form-select" required>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="tarjeta">Tarjeta</option>
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">Importe</label>
                            <input type="number"
                                name="pagos[${indice}][monto]"
                                class="form-control"
                                min="0.01"
                                step="0.01"
                                max="${saldo.toFixed(2)}"
                                placeholder="0.00"
                                required>
                        </div>

                        <div class="col-md-2">
                            <button type="button" class="btn btn-outline-danger btn-sm w-100 quitar-pago">
                                <i class="bx bx-trash"></i>
                            </button>
                        </div>
                    `;

                    contenedor.appendChild(fila);
                    indice++;

                    actualizarBotonesEliminar();
                });

                // Eliminar medio de pago
                contenedor.addEventListener('click', function(e) {

                    const boton = e.target.closest('.quitar-pago');

                    if (!boton) {
                        return;
                    }

                    const filas = contenedor.querySelectorAll('.fila-pago');

                    if (filas.length > 1) {
                        boton.closest('.fila-pago').remove();
                    }

                    actualizarBotonesEliminar();
                });

                // Completar automáticamente el saldo
                botonCompletar.addEventListener('click', function() {

                    const primerImporte = contenedor.querySelector('input[name$="[monto]"]');

                    if (primerImporte) {
                        primerImporte.value = saldo.toFixed(2);
                    }

                    // Limpiar importes de las demás filas
                    contenedor.querySelectorAll('.fila-pago input[name$="[monto]"]').forEach(
                        function(input, index) {
                            if (index > 0) {
                                input.value = '';
                            }
                        });
                });

                function actualizarBotonesEliminar() {

                    const filas = contenedor.querySelectorAll('.fila-pago');

                    filas.forEach(function(fila) {
                        const boton = fila.querySelector('.quitar-pago');

                        boton.disabled = filas.length === 1;
                    });
                }

            });

        });
    </script>
@endpush
