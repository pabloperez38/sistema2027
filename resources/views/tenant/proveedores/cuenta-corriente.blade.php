@extends('layouts.admin')

@section('title', 'Cuenta corriente del proveedor')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 fw-bold">Cuenta corriente: {{ $proveedor->nombre }}</h5>
        <a href="{{ route('proveedores.index') }}" class="btn btn-outline-secondary">Volver a proveedores</a>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-4">
            <div class="col-md-3"><label class="form-label">Desde</label><input type="date" name="desde" class="form-control" value="{{ request('desde') }}"></div>
            <div class="col-md-3"><label class="form-label">Hasta</label><input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}"></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary me-2">Filtrar</button><a href="{{ route('proveedores.cuenta-corriente', $proveedor) }}" class="btn btn-outline-secondary">Limpiar</a></div>
        </form>

        <div class="row g-3 mb-4">
            <div class="col-md-3"><div class="border rounded p-3"><small class="text-muted">Compras vigentes</small><div class="fs-4 fw-bold">$ {{ number_format($totalComprado, 2, ',', '.') }}</div></div></div>
            <div class="col-md-3"><div class="border rounded p-3"><small class="text-muted">Pagos realizados</small><div class="fs-4 fw-bold text-success">$ {{ number_format($totalPagado, 2, ',', '.') }}</div></div></div>
            <div class="col-md-3"><div class="border rounded p-3"><small class="text-muted">Créditos aplicados</small><div class="fs-4 fw-bold text-info">$ {{ number_format($totalCreditoAplicado, 2, ',', '.') }}</div></div></div>
            <div class="col-md-3"><div class="border rounded p-3"><small class="text-muted">Saldo pendiente</small><div class="fs-4 fw-bold text-danger">$ {{ number_format($saldoPendiente, 2, ',', '.') }}</div></div></div>
        </div>

        <h6 class="fw-bold">Compras pendientes</h6>
        <div class="table-responsive mb-4">
            <table class="table table-striped align-middle">
                <thead><tr><th>Fecha</th><th>Compra</th><th class="text-end">Total</th><th class="text-end">Pagado</th><th class="text-end">Crédito aplicado</th><th class="text-end">Saldo</th><th></th></tr></thead>
                <tbody>
                    @forelse($compras as $compra)
                        @php
                            $pagado = (float) $compra->pagos->sum('monto');
                            $creditoAplicado = (float) $compra->aplicacionesCredito->sum('monto');
                            $saldo = max(0, (float) $compra->total - $pagado - $creditoAplicado);
                        @endphp
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($compra->fecha)->format('d/m/Y') }}</td>
                            <td>#{{ $compra->id }}</td>
                            <td class="text-end">$ {{ number_format($compra->total, 2, ',', '.') }}</td>
                            <td class="text-end">$ {{ number_format($pagado, 2, ',', '.') }}</td>
                            <td class="text-end">$ {{ number_format($creditoAplicado, 2, ',', '.') }}</td>
                            <td class="text-end fw-bold">$ {{ number_format($saldo, 2, ',', '.') }}</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('compras.show', $compra) }}">Ver</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay compras pendientes para este proveedor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h6 class="fw-bold">Créditos a favor del comercio</h6>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="border rounded p-3"><small class="text-muted">Crédito generado</small><div class="fs-5 fw-bold">$ {{ number_format($totalCreditoGenerado, 2, ',', '.') }}</div></div></div>
            <div class="col-md-4"><div class="border rounded p-3"><small class="text-muted">Crédito ya aplicado</small><div class="fs-5 fw-bold text-info">$ {{ number_format($totalCreditoAplicadoHistorico, 2, ',', '.') }}</div></div></div>
            <div class="col-md-4"><div class="border rounded p-3"><small class="text-muted">Crédito disponible</small><div class="fs-5 fw-bold text-success">$ {{ number_format($creditoDisponible, 2, ',', '.') }}</div></div></div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
                <thead><tr><th>Fecha</th><th>Origen</th><th class="text-end">Generado</th><th class="text-end">Disponible</th><th>Observaciones</th></tr></thead>
                <tbody>
                    @forelse($creditos as $credito)
                        <tr>
                            <td>{{ $credito->fecha->format('d/m/Y') }}</td>
                            <td>Devolución de compra #{{ $credito->compra_id }}</td>
                            <td class="text-end">$ {{ number_format($credito->monto, 2, ',', '.') }}</td>
                            <td class="text-end fw-bold">$ {{ number_format($credito->saldo, 2, ',', '.') }}</td>
                            <td>{{ $credito->observaciones ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Todavía no hay créditos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
