@extends('layouts.admin')

@section('title', 'Actualización de Precios')

@section('content')

    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">

            <div class="card mb-4 shadow-sm">

                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-purchase-tag me-2 text-primary"></i>
                        Actualización de Precios
                    </h5>

                    <a href="{{ url('/productos') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver a Productos
                    </a>
                </div>

                <hr class="m-0" />

                <div class="card-body pt-4">

                    <div class="alert alert-info">
                        <i class="bx bx-info-circle me-1"></i>
                        Esta herramienta permite aumentar o disminuir masivamente los precios
                        de los productos en todas las listas de precios, tanto activas como inactivas.
                        Los precios de compra no se modifican.
                    </div>

                    <form action="{{ route('actualizacion-precios.previsualizar') }}" method="POST">
                        @csrf

                        <div class="row">

                            {{-- Alcance --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="alcance">
                                    Aplicar actualización: <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-list-ul"></i>
                                    </span>

                                    <select name="alcance" id="alcance"
                                        class="form-select @error('alcance') is-invalid @enderror" required>

                                        <option value="proveedor"
                                            {{ old('alcance', $datos['alcance'] ?? 'proveedor') == 'proveedor' ? 'selected' : '' }}>
                                            Por proveedor
                                        </option>

                                        <option value="categoria"
                                            {{ old('alcance', $datos['alcance'] ?? '') == 'categoria' ? 'selected' : '' }}>
                                            Por categoría
                                        </option>

                                        <option value="todos"
                                            {{ old('alcance', $datos['alcance'] ?? '') == 'todos' ? 'selected' : '' }}>
                                            Todos los productos
                                        </option>
                                    </select>
                                </div>

                                @error('alcance')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Proveedor --}}
                            <div class="col-md-6 mb-3" id="contenedor-proveedor">
                                <label class="form-label" for="proveedor_id">
                                    Proveedor <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-package"></i>
                                    </span>

                                    <select name="proveedor_id" id="proveedor_id"
                                        class="form-select @error('proveedor_id') is-invalid @enderror">

                                        <option value="">Seleccionar proveedor</option>

                                        @foreach ($proveedores as $proveedor)
                                            <option value="{{ $proveedor->id }}"
                                                {{ old('proveedor_id', $datos['proveedor_id'] ?? '') == $proveedor->id ? 'selected' : '' }}>
                                                {{ $proveedor->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                @error('proveedor_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Categoría --}}
                            <div class="col-md-6 mb-3" id="contenedor-categoria">
                                <label class="form-label" for="categoria_id">
                                    Categoría <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-category"></i>
                                    </span>

                                    <select name="categoria_id" id="categoria_id"
                                        class="form-select @error('categoria_id') is-invalid @enderror">

                                        <option value="">Seleccionar categoría</option>

                                        @foreach ($categorias as $categoria)
                                            <option value="{{ $categoria->id }}"
                                                {{ old('categoria_id', $datos['categoria_id'] ?? '') == $categoria->id ? 'selected' : '' }}>
                                                {{ $categoria->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                @error('categoria_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Operación --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="operacion">
                                    Tipo de actualización <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-transfer"></i>
                                    </span>

                                    <select name="operacion" id="operacion"
                                        class="form-select @error('operacion') is-invalid @enderror" required>

                                        <option value="aumentar"
                                            {{ old('operacion', $datos['operacion'] ?? 'aumentar') == 'aumentar' ? 'selected' : '' }}>
                                            Aumentar precios
                                        </option>

                                        <option value="disminuir"
                                            {{ old('operacion', $datos['operacion'] ?? '') == 'disminuir' ? 'selected' : '' }}>
                                            Disminuir precios
                                        </option>
                                    </select>
                                </div>

                                @error('operacion')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Porcentaje --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="porcentaje">
                                    Porcentaje (Sólo números) <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-calculator"></i>
                                    </span>

                                    <input type="number" name="porcentaje" id="porcentaje"
                                        class="form-control @error('porcentaje') is-invalid @enderror"
                                        value="{{ old('porcentaje', $datos['porcentaje'] ?? '') }}" min="0.01"
                                        max="100" step="0.01" placeholder="Ejemplo: 15" required>
                                </div>

                                @error('porcentaje')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        <hr>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bx bx-search-alt me-1"></i>
                                Previsualizar cambios
                            </button>

                            <a href="{{ route('actualizacion-precios.index') }}" class="btn btn-outline-secondary">
                                Limpiar
                            </a>
                        </div>

                    </form>

                </div>
            </div>

            {{-- VISTA PREVIA --}}
            @isset($productos)

                <div class="card mb-4 shadow-sm">

                    <div class="card-header py-3">
                        <h5 class="mb-0 fw-bold">
                            <i class="bx bx-spreadsheet me-2 text-primary"></i>
                            Vista previa de los cambios
                        </h5>
                    </div>

                    <div class="card-body">

                        @if ($productos->isEmpty())
                            <div class="alert alert-warning mb-0">
                                No se encontraron precios para los productos seleccionados.
                            </div>
                        @else
                            <div class="alert alert-warning">
                                Se actualizarán <strong>{{ $productos->count() }} precios</strong>
                                correspondientes a
                                <strong>{{ $productos->pluck('producto_id')->unique()->count() }} productos</strong>.
                                Se incluyen todas las listas de precios.
                                Revisá los nuevos importes antes de confirmar.
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>Lista de precios</th>
                                            <th class="text-end">Precio actual</th>
                                            <th class="text-end">Precio nuevo</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @foreach ($productos as $producto)
                                            <tr>
                                                <td>{{ $producto->producto }}</td>

                                                <td>{{ $producto->lista_precio }}</td>

                                                <td class="text-end">
                                                    ${{ number_format($producto->precio_actual, 2, ',', '.') }}
                                                </td>

                                                <td class="text-end fw-bold text-success">
                                                    ${{ number_format($producto->precio_nuevo, 2, ',', '.') }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <form action="{{ route('actualizacion-precios.actualizar') }}" method="POST"
                                class="form-actualizar">

                                @csrf

                                <input type="hidden" name="alcance" value="{{ $datos['alcance'] }}">
                                <input type="hidden" name="proveedor_id" value="{{ $datos['proveedor_id'] ?? '' }}">
                                <input type="hidden" name="categoria_id" value="{{ $datos['categoria_id'] ?? '' }}">
                                <input type="hidden" name="operacion" value="{{ $datos['operacion'] }}">
                                <input type="hidden" name="porcentaje" value="{{ $datos['porcentaje'] }}">

                                <button type="submit" class="btn btn-success">
                                    <i class="bx bx-check-circle me-1"></i>
                                    Confirmar actualización
                                </button>

                            </form>
                        @endif

                    </div>
                </div>

            @endisset

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const alcance = document.getElementById('alcance');
            const proveedor = document.getElementById('contenedor-proveedor');
            const categoria = document.getElementById('contenedor-categoria');

            function actualizarCampos() {

                proveedor.style.display =
                    alcance.value === 'proveedor' ? 'block' : 'none';

                categoria.style.display =
                    alcance.value === 'categoria' ? 'block' : 'none';
            }

            alcance.addEventListener('change', actualizarCampos);

            actualizarCampos();

        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const formulario = document.querySelector('.form-actualizar');

            if (!formulario) return;

            formulario.addEventListener('submit', function(e) {
                e.preventDefault();

                Swal.fire({
                    title: '¿Confirmar actualización?',
                    text: 'Se modificarán los precios de los productos seleccionados en todas las listas de precios, incluidas las inactivas.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#71dd37',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, actualizar precios',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        formulario.submit();
                    }
                });
            });

        });
    </script>

@endsection
