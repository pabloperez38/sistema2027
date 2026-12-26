@extends('layouts.admin')

@section('title', 'Registrar Cliente')

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-plus-circle me-2 text-primary"></i> Registrar Nuevo Cliente
                    </h5>
                    <a href="{{ url('/clientes') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver al Listado
                    </a>
                </div>
                <hr class="m-0" />

                <div class="card-body pt-4">
                    <form action="{{ url('/clientes') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="nombre">
                                    Nombre del Cliente <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-user"></i></span>
                                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                        id="nombre" name="nombre" value="{{ old('nombre') }}"
                                        placeholder="Ej: Pablo Pérez" required autofocus />
                                </div>
                                @error('nombre')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="lista_precio_id">
                                    Lista de precios <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-purchase-tag"></i></span>
                                    <select class="form-select @error('lista_precio_id') is-invalid @enderror"
                                        id="lista_precio_id" name="lista_precio_id" required>
                                        <option value="">Seleccionar lista de precios</option>
                                        @foreach ($listasPrecios as $lista)
                                            <option value="{{ $lista->id }}"
                                                {{ old('lista_precio_id', $listasPrecios->firstWhere('predeterminada', true)?->id) == $lista->id ? 'selected' : '' }}>
                                                {{ $lista->nombre }}
                                                {{ $lista->predeterminada ? '(Predeterminada)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('lista_precio_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="telefono">Teléfono / WhatsApp</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-phone"></i></span>
                                    <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                                        id="telefono" name="telefono" value="{{ old('telefono') }}"
                                        placeholder="Ej: 3454035227" />
                                </div>
                                @error('telefono')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="direccion">Dirección</label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-map"></i></span>
                                    <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                                        id="direccion" name="direccion" value="{{ old('direccion') }}"
                                        placeholder="Ej: Av. San Martín 123, Concordia" />
                                </div>
                                @error('direccion')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-3">

                        <h6 class="fw-bold mb-3">
                            <i class="bx bx-receipt me-1 text-primary"></i> Datos para facturación
                        </h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="tipo_documento">Tipo de documento</label>
                                <select class="form-select @error('tipo_documento') is-invalid @enderror"
                                    id="tipo_documento" name="tipo_documento">
                                    <option value="">Sin especificar / Consumidor final</option>
                                    <option value="DNI" {{ old('tipo_documento') === 'DNI' ? 'selected' : '' }}>
                                        DNI
                                    </option>
                                    <option value="CUIT" {{ old('tipo_documento') === 'CUIT' ? 'selected' : '' }}>
                                        CUIT
                                    </option>
                                </select>
                                @error('tipo_documento')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="numero_documento">Número de documento</label>
                                <input type="text" class="form-control @error('numero_documento') is-invalid @enderror"
                                    id="numero_documento" name="numero_documento" value="{{ old('numero_documento') }}"
                                    placeholder="Ingresar solamente números" inputmode="numeric" />
                                @error('numero_documento')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                @include('tenant.clientes.partials.padron-lookup')
                            </div>
                        </div>

                        <div class="alert alert-info mb-3">
                            <i class="bx bx-info-circle me-1"></i>
                            Los datos del documento son opcionales. Si no se informan, el cliente podrá facturarse
                            como consumidor final sin identificar.
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bx bx-save me-1"></i> Guardar Cliente
                            </button>
                            <a href="{{ url('/clientes') }}" class="btn btn-outline-secondary">
                                Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
