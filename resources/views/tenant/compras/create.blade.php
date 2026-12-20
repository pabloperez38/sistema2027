@extends('layouts.admin')

@section('title', 'Registrar Compra')

@section('content')
    @php
        $detallesOld = old('detalles', [
            [
                'producto_id' => '',
                'cantidad' => '1',
                'precio_unitario' => '0.00',
                'descuento' => '0.00',
            ],
        ]);
    @endphp

    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">

                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-cart-add me-2 text-primary"></i>
                        Registrar Nueva Compra
                    </h5>

                    <a href="{{ url('/compras') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver a Compras
                    </a>
                </div>

                <hr class="m-0" />

                <div class="card-body pt-4">

                    <form action="{{ url('/compras') }}" method="POST">
                        @csrf

                        <!-- Datos generales -->
                        <div class="card bg-lighter border-0 p-3 mb-4">
                            <h6 class="fw-bold mb-3 text-secondary">
                                <i class="bx bx-info-circle me-1"></i>
                                Información General
                            </h6>
                            <div class="alert alert-info d-flex align-items-center mb-3">
                                <i class="bx bx-store fs-4 me-2"></i>
                                <div>
                                    <strong>Sucursal de destino:</strong>
                                    {{ $sucursalActiva->nombre ?? 'Sin sucursal seleccionada' }}

                                    <div class="small">
                                        Los productos de esta compra ingresarán al stock de esta sucursal.
                                    </div>
                                </div>
                            </div>
                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label class="form-label" for="proveedor_id">
                                        Proveedor <span class="text-danger">*</span>
                                    </label>

                                    <div class="input-group input-group-merge">
                                        <span class="input-group-text">
                                            <i class="bx bx-buildings"></i>
                                        </span>

                                        <select class="form-select @error('proveedor_id') is-invalid @enderror"
                                            id="proveedor_id" name="proveedor_id" required>

                                            <option value="">-- Seleccionar Proveedor --</option>

                                            @foreach ($proveedores as $prov)
                                                <option value="{{ $prov->id }}"
                                                    {{ old('proveedor_id') == $prov->id ? 'selected' : '' }}>
                                                    {{ $prov->nombre }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @error('proveedor_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror

                                    @if ($proveedores->isEmpty())
                                        <small class="text-warning d-block mt-1">
                                            <i class="bx bx-info-circle"></i>
                                            No hay proveedores registrados.
                                            <a href="{{ url('/proveedores/create') }}" target="_blank">
                                                Crear proveedor
                                            </a>.
                                        </small>
                                    @endif
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label" for="fecha">
                                        Fecha <span class="text-danger">*</span>
                                    </label>

                                    <div class="input-group input-group-merge">
                                        <span class="input-group-text">
                                            <i class="bx bx-calendar"></i>
                                        </span>

                                        <input type="date" class="form-control @error('fecha') is-invalid @enderror"
                                            id="fecha" name="fecha" value="{{ old('fecha', date('Y-m-d')) }}"
                                            required />
                                    </div>

                                    @error('fecha')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label" for="tipo_comprobante">
                                        Tipo de comprobante
                                    </label>

                                    <div class="input-group input-group-merge">
                                        <span class="input-group-text">
                                            <i class="bx bx-receipt"></i>
                                        </span>

                                        <select class="form-select @error('tipo_comprobante') is-invalid @enderror"
                                            id="tipo_comprobante" name="tipo_comprobante">

                                            <option value="">-- Seleccionar --</option>
                                            <option value="Factura A"
                                                {{ old('tipo_comprobante') == 'Factura A' ? 'selected' : '' }}>Factura A
                                            </option>
                                            <option value="Factura B"
                                                {{ old('tipo_comprobante') == 'Factura B' ? 'selected' : '' }}>Factura B
                                            </option>
                                            <option value="Factura C"
                                                {{ old('tipo_comprobante') == 'Factura C' ? 'selected' : '' }}>Factura C
                                            </option>
                                            <option value="Remito"
                                                {{ old('tipo_comprobante') == 'Remito' ? 'selected' : '' }}>Remito</option>
                                            <option value="Ticket"
                                                {{ old('tipo_comprobante') == 'Ticket' ? 'selected' : '' }}>Ticket</option>
                                            <option value="Otro"
                                                {{ old('tipo_comprobante') == 'Otro' ? 'selected' : '' }}>Otro</option>
                                        </select>
                                    </div>

                                    @error('tipo_comprobante')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="numero_comprobante">
                                        Número de comprobante
                                    </label>

                                    <div class="input-group input-group-merge">
                                        <span class="input-group-text">
                                            <i class="bx bx-barcode"></i>
                                        </span>

                                        <input type="text"
                                            class="form-control @error('numero_comprobante') is-invalid @enderror"
                                            id="numero_comprobante" name="numero_comprobante"
                                            value="{{ old('numero_comprobante') }}" placeholder="Ej: 0001-00001234" />
                                    </div>

                                    @error('numero_comprobante')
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
                                    Productos de la Compra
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
                                                <th style="min-width: 50px;">Cantidad</th>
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
                                                                    data-precio="{{ $producto->precio_compra ?? 0 }}"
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
                                                            value="{{ $detalle['precio_unitario'] ?? 0 }}" required />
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
                                        antes de realizar una compra.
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
                                        Resumen de la Compra
                                    </h6>

                                    <div class="mb-3 d-flex justify-content-between align-items-center">
                                        <label class="form-label mb-0">Subtotal:</label>

                                        <strong>
                                            {{ $ajuste->divisa ?? '$' }}
                                            <span id="subtotalGeneral">0,00</span>
                                        </strong>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="descuento">Descuento General</label>

                                        <div class="input-group">
                                            <span class="input-group-text">{{ $ajuste->divisa ?? '$' }}</span>

                                            <input type="number" step="0.01" min="0"
                                                class="form-control @error('descuento') is-invalid @enderror"
                                                id="descuento" name="descuento"
                                                value="{{ old('descuento', '0.00') }}" />
                                        </div>

                                        @error('descuento')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="impuestos">Impuestos</label>

                                        <div class="input-group">
                                            <span class="input-group-text">{{ $ajuste->divisa ?? '$' }}</span>

                                            <input type="number" step="0.01" min="0"
                                                class="form-control @error('impuestos') is-invalid @enderror"
                                                id="impuestos" name="impuestos"
                                                value="{{ old('impuestos', '0.00') }}" />
                                        </div>

                                        @error('impuestos')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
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

                        <!-- Observaciones -->
                        <div class="mb-4">
                            <label class="form-label" for="observaciones">Observaciones</label>

                            <textarea class="form-control @error('observaciones') is-invalid @enderror" id="observaciones" name="observaciones"
                                rows="3" placeholder="Observaciones adicionales de la compra...">{{ old('observaciones') }}</textarea>

                            @error('observaciones')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Botones -->
                        <div class="d-flex gap-2 pt-2">

                            <button type="submit" class="btn btn-primary px-4"
                                {{ $proveedores->isEmpty() || $productos->isEmpty() ? 'disabled' : '' }}>
                                <i class="bx bx-save me-1"></i>
                                Registrar Compra
                            </button>

                            <a href="{{ url('/compras') }}" class="btn btn-outline-secondary">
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

            let indice = {{ count($detallesOld) }};

            // Inicializar buscador Select2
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

            // Inicializar los buscadores que ya existen
            $('.producto-select').each(function() {
                inicializarBuscador(this);
            });

            function formatoMoneda(valor) {
                return Number(valor).toLocaleString('es-AR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            // Agregar nueva fila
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
                                    data-precio="{{ $producto->precio_compra ?? 0 }}">
                                    {{ addslashes($producto->nombre) }}
                                    @if ($producto->codigo)
                                        ({{ addslashes($producto->codigo) }})
                                    @endif
                                </option>
                            @endforeach

                        </select>
                    </td>

                    <td>
                        <input type="number" step="0.001" min="0.001"
                            class="form-control cantidad"
                            name="detalles[${indice}][cantidad]"
                            value="1" required>
                    </td>

                    <td>
                        <input type="number" step="0.01" min="0"
                            class="form-control precio-unitario"
                            name="detalles[${indice}][precio_unitario]"
                            value="0.00" required>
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

                // Inicializar Select2 también en la nueva fila
                inicializarBuscador(fila.querySelector('.producto-select'));

                indice++;

                calcularTotales();
            }

            btnAgregar.addEventListener('click', agregarProducto);

            // Cambios en cantidades, precios y descuentos
            tbody.addEventListener('input', function(e) {

                if (
                    e.target.classList.contains('cantidad') ||
                    e.target.classList.contains('precio-unitario')
                ) {
                    calcularTotales();
                }
            });

            // Al seleccionar un producto, completar su precio
            $(tbody).on('select2:select', '.producto-select', function(e) {

                const opcion = e.params.data.element;
                const precio = opcion.dataset.precio || 0;

                const fila = this.closest('tr');

                fila.querySelector('.precio-unitario').value =
                    Number(precio).toFixed(2);

                calcularTotales();
            });

            // Limpiar precio si se deselecciona el producto
            $(tbody).on('select2:clear', '.producto-select', function() {

                const fila = this.closest('tr');

                fila.querySelector('.precio-unitario').value = '0.00';

                calcularTotales();
            });

            // Eliminar producto
            tbody.addEventListener('click', function(e) {

                const boton = e.target.closest('.btnEliminarProducto');

                if (boton) {

                    const filas = tbody.querySelectorAll('.fila-producto');

                    if (filas.length <= 1) {
                        alert('La compra debe tener al menos un producto.');
                        return;
                    }

                    const fila = boton.closest('tr');

                    // Destruir Select2 antes de eliminar la fila
                    $(fila).find('.producto-select').select2('destroy');

                    fila.remove();

                    calcularTotales();
                }
            });

            // Calcular importes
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



                    const subtotal = Math.max(0, (cantidad * precio));

                    fila.querySelector('.subtotal-producto').value =
                        formatoMoneda(subtotal);

                    subtotalGeneral += subtotal;
                });

                const descuentoGeneral = Math.max(
                    0,
                    parseFloat(document.getElementById('descuento').value) || 0
                );

                const impuestos = Math.max(
                    0,
                    parseFloat(document.getElementById('impuestos').value) || 0
                );

                const total = Math.max(
                    0,
                    subtotalGeneral - descuentoGeneral + impuestos
                );

                document.getElementById('subtotalGeneral').textContent =
                    formatoMoneda(subtotalGeneral);

                document.getElementById('totalGeneral').textContent =
                    formatoMoneda(total);
            }

            document.getElementById('descuento').addEventListener('input', calcularTotales);
            document.getElementById('impuestos').addEventListener('input', calcularTotales);

            calcularTotales();

        });
    </script>
@endpush
