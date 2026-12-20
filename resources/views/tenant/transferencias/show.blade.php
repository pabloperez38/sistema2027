@extends('layouts.admin')

@section('title', 'Detalle de Transferencia')

@section('content')

    <div class="card shadow-sm">

        {{-- ENCABEZADO --}}
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">

            <h5 class="mb-0 fw-bold">
                <i class="bx bx-transfer me-2 text-primary"></i>
                Detalle de Transferencia #{{ $transferencia->id }}
            </h5>

            <a href="{{ route('transferencias.index') }}" class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i>
                Volver
            </a>

        </div>

        <hr class="m-0">

        <div class="card-body">

            {{-- ESTADO --}}
            <div class="mb-4">

                <span class="badge bg-label-success fs-6">
                    <i class="bx bx-check-circle me-1"></i>
                    Transferencia Realizada
                </span>

            </div>

            {{-- DATOS GENERALES --}}
            <h6 class="fw-bold text-primary mb-3">
                <i class="bx bx-info-circle me-1"></i>
                Información General
            </h6>

            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <label class="form-label text-muted">Sucursal de origen</label>

                    <div class="fw-bold">
                        <i class="bx bx-store me-1 text-primary"></i>
                        {{ $transferencia->sucursalOrigen->nombre ?? 'Sucursal eliminada' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Sucursal de destino</label>

                    <div class="fw-bold">
                        <i class="bx bx-store-alt me-1 text-success"></i>
                        {{ $transferencia->sucursalDestino->nombre ?? 'Sucursal eliminada' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Fecha</label>

                    <div class="fw-semibold">
                        {{ \Carbon\Carbon::parse($transferencia->fecha)->format('d/m/Y') }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Usuario responsable</label>

                    <div class="fw-semibold">
                        <i class="bx bx-user me-1"></i>
                        {{ $transferencia->usuario->name ?? 'Usuario no disponible' }}
                    </div>
                </div>

            </div>

            <hr>

            {{-- DETALLE DE PRODUCTOS --}}
            <h6 class="fw-bold text-primary mb-3">
                <i class="bx bx-package me-1"></i>
                Productos Transferidos
            </h6>

            <div class="table-responsive mb-4">

                <table class="table table-striped table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Producto</th>
                            <th class="text-center">Cantidad Transferida</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($transferencia->detalles as $detalle)
                            <tr>

                                <td class="text-muted">
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <span class="fw-bold">
                                        {{ $detalle->producto->nombre ?? 'Producto eliminado' }}
                                    </span>

                                    @if ($detalle->producto && $detalle->producto->codigo)
                                        <div class="text-muted small">
                                            Código: {{ $detalle->producto->codigo }}
                                        </div>
                                    @endif
                                </td>

                                <td class="text-center">
                                    <span class="badge bg-label-primary fs-6">
                                        {{ number_format($detalle->cantidad, 0, ',', '.') }}
                                    </span>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    No hay productos registrados en esta transferencia.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- RESUMEN --}}
            <div class="row justify-content-end">

                <div class="col-md-5 col-lg-4">

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total de productos:</span>

                        <span class="fw-bold">
                            {{ $transferencia->detalles->count() }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Unidades transferidas:</span>

                        <span class="fw-bold text-primary">
                            {{ number_format($transferencia->detalles->sum('cantidad'), 0, ',', '.') }}
                        </span>
                    </div>

                </div>

            </div>

            {{-- OBSERVACIONES --}}
            @if ($transferencia->observaciones)
                <hr>

                <h6 class="fw-bold text-primary mb-2">
                    <i class="bx bx-note me-1"></i>
                    Observaciones
                </h6>

                <div class="bg-lighter rounded p-3">
                    {{ $transferencia->observaciones }}
                </div>
            @endif

            {{-- INFORMACIÓN DE MOVIMIENTO --}}
            <hr>

            <div class="alert alert-info d-flex align-items-start mb-0">

                <i class="bx bx-info-circle fs-4 me-2"></i>

                <div>
                    <strong>Movimiento de stock:</strong>

                    Los productos fueron descontados de
                    <strong>{{ $transferencia->sucursalOrigen->nombre ?? 'la sucursal de origen' }}</strong>
                    y acreditados en
                    <strong>{{ $transferencia->sucursalDestino->nombre ?? 'la sucursal de destino' }}</strong>.

                </div>

            </div>

        </div>

        {{-- PIE --}}
        <div class="card-footer text-muted small">

            Transferencia registrada el
            {{ $transferencia->created_at->format('d/m/Y H:i') }}

        </div>

    </div>

@endsection
