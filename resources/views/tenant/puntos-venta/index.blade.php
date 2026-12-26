@extends('layouts.admin')

@section('title', 'Listado de Puntos de Venta')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="bx bx-receipt me-2 text-primary"></i>
                Administración de Puntos de Venta
            </h5>

            <a href="{{ route('puntos-venta.create') }}" class="btn btn-primary">
                <i class="bx bx-plus-circle me-1"></i> Nuevo Punto de Venta
            </a>
        </div>

        <hr class="m-0" />

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Número</th>
                        <th>Nombre</th>
                        <th>Sucursal</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody class="table-border-bottom-0">
                    @forelse ($puntosVenta as $puntoVenta)
                        <tr>
                            <td class="fw-bold text-muted">
                                {{ $puntosVenta->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <span class="badge bg-label-primary fs-6">
                                    {{ str_pad($puntoVenta->numero, 4, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>

                            <td>
                                <span class="fw-bold text-dark">
                                    {{ $puntoVenta->nombre }}
                                </span>
                            </td>

                            <td>
                                <i class="bx bx-git-branch me-1 text-muted"></i>
                                {{ $puntoVenta->sucursal->nombre ?? 'Sin sucursal' }}
                            </td>

                            <td>
                                @if ($puntoVenta->activo)
                                    <span class="badge bg-label-success">
                                        <i class="bx bx-check-circle me-1"></i> Activo
                                    </span>
                                @else
                                    <span class="badge bg-label-danger">
                                        <i class="bx bx-x-circle me-1"></i> Inactivo
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
                                <a href="{{ route('puntos-venta.edit', $puntoVenta->id) }}"
                                    class="btn btn-sm btn-icon btn-outline-warning" title="Editar punto de venta">
                                    <i class="bx bx-edit-alt"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bx bx-receipt display-4 d-block mb-2 text-secondary"></i>
                                <p class="mb-0 fs-6">No hay puntos de venta registrados.</p>
                                <small>Hacé clic en "Nuevo Punto de Venta" para agregar uno.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($puntosVenta->hasPages())
            <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">
                    Mostrando <strong>{{ $puntosVenta->firstItem() }}</strong> a
                    <strong>{{ $puntosVenta->lastItem() }}</strong> de
                    <strong>{{ $puntosVenta->total() }}</strong> puntos de venta
                </div>

                <div>
                    {{ $puntosVenta->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection
