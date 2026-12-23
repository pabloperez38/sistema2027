@extends('layouts.admin')

@section('title', 'Editar Cliente')

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-edit me-2 text-primary"></i> Editar Cliente
                    </h5>
                    <a href="{{ url('/clientes') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver al Listado
                    </a>
                </div>
                <hr class="m-0" />

                <div class="card-body pt-4">
                    <form action="{{ url('/clientes/' . $cliente->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">

                            <!-- Nombre -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="nombre">
                                    Nombre del Cliente <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-user"></i></span>
                                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                        id="nombre" name="nombre"
                                        value="{{ old('nombre', $cliente->nombre) }}"
                                        placeholder="Ej: Pablo Pérez" required autofocus />
                                </div>
                                @error('nombre')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Lista de precios --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="lista_precio_id">
                                    Lista de precios <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-purchase-tag"></i>
                                    </span>

                                    <select class="form-select @error('lista_precio_id') is-invalid @enderror"
                                        id="lista_precio_id" name="lista_precio_id" required>

                                        <option value="">Seleccionar lista de precios</option>

                                        @foreach ($listasPrecios as $lista)
                                            <option value="{{ $lista->id }}"
                                                {{ old('lista_precio_id', $cliente->lista_precio_id) == $lista->id ? 'selected' : '' }}>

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

                            <!-- Teléfono -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="telefono">
                                    Teléfono / WhatsApp
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-phone"></i></span>
                                    <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                                        id="telefono" name="telefono"
                                        value="{{ old('telefono', $cliente->telefono) }}"
                                        placeholder="Ej: 3454035227" />
                                </div>
                                @error('telefono')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Dirección -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="direccion">
                                    Dirección
                                </label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-map"></i></span>
                                    <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                                        id="direccion" name="direccion"
                                        value="{{ old('direccion', $cliente->direccion) }}"
                                        placeholder="Ej: Av. San Martín 123, Concordia" />
                                </div>
                                @error('direccion')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bx bx-save me-1"></i> Actualizar Cliente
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
