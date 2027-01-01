@extends('layouts.admin')

@section('title', 'Movimientos de stock')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1 fw-bold"><i class="bx bx-history me-2 text-primary"></i>Movimientos de stock</h5>
                <small class="text-muted">Historial de entradas, salidas y ajustes por sucursal.</small>
            </div>
            <a href="{{ route('inventario.ajustes.create') }}" class="btn btn-primary">
                <i class="bx bx-plus-circle me-1"></i> Registrar ajuste
            </a>
        </div>

        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('inventario.movimientos.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Producto</label>
                    <select name="producto_id" class="form-select">
                        <option value="">Todos los productos</option>
                        @foreach ($productos as $producto)
                            <option value="{{ $producto->id }}" @selected(request('producto_id') == $producto->id)>
                                {{ $producto->nombre }}{{ $producto->codigo ? ' · '.$producto->codigo : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sucursal</label>
                    <select name="sucursal_id" class="form-select">
                        <option value="">Todas las sucursales</option>
                        @foreach ($sucursales as $sucursal)
                            <option value="{{ $sucursal->id }}" @selected($sucursalSeleccionada == $sucursal->id)>
                                {{ $sucursal->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipo</label>
                    <select name="tipo" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($tipos as $valor => $nombre)
                            <option value="{{ $valor }}" @selected(request('tipo') === $valor)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Desde</label>
                    <input type="date" name="desde" class="form-control" value="{{ request('desde') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Hasta</label>
                    <input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}">
                </div>
                <div class="col-md-1 d-grid">
                    <button class="btn btn-outline-primary" type="submit" title="Filtrar"><i class="bx bx-filter-alt"></i></button>
                </div>
                <div class="col-12">
                    <a href="{{ route('inventario.movimientos.index') }}" class="small">Limpiar filtros</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Producto</th>
                        <th>Sucursal</th>
                        <th>Movimiento</th>
                        <th class="text-end">Entrada</th>
                        <th class="text-end">Salida</th>
                        <th class="text-end">Stock anterior</th>
                        <th class="text-end">Stock nuevo</th>
                        <th>Usuario / referencia</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimientos as $movimiento)
                        <tr>
                            <td class="text-nowrap">
                                {{ $movimiento->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td>
                                <a href="{{ route('inventario.productos.movimientos', $movimiento->producto_id) }}" class="fw-semibold">
                                    {{ $movimiento->producto?->nombre ?? 'Producto eliminado' }}
                                </a>
                            </td>
                            <td>{{ $movimiento->sucursal?->nombre ?? 'Sucursal eliminada' }}</td>
                            <td>
                                <span class="badge bg-label-secondary">{{ $tipos[$movimiento->tipo] ?? $movimiento->tipo }}</span>
                                @if ($movimiento->observaciones)
                                    <div class="small text-muted text-wrap" style="max-width: 260px">{{ $movimiento->observaciones }}</div>
                                @endif
                            </td>
                            <td class="text-end text-success">{{ $movimiento->sentido === 'entrada' ? number_format($movimiento->cantidad, 0, ',', '.') : '—' }}</td>
                            <td class="text-end text-danger">{{ $movimiento->sentido === 'salida' ? number_format($movimiento->cantidad, 0, ',', '.') : '—' }}</td>
                            <td class="text-end">{{ number_format($movimiento->stock_anterior, 0, ',', '.') }}</td>
                            <td class="text-end fw-semibold">{{ number_format($movimiento->stock_posterior, 0, ',', '.') }}</td>
                            <td>
                                <div>{{ $movimiento->usuario?->name ?? 'Sistema / migración' }}</div>
                                @if ($movimiento->referencia_type && $movimiento->referencia_id)
                                    <small class="text-muted">{{ class_basename($movimiento->referencia_type) }} #{{ $movimiento->referencia_id }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">No hay movimientos para los filtros seleccionados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movimientos->hasPages())
            <div class="card-footer">{{ $movimientos->links() }}</div>
        @endif
    </div>
@endsection
