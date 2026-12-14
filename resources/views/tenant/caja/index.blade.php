@extends('layouts.admin')

@section('title', 'Administración de Caja')

@section('content')

    {{-- ESTADO DE CAJA --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">

            <h5 class="mb-0 fw-bold">
                <i class="bx bx-wallet me-2 text-primary"></i> Administración de Caja
            </h5>

            @if ($apertura)
                <span class="badge bg-label-success fs-6">
                    <i class="bx bx-check-circle me-1"></i> Caja Abierta
                </span>
            @else
                <span class="badge bg-label-danger fs-6">
                    <i class="bx bx-lock me-1"></i> Caja Cerrada
                </span>
            @endif

        </div>

        <hr class="m-0" />

        <div class="card-body">

            @if (session('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>

                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar">
                    </button>
                </div>
            @endif

            @if ($apertura)
                <div class="row g-3">

                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-muted d-block">Fecha de apertura</small>
                            <h6 class="fw-bold mb-0 mt-2">
                                {{ $apertura->fecha_apertura->format('d/m/Y H:i') }}
                            </h6>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-muted d-block">Monto inicial</small>
                            <h5 class="fw-bold text-success mb-0 mt-2">
                                $ {{ number_format($apertura->monto_inicial, 2, ',', '.') }}
                            </h5>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-muted d-block">Movimientos registrados</small>
                            <h5 class="fw-bold text-primary mb-0 mt-2">
                                {{ $movimientos->count() }}
                            </h5>
                        </div>
                    </div>

                </div>

                @php
                    $ingresosEfectivo = $movimientos
                        ->where('tipo', 'ingreso')
                        ->where('medio_pago', 'efectivo')
                        ->sum('monto');

                    $egresosEfectivo = $movimientos
                        ->where('tipo', 'egreso')
                        ->where('medio_pago', 'efectivo')
                        ->sum('monto');

                    $efectivoEsperado = $apertura->monto_inicial + $ingresosEfectivo - $egresosEfectivo;
                @endphp

                <div class="card border-success bg-label-success mt-4">
                    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">

                        <div>
                            <h6 class="fw-bold mb-1">
                                <i class="bx bx-money me-1"></i>
                                Efectivo esperado en caja
                            </h6>

                            <small>
                                Monto inicial + ingresos en efectivo - egresos en efectivo
                            </small>
                        </div>

                        <h3 class="fw-bold mb-0">
                            $ {{ number_format($efectivoEsperado, 2, ',', '.') }}
                        </h3>

                    </div>
                </div>

                <hr>

                <h6 class="fw-bold mb-3">
                    <i class="bx bx-lock me-1 text-danger"></i> Cerrar Caja
                </h6>

                <form action="{{ route('caja.cerrar') }}" method="POST">
                    @csrf

                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="form-label">Dinero contado en efectivo</label>

                            <input type="number" name="monto_real" class="form-control" min="0" step="0.01"
                                value="{{ old('monto_real') }}" required>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label">Observaciones</label>

                            <input type="text" name="observaciones" class="form-control"
                                value="{{ old('observaciones') }}" placeholder="Observaciones del cierre...">
                        </div>

                        <div class="col-12">
                            <button type="button" class="btn btn-danger btn-cerrar-caja">
                                <i class="bx bx-lock me-1"></i> Cerrar Caja
                            </button>
                        </div>

                    </div>
                </form>
            @else
                <div class="text-center py-4">

                    <i class="bx bx-wallet display-3 text-secondary mb-3"></i>

                    <h5 class="fw-bold">La caja se encuentra cerrada</h5>

                    <p class="text-muted">
                        Para comenzar a operar, ingresá el monto inicial de efectivo.
                    </p>

                    <form action="{{ route('caja.abrir') }}" method="POST" class="row justify-content-center g-3">
                        @csrf

                        <div class="col-md-4 text-start">
                            <label class="form-label">Monto inicial</label>

                            <input type="number" name="monto_inicial" class="form-control" min="0" step="0.01"
                                value="{{ old('monto_inicial', 0) }}" required>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-success">
                                <i class="bx bx-lock-open-alt me-1"></i> Abrir Caja
                            </button>
                        </div>

                    </form>

                </div>
            @endif

        </div>
    </div>

    @if ($apertura)
        <div class="d-flex flex-wrap gap-2 mb-4">

            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalMovimiento"
                data-tipo="ingreso">

                <i class="bx bx-plus-circle me-1"></i>
                Registrar ingreso
            </button>

            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalMovimiento"
                data-tipo="egreso">

                <i class="bx bx-minus-circle me-1"></i>
                Registrar egreso
            </button>

        </div>
    @endif

    {{-- MOVIMIENTOS DE LA CAJA ACTUAL --}}
    @if ($apertura)

        <div class="card shadow-sm mb-4">

            <div class="card-header py-3">
                <h5 class="mb-0 fw-bold">
                    <i class="bx bx-transfer-alt me-2 text-primary"></i>
                    Movimientos de Caja
                </h5>
            </div>

            <hr class="m-0" />

            <div class="table-responsive text-nowrap">

                <table class="table table-striped table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Concepto</th>
                            <th>Medio de pago</th>
                            <th class="text-end">Importe</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($movimientos as $movimiento)
                            <tr>
                                <td>
                                    {{ $movimiento->created_at->format('d/m/Y H:i') }}
                                </td>

                                <td>
                                    @if ($movimiento->tipo == 'ingreso')
                                        <span class="badge bg-label-success">Ingreso</span>
                                    @else
                                        <span class="badge bg-label-danger">Egreso</span>
                                    @endif
                                </td>

                                <td>{{ $movimiento->concepto }}</td>

                                <td>
                                    {{ ucfirst($movimiento->medio_pago ?? '-') }}
                                </td>

                                <td class="text-end fw-bold">
                                    $ {{ number_format($movimiento->monto, 2, ',', '.') }}
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bx bx-transfer-alt display-4 d-block mb-2"></i>
                                    No hay movimientos registrados en esta caja.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    @endif

    <div class="modal fade" id="modalMovimiento" tabindex="-1" aria-labelledby="modalMovimientoLabel"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form action="{{ route('caja.movimiento') }}" method="POST">

                    @csrf

                    <input type="hidden" name="tipo" id="tipoMovimiento">

                    <div class="modal-header">
                        <h5 class="modal-title" id="modalMovimientoLabel">
                            Registrar movimiento
                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar">
                        </button>
                    </div>

                    <div class="modal-body">

                        <div class="mb-3">
                            <label class="form-label">Concepto</label>

                            <input type="text" name="concepto" class="form-control"
                                placeholder="Ej. Pago de servicios" value="{{ old('concepto') }}" maxlength="255"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Medio de pago</label>

                            <select name="medio_pago" class="form-select" required>
                                <option value="">Seleccionar medio de pago</option>

                                <option value="efectivo" {{ old('medio_pago') == 'efectivo' ? 'selected' : '' }}>
                                    Efectivo
                                </option>

                                <option value="transferencia"
                                    {{ old('medio_pago') == 'transferencia' ? 'selected' : '' }}>
                                    Transferencia
                                </option>

                                <option value="tarjeta" {{ old('medio_pago') == 'tarjeta' ? 'selected' : '' }}>
                                    Tarjeta
                                </option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Importe</label>

                            <div class="input-group">
                                <span class="input-group-text">$</span>

                                <input type="number" name="monto" class="form-control" placeholder="0.00"
                                    min="0.01" step="0.01" value="{{ old('monto') }}" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Observaciones</label>

                            <textarea name="observaciones" class="form-control" rows="3" placeholder="Observaciones opcionales">{{ old('observaciones') }}</textarea>
                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">
                            Cancelar
                        </button>

                        <button type="submit" class="btn btn-success" id="btnGuardarMovimiento">
                            <i class="bx bx-save me-1"></i>
                            Guardar movimiento
                        </button>

                    </div>

                </form>

            </div>
        </div>
    </div>


    <script>
        document.querySelectorAll('.btn-cerrar-caja').forEach(button => {
            button.addEventListener('click', function() {

                const form = this.closest('form');

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: 'Al cerrar la caja se realizará el arqueo y ya no se podrán registrar movimientos en esta apertura.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ff3e1d',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, cerrar caja',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });

            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const modal = document.getElementById('modalMovimiento');

            modal.addEventListener('show.bs.modal', function(event) {

                const boton = event.relatedTarget;
                const tipo = boton.getAttribute('data-tipo');

                const inputTipo = document.getElementById('tipoMovimiento');
                const titulo = document.getElementById('modalMovimientoLabel');
                const botonGuardar = document.getElementById('btnGuardarMovimiento');

                inputTipo.value = tipo;

                if (tipo === 'ingreso') {

                    titulo.textContent = 'Registrar ingreso de dinero';

                    botonGuardar.classList.remove('btn-danger');
                    botonGuardar.classList.add('btn-success');

                    botonGuardar.innerHTML = '<i class="bx bx-save me-1"></i> Registrar ingreso';

                } else {

                    titulo.textContent = 'Registrar egreso de dinero';

                    botonGuardar.classList.remove('btn-success');
                    botonGuardar.classList.add('btn-danger');

                    botonGuardar.innerHTML = '<i class="bx bx-save me-1"></i> Registrar egreso';
                }

            });

        });
    </script>
    @if ($errors->hasAny(['tipo', 'concepto', 'medio_pago', 'monto', 'observaciones']))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = new bootstrap.Modal(
                    document.getElementById('modalMovimiento')
                );

                const tipo = @json(old('tipo', 'ingreso'));

                document.getElementById('tipoMovimiento').value = tipo;

                document.getElementById('modalMovimientoLabel').textContent =
                    tipo === 'ingreso' ?
                    'Registrar ingreso de dinero' :
                    'Registrar egreso de dinero';

                const boton = document.getElementById('btnGuardarMovimiento');

                boton.classList.remove('btn-success', 'btn-danger');
                boton.classList.add(tipo === 'ingreso' ? 'btn-success' : 'btn-danger');

                boton.innerHTML = tipo === 'ingreso' ?
                    '<i class="bx bx-save me-1"></i> Registrar ingreso' :
                    '<i class="bx bx-save me-1"></i> Registrar egreso';

                modal.show();
            });
        </script>
    @endif
@endsection
