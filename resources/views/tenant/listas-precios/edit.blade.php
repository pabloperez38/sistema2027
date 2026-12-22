@extends('layouts.admin')

@section('title', 'Editar Lista de Precios')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header py-3">
            <h5 class="mb-0 fw-bold">
                <i class="bx bx-edit-alt me-2 text-primary"></i>
                Editar Lista de Precios
            </h5>
        </div>

        <div class="card-body">
            <form action="{{ route('listas-precios.update', $listaPrecio->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nombre" class="form-label">
                            Nombre <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="nombre" id="nombre"
                            class="form-control @error('nombre') is-invalid @enderror"
                            value="{{ old('nombre', $listaPrecio->nombre) }}" required>

                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="activa" class="form-label">Estado</label>

                        <select name="activa" id="activa" class="form-select @error('activa') is-invalid @enderror"
                            {{ $listaPrecio->predeterminada ? 'disabled' : '' }}>
                            <option value="1"
                                {{ old('activa', $listaPrecio->activa ? '1' : '0') == '1' ? 'selected' : '' }}>
                                Activa
                            </option>

                            <option value="0"
                                {{ old('activa', $listaPrecio->activa ? '1' : '0') == '0' ? 'selected' : '' }}>
                                Inactiva
                            </option>
                        </select>

                        @if ($listaPrecio->predeterminada)
                            <input type="hidden" name="activa" value="1">
                            <small class="text-muted">
                                La lista predeterminada debe permanecer activa.
                            </small>
                        @endif

                        @error('activa')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>

                        <textarea name="descripcion" id="descripcion" rows="3"
                            class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $listaPrecio->descripcion) }}</textarea>

                        @error('descripcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                @if ($listaPrecio->predeterminada)
                    <div class="alert alert-info">
                        <i class="bx bx-star me-1"></i>
                        Esta es la lista predeterminada del comercio.
                    </div>
                @endif

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('listas-precios.index') }}" class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-save me-1"></i> Actualizar Lista
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
