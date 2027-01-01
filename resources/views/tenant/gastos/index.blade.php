@extends('layouts.admin')

@section('title', 'Gastos')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0 fw-bold">Gastos de la sucursal</h5>
        <div class="d-flex gap-2"><a href="{{ route('gastos.categorias.index') }}" class="btn btn-outline-secondary">Categorías</a><a href="{{ route('gastos.create') }}" class="btn btn-primary"><i class="bx bx-plus-circle me-1"></i>Nuevo gasto</a></div>
    </div>
    <div class="card-body">
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3"><label class="form-label">Estado</label><select name="estado" class="form-select"><option value="">Todos</option>@foreach(['pendiente'=>'Pendiente','parcial'=>'Parcial','pagado'=>'Pagado','anulado'=>'Anulado'] as $v=>$label)<option value="{{ $v }}" @selected(request('estado')===$v)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Desde</label><input type="date" name="desde" class="form-control" value="{{ request('desde') }}"></div>
            <div class="col-md-3"><label class="form-label">Hasta</label><input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}"></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-outline-primary me-2">Filtrar</button><a href="{{ route('gastos.index') }}" class="btn btn-outline-secondary">Limpiar</a></div>
        </form>
        <div class="table-responsive"><table class="table table-hover align-middle">
            <thead><tr><th>Fecha</th><th>Concepto</th><th>Categoría</th><th>Proveedor</th><th>Total</th><th>Pagado</th><th>Saldo</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse($gastos as $gasto)
                @php $pagado = (float) $gasto->pagos->sum('monto'); $saldo = max(0, (float)$gasto->importe_total - $pagado); @endphp
                <tr><td>{{ $gasto->fecha->format('d/m/Y') }}</td><td class="fw-semibold">{{ $gasto->concepto }}</td><td>{{ $gasto->categoria->nombre }}</td><td>{{ $gasto->proveedor->nombre ?? '—' }}</td><td>$ {{ number_format($gasto->importe_total,2,',','.') }}</td><td>$ {{ number_format($pagado,2,',','.') }}</td><td class="fw-bold">$ {{ number_format($saldo,2,',','.') }}</td><td><span class="badge bg-label-{{ $gasto->estado==='pagado'?'success':($gasto->estado==='anulado'?'danger':($gasto->estado==='parcial'?'info':'warning')) }}">{{ ucfirst($gasto->estado) }}</span></td><td><a href="{{ route('gastos.show',$gasto) }}" class="btn btn-sm btn-outline-info">Ver</a></td></tr>
            @empty <tr><td colspan="9" class="text-center text-muted py-5">No hay gastos para los filtros seleccionados.</td></tr> @endforelse
            </tbody>
        </table></div>
        {{ $gastos->links() }}
    </div>
</div>
@endsection
