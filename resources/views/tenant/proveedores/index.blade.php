@extends('layouts.admin')

@section('title', 'Listado de Proveedores')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="bx bx-truck me-2 text-primary"></i> Proveedores de la Tienda
            </h5>

            <a href="{{ url('/proveedores/create') }}" class="btn btn-primary">
                <i class="bx bx-plus-circle me-1"></i> Nuevo Proveedor
            </a>
        </div>

        <hr class="m-0" />

        <div class="table-responsive text-nowrap">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 70px;">#</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Dirección</th>
                        <th>Teléfono</th>
                        <th>CUIT</th>
                        <th style="width: 210px;" class="text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody class="table-border-bottom-0">
                    @forelse ($proveedores as $proveedor)
                        <tr>
                            <td class="fw-bold">
                                {{ $proveedores->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <span class="badge bg-label-primary fs-6 fw-semibold">
                                    {{ $proveedor->nombre }}
                                </span>
                            </td>

                            <td>
                                <i class="bx bx-envelope me-1 text-muted"></i>
                                {{ $proveedor->email }}
                            </td>

                            <td>
                                <i class="bx bx-map me-1 text-muted"></i>
                                {{ $proveedor->direccion }}
                            </td>

                            <td>
                                <i class="bx bx-phone me-1 text-muted"></i>
                                {{ $proveedor->telefono }}
                            </td>

                            <td>
                                {{ $proveedor->cuit }}
                            </td>

                            <td class="text-center">
                                <a href="{{ route('proveedores.cuenta-corriente', $proveedor) }}" class="btn btn-sm btn-icon btn-outline-info me-1" title="Cuenta corriente">
                                    <i class="bx bx-wallet"></i>
                                </a>
                                <a href="{{ url('/proveedores/' . $proveedor->id . '/edit') }}"
                                    class="btn btn-sm btn-icon btn-outline-warning me-1" title="Editar Proveedor">
                                    <i class="bx bx-edit-alt"></i>
                                </a>

                                <form action="{{ url('/proveedores/' . $proveedor->id) }}" method="POST"
                                    class="d-inline form-delete">
                                    @csrf
                                    @method('DELETE')

                                    <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-delete"
                                        title="Eliminar Proveedor">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bx bx-truck display-4 d-block mb-2 text-secondary"></i>
                                <p class="mb-0 fs-6">
                                    No hay proveedores registrados en esta tienda.
                                </p>
                                <small>
                                    Haz clic en "Nuevo Proveedor" para registrar el primero.
                                </small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($proveedores->hasPages())
            <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">
                    Mostrando <strong>{{ $proveedores->firstItem() }}</strong> a
                    <strong>{{ $proveedores->lastItem() }}</strong> de
                    <strong>{{ $proveedores->total() }}</strong> proveedores
                </div>

                <div>
                    {{ $proveedores->links() }}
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
                    text: "Este proveedor será eliminado de forma permanente.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ff3e1d',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, eliminar',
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
