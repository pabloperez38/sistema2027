@extends('layouts.admin')

@section('title', 'Registrar Producto')

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-plus-circle me-2 text-primary"></i> Registrar Nuevo Producto
                    </h5>
                    <a href="{{ url('/productos') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver al Catálogo
                    </a>
                </div>

                <hr class="m-0" />

                <div class="card-body pt-4">
                    <form action="{{ url('/productos') }}" method="POST">
                        @csrf

                        {{-- Información principal --}}
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label" for="codigo">
                                    Código <small class="text-muted">(Opcional)</small>
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-barcode"></i></span>
                                    <input type="text" class="form-control @error('codigo') is-invalid @enderror"
                                        id="codigo" name="codigo" value="{{ old('codigo') }}"
                                        placeholder="Ej: PROD-001">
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
                                        id="nombre" name="nombre" value="{{ old('nombre') }}"
                                        placeholder="Ej: Zapatillas Deportivas" required autofocus>
                                </div>
                                @error('nombre')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="categoria_id">
                                    Categoría <span class="text-danger">*</span>
                                </label>
                                <select class="form-select @error('categoria_id') is-invalid @enderror" id="categoria_id"
                                    name="categoria_id" required>
                                    <option value="">-- Seleccionar Categoría --</option>
                                    @foreach ($categorias as $cat)
                                        <option value="{{ $cat->id }}"
                                            {{ old('categoria_id') == $cat->id ? 'selected' : '' }}>
                                            {{ $cat->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('categoria_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror

                                @if ($categorias->isEmpty())
                                    <small class="text-warning d-block mt-1">
                                        No hay categorías activas.
                                        <a href="{{ url('/categorias/create') }}" target="_blank">
                                            Crear categoría
                                        </a>
                                    </small>
                                @endif
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="proveedor_id">Proveedor</label>
                                <select class="form-select @error('proveedor_id') is-invalid @enderror" id="proveedor_id"
                                    name="proveedor_id">
                                    <option value="">-- Sin proveedor --</option>
                                    @foreach ($proveedores as $prov)
                                        <option value="{{ $prov->id }}"
                                            {{ old('proveedor_id') == $prov->id ? 'selected' : '' }}>
                                            {{ $prov->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('proveedor_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                @if ($proveedores->isEmpty())
                                    <small class="text-warning d-block mt-1">
                                        No hay proveedores registrados.
                                        <a href="{{ route('proveedores.create') }}">Crear proveedor</a>
                                    </small>
                                @endif
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="estado">
                                    Estado del Producto <span class="text-danger">*</span>
                                </label>
                                <select class="form-select @error('estado') is-invalid @enderror" id="estado"
                                    name="estado" required>
                                    <option value="1" {{ old('estado', '1') == '1' ? 'selected' : '' }}>
                                        Activo (Visible)
                                    </option>
                                    <option value="0" {{ old('estado') == '0' ? 'selected' : '' }}>
                                        Inactivo (Oculto)
                                    </option>
                                </select>
                                @error('estado')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Listas de precios --}}
                        <div class="card bg-lighter border-0 p-3 mb-4">
                            <h6 class="fw-bold mb-1 text-secondary">
                                <i class="bx bx-dollar-circle me-1"></i> Precios de venta
                            </h6>
                            <small class="text-muted mb-3">
                                Indicá el precio del producto para cada lista activa.
                            </small>

                            <div class="row g-3">
                                @forelse ($listasPrecios as $lista)
                                    <div class="col-md-4">
                                        <label class="form-label" for="precio_{{ $lista->id }}">
                                            {{ $lista->nombre }}

                                            @if ($lista->predeterminada)
                                                <span class="badge bg-label-primary ms-1">
                                                    Predeterminada
                                                </span>
                                            @endif
                                        </label>

                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" step="0.01" min="0"
                                                class="form-control @error('precios.' . $lista->id) is-invalid @enderror"
                                                id="precio_{{ $lista->id }}" name="precios[{{ $lista->id }}]"
                                                value="{{ old('precios.' . $lista->id) }}" placeholder="0.00" required>
                                        </div>

                                        @error('precios.' . $lista->id)
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @empty
                                    <div class="col-12">
                                        <div class="alert alert-warning mb-0">
                                            No hay listas de precios activas.
                                        </div>
                                    </div>
                                @endforelse
                            </div>

                            @error('precios')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Stock por sucursal --}}
                        <div class="card bg-lighter border-0 p-3 mb-4">
                            <h6 class="fw-bold text-secondary mb-1">
                                <i class="bx bx-store me-1"></i> Stock inicial por sucursal
                            </h6>
                            <small class="text-muted mb-3">
                                Ingresá la cantidad inicial disponible en cada sucursal.
                            </small>

                            <div class="row g-3">
                                @foreach ($sucursales as $sucursal)
                                    <div class="col-md-4">
                                        <label class="form-label" for="stock_{{ $sucursal->id }}">
                                            {{ $sucursal->nombre }}

                                            @if ($sucursal->principal)
                                                <span class="badge bg-label-primary ms-1">
                                                    Principal
                                                </span>
                                            @endif
                                        </label>

                                        <div class="input-group input-group-merge">
                                            <span class="input-group-text">
                                                <i class="bx bx-layer"></i>
                                            </span>
                                            <input type="number" min="0" step="1"
                                                class="form-control @error('stocks.' . $sucursal->id) is-invalid @enderror"
                                                id="stock_{{ $sucursal->id }}" name="stocks[{{ $sucursal->id }}]"
                                                value="{{ old('stocks.' . $sucursal->id, 0) }}" required>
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
                        </div>

                        {{-- Botones --}}
                        <div class="d-flex gap-2 pt-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-save me-1"></i> Guardar Producto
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
