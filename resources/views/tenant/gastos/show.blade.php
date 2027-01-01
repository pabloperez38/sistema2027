@extends('layouts.admin')
@section('title', 'Detalle del gasto')
@section('content')
@php $pagado=(float)$gasto->pagos->sum('monto'); $saldo=max(0,(float)$gasto->importe_total-$pagado); @endphp
<div class="card shadow-sm mb-4"><div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0 fw-bold">Gasto #{{ $gasto->id }}</h5><a href="{{ route('gastos.index') }}" class="btn btn-outline-secondary btn-sm">Volver</a></div><div class="card-body">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row g-3">
<div class="col-md-6"><small class="text-muted">Concepto</small><div class="fw-semibold">{{ $gasto->concepto }}</div></div>
<div class="col-md-3"><small class="text-muted">Categoría</small><div>{{ $gasto->categoria->nombre }}</div></div>
<div class="col-md-3"><small class="text-muted">Proveedor</small><div>{{ $gasto->proveedor->nombre ?? 'Sin proveedor' }}</div></div>
<div class="col-md-3"><small class="text-muted">Fecha</small><div>{{ $gasto->fecha->format('d/m/Y') }}</div></div>
<div class="col-md-3"><small class="text-muted">Vencimiento</small><div>{{ $gasto->fecha_vencimiento?->format('d/m/Y') ?? '—' }}</div></div>
<div class="col-md-2"><small class="text-muted">Total</small><div class="fw-bold">$ {{ number_format($gasto->importe_total,2,',','.') }}</div></div>
<div class="col-md-2"><small class="text-muted">Pagado</small><div class="fw-bold text-success">$ {{ number_format($pagado,2,',','.') }}</div></div>
<div class="col-md-2"><small class="text-muted">Saldo</small><div class="fw-bold text-danger">$ {{ number_format($saldo,2,',','.') }}</div></div>
</div></div></div>
@if($gasto->estado !== 'anulado' && $saldo > 0)
<div class="card shadow-sm mb-4"><div class="card-header"><h6 class="mb-0 fw-bold">Registrar pago</h6></div><div class="card-body">
@if(!$apertura)<div class="alert alert-warning mb-0">La caja de esta sucursal está cerrada. Abrí la caja para poder registrar un pago.</div>
@else
<form method="POST" action="{{ route('gastos.pagar',$gasto) }}" class="row g-3">@csrf
<div class="col-md-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" required value="{{ old('fecha',now()->toDateString()) }}"></div>
<div class="col-md-3"><label class="form-label">Medio de pago</label><select name="medio_pago" class="form-select" required><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option><option value="tarjeta">Tarjeta</option></select></div>
<div class="col-md-3"><label class="form-label">Importe</label><input type="number" name="monto" class="form-control" min="0.01" max="{{ $saldo }}" step="0.01" required><small class="text-muted">Saldo: $ {{ number_format($saldo,2,',','.') }}</small></div>
<div class="col-md-3"><label class="form-label">Observaciones</label><input name="observaciones" class="form-control"></div>
<div class="col-12"><button class="btn btn-success"><i class="bx bx-check me-1"></i>Registrar pago y egreso</button></div>
</form>
@endif
</div></div>
@endif
@if($gasto->estado !== 'anulado' && $gasto->pagos->isEmpty())
<div class="mb-4 text-end">
    <form method="POST" action="{{ route('gastos.anular', $gasto) }}" onsubmit="return confirm('¿Querés anular este gasto? Esta acción no se puede deshacer.');">
        @csrf @method('PATCH')
        <button class="btn btn-outline-danger btn-sm"><i class="bx bx-x-circle me-1"></i>Anular gasto</button>
    </form>
</div>
@endif
<div class="card shadow-sm"><div class="card-header"><h6 class="mb-0 fw-bold">Historial de pagos</h6></div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Fecha</th><th>Medio</th><th>Apertura de caja</th><th>Importe</th><th>Observaciones</th></tr></thead><tbody>
@forelse($gasto->pagos as $pago)<tr><td>{{ $pago->fecha->format('d/m/Y') }}</td><td>{{ ucfirst($pago->medio_pago) }}</td><td>#{{ $pago->caja_apertura_id }}</td><td class="fw-bold">$ {{ number_format($pago->monto,2,',','.') }}</td><td>{{ $pago->observaciones ?? '—' }}</td></tr>
@empty<tr><td colspan="5" class="text-center text-muted py-4">Todavía no hay pagos.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
