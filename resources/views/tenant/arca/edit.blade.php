@extends('layouts.admin')

@section('title', 'Configuración ARCA')

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <div>
                        <h5 class="mb-1 fw-bold">
                            <i class="bx bx-file me-2 text-primary"></i>
                            Configuración de ARCA
                        </h5>
                        <small class="text-muted">
                            Configurá la conexión fiscal de tu comercio.
                        </small>
                    </div>

                    <span class="badge bg-label-primary fs-6">
                        <i class="bx bx-store me-1"></i>
                        {{ tenant('name') ?? tenant('id') }}
                    </span>
                </div>

                <hr class="m-0" />

                <div class="card-body pt-4">

                    {{-- Mensajes --}}
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="bx bx-check-circle me-1"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show">
                            <i class="bx bx-error-circle me-1"></i>
                            {{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bx bx-error me-1"></i>
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form action="{{ route('arca.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        {{-- DATOS FISCALES --}}
                        <h6 class="fw-bold mb-3">
                            <i class="bx bx-buildings text-primary me-1"></i>
                            Datos fiscales del comercio
                        </h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="cuit">
                                    CUIT del emisor <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-id-card"></i>
                                    </span>

                                    <input type="text" class="form-control @error('cuit') is-invalid @enderror"
                                        id="cuit" name="cuit" value="{{ old('cuit', $configuracion?->cuit) }}"
                                        maxlength="11" inputmode="numeric" placeholder="Ej: 20123456789" required />
                                </div>

                                @error('cuit')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="ambiente">
                                    Ambiente ARCA <span class="text-danger">*</span>
                                </label>

                                <div class="input-group input-group-merge">
                                    <span class="input-group-text">
                                        <i class="bx bx-server"></i>
                                    </span>

                                    <select class="form-select @error('ambiente') is-invalid @enderror" id="ambiente"
                                        name="ambiente" required>
                                        <option value="homologacion" @selected(old('ambiente', $configuracion?->ambiente ?? 'produccion') === 'homologacion')>
                                            Homologación (pruebas)
                                        </option>

                                        <option value="produccion" @selected(old('ambiente', $configuracion?->ambiente ?? 'produccion') === 'produccion')>
                                            Producción (facturación real)
                                        </option>
                                    </select>
                                </div>

                                @error('ambiente')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- INFORMACIÓN DEL PADRÓN --}}
                        @if ($configuracion && $configuracion->condicion_fiscal)
                            <div class="card border border-success mb-4">
                                <div class="card-header bg-label-success">
                                    <h6 class="mb-0 fw-bold text-success">
                                        <i class="bx bx-check-circle me-1"></i>
                                        Información fiscal obtenida desde ARCA
                                    </h6>
                                </div>

                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">CUIT del emisor</label>
                                            <input type="text" class="form-control" value="{{ $configuracion->cuit }}"
                                                readonly>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Condición fiscal</label>
                                            <input type="text" class="form-control"
                                                value="{{ $configuracion->condicion_fiscal }}" readonly>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Tipo de persona</label>
                                            <input type="text" class="form-control"
                                                value="{{ $configuracion->tipo_persona }}" readonly>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Última consulta al Padrón</label>
                                            <input type="text" class="form-control"
                                                value="{{ $configuracion->padron_consultado_at?->format('d/m/Y H:i') ?? 'Sin consultar' }}"
                                                readonly>
                                        </div>
                                    </div>

                                    <div class="alert alert-success mb-0">
                                        <i class="bx bx-check-circle me-1"></i>
                                        Los datos fiscales del comercio fueron obtenidos correctamente.
                                    </div>
                                </div>
                            </div>
                        @elseif ($configuracion)
                            <div class="alert alert-warning mb-4">
                                <h6 class="alert-heading fw-bold">
                                    <i class="bx bx-info-circle me-1"></i>
                                    Información fiscal pendiente
                                </h6>

                                La configuración está guardada, pero todavía no se obtuvo
                                la información fiscal del Padrón ARCA.

                                Al guardar nuevamente, el sistema intentará realizar la consulta.
                            </div>
                        @endif

                        <hr class="my-4">

                        {{-- CERTIFICADOS --}}
                        <h6 class="fw-bold mb-3">
                            <i class="bx bx-shield-quarter text-primary me-1"></i>
                            Certificados digitales
                        </h6>

                        <div class="alert alert-info">
                            <i class="bx bx-info-circle me-1"></i>
                            Los certificados y claves privadas se almacenan cifrados
                            en la base de datos de tu comercio. Nunca se mostrarán
                            después de guardarlos.
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="certificado">
                                    Certificado digital

                                    @if (!$configuracion)
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>

                                <input type="file" class="form-control @error('certificado') is-invalid @enderror"
                                    id="certificado" name="certificado" accept=".crt,.pem"
                                    {{ !$configuracion ? 'required' : '' }} />

                                <small class="text-muted">
                                    Formatos permitidos: CRT y PEM. Máximo 100 KB.

                                    @if ($configuracion)
                                        Dejá vacío para conservar el actual.
                                    @endif
                                </small>

                                @error('certificado')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror

                                @if ($configuracion?->certificado)
                                    <div class="mt-2 text-success small">
                                        <i class="bx bx-check-circle"></i>
                                        Certificado cargado.
                                    </div>
                                @endif
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="clave_privada">
                                    Clave privada

                                    @if (!$configuracion)
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>

                                <input type="file" class="form-control @error('clave_privada') is-invalid @enderror"
                                    id="clave_privada" name="clave_privada" accept=".key,.pem"
                                    {{ !$configuracion ? 'required' : '' }} />

                                <small class="text-muted">
                                    Formatos permitidos: KEY y PEM. Máximo 100 KB.

                                    @if ($configuracion)
                                        Dejá vacío para conservar la actual.
                                    @endif
                                </small>

                                @error('clave_privada')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror

                                @if ($configuracion?->clave_privada)
                                    <div class="mt-2 text-success small">
                                        <i class="bx bx-check-circle"></i>
                                        Clave privada cargada.
                                    </div>
                                @endif
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- BOTÓN GUARDAR --}}
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="text-muted small">
                                <i class="bx bx-lock-alt me-1"></i>
                                Información fiscal protegida.
                            </div>

                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-save me-1"></i>
                                Guardar configuración
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
