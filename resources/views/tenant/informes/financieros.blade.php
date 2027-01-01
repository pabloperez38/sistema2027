@extends('layouts.admin')

@section('title', 'Informes financieros')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="mb-1">Informes financieros</h4>
        <p class="text-muted mb-0">Resumen de operaciones y dinero efectivamente ingresado o egresado.</p>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('informes.financieros') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="desde" class="form-label">Desde</label>
                <input type="date" id="desde" name="desde" class="form-control" value="{{ $desde }}">
            </div>
            <div class="col-md-3">
                <label for="hasta" class="form-label">Hasta</label>
                <input type="date" id="hasta" name="hasta" class="form-control" value="{{ $hasta }}">
            </div>
            <div class="col-md-3">
                <label for="sucursal_id" class="form-label">Sucursal</label>
                <select id="sucursal_id" name="sucursal_id" class="form-select">
                    <option value="todas" @selected($sucursalSeleccionada === 'todas')>Todas las sucursales</option>
                    @foreach ($sucursales as $sucursal)
                        <option value="{{ $sucursal->id }}" @selected((string) $sucursal->id === $sucursalSeleccionada)>{{ $sucursal->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Aplicar filtros</button>
                <a href="{{ route('informes.financieros') }}" class="btn btn-outline-secondary">Limpiar</a>
            </div>
        </form>
        @if ($errors->any())
            <div class="alert alert-danger mt-3 mb-0">{{ $errors->first() }}</div>
        @endif
        <small class="text-muted d-block mt-3">Período: {{ \Carbon\Carbon::parse($desde)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($hasta)->format('d/m/Y') }} · {{ $sucursalNombre }}</small>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="card h-100"><div class="card-body">
            <span class="text-muted">Ingresos de caja</span>
            <h4 class="text-success mb-0 mt-2">$ {{ number_format($ingresos, 2, ',', '.') }}</h4>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card h-100"><div class="card-body">
            <span class="text-muted">Egresos de caja</span>
            <h4 class="text-danger mb-0 mt-2">$ {{ number_format($egresos, 2, ',', '.') }}</h4>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card h-100"><div class="card-body">
            <span class="text-muted">Flujo neto de caja</span>
            <h4 class="mb-0 mt-2">$ {{ number_format($flujoNeto, 2, ',', '.') }}</h4>
        </div></div>
    </div>
</div>

<div class="alert alert-info">
    <strong>Importante:</strong> los ingresos y egresos se calculan desde los movimientos de caja. Las ventas, compras y gastos se muestran como operaciones y obligaciones; sus pagos no se vuelven a sumar al flujo de caja.
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-4 col-md-6">
        <div class="card h-100"><div class="card-header"><h5 class="mb-0">Ventas confirmadas</h5></div><div class="card-body">
            <div class="d-flex justify-content-between mb-2"><span>Total vendido</span><strong>$ {{ number_format($totalVentas, 2, ',', '.') }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span>Pagos aplicados</span><strong>$ {{ number_format($totalCobradoVentas, 2, ',', '.') }}</strong></div>
            <hr><div class="d-flex justify-content-between"><span>Saldo de estas ventas</span><strong>$ {{ number_format($saldoVentas, 2, ',', '.') }}</strong></div>
            <small class="text-muted d-block mt-2">{{ $ventas->count() }} operaciones en el período.</small>
        </div></div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="card h-100"><div class="card-header"><h5 class="mb-0">Compras con cuenta corriente</h5></div><div class="card-body">
            <div class="d-flex justify-content-between mb-2"><span>Total comprado</span><strong>$ {{ number_format($totalCompras, 2, ',', '.') }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span>Pagos realizados</span><strong>$ {{ number_format($totalPagadoCompras, 2, ',', '.') }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span>Créditos aplicados</span><strong>$ {{ number_format($creditosAplicados, 2, ',', '.') }}</strong></div>
            <hr><div class="d-flex justify-content-between"><span>Saldo pendiente</span><strong>$ {{ number_format($saldoCompras, 2, ',', '.') }}</strong></div>
            <small class="text-muted d-block mt-2">{{ $compras->count() }} operaciones en el período. No incluye compras históricas sin gestión de pagos.</small>
        </div></div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="card h-100"><div class="card-header"><h5 class="mb-0">Gastos</h5></div><div class="card-body">
            <div class="d-flex justify-content-between mb-2"><span>Total registrado</span><strong>$ {{ number_format($totalGastos, 2, ',', '.') }}</strong></div>
            <div class="d-flex justify-content-between mb-2"><span>Pagos realizados</span><strong>$ {{ number_format($totalPagadoGastos, 2, ',', '.') }}</strong></div>
            <hr><div class="d-flex justify-content-between"><span>Saldo pendiente</span><strong>$ {{ number_format($saldoGastos, 2, ',', '.') }}</strong></div>
            <small class="text-muted d-block mt-2">{{ $gastos->count() }} gastos no anulados en el período.</small>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Ingresos de caja por medio de pago</h5></div>
            <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Medio</th><th class="text-end">Importe</th></tr></thead><tbody>
                @forelse ($ingresosPorMedio as $medio => $importe)
                    <tr><td>{{ ucfirst(str_replace('_', ' ', $medio)) }}</td><td class="text-end">$ {{ number_format($importe, 2, ',', '.') }}</td></tr>
                @empty <tr><td colspan="2" class="text-center text-muted">Sin ingresos en el período.</td></tr> @endforelse
            </tbody></table></div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Egresos de caja por medio de pago</h5></div>
            <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Medio</th><th class="text-end">Importe</th></tr></thead><tbody>
                @forelse ($egresosPorMedio as $medio => $importe)
                    <tr><td>{{ ucfirst(str_replace('_', ' ', $medio)) }}</td><td class="text-end">$ {{ number_format($importe, 2, ',', '.') }}</td></tr>
                @empty <tr><td colspan="2" class="text-center text-muted">Sin egresos en el período.</td></tr> @endforelse
            </tbody></table></div>
        </div>
    </div>
</div>
@endsection
