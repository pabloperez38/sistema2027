@extends('layouts.admin')

@section('title', 'Listado de Clientes')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="bx bx-truck me-2 text-primary"></i> Clientes de la Tienda
            </h5>

            <a href="{{ url('/clientes/create') }}" class="btn btn-primary">
                <i class="bx bx-plus-circle me-1"></i> Nuevo Cliente
            </a>
        </div>

        <hr class="m-0" />

        <div class="table-responsive text-nowrap">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nombre</th>
                        <th>Lista de precios</th>
                        <th>Dirección</th>
                        <th>Teléfono</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>

                <tbody class="table-border-bottom-0">
                    @forelse ($clientes as $cliente)
                        <tr>
                            <td class="fw-bold">
                                {{ $clientes->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <span class="badge bg-label-primary fs-6 fw-semibold">
                                    {{ $cliente->nombre }}
                                </span>
                            </td>

                            <td>
                                @if ($cliente->es_consumidor_final || $cliente->id == 1)
                                    <span class="badge bg-label-info">
                                        Minorista
                                    </span>
                                @elseif ($cliente->listaPrecio)
                                    <span class="badge bg-label-success">
                                        {{ $cliente->listaPrecio->nombre }}
                                    </span>
                                @else
                                    <span class="text-muted">Predeterminada</span>
                                @endif
                            </td>

                            <td>
                                @if ($cliente->direccion)
                                    <i class="bx bx-map me-1 text-muted"></i>
                                    {{ $cliente->direccion }}
                                @else
                                    <span class="text-muted">Sin dirección</span>
                                @endif
                            </td>

                            <td>
                                @if ($cliente->telefono)
                                    <i class="bx bx-phone me-1 text-muted"></i>
                                    {{ $cliente->telefono }}
                                @else
                                    <span class="text-muted">Sin teléfono</span>
                                @endif
                            </td>

                            <td class="text-center">
                                @if (!$cliente->es_consumidor_final && $cliente->id != 1)
                                    <a href="{{ route('ventas.cuenta-corriente', $cliente->id) }}"
                                        class="btn btn-sm btn-icon btn-outline-dark me-1" title="Ver cuenta corriente">
                                        <i class="bx bx-wallet"></i>
                                    </a>

                                    <a href="{{ url('/clientes/' . $cliente->id . '/edit') }}"
                                        class="btn btn-sm btn-icon btn-outline-warning me-1" title="Editar Cliente">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>

                                    <form action="{{ url('/clientes/' . $cliente->id) }}" method="POST"
                                        class="d-inline form-delete">
                                        @csrf
                                        @method('DELETE')

                                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-delete"
                                            title="Eliminar Cliente">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bx bx-truck display-4 d-block mb-2 text-secondary"></i>
                                <p class="mb-0 fs-6">
                                    No hay Clientes registrados en esta tienda.
                                </p>
                                <small>
                                    Haz clic en "Nuevo Cliente" para registrar el primero.
                                </small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($clientes->hasPages())
            <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">
                    Mostrando <strong>{{ $clientes->firstItem() }}</strong> a
                    <strong>{{ $clientes->lastItem() }}</strong> de
                    <strong>{{ $clientes->total() }}</strong> Clientes
                </div>

                <div>
                    {{ $clientes->links() }}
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
                    text: "Este cliente será eliminado de forma permanente.",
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
