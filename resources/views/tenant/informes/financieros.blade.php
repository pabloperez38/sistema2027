@extends('layouts.admin')

@section('title', 'Informes financieros')

@push('styles')
<style>
    .informe-financiero { --if-radius: 1rem; }
    .informe-financiero .if-heading-icon {
        width: 3rem; height: 3rem; display: inline-flex; align-items: center; justify-content: center;
        border-radius: 1rem; background: rgba(105,108,255,.12); color: #696cff; font-size: 1.55rem;
    }
    .informe-financiero .if-filter-card,
    .informe-financiero .if-panel { border: 1px solid #e7eaf0; border-radius: var(--if-radius); }
    .informe-financiero .if-kpi {
        position: relative; overflow: hidden; border: 1px solid #e7eaf0; border-radius: var(--if-radius);
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .informe-financiero .if-kpi:hover { transform: translateY(-3px); box-shadow: 0 .6rem 1.5rem rgba(67,89,113,.10); }
    .informe-financiero .if-kpi::after {
        content: ""; position: absolute; width: 110px; height: 110px; right: -38px; top: -42px;
        border-radius: 50%; background: var(--if-soft); opacity: .75;
    }
    .informe-financiero .if-kpi-icon {
        width: 2.8rem; height: 2.8rem; flex: 0 0 2.8rem; display: inline-flex; align-items: center;
        justify-content: center; border-radius: .9rem; background: var(--if-soft); color: var(--if-color); font-size: 1.45rem;
    }
    .informe-financiero .if-kpi-label { color: #697a8d; font-size: .82rem; font-weight: 600; letter-spacing: .02em; }
    .informe-financiero .if-kpi-value { color: #384551; font-size: clamp(1.35rem, 2vw, 1.8rem); font-weight: 700; letter-spacing: -.035em; }
    .informe-financiero .if-kpi-note { color: #8592a3; font-size: .76rem; }
    .informe-financiero .if-green { --if-color: #28a879; --if-soft: rgba(40,168,121,.13); }
    .informe-financiero .if-red { --if-color: #e35d6a; --if-soft: rgba(227,93,106,.13); }
    .informe-financiero .if-blue { --if-color: #4682d8; --if-soft: rgba(70,130,216,.13); }
    .informe-financiero .if-purple { --if-color: #8965d5; --if-soft: rgba(137,101,213,.13); }
    .informe-financiero .if-orange { --if-color: #e59a3b; --if-soft: rgba(229,154,59,.15); }
    .informe-financiero .if-teal { --if-color: #20a6a6; --if-soft: rgba(32,166,166,.13); }
    .informe-financiero .if-section-title { color: #566a7f; font-size: .78rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .informe-financiero .if-panel .card-header { background: transparent; border-bottom: 1px solid #eef0f4; padding: 1.1rem 1.25rem; }
    .informe-financiero .if-panel .card-body { padding: 1.25rem; }
    .informe-financiero .if-operation-icon {
        width: 2.5rem; height: 2.5rem; display: inline-flex; align-items: center; justify-content: center;
        border-radius: .8rem; font-size: 1.3rem;
    }
    .informe-financiero .if-detail-row { padding: .65rem 0; border-bottom: 1px dashed #e9edf2; }
    .informe-financiero .if-detail-row:last-of-type { border-bottom: 0; }
    .informe-financiero .if-period {
        display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .75rem;
        border-radius: 2rem; background: #f0f2ff; color: #696cff; font-size: .78rem; font-weight: 600;
    }
    .informe-financiero .if-payment-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .85rem 1.25rem; border-bottom: 1px solid #f0f2f5; }
    .informe-financiero .if-payment-row:last-child { border-bottom: 0; }
    .informe-financiero .if-payment-name { color: #566a7f; font-weight: 600; text-transform: capitalize; }
    .informe-financiero .if-note { border: 0; border-left: 4px solid #696cff; border-radius: .75rem; background: #f4f5ff; color: #566a7f; }
    @media (max-width: 575.98px) {
        .informe-financiero .if-kpi-value { font-size: 1.35rem; }
        .informe-financiero .if-panel .card-header, .informe-financiero .if-panel .card-body { padding: 1rem; }
    }
</style>
@endpush

@section('content')
<div class="informe-financiero">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="if-heading-icon"><i class="bx bx-line-chart"></i></span>
            <div>
                <h4 class="mb-1 fw-bold">Panel financiero</h4>
                <p class="text-muted mb-0">Una visión clara del dinero que entra, sale y queda pendiente.</p>
            </div>
        </div>
        <span class="if-period"><i class="bx bx-calendar"></i>{{ \Carbon\Carbon::parse($desde)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($hasta)->format('d/m/Y') }}</span>
    </div>

    <div class="card if-filter-card shadow-sm mb-4">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <i class="bx bx-filter-alt text-primary fs-4"></i>
                <h6 class="mb-0 fw-bold">Filtros del informe</h6>
                <span class="text-muted small ms-auto">{{ $sucursalNombre }}</span>
            </div>
            <form method="GET" action="{{ route('informes.financieros') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="desde" class="form-label small fw-semibold">Desde</label>
                    <input type="date" id="desde" name="desde" class="form-control" value="{{ $desde }}">
                </div>
                <div class="col-md-3">
                    <label for="hasta" class="form-label small fw-semibold">Hasta</label>
                    <input type="date" id="hasta" name="hasta" class="form-control" value="{{ $hasta }}">
                </div>
                <div class="col-md-3">
                    <label for="sucursal_id" class="form-label small fw-semibold">Sucursal</label>
                    <select id="sucursal_id" name="sucursal_id" class="form-select">
                        <option value="todas" @selected($sucursalSeleccionada === 'todas')>Todas las sucursales</option>
                        @foreach ($sucursales as $sucursal)
                            <option value="{{ $sucursal->id }}" @selected((string) $sucursal->id === $sucursalSeleccionada)>{{ $sucursal->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="bx bx-check me-1"></i>Aplicar</button>
                    <a href="{{ route('informes.financieros') }}" class="btn btn-outline-secondary" title="Limpiar filtros"><i class="bx bx-eraser"></i></a>
                </div>
            </form>
            @if ($errors->any())
                <div class="alert alert-danger mt-3 mb-0">{{ $errors->first() }}</div>
            @endif
        </div>
    </div>

    <div class="if-section-title mb-3"><i class="bx bx-wallet me-1"></i> Resumen de caja</div>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4">
            <div class="card if-kpi if-green h-100 shadow-sm"><div class="card-body p-3 p-lg-4 position-relative">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div><div class="if-kpi-label">Ingresos de caja</div><div class="if-kpi-value text-success mt-2">$ {{ number_format($ingresos, 2, ',', '.') }}</div><div class="if-kpi-note mt-2">Dinero efectivamente ingresado</div></div>
                    <span class="if-kpi-icon"><i class="bx bx-trending-up"></i></span>
                </div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-4">
            <div class="card if-kpi if-red h-100 shadow-sm"><div class="card-body p-3 p-lg-4 position-relative">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div><div class="if-kpi-label">Egresos de caja</div><div class="if-kpi-value text-danger mt-2">$ {{ number_format($egresos, 2, ',', '.') }}</div><div class="if-kpi-note mt-2">Dinero efectivamente egresado</div></div>
                    <span class="if-kpi-icon"><i class="bx bx-trending-down"></i></span>
                </div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-4">
            <div class="card if-kpi {{ $flujoNeto >= 0 ? 'if-blue' : 'if-orange' }} h-100 shadow-sm"><div class="card-body p-3 p-lg-4 position-relative">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div><div class="if-kpi-label">Flujo neto de caja</div><div class="if-kpi-value mt-2 {{ $flujoNeto >= 0 ? 'text-primary' : 'text-warning' }}">$ {{ number_format($flujoNeto, 2, ',', '.') }}</div><div class="if-kpi-note mt-2">Ingresos menos egresos</div></div>
                    <span class="if-kpi-icon"><i class="bx bx-transfer-alt"></i></span>
                </div>
            </div></div>
        </div>
    </div>

    <div class="alert if-note d-flex align-items-start gap-2 mb-4">
        <i class="bx bx-info-circle fs-4 text-primary"></i>
        <div><strong>Cómo leer este informe:</strong> los ingresos y egresos se calculan desde los movimientos de caja. Las ventas, compras y gastos se muestran como operaciones y obligaciones; sus pagos no se vuelven a sumar al flujo de caja.</div>
    </div>

    <div class="if-section-title mb-3"><i class="bx bx-receipt me-1"></i> Operaciones y saldos</div>
    <div class="row g-3 mb-4">
        <div class="col-xl-4 col-md-6">
            <div class="card if-panel h-100 shadow-sm">
                <div class="card-header d-flex align-items-center gap-3">
                    <span class="if-operation-icon if-green" style="background:rgba(40,168,121,.13);color:#28a879"><i class="bx bx-shopping-bag"></i></span>
                    <div><h6 class="mb-0 fw-bold">Ventas confirmadas</h6><small class="text-muted">{{ $ventas->count() }} operaciones</small></div>
                </div>
                <div class="card-body">
                    <div class="if-detail-row d-flex justify-content-between gap-2"><span class="text-muted">Total vendido</span><strong>$ {{ number_format($totalVentas, 2, ',', '.') }}</strong></div>
                    <div class="if-detail-row d-flex justify-content-between gap-2"><span class="text-muted">Pagos aplicados</span><strong class="text-success">$ {{ number_format($totalCobradoVentas, 2, ',', '.') }}</strong></div>
                    <div class="d-flex justify-content-between align-items-center gap-2 pt-3"><span class="fw-semibold">Saldo de estas ventas</span><strong class="fs-5 text-primary">$ {{ number_format($saldoVentas, 2, ',', '.') }}</strong></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card if-panel h-100 shadow-sm">
                <div class="card-header d-flex align-items-center gap-3">
                    <span class="if-operation-icon" style="background:rgba(229,154,59,.15);color:#d58a2d"><i class="bx bx-cart-download"></i></span>
                    <div><h6 class="mb-0 fw-bold">Compras con cuenta corriente</h6><small class="text-muted">{{ $compras->count() }} operaciones</small></div>
                </div>
                <div class="card-body">
                    <div class="if-detail-row d-flex justify-content-between gap-2"><span class="text-muted">Total comprado</span><strong>$ {{ number_format($totalCompras, 2, ',', '.') }}</strong></div>
                    <div class="if-detail-row d-flex justify-content-between gap-2"><span class="text-muted">Pagos realizados</span><strong class="text-success">$ {{ number_format($totalPagadoCompras, 2, ',', '.') }}</strong></div>
                    <div class="if-detail-row d-flex justify-content-between gap-2"><span class="text-muted">Créditos aplicados</span><strong class="text-info">$ {{ number_format($creditosAplicados, 2, ',', '.') }}</strong></div>
                    <div class="d-flex justify-content-between align-items-center gap-2 pt-3"><span class="fw-semibold">Saldo pendiente</span><strong class="fs-5 text-warning">$ {{ number_format($saldoCompras, 2, ',', '.') }}</strong></div>
                    <small class="text-muted d-block mt-3">No incluye compras históricas sin gestión de pagos.</small>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card if-panel h-100 shadow-sm">
                <div class="card-header d-flex align-items-center gap-3">
                    <span class="if-operation-icon" style="background:rgba(137,101,213,.13);color:#8965d5"><i class="bx bx-file-blank"></i></span>
                    <div><h6 class="mb-0 fw-bold">Gastos</h6><small class="text-muted">{{ $gastos->count() }} gastos no anulados</small></div>
                </div>
                <div class="card-body">
                    <div class="if-detail-row d-flex justify-content-between gap-2"><span class="text-muted">Total registrado</span><strong>$ {{ number_format($totalGastos, 2, ',', '.') }}</strong></div>
                    <div class="if-detail-row d-flex justify-content-between gap-2"><span class="text-muted">Pagos realizados</span><strong class="text-success">$ {{ number_format($totalPagadoGastos, 2, ',', '.') }}</strong></div>
                    <div class="d-flex justify-content-between align-items-center gap-2 pt-3"><span class="fw-semibold">Saldo pendiente</span><strong class="fs-5 text-warning">$ {{ number_format($saldoGastos, 2, ',', '.') }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="if-section-title mb-3"><i class="bx bx-credit-card me-1"></i> Movimientos por medio de pago</div>
    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card if-panel h-100 shadow-sm">
                <div class="card-header d-flex align-items-center gap-2">
                    <span class="if-operation-icon" style="background:rgba(40,168,121,.13);color:#28a879"><i class="bx bx-log-in-circle"></i></span>
                    <div><h6 class="mb-0 fw-bold">Ingresos de caja</h6><small class="text-muted">Distribución por medio de pago</small></div>
                </div>
                @forelse ($ingresosPorMedio as $medio => $importe)
                    <div class="if-payment-row"><span class="if-payment-name"><i class="bx bx-wallet me-2 text-muted"></i>{{ ucfirst(str_replace('_', ' ', $medio)) }}</span><strong class="text-success">$ {{ number_format($importe, 2, ',', '.') }}</strong></div>
                @empty
                    <div class="card-body text-center text-muted py-4"><i class="bx bx-inbox fs-1 d-block mb-2"></i>No hay ingresos en el período seleccionado.</div>
                @endforelse
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card if-panel h-100 shadow-sm">
                <div class="card-header d-flex align-items-center gap-2">
                    <span class="if-operation-icon" style="background:rgba(227,93,106,.13);color:#e35d6a"><i class="bx bx-log-out-circle"></i></span>
                    <div><h6 class="mb-0 fw-bold">Egresos de caja</h6><small class="text-muted">Distribución por medio de pago</small></div>
                </div>
                @forelse ($egresosPorMedio as $medio => $importe)
                    <div class="if-payment-row"><span class="if-payment-name"><i class="bx bx-wallet me-2 text-muted"></i>{{ ucfirst(str_replace('_', ' ', $medio)) }}</span><strong class="text-danger">$ {{ number_format($importe, 2, ',', '.') }}</strong></div>
                @empty
                    <div class="card-body text-center text-muted py-4"><i class="bx bx-inbox fs-1 d-block mb-2"></i>No hay egresos en el período seleccionado.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
