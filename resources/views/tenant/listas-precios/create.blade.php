@extends('layouts.admin')

@section('title', 'Nueva Lista de Precios')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header py-3">
            <h5 class="mb-0 fw-bold">
                <i class="bx bx-purchase-tag me-2 text-primary"></i>
                Nueva Lista de Precios
            </h5>
        </div>

        <div class="card-body">
            <form action="{{ route('listas-precios.store') }}" method="POST">
                @csrf

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nombre" class="form-label">
                            Nombre <span class="text-danger">*</span>
                        </label>

                        <input type="text" name="nombre" id="nombre"
                            class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre') }}"
                            placeholder="Ej.: Mayorista" required>

                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="activa" class="form-label">Estado</label>

                        <select name="activa" id="activa" class="form-select @error('activa') is-invalid @enderror">
                            <option value="1" {{ old('activa', '1') == '1' ? 'selected' : '' }}>
                                Activa
                            </option>
                            <option value="0" {{ old('activa') == '0' ? 'selected' : '' }}>
                                Inactiva
                            </option>
                        </select>

                        @error('activa')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>

                        <textarea name="descripcion" id="descripcion" rows="3"
                            class="form-control @error('descripcion') is-invalid @enderror" placeholder="Descripción opcional de la lista">{{ old('descripcion') }}</textarea>

                        @error('descripcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="alert alert-info">
                    <i class="bx bx-info-circle me-1"></i>
                    Una vez creada la lista, podrás asignarle precios de venta
                    desde la edición de cada producto.
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('listas-precios.index') }}" class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-save me-1"></i> Guardar Lista
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
