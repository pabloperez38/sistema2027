@extends('layouts.admin')

@section('title', 'Listado de Ventas')

@section('content')
    <div class="card shadow-sm">

        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                Registro de Ventas
            </h5>

            <a href="{{ url('/ventas/create') }}" class="btn btn-primary">
                <i class="bx bx-plus-circle me-1"></i> Nueva Venta
            </a>
        </div>

        <hr class="m-0" />

        <div class="table-responsive text-nowrap">
            <table class="table table-striped table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Número</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Productos</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody class="table-border-bottom-0">

                    @forelse ($ventas as $venta)
                        <tr>
                            <td class="fw-bold text-muted">
                                {{ $ventas->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <span class="badge bg-label-primary">
                                    {{ $venta->numero }}
                                </span>
                            </td>

                            <td>
                                <span class="fw-semibold">
                                    {{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}
                                </span>
                            </td>

                            <td>
                                <div class="d-flex flex-column">
                                    <span class="fw-bold text-dark">
                                        {{ $venta->cliente->nombre ?? 'Cliente eliminado' }}
                                    </span>
                                </div>
                            </td>

                            <td>
                                <span class="badge bg-label-info">
                                    <i class="bx bx-package me-1"></i>
                                    {{ $venta->detalles->count() }}
                                    {{ $venta->detalles->count() == 1 ? 'producto' : 'productos' }}
                                </span>
                            </td>

                            <td>
                                <span class="fw-bold text-success fs-6">
                                    $ {{ number_format($venta->total, 2, ',', '.') }}
                                </span>
                            </td>

                            <td>
                                @if ($venta->estado === 'confirmada')
                                    <span class="badge bg-label-success">
                                        <i class="bx bx-check-circle me-1"></i> Confirmada
                                    </span>
                                @elseif ($venta->estado === 'pendiente')
                                    <span class="badge bg-label-warning">
                                        <i class="bx bx-time-five me-1"></i> Pendiente
                                    </span>
                                @elseif ($venta->estado === 'anulada')
                                    <span class="badge bg-label-danger">
                                        <i class="bx bx-x-circle me-1"></i> Anulada
                                    </span>
                                @else
                                    <span class="badge bg-label-secondary">
                                        {{ ucfirst($venta->estado) }}
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">                              

                                <a href="{{ url('/ventas/' . $venta->id) }}"
                                    class="btn btn-sm btn-icon btn-outline-info me-1" title="Ver Venta">
                                    <i class="bx bx-show"></i>
                                </a>

                                @if ($venta->estado === 'pendiente')
                                    <a href="{{ url('/ventas/' . $venta->id . '/edit') }}"
                                        class="btn btn-sm btn-icon btn-outline-warning me-1" title="Editar Venta">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>
                                @endif



                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bx bx-cart display-4 d-block mb-2 text-secondary"></i>

                                <p class="mb-0 fs-6">
                                    No hay ventas registradas en esta tienda.
                                </p>

                                <small>
                                    Haz clic en "Nueva Venta" para registrar tu primera operación.
                                </small>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        @if ($ventas->hasPages())
            <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">

                <div class="text-muted small">
                    Mostrando <strong>{{ $ventas->firstItem() }}</strong> a
                    <strong>{{ $ventas->lastItem() }}</strong> de
                    <strong>{{ $ventas->total() }}</strong> ventas
                </div>

                <div>
                    {{ $ventas->links() }}
                </div>

            </div>
        @endif

    </div>
@endsection
