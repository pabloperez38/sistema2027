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

                        {{-- Información principal --}}
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label" for="codigo">
                                    Código <small class="text-muted">(Opcional)</small>
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-barcode"></i></span>
                                    <input type="text" class="form-control @error('codigo') is-invalid @enderror"
                                        id="codigo" name="codigo" value="{{ old('codigo', $producto->codigo) }}"
                                        placeholder="Ej: PROD-001" />
                                </div>
                                @error('codigo')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-8">
                                <label class="form-label" for="nombre">
                                    Nombre del Producto <span class="text-danger">*</span>
                                </label>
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

                        {{-- Categoría, estado y proveedor --}}
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label" for="categoria_id">
                                    Categoría <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-category"></i></span>
                                    <select class="form-select @error('categoria_id') is-invalid @enderror"
                                        id="categoria_id" name="categoria_id" required>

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
                                        <i class="bx bx-info-circle"></i>
                                        No hay categorías activas.
                                        <a href="{{ url('/categorias/create') }}">Crear categoría</a>
                                    </small>
                                @endif
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="estado">
                                    Estado del Producto <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-toggle-left"></i></span>
                                    <select class="form-select @error('estado') is-invalid @enderror" id="estado"
                                        name="estado" required>
                                        <option value="1"
                                            {{ old('estado', (string) $producto->estado) == '1' ? 'selected' : '' }}>
                                            Activo (Visible)
                                        </option>
                                        <option value="0"
                                            {{ old('estado', (string) $producto->estado) == '0' ? 'selected' : '' }}>
                                            Inactivo (Oculto)
                                        </option>
                                    </select>
                                </div>
                                @error('estado')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="proveedor_id">
                                    Proveedor</small>
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-building"></i></span>
                                    <select class="form-select @error('proveedor_id') is-invalid @enderror"
                                        id="proveedor_id" name="proveedor_id">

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
                                        <i class="bx bx-info-circle"></i>
                                        No hay proveedores registrados.
                                        <a href="{{ url('/proveedores/create') }}">Crear proveedor</a>
                                    </small>
                                @endif
                            </div>
                        </div>

                        {{-- Listas de precios --}}
                        <div class="card bg-lighter border-0 p-3 mb-3">
                            <h6 class="fw-bold mb-3 text-secondary">
                                <i class="bx bx-dollar-circle me-1"></i> Precios de Venta
                            </h6>

                            @forelse ($listasPrecios as $lista)
                                @php
                                    $precioActual = $producto->listasPrecios->firstWhere('id', $lista->id)?->pivot
                                        ->precio;
                                @endphp

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="precio_{{ $lista->id }}">
                                            {{ $lista->nombre }}
                                            @if ($lista->predeterminada)
                                                <span class="badge bg-label-primary ms-1">Predeterminada</span>
                                            @endif
                                        </label>

                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" step="0.01" min="0"
                                                class="form-control @error('precios.' . $lista->id) is-invalid @enderror"
                                                id="precio_{{ $lista->id }}" name="precios[{{ $lista->id }}]"
                                                value="{{ old('precios.' . $lista->id, $precioActual) }}"
                                                placeholder="0.00" required>
                                        </div>

                                        @error('precios.' . $lista->id)
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            @empty
                                <div class="text-warning">
                                    No hay listas de precios activas.
                                    <a href="{{ url('/listas-precios') }}">Administrar listas de precios</a>.
                                </div>
                            @endforelse
                        </div>

                        {{-- Stock de solo lectura: los cambios se realizan mediante ajustes trazables. --}}
                        <div class="card bg-lighter border-0 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <div>
                                    <h6 class="fw-bold mb-1 text-secondary">
                                        <i class="bx bx-store me-1"></i> Stock por sucursal
                                    </h6>
                                    <small class="text-muted">Las existencias se consultan aquí. Para modificarlas, registrá un ajuste con su motivo.</small>
                                </div>
                                <a href="{{ route('inventario.ajustes.create', ['producto_id' => $producto->id]) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bx bx-slider-alt me-1"></i> Ajustar stock
                                </a>
                            </div>

                            <div class="row g-3">
                                @foreach ($sucursales as $sucursal)
                                    @php
                                        $stockActual = $producto->sucursales->firstWhere('id', $sucursal->id)?->pivot->stock ?? 0;
                                    @endphp
                                    <div class="col-md-4">
                                        <div class="border rounded p-3 h-100 bg-white">
                                            <div class="text-muted small">{{ $sucursal->nombre }}</div>
                                            <div class="fs-4 fw-bold">{{ number_format((int) $stockActual, 0, ',', '.') }}</div>
                                            <small class="text-muted">unidades</small>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <a href="{{ route('inventario.productos.movimientos', $producto->id) }}" class="small mt-3 d-inline-block">
                                <i class="bx bx-history me-1"></i> Consultar historial completo del producto
                            </a>
                        </div>

                                                {{-- Botones --}}
                        <div class="d-flex gap-2 pt-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-save me-1"></i> Actualizar Producto
                            </button>
                            <a href="{{ url('/productos') }}" class="btn btn-outline-secondary">
                                Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
