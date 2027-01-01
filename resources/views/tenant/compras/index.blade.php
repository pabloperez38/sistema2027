@extends('layouts.admin')

@section('title', 'Listado de Compras')

@section('content')
    <div class="card shadow-sm">

        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                Registro de Compras
            </h5>

            <a href="{{ url('/compras/create') }}" class="btn btn-primary">
                <i class="bx bx-plus-circle me-1"></i> Nueva Compra
            </a>
        </div>

        <hr class="m-0" />

        <div class="table-responsive text-nowrap">
            <table class="table table-striped table-hover align-middle">

                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Sucursal</th>
                        <th>Proveedor</th>
                        <th>Comprobante</th>
                        <th>Productos</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody class="table-border-bottom-0">

                    @forelse ($compras as $compra)
                        <tr>
                            <td class="fw-bold text-muted">
                                {{ $compras->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <span class="fw-semibold">
                                    {{ \Carbon\Carbon::parse($compra->fecha)->format('d/m/Y') }}
                                </span>
                            </td>

                            <td>
                                <span class="badge bg-label-info">
                                    <i class="bx bx-store me-1"></i>
                                    {{ $compra->sucursal->nombre ?? 'Sin sucursal' }}
                                </span>
                            </td>

                            <td>
                                <div class="d-flex flex-column">
                                    <span class="fw-bold text-dark">
                                        {{ $compra->proveedor->nombre ?? 'Proveedor eliminado' }}
                                    </span>
                                </div>
                            </td>

                            <td>
                                @if ($compra->numero_comprobante)
                                    <span class="badge bg-label-primary">
                                        {{ $compra->tipo_comprobante }}
                                        {{ $compra->numero_comprobante }}
                                    </span>
                                @else
                                    <span class="badge bg-label-secondary">
                                        Sin comprobante
                                    </span>
                                @endif
                            </td>

                            <td>
                                <span class="badge bg-label-info">
                                    <i class="bx bx-package me-1"></i>
                                    {{ $compra->detalles->count() }}
                                    {{ $compra->detalles->count() == 1 ? 'producto' : 'productos' }}
                                </span>
                            </td>

                            <td>
                                <span class="fw-bold text-success fs-6">
                                    $ {{ number_format($compra->total, 2, ',', '.') }}
                                </span>
                            </td>

                            <td>
                                @if ($compra->estado)
                                    <span class="badge bg-label-success">
                                        <i class="bx bx-check-circle me-1"></i> Confirmada
                                    </span>
                                @else
                                    <span class="badge bg-label-danger">
                                        <i class="bx bx-x-circle me-1"></i> Anulada
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">

                                <a href="{{ url('/compras/' . $compra->id) }}"
                                    class="btn btn-sm btn-icon btn-outline-info me-1" title="Ver Compra">
                                    <i class="bx bx-show"></i>
                                </a>

                                @if ($compra->estado)
                                    <a href="{{ url('/compras/' . $compra->id . '/edit') }}"
                                        class="btn btn-sm btn-icon btn-outline-warning me-1" title="Editar Compra">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>

                                    @if (($compra->pagos->isNotEmpty() || $compra->aplicacionesCredito->isNotEmpty()))
                                        <a href="{{ route('compras.show', $compra) }}" class="btn btn-sm btn-outline-danger" title="Resolver devolución y anular">
                                            <i class="bx bx-transfer-alt me-1"></i> Devolver / anular
                                        </a>
                                    @else
                                        <form action="{{ url('/compras/' . $compra->id) }}" method="POST" class="d-inline form-delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-delete" title="Anular Compra">
                                                <i class="bx bx-x-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endif

                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bx bx-cart-download display-4 d-block mb-2 text-secondary"></i>

                                <p class="mb-0 fs-6">
                                    No hay compras registradas en esta tienda.
                                </p>

                                <small>
                                    Haz clic en "Nueva Compra" para registrar tu primera operación.
                                </small>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        @if ($compras->hasPages())
            <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">

                <div class="text-muted small">
                    Mostrando <strong>{{ $compras->firstItem() }}</strong> a
                    <strong>{{ $compras->lastItem() }}</strong> de
                    <strong>{{ $compras->total() }}</strong> compras
                </div>

                <div>
                    {{ $compras->links() }}
                </div>

            </div>
        @endif

    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.btn-delete').forEach(button => {
            button.addEventListener('click', function() {

                const form = this.closest('form');

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: 'La compra será anulada y se deberá revertir su movimiento de stock.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ff3e1d',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, anular compra',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });

            });
        });
    </script>
@endpush
