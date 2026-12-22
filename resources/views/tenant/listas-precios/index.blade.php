@extends('layouts.admin')

@section('title', 'Listas de Precios')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="bx bx-purchase-tag me-2 text-primary"></i> Listas de Precios
            </h5>

            <a href="{{ route('listas-precios.create') }}" class="btn btn-primary">
                <i class="bx bx-plus-circle me-1"></i> Nueva Lista
            </a>
        </div>

        <hr class="m-0" />

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th class="text-center">Productos</th>
                        <th class="text-center">Clientes</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($listas as $lista)
                        <tr>
                            <td class="fw-bold">
                                {{ $listas->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <span class="fw-semibold">
                                    {{ $lista->nombre }}
                                </span>

                                @if ($lista->predeterminada)
                                    <span class="badge bg-label-primary ms-1">
                                        Predeterminada
                                    </span>
                                @endif
                            </td>

                            <td>
                                {{ $lista->descripcion ?: 'Sin descripción' }}
                            </td>

                            <td class="text-center">
                                <span class="badge bg-label-info">
                                    {{ $lista->productos_count }}
                                </span>
                            </td>

                            <td class="text-center">
                                <span class="badge bg-label-secondary">
                                    {{ $lista->clientes_count }}
                                </span>
                            </td>

                            <td class="text-center">
                                @if ($lista->activa)
                                    <span class="badge bg-label-success">Activa</span>
                                @else
                                    <span class="badge bg-label-danger">Inactiva</span>
                                @endif
                            </td>

                            <td class="text-center">
                                <a href="{{ route('listas-precios.edit', $lista->id) }}"
                                    class="btn btn-sm btn-icon btn-outline-warning me-1" title="Editar lista">
                                    <i class="bx bx-edit-alt"></i>
                                </a>

                                @if (!$lista->predeterminada && $lista->activa)
                                    <form action="{{ route('listas-precios.predeterminada', $lista->id) }}" method="POST"
                                        class="d-inline form-default">
                                        @csrf
                                        @method('PATCH')

                                        <button type="button" class="btn btn-sm btn-icon btn-outline-primary btn-default"
                                            title="Establecer como predeterminada">
                                            <i class="bx bx-star"></i>
                                        </button>
                                    </form>
                                @endif

                                @if (!$lista->predeterminada)
                                    <form action="{{ route('listas-precios.destroy', $lista->id) }}" method="POST"
                                        class="d-inline form-delete">
                                        @csrf
                                        @method('DELETE')

                                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-delete"
                                            title="Eliminar lista">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bx bx-purchase-tag display-4 d-block mb-2"></i>
                                <p class="mb-0 fs-6">
                                    No hay listas de precios registradas.
                                </p>
                                <small>
                                    Hacé clic en "Nueva Lista" para crear la primera.
                                </small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($listas->hasPages())
            <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">
                    Mostrando <strong>{{ $listas->firstItem() }}</strong> a
                    <strong>{{ $listas->lastItem() }}</strong> de
                    <strong>{{ $listas->total() }}</strong> listas
                </div>

                <div>
                    {{ $listas->links() }}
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
                    text: 'La lista será eliminada permanentemente.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ff3e1d',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then(result => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });

        document.querySelectorAll('.btn-default').forEach(button => {
            button.addEventListener('click', function() {
                const form = this.closest('form');

                Swal.fire({
                    title: '¿Establecer como predeterminada?',
                    text: 'Esta lista reemplazará a la actual lista predeterminada.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#696cff',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, establecer',
                    cancelButtonText: 'Cancelar'
                }).then(result => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
