@extends('layouts.admin')

@section('title', 'Historial de Cajas')

@section('content')

    <div class="card shadow-sm">

        {{-- Encabezado --}}
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">

            <div>
                <h5 class="mb-1">
                    <i class="bx bx-history me-1"></i>
                    Historial de Aperturas y Cierres
                </h5>
                <small class="text-muted">
                    Registro histórico de las operaciones de caja.
                </small>
            </div>

            <a href="{{ route('caja.index') }}" class="btn btn-secondary btn-sm">
                <i class="bx bx-arrow-back me-1"></i>
                Volver a Caja
            </a>

        </div>

        <hr class="m-0" />

        <div class="card-body">

            {{-- Mensajes --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            {{-- Tabla --}}
            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Apertura</th>
                            <th>Cierre</th>
                            <th class="text-end">Inicial</th>
                            <th class="text-end">Esperado</th>
                            <th class="text-end">Contado</th>
                            <th class="text-end">Diferencia</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($historial as $apertura)
                            <tr>

                                <td>
                                    <strong>{{ $historial->firstItem() + $loop->index }}</strong>
                                </td>

                                <td>
                                    {{ $apertura->fecha_apertura ? $apertura->fecha_apertura->format('d/m/Y H:i') : '-' }}
                                </td>

                                <td>
                                    {{ $apertura->fecha_cierre ? $apertura->fecha_cierre->format('d/m/Y H:i') : '-' }}
                                </td>

                                <td class="text-end">
                                    $ {{ number_format($apertura->monto_inicial, 2, ',', '.') }}
                                </td>

                                <td class="text-end">
                                    {{ $apertura->monto_esperado !== null ? '$ ' . number_format($apertura->monto_esperado, 2, ',', '.') : '-' }}
                                </td>

                                <td class="text-end">
                                    {{ $apertura->monto_real !== null ? '$ ' . number_format($apertura->monto_real, 2, ',', '.') : '-' }}
                                </td>

                                <td class="text-end">
                                    @if ($apertura->diferencia !== null)
                                        <strong
                                            class="{{ $apertura->diferencia < 0 ? 'text-danger' : ($apertura->diferencia > 0 ? 'text-success' : '') }}">
                                            $ {{ number_format($apertura->diferencia, 2, ',', '.') }}
                                        </strong>
                                    @else
                                        -
                                    @endif
                                </td>

                                <td>
                                    @if ($apertura->fecha_cierre)
                                        <span class="badge bg-label-secondary">
                                            Cerrada
                                        </span>
                                    @else
                                        <span class="badge bg-label-success">
                                            Abierta
                                        </span>
                                    @endif
                                </td>

                                <td class="text-center">

                                    <a href="{{ route('caja.movimientos', $apertura->id) }}" class="btn btn-sm btn-info"
                                        title="Consultar movimientos">

                                        <i class="bx bx-list-ul me-1"></i>
                                        Movimientos

                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="bx bx-info-circle fs-3 d-block mb-2"></i>
                                    No hay aperturas de caja registradas.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Paginación --}}
            @if ($historial->hasPages())
                <div class="mt-3">
                    {{ $historial->links() }}
                </div>
            @endif

        </div>

    </div>

@endsection
