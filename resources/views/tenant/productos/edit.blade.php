@extends('layouts.admin')

@section('title', 'Editar Producto')

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-edit me-2 text-primary"></i> Editar Producto
                    </h5>
                    <a href="{{ url('/productos') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver al Catálogo
                    </a>
                </div>
                <hr class="m-0" />

                <div class="card-body pt-4">
                    <form action="{{ url('/productos/' . $producto->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- Información Principal -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label" for="codigo">Código <small
                                        class="text-muted">(Opcional)</small></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-barcode"></i></span>
                                    <input type="text" class="form-control @error('codigo') is-invalid @enderror"
                                        id="codigo" name="codigo" value="{{ old('codigo', $producto->codigo) }}"
                                        placeholder="Ej: PROD-001, 77512345" />
                                </div>
                                @error('codigo')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-8">
                                <label class="form-label" for="nombre">Nombre del Producto <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-package"></i></span>
                                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                        id="nombre" name="nombre" value="{{ old('nombre', $producto->nombre) }}"
                                        placeholder="Ej: Zapatillas Deportivas" required autofocus />
                                </div>
                                @error('nombre')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label" for="categoria_id">Categoría <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-category"></i></span>
                                    <select class="form-select @error('categoria_id') is-invalid @enderror"
                                        id="categoria_id" name="categoria_id" required>
                                        <option value="">-- Seleccionar Categoría --</option>
                                        @foreach ($categorias as $cat)
                                            <option value="{{ $cat->id }}"
                                                {{ old('categoria_id', $producto->categoria_id) == $cat->id ? 'selected' : '' }}>
                                                {{ $cat->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('categoria_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                @if ($categorias->isEmpty())
                                    <small class="text-warning d-block mt-1">
                                        <i class="bx bx-info-circle"></i> No hay categorías activas.
                                        <a href="{{ url('/categorias/create') }}" target="_blank"
                                            rel="noopener noreferrer">Crea una categoría
                                            primero</a>.
                                    </small>
                                @endif
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="estado">Estado del Producto <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-toggle-left"></i></span>
                                    <select class="form-select @error('estado') is-invalid @enderror" id="estado"
                                        name="estado" required>
                                        <option value="1"
                                            {{ old('estado', (string) $producto->estado) == '1' ? 'selected' : '' }}>
                                            🟢 Activo (Visible)
                                        </option>
                                        <option value="0"
                                            {{ old('estado', (string) $producto->estado) == '0' ? 'selected' : '' }}>
                                            🔴 Inactivo (Oculto)
                                        </option>
                                    </select>
                                </div>
                                @error('estado')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="proveedor_id">Proveedor <small
                                        class="text-muted">(Opcional)</small></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-building"></i></span>
                                    <select class="form-select @error('proveedor_id') is-invalid @enderror"
                                        id="proveedor_id" name="proveedor_id">
                                        <option value="">-- Seleccionar Proveedor --</option>
                                        @foreach ($proveedores as $prov)
                                            <option value="{{ $prov->id }}"
                                                {{ old('proveedor_id', $producto->proveedor_id) == $prov->id ? 'selected' : '' }}>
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
                                        <i class="bx bx-info-circle"></i> No hay proveedores registrados.
                                        <a href="{{ url('/proveedores/create') }}" target="_blank"
                                            rel="noopener noreferrer">Crea un proveedor
                                            primero</a>.
                                    </small>
                                @endif
                            </div>
                        </div>

                        <!-- Precios e Inventario -->
                        <div class="card bg-lighter border-0 p-3 mb-3">
                            <h6 class="fw-bold mb-3 text-secondary">
                                <i class="bx bx-dollar-circle me-1"></i> Precios e Inventario (Moneda:
                                $)
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="precio_compra">Precio de Costo / Compra</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control @error('precio_compra') is-invalid @enderror"
                                            id="precio_compra" name="precio_compra"
                                            value="{{ old('precio_compra', $producto->precio_compra ?? '0.00') }}"
                                            placeholder="0.00" />
                                    </div>
                                    @error('precio_compra')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="precio_venta">Precio de Venta <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control @error('precio_venta') is-invalid @enderror"
                                            id="precio_venta" name="precio_venta"
                                            value="{{ old('precio_venta', $producto->precio_venta) }}" placeholder="0.00"
                                            required />
                                    </div>
                                    @error('precio_venta')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <hr class="my-2">
                                    <h6 class="fw-bold text-secondary mb-3">
                                        <i class="bx bx-store me-1"></i> Stock por sucursal
                                    </h6>

                                    <div class="row g-3">
                                        @foreach ($sucursales as $sucursal)
                                            @php
                                                $stockActual =
                                                    $producto->sucursales->firstWhere('id', $sucursal->id)?->pivot
                                                        ->stock ?? 0;
                                            @endphp

                                            <div class="col-md-4">
                                                <label class="form-label" for="stock_{{ $sucursal->id }}">
                                                    {{ $sucursal->nombre }}

                                                    @if ($sucursal->principal)
                                                        <span class="badge bg-label-primary ms-1">Principal</span>
                                                    @endif
                                                </label>

                                                <div class="input-group input-group-merge">
                                                    <span class="input-group-text">
                                                        <i class="bx bx-layer"></i>
                                                    </span>
                                                    <input type="number" min="0" step="1"
                                                        class="form-control @error('stocks.' . $sucursal->id) is-invalid @enderror"
                                                        id="stock_{{ $sucursal->id }}"
                                                        name="stocks[{{ $sucursal->id }}]"
                                                        value="{{ old('stocks.' . $sucursal->id, $stockActual) }}"
                                                        required>
                                                </div>

                                                @error('stocks.' . $sucursal->id)
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                    </div>

                                    @error('stocks')
                                        <div class="text-danger small mt-2">{{ $message }}</div>
                                    @enderror

                                    <small class="text-muted d-block mt-2">
                                        <i class="bx bx-info-circle me-1"></i>
                                        Podés modificar el inventario de cualquiera de las sucursales desde aquí.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <!-- Botones de Acción -->
                        <div class="d-flex gap-2 pt-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-save me-1"></i> Actualizar Producto
                            </button>
                            <a href="{{ url('/productos') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
