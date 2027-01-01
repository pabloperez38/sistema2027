@extends('layouts.admin')

@section('title', 'Ajustar stock')

@section('content')
    <div class="row">
        <div class="col-xl-8 col-lg-10 mx-auto">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-1 fw-bold"><i class="bx bx-slider-alt me-2 text-primary"></i>Registrar ajuste de stock</h5>
                    <small class="text-muted">Cada ajuste queda registrado con usuario, fecha, motivo y existencias antes y después.</small>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('inventario.ajustes.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="producto_id">Producto</label>
                            <select id="producto_id" name="producto_id" class="form-select @error('producto_id') is-invalid @enderror" required>
                                <option value="">Seleccionar producto</option>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->id }}" @selected(old('producto_id', $productoSeleccionado) == $producto->id)>
                                        {{ $producto->nombre }}{{ $producto->codigo ? ' · '.$producto->codigo : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('producto_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="sucursal_id">Sucursal</label>
                            <select id="sucursal_id" name="sucursal_id" class="form-select @error('sucursal_id') is-invalid @enderror" required>
                                <option value="">Seleccionar sucursal</option>
                                @foreach ($sucursales as $sucursal)
                                    <option value="{{ $sucursal->id }}" @selected(old('sucursal_id', session('sucursal_activa')) == $sucursal->id)>{{ $sucursal->nombre }}</option>
                                @endforeach
                            </select>
                            @error('sucursal_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="sentido">Tipo de ajuste</label>
                                <select id="sentido" name="sentido" class="form-select @error('sentido') is-invalid @enderror" required>
                                    <option value="entrada" @selected(old('sentido') === 'entrada')>Entrada (sumar stock)</option>
                                    <option value="salida" @selected(old('sentido') === 'salida')>Salida (restar stock)</option>
                                </select>
                                @error('sentido')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="cantidad">Cantidad</label>
                                <input id="cantidad" type="number" name="cantidad" min="1" step="1" value="{{ old('cantidad') }}" class="form-control @error('cantidad') is-invalid @enderror" required>
                                @error('cantidad')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mt-3 mb-4">
                            <label class="form-label" for="observaciones">Motivo del ajuste</label>
                            <textarea id="observaciones" name="observaciones" rows="3" maxlength="1000" class="form-control @error('observaciones') is-invalid @enderror" placeholder="Ej.: Diferencia detectada durante el conteo físico." required>{{ old('observaciones') }}</textarea>
                            @error('observaciones')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="alert alert-info">
                            <i class="bx bx-info-circle me-1"></i>
                            No se permiten existencias negativas. El ajuste no elimina ni modifica movimientos anteriores.
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Guardar ajuste</button>
                            <a href="{{ route('inventario.movimientos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
