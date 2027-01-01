@extends('layouts.admin')

@section('title', 'Detalle de Venta')

@section('content')


    {{-- Encabezado --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Detalle de Venta</h4>
            <p class="text-muted mb-0">
                Comprobante {{ $venta->numero }}
            </p>
        </div>

        <div class="d-flex gap-2">

            @if ($venta->estado === 'confirmada' && $puedeOperarVenta)
                <form action="{{ route('ventas.anular', $venta) }}" method="POST" class="form-anular">

                    @csrf
                    @method('PATCH')

                    <button type="button" class="btn btn-outline-danger btn-sm btn-anular">
                        <i class="bx bx-x-circle me-1"></i>
                        Anular venta
                    </button>
                </form>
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
                    <small class="text-muted d-block">Sucursal de origen</small>
                    <strong>{{ $venta->sucursal?->nombre ?? 'No disponible' }}</strong>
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

                    @if ($venta->cliente->tipo_documento && $venta->cliente->numero_documento)
                        <small class="d-block text-muted mt-1">
                            {{ $venta->cliente->tipo_documento }}:
                            {{ $venta->cliente->numero_documento }}
                        </small>
                    @else
                        <small class="d-block text-muted mt-1">
                            Sin documento informado
                        </small>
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

    {{-- Comprobante fiscal ARCA --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Comprobante fiscal</h5>
            @if ($venta->comprobantesFiscales->isNotEmpty())
                @php($comprobanteFiscal = $venta->comprobantesFiscales->first())
                <span class="badge {{ $comprobanteFiscal->estado === 'autorizado' ? 'bg-label-success' : 'bg-label-warning' }}">
                    {{ ucfirst($comprobanteFiscal->estado) }}
                </span>
            @else
                <span class="badge bg-label-secondary">Sin preparar</span>
            @endif
        </div>
        <div class="card-body">
            @if ($venta->comprobantesFiscales->isNotEmpty())
                <div class="row g-3">
                    <div class="col-md-3">
                        <small class="text-muted d-block">Tipo</small>
                        <strong>
                            {{ $comprobanteFiscal->tipo_comprobante === 11 ? 'Factura C' : 'Comprobante ' . $comprobanteFiscal->tipo_comprobante }}
                        </strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Punto de venta</small>
                        <strong>{{ $comprobanteFiscal->puntoVenta->numero }}</strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Número</small>
                        <strong>{{ $comprobanteFiscal->numero_comprobante ?: 'Aún sin asignar' }}</strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Importe</small>
                        <strong>$ {{ number_format($comprobanteFiscal->importe_total, 2, ',', '.') }}</strong>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('ventas.comprobantes-fiscales.preview', $comprobanteFiscal) }}"
                        target="_blank" rel="noopener"
                        class="btn btn-outline-primary">
                        <i class="bx bx-file me-1"></i> Ver previsualización
                    </a>
                </div>

                @if (in_array($comprobanteFiscal->estado, ['pendiente', 'indeterminado'], true))
                    <div class="alert alert-info mt-3">
                        @if ($comprobanteFiscal->estado === 'indeterminado')
                            ARCA no confirmó el resultado de un intento anterior. Reintentá sobre este mismo comprobante para que el SDK concilie la operación con la misma clave de idempotencia.
                        @else
                            El comprobante está preparado y todavía no fue enviado a ARCA.
                        @endif
                    </div>

                    @if ($puedeOperarVenta)
                        <form method="POST" action="{{ route('ventas.comprobantes-fiscales.emitir', $comprobanteFiscal) }}"
                            onsubmit="return confirm('¿Enviar esta Factura C a ARCA en ambiente de homologación?');">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="bx bx-send me-1"></i> Emitir factura en homologación
                            </button>
                        </form>
                    @endif
                @elseif ($comprobanteFiscal->estado === 'rechazado' || $comprobanteFiscal->estado === 'conflicto')
                    <div class="alert alert-danger mt-3 mb-0">
                        <strong>La emisión requiere revisión.</strong>
                        {{ $comprobanteFiscal->observaciones_arca }}
                    </div>
                @elseif ($comprobanteFiscal->cae)
                    <hr>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <small class="text-muted d-block">CAE</small>
                            <strong>{{ $comprobanteFiscal->cae }}</strong>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">Vencimiento del CAE</small>
                            <strong>{{ $comprobanteFiscal->cae_vencimiento?->format('d/m/Y') }}</strong>
                        </div>
                    </div>
                @endif
            @elseif ($venta->estado === 'confirmada')
                <p class="text-muted">
                    Podés preparar una Factura C para esta venta. Esta acción valida los datos y guarda una previsualización; no emite ni autoriza el comprobante.
                </p>
                @if ($puedeOperarVenta)
                    <form method="POST" action="{{ route('ventas.comprobantes-fiscales.store', $venta) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="bx bx-file me-1"></i> Preparar comprobante fiscal
                        </button>
                    </form>
                @else
                    <small class="text-muted">La emisión se administra desde la sucursal de origen.</small>
                @endif
            @else
                <p class="text-muted mb-0">No se puede preparar un comprobante para una venta anulada.</p>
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
                                    {{ $detalle->producto_nombre ?: ($detalle->producto->nombre ?? 'Producto no disponible') }}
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
                        <th>Sucursal que cobró</th>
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

                            <td>
                                {{ $pago->cobro?->sucursal?->nombre ?? $venta->sucursal?->nombre ?? '—' }}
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
                                    step="0.01" max="{{ number_format($saldoVenta, 2, '.', '') }}" placeholder="0.00"
                                    required>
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
    <script>
        document.querySelectorAll('.btn-anular').forEach(button => {
            button.addEventListener('click', function() {

                const form = this.closest('form');

                Swal.fire({
                    title: '¿Anular esta venta?',
                    text: 'Se recuperará el stock y se registrarán las devoluciones del dinero abonado. Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ff3e1d',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, anular venta',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });

            });
        });
    </script>
@endpush
