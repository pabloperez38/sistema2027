@extends('layouts.admin')

@section('title', 'Historial de stock')

@section('content')
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1 fw-bold"><i class="bx bx-package me-2 text-primary"></i>{{ $producto->nombre }}</h5>
                <small class="text-muted">Historial de stock del producto{{ $producto->codigo ? ' · Código: '.$producto->codigo : '' }}</small>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('inventario.ajustes.create', ['producto_id' => $producto->id]) }}" class="btn btn-primary">
                    <i class="bx bx-plus-circle me-1"></i> Ajustar stock
                </a>
                <a href="{{ route('inventario.movimientos.index', ['producto_id' => $producto->id]) }}" class="btn btn-outline-secondary">
                    Ver historial general
                </a>
            </div>
        </div>

        <div class="card-body">
            <h6 class="fw-semibold mb-3">Existencias actuales por sucursal</h6>
            <div class="row g-3">
                @forelse ($stocks as $sucursal)
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small">{{ $sucursal->nombre }}</div>
                            <div class="fs-4 fw-bold">{{ number_format((int) $sucursal->pivot->stock, 0, ',', '.') }}</div>
                            <div class="small text-muted">unidades</div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-muted">El producto todavía no tiene stock asociado a sucursales.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <h6 class="mb-0 fw-bold">Movimientos registrados</h6>
        </div>
        <div class="card-body border-bottom">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Sucursal</label>
                    <select name="sucursal_id" class="form-select">
                        <option value="">Todas las sucursales</option>
                        @foreach ($sucursales as $sucursal)
                            <option value="{{ $sucursal->id }}" @selected(request('sucursal_id') == $sucursal->id)>{{ $sucursal->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-outline-primary" type="submit"><i class="bx bx-filter-alt me-1"></i>Filtrar</button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Sucursal</th>
                        <th>Tipo</th>
                        <th class="text-end">Entrada</th>
                        <th class="text-end">Salida</th>
                        <th class="text-end">Antes</th>
                        <th class="text-end">Después</th>
                        <th>Usuario / motivo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimientos as $movimiento)
                        <tr>
                            <td class="text-nowrap">{{ $movimiento->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $movimiento->sucursal?->nombre }}</td>
                            <td><span class="badge bg-label-secondary">{{ str_replace('_', ' ', ucfirst($movimiento->tipo)) }}</span></td>
                            <td class="text-end text-success">{{ $movimiento->sentido === 'entrada' ? $movimiento->cantidad : '—' }}</td>
                            <td class="text-end text-danger">{{ $movimiento->sentido === 'salida' ? $movimiento->cantidad : '—' }}</td>
                            <td class="text-end">{{ $movimiento->stock_anterior }}</td>
                            <td class="text-end fw-semibold">{{ $movimiento->stock_posterior }}</td>
                            <td>
                                <div>{{ $movimiento->usuario?->name ?? 'Sistema / migración' }}</div>
                                @if ($movimiento->observaciones)
                                    <small class="text-muted text-wrap">{{ $movimiento->observaciones }}</small>
                                @endif
                                @if ($movimiento->referencia_type && $movimiento->referencia_id)
                                    <div class="small text-muted">{{ class_basename($movimiento->referencia_type) }} #{{ $movimiento->referencia_id }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Todavía no hay movimientos registrados para este producto.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movimientos->hasPages())
            <div class="card-footer">{{ $movimientos->links() }}</div>
        @endif
    </div>
@endsection
