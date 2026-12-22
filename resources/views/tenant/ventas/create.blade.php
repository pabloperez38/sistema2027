@extends('layouts.admin')

@section('title', 'Registrar Venta')

@section('content')
    @php
        $detallesOld = old('detalles', [
            [
                'producto_id' => '',
                'cantidad' => '1',
                'precio_unitario' => '',
            ],
        ]);

        $pagosOld = old('pagos', []);
    @endphp

    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">

                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-cart-add me-2 text-primary"></i>
                        Registrar Nueva Venta
                    </h5>

                    <a href="{{ url('/ventas') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver a Ventas
                    </a>
                </div>

                <hr class="m-0" />

                <div class="card-body pt-4">

                    <form action="{{ url('/ventas') }}" method="POST">
                        @csrf

                        <!-- Datos generales -->
                        <div class="card bg-lighter border-0 p-3 mb-4">
                            <h6 class="fw-bold mb-3 text-secondary">
                                <i class="bx bx-info-circle me-1"></i>
                                Información General
                            </h6>

                            <div class="row g-3">

                                <div class="col-md-8">
                                    <label class="form-label" for="cliente_id">
                                        Cliente <span class="text-danger">*</span>
                                    </label>

                                    <div class="input-group input-group-merge">
                                        <span class="input-group-text">
                                            <i class="bx bx-user"></i>
                                        </span>

                                        <select class="form-select @error('cliente_id') is-invalid @enderror"
                                            id="cliente_id" name="cliente_id" required>

                                            @foreach ($clientes as $cliente)
                                                <option value="{{ $cliente->id }}"
                                                    data-consumidor-final="{{ $cliente->es_consumidor_final ? '1' : '0' }}"
                                                    data-lista-precio="{{ $cliente->lista_precio_id ?? $listaPredeterminadaId }}"
                                                    {{ old('cliente_id', $cliente->es_consumidor_final ? $cliente->id : '') == $cliente->id ? 'selected' : '' }}>

                                                    {{ $cliente->nombre }}

                                                    @if ($cliente->es_consumidor_final)
                                                        (Consumidor Final)
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @error('cliente_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror

                                    @if ($clientes->isEmpty())
                                        <small class="text-warning d-block mt-1">
                                            <i class="bx bx-info-circle"></i>
                                            No hay clientes registrados.
                                            <a href="{{ url('/clientes/create') }}" target="_blank">
                                                Crear cliente
                                            </a>.
                                        </small>
                                    @endif
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="fecha">
                                        Fecha <span class="text-danger">*</span>
                                    </label>

                                    <div class="input-group input-group-merge">
                                        <span class="input-group-text">
                                            <i class="bx bx-calendar"></i>
                                        </span>

                                        <input type="datetime-local"
                                            class="form-control @error('fecha') is-invalid @enderror" id="fecha"
                                            name="fecha" value="{{ old('fecha', now()->format('Y-m-d\TH:i')) }}"
                                            required />
                                    </div>

                                    @error('fecha')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                            </div>
                        </div>

                        <!-- Detalle de productos -->
                        <div class="card border shadow-none mb-4">

                            <div class="card-header d-flex justify-content-between align-items-center py-3">
                                <h6 class="mb-0 fw-bold">
                                    <i class="bx bx-package me-1 text-primary"></i>
                                    Productos de la Venta
                                </h6>

                                <button type="button" class="btn btn-sm btn-primary" id="btnAgregarProducto">
                                    <i class="bx bx-plus me-1"></i> Agregar Producto
                                </button>
                            </div>

                            <div class="card-body">

                                @error('detalles')
                                    <div class="alert alert-danger">{{ $message }}</div>
                                @enderror

                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="min-width: 260px;">Producto</th>
                                                <th style="min-width: 100px;">Cantidad</th>
                                                <th style="min-width: 140px;">Precio Unitario</th>
                                                <th style="min-width: 140px;">Subtotal</th>
                                                <th width="50">Acción</th>
                                            </tr>
                                        </thead>

                                        <tbody id="detalleProductos">

                                            @foreach ($detallesOld as $i => $detalle)
                                                <tr class="fila-producto">

                                                    <td>
                                                        <select
                                                            class="form-select producto-select @error('detalles.' . $i . '.producto_id') is-invalid @enderror"
                                                            name="detalles[{{ $i }}][producto_id]" required>

                                                            <option value="">Buscar producto...</option>

                                                            @foreach ($productos as $producto)
                                                                <option value="{{ $producto->id }}"
                                                                    data-precios='@json($producto->listasPrecios->mapWithKeys(fn($lista) => [$lista->id => $lista->pivot->precio]))'
                                                                    {{ ($detalle['producto_id'] ?? '') == $producto->id ? 'selected' : '' }}>

                                                                    {{ $producto->nombre }}

                                                                    @if ($producto->codigo)
                                                                        ({{ $producto->codigo }})
                                                                    @endif
                                                                </option>
                                                            @endforeach
                                                        </select>

                                                        @error('detalles.' . $i . '.producto_id')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </td>

                                                    <td>
                                                        <input type="number" step="1" min="1"
                                                            class="form-control cantidad"
                                                            name="detalles[{{ $i }}][cantidad]"
                                                            value="{{ $detalle['cantidad'] ?? 1 }}" required />
                                                    </td>

                                                    <td>
                                                        <input type="number" step="0.01" min="0"
                                                            class="form-control precio-unitario"
                                                            name="detalles[{{ $i }}][precio_unitario]"
                                                            value="" readonly required />
                                                    </td>

                                                    <td>
                                                        <input type="text"
                                                            class="form-control subtotal-producto fw-bold text-end"
                                                            value="0,00" readonly />
                                                    </td>

                                                    <td class="text-center">
                                                        <button type="button"
                                                            class="btn btn-sm btn-icon btn-outline-danger btnEliminarProducto"
                                                            title="Eliminar producto">
                                                            <i class="bx bx-trash"></i>
                                                        </button>
                                                    </td>

                                                </tr>
                                            @endforeach

                                        </tbody>
                                    </table>
                                </div>

                                @if ($productos->isEmpty())
                                    <div class="alert alert-warning mt-3 mb-0">
                                        <i class="bx bx-info-circle me-1"></i>
                                        No hay productos registrados.
                                        <a href="{{ url('/productos/create') }}" target="_blank">
                                            Registrar producto
                                        </a>
                                        antes de realizar una venta.
                                    </div>
                                @endif

                            </div>
                        </div>

                        <!-- Resumen de importes -->
                        <div class="row justify-content-end mb-4">
                            <div class="col-md-5">

                                <div class="card bg-lighter border-0 p-3">

                                    <h6 class="fw-bold mb-3 text-secondary">
                                        <i class="bx bx-calculator me-1"></i>
                                        Resumen de la Venta
                                    </h6>

                                    <div class="mb-3 d-flex justify-content-between align-items-center">
                                        <label class="form-label mb-0">Subtotal:</label>

                                        <strong>
                                            {{ $ajuste->divisa ?? '$' }}
                                            <span id="subtotalGeneral">0,00</span>
                                        </strong>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="descuento_porcentaje">
                                            Descuento General (%)
                                        </label>

                                        <div class="input-group">
                                            <input type="number" step="0.01" min="0" max="100"
                                                class="form-control @error('descuento_porcentaje') is-invalid @enderror"
                                                id="descuento_porcentaje" name="descuento_porcentaje"
                                                value="{{ old('descuento_porcentaje', '0.00') }}" />

                                            <span class="input-group-text">%</span>
                                        </div>

                                        @error('descuento_porcentaje')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3 d-flex justify-content-between align-items-center">
                                        <label class="form-label mb-0">Descuento aplicado:</label>

                                        <strong class="text-danger">
                                            {{ $ajuste->divisa ?? '$' }}
                                            <span id="descuentoGeneral">0,00</span>
                                        </strong>
                                    </div>                                  

                                    <hr />

                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5 class="fw-bold mb-0">TOTAL:</h5>

                                        <h4 class="fw-bold text-success mb-0">
                                            {{ $ajuste->divisa ?? '$' }}
                                            <span id="totalGeneral">0,00</span>
                                        </h4>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- Formas de pago -->
                        <div class="card border shadow-none mb-4">

                            <div class="card-header d-flex justify-content-between align-items-center py-3">
                                <h6 class="mb-0 fw-bold">
                                    <i class="bx bx-wallet me-1 text-primary"></i>
                                    Formas de Pago
                                </h6>

                                <button type="button" class="btn btn-sm btn-primary" id="btnAgregarPago">
                                    <i class="bx bx-plus me-1"></i> Agregar Pago
                                </button>
                            </div>

                            <div class="card-body">

                                @error('pagos')
                                    <div class="alert alert-danger">{{ $message }}</div>
                                @enderror

                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="min-width: 200px;">Medio de Pago</th>
                                                <th style="min-width: 180px;">Importe Entregado</th>
                                                <th style="min-width: 50px;">Acción</th>
                                            </tr>
                                        </thead>

                                        <tbody id="detallePagos">

                                            @foreach ($pagosOld as $i => $pago)
                                                <tr class="fila-pago">
                                                    <td>
                                                        <select class="form-select medio-pago"
                                                            name="pagos[{{ $i }}][medio_pago]" required>
                                                            <option value="efectivo"
                                                                {{ ($pago['medio_pago'] ?? '') == 'efectivo' ? 'selected' : '' }}>
                                                                Efectivo
                                                            </option>
                                                            <option value="transferencia"
                                                                {{ ($pago['medio_pago'] ?? '') == 'transferencia' ? 'selected' : '' }}>
                                                                Transferencia
                                                            </option>
                                                            <option value="tarjeta"
                                                                {{ ($pago['medio_pago'] ?? '') == 'tarjeta' ? 'selected' : '' }}>
                                                                Tarjeta
                                                            </option>
                                                        </select>
                                                    </td>

                                                    <td>
                                                        <input type="number" step="0.01" min="0.01"
                                                            class="form-control monto-pago"
                                                            name="pagos[{{ $i }}][monto]"
                                                            value="{{ $pago['monto'] ?? '' }}" placeholder="0.00"
                                                            required>
                                                    </td>

                                                    <td class="text-center">
                                                        <button type="button"
                                                            class="btn btn-sm btn-icon btn-outline-danger btnEliminarPago"
                                                            title="Eliminar pago">
                                                            <i class="bx bx-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach

                                        </tbody>
                                    </table>
                                </div>

                                <div class="row justify-content-end">
                                    <div class="col-md-5">

                                        <div class="card bg-lighter border-0 p-3">

                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Total de la venta:</span>
                                                <strong>
                                                    {{ $ajuste->divisa ?? '$' }}
                                                    <span id="totalPagoVenta">0,00</span>
                                                </strong>
                                            </div>

                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Total entregado:</span>
                                                <strong>
                                                    {{ $ajuste->divisa ?? '$' }}
                                                    <span id="totalEntregado">0,00</span>
                                                </strong>
                                            </div>

                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Importe aplicado:</span>
                                                <strong class="text-success">
                                                    {{ $ajuste->divisa ?? '$' }}
                                                    <span id="totalPagado">0,00</span>
                                                </strong>
                                            </div>

                                            <hr class="my-2">

                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <strong>Cambio a devolver:</strong>
                                                <h5 class="fw-bold text-info mb-0">
                                                    {{ $ajuste->divisa ?? '$' }}
                                                    <span id="cambioDevolver">0,00</span>
                                                </h5>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center">
                                                <strong>Saldo pendiente:</strong>
                                                <h5 class="fw-bold text-warning mb-0">
                                                    {{ $ajuste->divisa ?? '$' }}
                                                    <span id="saldoPendiente">0,00</span>
                                                </h5>
                                            </div>

                                            <small class="text-muted mt-2">
                                                Si no registrás ningún pago, el importe total quedará pendiente en la cuenta
                                                corriente del cliente.
                                            </small>

                                        </div>

                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Observaciones -->
                        <div class="mb-4">
                            <label class="form-label" for="observaciones">Observaciones</label>

                            <textarea class="form-control @error('observaciones') is-invalid @enderror" id="observaciones" name="observaciones"
                                rows="3" placeholder="Observaciones adicionales de la venta...">{{ old('observaciones') }}</textarea>

                            @error('observaciones')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Botones -->
                        <div class="d-flex gap-2 pt-2">

                            <button type="submit" class="btn btn-primary px-4"
                                {{ $clientes->isEmpty() || $productos->isEmpty() ? 'disabled' : '' }}>
                                <i class="bx bx-save me-1"></i>
                                Registrar Venta
                            </button>

                            <a href="{{ url('/ventas') }}" class="btn btn-outline-secondary">
                                Cancelar
                            </a>

                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--single {
            height: 38px;
            border: 1px solid #d9dee3;
            border-radius: 0.375rem;
            padding: 4px 8px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: #696cff;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const tbody = document.getElementById('detalleProductos');
            const btnAgregar = document.getElementById('btnAgregarProducto');
            const tbodyPagos = document.getElementById('detallePagos');
            const btnAgregarPago = document.getElementById('btnAgregarPago');

            let indicePago = {{ count($pagosOld) }};
            let indice = {{ count($detallesOld) }};

            function convertirMonedaANumero(valor) {
                return parseFloat(
                    String(valor)
                    .replace(/[^\d,.-]/g, '')
                    .replace(/\./g, '')
                    .replace(',', '.')
                ) || 0;
            }

            function formatoMoneda(valor) {
                return Number(valor).toLocaleString('es-AR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function obtenerSaldoSinFila(filaActual) {

                const totalVenta = convertirMonedaANumero(
                    document.getElementById('totalPagoVenta').textContent
                );

                let saldo = totalVenta;

                tbodyPagos.querySelectorAll('.fila-pago').forEach(fila => {

                    if (fila === filaActual) return;

                    const importe = convertirMonedaANumero(
                        fila.querySelector('.monto-pago').value
                    );

                    const aplicado = Math.min(importe, saldo);

                    saldo -= aplicado;
                });

                return Math.max(0, saldo);
            }

            // Inicializar buscador Select2.
            function inicializarBuscador(elemento) {

                $(elemento).select2({
                    width: '100%',
                    placeholder: 'Buscar por nombre o código...',
                    allowClear: true,
                    language: {
                        noResults: function() {
                            return 'No se encontraron productos';
                        },
                        searching: function() {
                            return 'Buscando...';
                        },
                        inputTooShort: function() {
                            return 'Escribí para buscar un producto';
                        }
                    }
                });
            }

            // Inicializar buscadores existentes.
            $('.producto-select').each(function() {
                inicializarBuscador(this);
            });

            // Actualizar el precio según la lista del cliente.
            function actualizarPrecioFila(fila) {

                const productoSelect = fila.querySelector('.producto-select');
                const precioInput = fila.querySelector('.precio-unitario');

                const opcionProducto = productoSelect.selectedOptions[0];

                if (!opcionProducto || !opcionProducto.value) {
                    precioInput.value = '';
                    calcularTotales();
                    return;
                }

                const clienteSelect = document.getElementById('cliente_id');
                const opcionCliente = clienteSelect.selectedOptions[0];

                const listaPrecioId = opcionCliente?.dataset.listaPrecio;

                let precios = {};

                try {
                    precios = JSON.parse(opcionProducto.dataset.precios || '{}');
                } catch (error) {
                    console.error('Error leyendo los precios del producto:', error);
                }

                const precio = precios[listaPrecioId];

                if (precio !== undefined && precio !== null) {

                    precioInput.value = Number(precio).toFixed(2);

                } else {

                    precioInput.value = '';

                    console.warn(
                        'El producto no tiene precio para la lista seleccionada:',
                        listaPrecioId
                    );
                }

                calcularTotales();
            }

            // Agregar una forma de pago.
            function agregarPago() {

                const fila = document.createElement('tr');

                fila.classList.add('fila-pago');

                fila.innerHTML = `
                    <td>
                        <select class="form-select medio-pago"
                            name="pagos[${indicePago}][medio_pago]" required>
                            <option value="efectivo">Efectivo</option>
                            <option value="transferencia">Transferencia</option>
                            <option value="tarjeta">Tarjeta</option>
                        </select>
                    </td>

                    <td>
                        <input type="number" step="0.01" min="0.01"
                            class="form-control monto-pago"
                            name="pagos[${indicePago}][monto]"
                            placeholder="0.00" required>
                    </td>

                    <td class="text-center">
                        <button type="button"
                            class="btn btn-sm btn-icon btn-outline-danger btnEliminarPago"
                            title="Eliminar pago">
                            <i class="bx bx-trash"></i>
                        </button>
                    </td>
                `;

                tbodyPagos.appendChild(fila);

                indicePago++;

                calcularTotales();
            }

            btnAgregarPago.addEventListener('click', agregarPago);

            // Detectar cambios en los medios de pago.
            tbodyPagos.addEventListener('change', function(e) {

                if (e.target.classList.contains('medio-pago')) {

                    const fila = e.target.closest('.fila-pago');
                    const importe = fila.querySelector('.monto-pago');
                    const medio = e.target.value;

                    if (medio === 'transferencia' || medio === 'tarjeta') {

                        const saldo = obtenerSaldoSinFila(fila);

                        importe.value = saldo.toFixed(2);

                    } else if (medio === 'efectivo') {

                        importe.value = '';
                    }

                    calcularTotales();
                }
            });

            // Detectar cambios en los importes.
            tbodyPagos.addEventListener('input', function(e) {

                if (e.target.classList.contains('monto-pago')) {
                    calcularTotales();
                }
            });

            // Eliminar forma de pago.
            tbodyPagos.addEventListener('click', function(e) {

                const boton = e.target.closest('.btnEliminarPago');

                if (boton) {
                    boton.closest('tr').remove();
                    calcularTotales();
                }
            });

            // Agregar nueva fila de producto.
            function agregarProducto() {

                const fila = document.createElement('tr');

                fila.classList.add('fila-producto');

                fila.innerHTML = `
                    <td>
                        <select class="form-select producto-select"
                            name="detalles[${indice}][producto_id]" required>

                            <option value="">Buscar producto...</option>

                            @foreach ($productos as $producto)
                                <option value="{{ $producto->id }}"
                                    data-precios='@json($producto->listasPrecios->mapWithKeys(fn($lista) => [$lista->id => $lista->pivot->precio]))'>

                                    {{ addslashes($producto->nombre) }}

                                    @if ($producto->codigo)
                                        ({{ addslashes($producto->codigo) }})
                                    @endif
                                </option>
                            @endforeach

                        </select>
                    </td>

                    <td>
                        <input type="number" step="1" min="1"
                            class="form-control cantidad"
                            name="detalles[${indice}][cantidad]"
                            value="1" required>
                    </td>

                    <td>
                        <input type="number" step="0.01" min="0"
                            class="form-control precio-unitario"
                            name="detalles[${indice}][precio_unitario]"
                            value=""
                            readonly required>
                    </td>

                    <td>
                        <input type="text"
                            class="form-control subtotal-producto fw-bold text-end"
                            value="0,00" readonly>
                    </td>

                    <td class="text-center">
                        <button type="button"
                            class="btn btn-sm btn-icon btn-outline-danger btnEliminarProducto"
                            title="Eliminar producto">
                            <i class="bx bx-trash"></i>
                        </button>
                    </td>
                `;

                tbody.appendChild(fila);

                inicializarBuscador(fila.querySelector('.producto-select'));

                indice++;

                calcularTotales();
            }

            btnAgregar.addEventListener('click', agregarProducto);

            // Cambios en cantidades.
            tbody.addEventListener('input', function(e) {

                if (e.target.classList.contains('cantidad')) {
                    calcularTotales();
                }
            });

            // Al seleccionar un producto, completar su precio.
            $(tbody).on('select2:select', '.producto-select', function() {
                actualizarPrecioFila(this.closest('tr'));
            });

            // Al limpiar un producto.
            $(tbody).on('select2:clear', '.producto-select', function() {

                const fila = this.closest('tr');

                fila.querySelector('.precio-unitario').value = '';

                calcularTotales();
            });

            // Al cambiar el cliente, actualizar todos los precios.
            document.getElementById('cliente_id').addEventListener('change', function() {

                tbody.querySelectorAll('.fila-producto').forEach(function(fila) {
                    actualizarPrecioFila(fila);
                });
            });

            // Eliminar producto.
            tbody.addEventListener('click', function(e) {

                const boton = e.target.closest('.btnEliminarProducto');

                if (boton) {

                    const filas = tbody.querySelectorAll('.fila-producto');

                    if (filas.length <= 1) {

                        Swal.fire({
                            title: 'Atención',
                            text: 'La venta debe tener al menos un producto.',
                            icon: 'warning',
                            confirmButtonColor: '#696cff',
                            confirmButtonText: 'Entendido'
                        });

                        return;
                    }

                    const fila = boton.closest('tr');

                    $(fila).find('.producto-select').select2('destroy');

                    fila.remove();

                    calcularTotales();
                }
            });

            // Calcular importes.
            function calcularTotales() {

                let subtotalGeneral = 0;

                tbody.querySelectorAll('.fila-producto').forEach(function(fila) {

                    const cantidad = Math.max(
                        0,
                        parseFloat(fila.querySelector('.cantidad').value) || 0
                    );

                    const precio = Math.max(
                        0,
                        parseFloat(fila.querySelector('.precio-unitario').value) || 0
                    );

                    const subtotal = cantidad * precio;

                    fila.querySelector('.subtotal-producto').value =
                        formatoMoneda(subtotal);

                    subtotalGeneral += subtotal;
                });

                const porcentajeDescuento = Math.min(
                    100,
                    Math.max(
                        0,
                        parseFloat(document.getElementById('descuento_porcentaje').value) || 0
                    )
                );

                const descuentoGeneral =
                    subtotalGeneral * porcentajeDescuento / 100;
             

                const total = Math.max(
                    0,
                    subtotalGeneral - descuentoGeneral
                );

                document.getElementById('subtotalGeneral').textContent =
                    formatoMoneda(subtotalGeneral);

                document.getElementById('descuentoGeneral').textContent =
                    formatoMoneda(descuentoGeneral);

                document.getElementById('totalGeneral').textContent =
                    formatoMoneda(total);

                // Calcular pagos registrados.
                let totalEntregado = 0;
                let totalPagado = 0;
                let cambioDevolver = 0;

                let saldoRestante = total;

                tbodyPagos.querySelectorAll('.fila-pago').forEach(function(fila) {

                    const medioPago = fila.querySelector('.medio-pago').value;

                    const entregado = Math.max(
                        0,
                        parseFloat(fila.querySelector('.monto-pago').value) || 0
                    );

                    totalEntregado += entregado;

                    const aplicado = Math.min(entregado, saldoRestante);

                    totalPagado += aplicado;

                    saldoRestante -= aplicado;

                    if (medioPago === 'efectivo') {
                        cambioDevolver += entregado - aplicado;
                    }
                });

                const saldoPendiente = Math.max(0, saldoRestante);

                document.getElementById('totalPagoVenta').textContent =
                    formatoMoneda(total);

                document.getElementById('totalEntregado').textContent =
                    formatoMoneda(totalEntregado);

                document.getElementById('totalPagado').textContent =
                    formatoMoneda(totalPagado);

                document.getElementById('cambioDevolver').textContent =
                    formatoMoneda(cambioDevolver);

                document.getElementById('saldoPendiente').textContent =
                    formatoMoneda(saldoPendiente);
            }

            document.getElementById('descuento_porcentaje')
                .addEventListener('input', calcularTotales);

            // Cargar precios de las filas iniciales.
            tbody.querySelectorAll('.fila-producto').forEach(function(fila) {
                actualizarPrecioFila(fila);
            });

            calcularTotales();

        });
    </script>
@endpush
