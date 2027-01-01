@extends('layouts.admin')

@section('title', 'Cuenta Corriente')

@section('content')

    @if (!$cliente->es_consumidor_final)

        <div class="card shadow-sm mb-4">

            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Cuenta corriente del cliente</h5>
                    <small class="text-muted">
                        Historial de ventas y saldos pendientes
                    </small>
                </div>

                <span class="badge bg-label-primary">
                    {{ $cliente->nombre }}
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

            {{-- Registrar pago de cuenta corriente --}}
            @if ($saldoCuenta > 0)
                <hr class="m-0" />

                <div class="card-header py-3">
                    <h5 class="mb-0">Registrar pago de cuenta corriente</h5>
                    <small class="text-muted">
                        El importe ingresado se distribuirá entre las deudas más antiguas del cliente.
                        Podés registrar un pago parcial o cancelar el total pendiente.
                    </small>
                </div>

                <div class="card-body">
                    <form action="{{ route('ventas.saldar-cuenta', $cliente) }}" method="POST" class="form-pagos"
                        data-saldo="{{ number_format($saldoCuenta, 2, '.', '') }}">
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
                                    <button type="button" class="btn btn-outline-danger btn-sm w-100 quitar-pago" disabled>
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm completar-saldo">
                                <i class="bx bx-check-circle me-1"></i> Completar deuda pendiente
                            </button>

                            <div class="text-end">
                                <small class="text-muted d-block">Deuda pendiente</small>
                                <h5 class="text-danger mb-0">
                                    ${{ number_format($saldoCuenta, 2, ',', '.') }}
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

            <hr class="m-0" />

            {{-- Filtros del historial --}}
            <div class="card-body border-top">
                <form method="GET" action="{{ route('ventas.cuenta-corriente', $cliente) }}" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="desde" class="form-label">Desde</label>
                        <input type="date" id="desde" name="desde" class="form-control"
                            value="{{ $filtros['desde'] ?? '' }}">
                    </div>
                    <div class="col-md-4">
                        <label for="hasta" class="form-label">Hasta</label>
                        <input type="date" id="hasta" name="hasta" class="form-control"
                            value="{{ $filtros['hasta'] ?? '' }}">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-filter-alt me-1"></i> Filtrar
                        </button>
                        <a href="{{ route('ventas.cuenta-corriente', $cliente) }}" class="btn btn-outline-secondary">
                            Limpiar
                        </a>
                    </div>
                </form>
                <small class="text-muted d-block mt-2">
                    Los filtros afectan el historial; el resumen superior siempre muestra la deuda total del cliente.
                </small>
            </div>

            {{-- Historial de ventas --}}
            <div class="card-header py-3">
                <h6 class="mb-0">Historial de movimientos por venta</h6>
                <small class="text-muted">
                    Se incluyen operaciones de todas las sucursales. Podés desplegar cada venta para consultar sus pagos.
                </small>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">

                    <thead>
                        <tr>
                            <th>Comprobante</th>
                            <th>Fecha</th>
                            <th>Sucursal</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Abonado</th>
                            <th class="text-end">Saldo</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Detalle</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($ventasCliente as $ventaCliente)
                            @php
                                $abonado = $ventaCliente->pagos->sum('monto');
                                $saldo = round($ventaCliente->total - $abonado, 2);
                                $detalleId = 'detalle-pagos-' . $ventaCliente->id;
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

                                <td>
                                    <span class="badge bg-label-secondary">
                                        {{ $ventaCliente->sucursal?->nombre ?? 'Sucursal no disponible' }}
                                    </span>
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
                                    <button class="btn btn-sm btn-icon btn-outline-primary" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#{{ $detalleId }}"
                                        aria-expanded="false" aria-controls="{{ $detalleId }}"
                                        title="Ver detalle de pagos">
                                        <i class="bx bx-list-ul"></i>
                                    </button>

                                    <a href="{{ route('ventas.show', $ventaCliente) }}"
                                        class="btn btn-sm btn-icon btn-outline-secondary" title="Ver venta">
                                        <i class="bx bx-show"></i>
                                    </a>
                                </td>
                            </tr>

                            {{-- Detalle desplegable de pagos --}}
                            <tr class="collapse" id="{{ $detalleId }}">
                                <td colspan="8" class="bg-light p-3">

                                    <div class="card border shadow-none mb-0">
                                        <div class="card-header py-2">
                                            <strong>
                                                <i class="bx bx-money me-1"></i>
                                                Pagos de {{ $ventaCliente->numero }}
                                            </strong>
                                        </div>

                                        <div class="card-body p-0">

                                            @if ($ventaCliente->pagos->isNotEmpty())
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Fecha</th>
                                                                <th>Medio de pago</th>
                                                                <th>N.º de cobro</th>
                                                                <th>Sucursal que cobró</th>
                                                                <th class="text-end">Importe</th>
                                                            </tr>
                                                        </thead>

                                                        <tbody>
                                                            @foreach ($ventaCliente->pagos as $pago)
                                                                <tr>
                                                                    <td>
                                                                        {{ \Carbon\Carbon::parse($pago->fecha)->format('d/m/Y') }}
                                                                    </td>

                                                                    <td>
                                                                        @if ($pago->medio_pago === 'efectivo')
                                                                            <span
                                                                                class="badge bg-label-success">Efectivo</span>
                                                                        @elseif ($pago->medio_pago === 'transferencia')
                                                                            <span
                                                                                class="badge bg-label-info">Transferencia</span>
                                                                        @elseif ($pago->medio_pago === 'tarjeta')
                                                                            <span
                                                                                class="badge bg-label-primary">Tarjeta</span>
                                                                        @else
                                                                            {{ ucfirst($pago->medio_pago) }}
                                                                        @endif
                                                                    </td>

                                                                    <td>
                                                                        {{ $pago->cobro?->numero ?? 'Pago inicial' }}
                                                                    </td>

                                                                    <td>
                                                                        {{ $pago->cobro?->sucursal?->nombre ?? $ventaCliente->sucursal?->nombre ?? '—' }}
                                                                    </td>

                                                                    <td class="text-end fw-semibold">
                                                                        ${{ number_format($pago->monto, 2, ',', '.') }}
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>

                                                        <tfoot>
                                                            <tr>
                                                                <th colspan="4" class="text-end">Total abonado</th>
                                                                <th class="text-end text-success">
                                                                    ${{ number_format($abonado, 2, ',', '.') }}
                                                                </th>
                                                            </tr>
                                                        </tfoot>
                                                    </table>
                                                </div>
                                            @else
                                                <div class="p-3 text-muted">
                                                    Esta venta todavía no tiene pagos registrados.
                                                </div>
                                            @endif

                                            <div class="p-3 border-top d-flex justify-content-between flex-wrap gap-2">
                                                <span>
                                                    Total de venta:
                                                    <strong>${{ number_format($ventaCliente->total, 2, ',', '.') }}</strong>
                                                </span>

                                                <span>
                                                    Saldo pendiente:
                                                    <strong class="{{ $saldo > 0 ? 'text-danger' : 'text-success' }}">
                                                        ${{ number_format($saldo, 2, ',', '.') }}
                                                    </strong>
                                                </span>
                                            </div>

                                        </div>
                                    </div>

                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    No hay ventas registradas para este cliente.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>

    @endif

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            document.querySelectorAll('.form-pagos').forEach(function(form) {

                const contenedor = form.querySelector('.contenedor-pagos');
                const botonAgregar = form.querySelector('.agregar-pago');
                const botonCompletar = form.querySelector('.completar-saldo');
                const saldo = parseFloat(form.dataset.saldo);

                let indice = 1;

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

                contenedor.addEventListener('click', function(e) {

                    const boton = e.target.closest('.quitar-pago');

                    if (!boton) return;

                    const filas = contenedor.querySelectorAll('.fila-pago');

                    if (filas.length > 1) {
                        boton.closest('.fila-pago').remove();
                    }

                    actualizarBotonesEliminar();
                });

                botonCompletar.addEventListener('click', function() {

                    const primerImporte = contenedor.querySelector('input[name$="[monto]"]');

                    if (primerImporte) {
                        primerImporte.value = saldo.toFixed(2);
                    }

                    contenedor.querySelectorAll('.fila-pago input[name$="[monto]"]').forEach(
                        function(input, index) {
                            if (index > 0) {
                                input.value = '';
                            }
                        }
                    );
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
