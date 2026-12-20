@extends('layouts.admin')

@section('title', 'Nueva Transferencia')

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">

                {{-- Encabezado --}}
                <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-transfer me-2 text-primary"></i>
                        Registrar Nueva Transferencia
                    </h5>

                    <a href="{{ route('transferencias.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i>
                        Volver al Listado
                    </a>
                </div>

                <hr class="m-0" />

                <div class="card-body pt-4">

                    <form action="{{ route('transferencias.store') }}" method="POST">
                        @csrf

                        {{-- Sucursales --}}
                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="sucursal_origen_id">
                                    Sucursal de Origen <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-store"></i>
                                    </span>

                                    <select name="sucursal_origen_id" id="sucursal_origen_id"
                                        class="form-select @error('sucursal_origen_id') is-invalid @enderror" required>

                                        <option value="">Seleccionar sucursal de origen</option>

                                        @foreach ($sucursales as $sucursal)
                                            <option value="{{ $sucursal->id }}"
                                                {{ old('sucursal_origen_id', $sucursalActiva?->id) == $sucursal->id ? 'selected' : '' }}>

                                                {{ $sucursal->nombre }}
                                                {{ $sucursal->principal ? '(Principal)' : '' }}

                                            </option>
                                        @endforeach

                                    </select>
                                </div>

                                @error('sucursal_origen_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="sucursal_destino_id">
                                    Sucursal de Destino <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-store-alt"></i>
                                    </span>

                                    <select name="sucursal_destino_id" id="sucursal_destino_id"
                                        class="form-select @error('sucursal_destino_id') is-invalid @enderror" required>

                                        <option value="">Seleccionar sucursal de destino</option>

                                        @foreach ($sucursales as $sucursal)
                                            <option value="{{ $sucursal->id }}"
                                                {{ old('sucursal_destino_id') == $sucursal->id ? 'selected' : '' }}>

                                                {{ $sucursal->nombre }}
                                                {{ $sucursal->principal ? '(Principal)' : '' }}

                                            </option>
                                        @endforeach

                                    </select>
                                </div>

                                @error('sucursal_destino_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        {{-- Fecha --}}
                        <div class="row">
                            <div class="col-md-6 mb-3">

                                <label class="form-label" for="fecha">
                                    Fecha de Transferencia <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-calendar"></i>
                                    </span>

                                    <input type="date" name="fecha" id="fecha"
                                        class="form-control @error('fecha') is-invalid @enderror"
                                        value="{{ old('fecha', date('Y-m-d')) }}" required />
                                </div>

                                @error('fecha')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror

                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- Productos --}}
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                            <h5 class="fw-bold mb-0">
                                <i class="bx bx-package me-2 text-primary"></i>
                                Productos a Transferir
                            </h5>

                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAgregarProducto">
                                <i class="bx bx-plus-circle me-1"></i>
                                Agregar Producto
                            </button>

                        </div>

                        @error('detalles')
                            <div class="alert alert-danger">
                                {{ $message }}
                            </div>
                        @enderror

                        @php
                            $detallesOld = old('detalles', [['producto_id' => '', 'cantidad' => 1]]);
                        @endphp

                        <div id="productos-container">

                            @foreach ($detallesOld as $index => $detalle)
                                <div class="row align-items-end producto-item mb-3">

                                    {{-- Producto --}}
                                    <div class="col-md-7">
                                        <label class="form-label">
                                            Producto <span class="text-danger">*</span>
                                        </label>

                                        <div class="d-flex align-items-stretch producto-selector">

                                            <span class="input-group-text">
                                                <i class="bx bx-package"></i>
                                            </span>

                                            <select
                                                class="form-select producto-select @error('detalles.' . $index . '.producto_id') is-invalid @enderror"
                                                name="detalles[{{ $index }}][producto_id]" required>

                                                <option value=""></option>

                                                @foreach ($productos as $producto)
                                                    <option value="{{ $producto->id }}"
                                                        {{ ($detalle['producto_id'] ?? '') == $producto->id ? 'selected' : '' }}>
                                                        {{ $producto->nombre }}
                                                        @if ($producto->codigo)
                                                            ({{ $producto->codigo }})
                                                        @endif
                                                    </option>
                                                @endforeach

                                            </select>
                                        </div>

                                        @error('detalles.' . $index . '.producto_id')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Cantidad --}}
                                    <div class="col-md-3">

                                        <label class="form-label">
                                            Cantidad <span class="text-danger">*</span>
                                        </label>

                                        <div class="input-group input-group-merge">

                                            <span class="input-group-text">
                                                <i class="bx bx-sort-up"></i>
                                            </span>

                                            <input type="number" name="detalles[{{ $index }}][cantidad]"
                                                class="form-control @error('detalles.' . $index . '.cantidad') is-invalid @enderror"
                                                value="{{ $detalle['cantidad'] ?? 1 }}" min="1" step="1"
                                                required />

                                        </div>

                                        @error('detalles.' . $index . '.cantidad')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror

                                    </div>

                                    {{-- Eliminar --}}
                                    <div class="col-md-2">

                                        <button type="button" class="btn btn-outline-danger btn-icon btnEliminarProducto"
                                            title="Quitar producto">

                                            <i class="bx bx-trash"></i>

                                        </button>

                                    </div>

                                </div>
                            @endforeach

                        </div>

                        <hr class="my-4">

                        {{-- Observaciones --}}
                        <div class="mb-3">

                            <label class="form-label" for="observaciones">
                                Observaciones
                            </label>

                            <div class="input-group input-group-merge">

                                <span class="input-group-text">
                                    <i class="bx bx-message-square-detail"></i>
                                </span>

                                <textarea name="observaciones" id="observaciones" class="form-control @error('observaciones') is-invalid @enderror"
                                    rows="3" placeholder="Observaciones adicionales sobre la transferencia...">{{ old('observaciones') }}</textarea>

                            </div>

                            @error('observaciones')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror

                        </div>

                        {{-- Información --}}
                        <div class="alert alert-info d-flex align-items-start mt-4">

                            <i class="bx bx-info-circle fs-4 me-2"></i>

                            <div>
                                <strong>Importante:</strong>
                                al guardar la transferencia, el stock se descontará automáticamente
                                de la sucursal de origen y se acreditará en la sucursal de destino.
                                Esta operación se realiza inmediatamente.
                            </div>

                        </div>

                        {{-- Botones --}}
                        <div class="mt-4">

                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bx bx-save me-1"></i>
                                Registrar Transferencia
                            </button>

                            <a href="{{ route('transferencias.index') }}" class="btn btn-outline-secondary">
                                Cancelar
                            </a>

                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
@endsection


{{-- ESTILOS SELECT2 --}}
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

        .select2-container--default .select2-selection--single .select2-selection__clear {
            margin-right: 8px;
        }

        .producto-selector {
            width: 100%;
        }

        .producto-selector .input-group-text {
            display: flex;
            align-items: center;
            height: 38px;
            border-radius: 0.375rem 0 0 0.375rem;
        }

        .producto-selector .select2-container {
            flex: 1;
            min-width: 0;
            width: 1% !important;
        }

        .producto-selector .select2-container--default .select2-selection--single {
            height: 38px;
            border: 1px solid #d9dee3;
            border-left: 0;
            border-radius: 0 0.375rem 0.375rem 0;
            padding: 4px 8px;
        }

        .producto-selector .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px;
        }

        .producto-selector .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@endpush


{{-- SCRIPTS --}}
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const container = document.getElementById('productos-container');
            const btnAgregar = document.getElementById('btnAgregarProducto');

            let indice = {{ count($detallesOld) }};

            // Inicializar Select2
            function inicializarBuscador(elemento) {

                $(elemento).select2({
                    width: '100%',
                    placeholder: 'Buscar producto por nombre o código...',
                    allowClear: true,

                    language: {
                        noResults: function() {
                            return 'No se encontraron productos';
                        },
                        searching: function() {
                            return 'Buscando...';
                        }
                    }
                });

            }

            // Inicializar los selectores existentes
            $('.producto-select').each(function() {
                inicializarBuscador(this);
            });


            // AGREGAR PRODUCTO
            btnAgregar.addEventListener('click', function() {

                const fila = document.createElement('div');

                fila.className = 'row align-items-end producto-item mb-3';

                fila.innerHTML = `
                    <div class="col-md-7">
    <label class="form-label">
        Producto <span class="text-danger">*</span>
    </label>

    <div class="d-flex align-items-stretch producto-selector">

        <span class="input-group-text">
            <i class="bx bx-package"></i>
        </span>

        <select class="form-select producto-select"
            name="detalles[${indice}][producto_id]"
            required>

            <option value=""></option>

            @foreach ($productos as $producto)
                <option value="{{ $producto->id }}">
                    {{ addslashes($producto->nombre) }}@if ($producto->codigo) ({{ addslashes($producto->codigo) }})@endif
                </option>
            @endforeach

        </select>
    </div>
</div>

                    <div class="col-md-3">

                        <label class="form-label">
                            Cantidad <span class="text-danger">*</span>
                        </label>

                        <div class="input-group input-group-merge">

                            <span class="input-group-text">
                                <i class="bx bx-sort-up"></i>
                            </span>

                            <input type="number"
                                name="detalles[${indice}][cantidad]"
                                class="form-control"
                                value="1"
                                min="1"
                                step="1"
                                required />

                        </div>

                    </div>

                    <div class="col-md-2">

                        <button type="button"
                            class="btn btn-outline-danger btn-icon btnEliminarProducto"
                            title="Quitar producto">

                            <i class="bx bx-trash"></i>

                        </button>

                    </div>
                `;

                container.appendChild(fila);

                // Activar Select2 en la nueva fila
                inicializarBuscador(fila.querySelector('.producto-select'));

                indice++;

            });


            // ELIMINAR PRODUCTO
            container.addEventListener('click', function(e) {

                const boton = e.target.closest('.btnEliminarProducto');

                if (!boton) return;

                const filas = container.querySelectorAll('.producto-item');

                if (filas.length <= 1) {

                    Swal.fire({
                        icon: 'warning',
                        title: 'Atención',
                        text: 'Debe agregar al menos un producto a la transferencia.'
                    });

                    return;
                }

                const fila = boton.closest('.producto-item');

                // Destruir Select2 antes de eliminar
                $(fila).find('.producto-select').select2('destroy');

                fila.remove();

            });


            // VALIDAR SUCURSALES DIFERENTES
            const origen = document.getElementById('sucursal_origen_id');
            const destino = document.getElementById('sucursal_destino_id');

            function validarSucursales() {

                const mismaSucursal =
                    origen.value !== '' && origen.value === destino.value;

                destino.setCustomValidity(
                    mismaSucursal ?
                    'La sucursal de origen y destino deben ser diferentes.' :
                    ''
                );

            }

            origen.addEventListener('change', validarSucursales);
            destino.addEventListener('change', validarSucursales);

            validarSucursales();

        });
    </script>
@endpush
