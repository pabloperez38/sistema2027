@extends('layouts.admin')

@section('title', 'Editar cliente')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0">Editar cliente</h4>

            <a href="{{ route('clientes.index') }}" class="btn btn-secondary">
                <i class="bx bx-arrow-back me-1"></i> Volver
            </a>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Datos del cliente</h5>
            </div>

            <div class="card-body">

                <form action="{{ route('clientes.update', $cliente) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">

                        {{-- Nombre --}}
                        <div class="col-md-6 mb-3">
                            <label for="nombre" class="form-label">Nombre *</label>
                            <input type="text" class="form-control @error('nombre') is-invalid @enderror" id="nombre"
                                name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required>
                            @error('nombre')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Teléfono --}}
                        <div class="col-md-6 mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                                id="telefono" name="telefono" value="{{ old('telefono', $cliente->telefono) }}">
                            @error('telefono')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Dirección --}}
                        <div class="col-md-6 mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                                id="direccion" name="direccion" value="{{ old('direccion', $cliente->direccion) }}">
                            @error('direccion')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Lista de precios --}}
                        <div class="col-md-6 mb-3">
                            <label for="lista_precio_id" class="form-label">Lista de precios</label>
                            <select class="form-select @error('lista_precio_id') is-invalid @enderror" id="lista_precio_id"
                                name="lista_precio_id">
                                <option value="">Seleccionar lista</option>

                                @foreach ($listasPrecios as $lista)
                                    <option value="{{ $lista->id }}"
                                        {{ old('lista_precio_id', $cliente->lista_precio_id) == $lista->id ? 'selected' : '' }}>
                                        {{ $lista->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('lista_precio_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>

                    <hr class="my-4">

                    <h5 class="mb-2">Datos para facturación</h5>
                    <p class="text-muted mb-3">
                        Estos datos son opcionales. Podés completarlos cuando necesites emitir una factura a nombre del
                        cliente.
                    </p>

                    <div class="row">

                        {{-- Tipo de documento --}}
                        <div class="col-md-6 mb-3">
                            <label for="tipo_documento" class="form-label">Tipo de documento</label>

                            <select class="form-select @error('tipo_documento') is-invalid @enderror" id="tipo_documento"
                                name="tipo_documento">
                                <option value="">Sin especificar / Consumidor final</option>

                                <option value="DNI"
                                    {{ old('tipo_documento', $cliente->tipo_documento) == 'DNI' ? 'selected' : '' }}>
                                    DNI
                                </option>

                                <option value="CUIT"
                                    {{ old('tipo_documento', $cliente->tipo_documento) == 'CUIT' ? 'selected' : '' }}>
                                    CUIT
                                </option>
                            </select>

                            @error('tipo_documento')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Número de documento --}}
                        <div class="col-md-6 mb-3">
                            <label for="numero_documento" class="form-label">Número de documento</label>

                            <input type="text" class="form-control @error('numero_documento') is-invalid @enderror"
                                id="numero_documento" name="numero_documento"
                                value="{{ old('numero_documento', $cliente->numero_documento) }}" inputmode="numeric"
                                maxlength="11" placeholder="Solo números">

                            @error('numero_documento')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>

                    {{-- Consulta ARCA y resultado fiscal a ancho completo --}}
                    <div class="row">
                        <div class="col-12">
                            @include('tenant.clientes.partials.padron-lookup')
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-save me-1"></i> Guardar cambios
                        </button>

                        <a href="{{ route('clientes.index') }}" class="btn btn-secondary">
                            Cancelar
                        </a>
                    </div>

                </form>

            </div>
        </div>

    </div>
@endsection
