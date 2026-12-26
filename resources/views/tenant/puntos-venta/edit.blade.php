@extends('layouts.admin')

@section('title', 'Editar Punto de Venta')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header py-3">
            <h5 class="mb-0 fw-bold">
                <i class="bx bx-edit-alt me-2 text-primary"></i>
                Editar Punto de Venta
            </h5>
        </div>

        <hr class="m-0">

        <div class="card-body">
            <form action="{{ route('puntos-venta.update', $puntoVenta->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="numero" class="form-label">
                            Número de Punto de Venta <span class="text-danger">*</span>
                        </label>

                        <input type="number" name="numero" id="numero"
                            class="form-control @error('numero') is-invalid @enderror"
                            value="{{ old('numero', $puntoVenta->numero) }}" min="1" max="65535" required>

                        @error('numero')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <small class="text-muted">
                            Debe coincidir con el número habilitado en ARCA.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label for="nombre" class="form-label">
                            Nombre descriptivo <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="nombre" id="nombre"
                            class="form-control @error('nombre') is-invalid @enderror"
                            value="{{ old('nombre', $puntoVenta->nombre) }}" maxlength="100" required>

                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="sucursal_id" class="form-label">
                            Sucursal <span class="text-danger">*</span>
                        </label>

                        <select name="sucursal_id" id="sucursal_id"
                            class="form-select @error('sucursal_id') is-invalid @enderror" required>
                            @foreach ($sucursales as $sucursal)
                                <option value="{{ $sucursal->id }}" @selected(old('sucursal_id', $puntoVenta->sucursal_id) == $sucursal->id)>
                                    {{ $sucursal->nombre }}
                                    @if ($sucursal->principal)
                                        (Principal)
                                    @endif
                                </option>
                            @endforeach
                        </select>

                        @error('sucursal_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="activo" class="form-label">
                            Estado <span class="text-danger">*</span>
                        </label>

                        <select name="activo" id="activo" class="form-select @error('activo') is-invalid @enderror"
                            required>
                            <option value="1" @selected((string) old('activo', (int) $puntoVenta->activo) === '1')>
                                Activo
                            </option>

                            <option value="0" @selected((string) old('activo', (int) $puntoVenta->activo) === '0')>
                                Inactivo
                            </option>
                        </select>

                        @error('activo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="alert alert-info mb-0">
                            <i class="bx bx-info-circle me-1"></i>
                            Si el punto de venta tiene comprobantes fiscales emitidos,
                            no se debería modificar su número ni eliminar su historial.
                        </div>
                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('puntos-venta.index') }}" class="btn btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i>
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-save me-1"></i>
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
