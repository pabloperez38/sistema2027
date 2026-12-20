@extends('layouts.admin')

@section('title', 'Detalle de Compra')

@section('content')

    <div class="card shadow-sm">

        {{-- ENCABEZADO --}}
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">

            <h5 class="mb-0 fw-bold">
                <i class="bx bx-cart-download me-2 text-primary"></i>
                Detalle de Compra #{{ $compra->id }}
            </h5>

            <div class="d-flex gap-2">

                <a href="{{ url('/compras') }}" class="btn btn-outline-secondary">
                    <i class="bx bx-arrow-back me-1"></i> Volver
                </a>

                @if ($compra->estado)
                    <a href="{{ url('/compras/' . $compra->id . '/edit') }}" class="btn btn-warning">
                        <i class="bx bx-edit-alt me-1"></i> Editar
                    </a>
                @endif

            </div>

        </div>

        <hr class="m-0">

        <div class="card-body">

            {{-- ESTADO --}}
            <div class="mb-4">

                @if ($compra->estado)
                    <span class="badge bg-label-success fs-6">
                        <i class="bx bx-check-circle me-1"></i> Compra Confirmada
                    </span>
                @else
                    <span class="badge bg-label-danger fs-6">
                        <i class="bx bx-x-circle me-1"></i> Compra Anulada
                    </span>
                @endif

            </div>

            {{-- DATOS GENERALES --}}
            <h6 class="fw-bold text-primary mb-3">
                <i class="bx bx-info-circle me-1"></i>
                Información General
            </h6>

            <div class="row g-3 mb-4">

                <div class="col-md-4">
                    <label class="form-label text-muted">Sucursal de destino</label>
                    <div class="fw-bold">
                        <i class="bx bx-store me-1 text-primary"></i>
                        {{ $compra->sucursal->nombre ?? 'Sin sucursal asignada' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Proveedor</label>
                    <div class="fw-bold">
                        {{ $compra->proveedor->nombre ?? 'Proveedor eliminado' }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Fecha</label>
                    <div class="fw-semibold">
                        {{ \Carbon\Carbon::parse($compra->fecha)->format('d/m/Y') }}
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label text-muted">Comprobante</label>
                    <div class="fw-semibold">
                        @if ($compra->numero_comprobante)
                            {{ $compra->tipo_comprobante }}
                            {{ $compra->numero_comprobante }}
                        @else
                            <span class="text-muted">Sin comprobante</span>
                        @endif
                    </div>
                </div>

            </div>

            <hr>

            {{-- DETALLE DE PRODUCTOS --}}
            <h6 class="fw-bold text-primary mb-3">
                <i class="bx bx-package me-1"></i>
                Productos de la Compra
            </h6>

            <div class="table-responsive mb-4">

                <table class="table table-striped table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Producto</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-end">Precio Unitario</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($compra->detalles as $detalle)
                            <tr>

                                <td class="text-muted">
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <span class="fw-bold">
                                        {{ $detalle->producto->nombre ?? 'Producto eliminado' }}
                                    </span>
                                </td>

                                <td class="text-center">
                                    {{ number_format($detalle->cantidad, 0, ',', '.') }}
                                </td>

                                <td class="text-end">
                                    $ {{ number_format($detalle->precio_unitario, 2, ',', '.') }}
                                </td>

                                <td class="text-end fw-bold">
                                    $ {{ number_format($detalle->subtotal, 2, ',', '.') }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No hay productos registrados en esta compra.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            <hr>

            {{-- RESUMEN ECONÓMICO --}}
            <div class="row justify-content-end">

                <div class="col-md-5 col-lg-4">

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal:</span>
                        <span class="fw-semibold">
                            $ {{ number_format($compra->subtotal, 2, ',', '.') }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Descuento:</span>
                        <span class="fw-semibold text-danger">
                            - $ {{ number_format($compra->descuento, 2, ',', '.') }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Impuestos:</span>
                        <span class="fw-semibold">
                            $ {{ number_format($compra->impuestos, 2, ',', '.') }}
                        </span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold fs-5">TOTAL:</span>
                        <span class="fw-bold text-success fs-4">
                            $ {{ number_format($compra->total, 2, ',', '.') }}
                        </span>
                    </div>

                </div>

            </div>

            {{-- OBSERVACIONES --}}
            @if ($compra->observaciones)
                <hr>

                <h6 class="fw-bold text-primary mb-2">
                    <i class="bx bx-note me-1"></i>
                    Observaciones
                </h6>

                <div class="bg-lighter rounded p-3">
                    {{ $compra->observaciones }}
                </div>
            @endif

        </div>

        <div class="card-footer text-muted small">
            Compra registrada el
            {{ $compra->created_at->format('d/m/Y H:i') }}
        </div>

    </div>

@endsection
