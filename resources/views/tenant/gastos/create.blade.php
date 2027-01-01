@extends('layouts.admin')
@section('title', 'Nuevo gasto')
@section('content')
<div class="card shadow-sm"><div class="card-header"><h5 class="mb-0 fw-bold">Registrar gasto</h5></div><div class="card-body">
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ route('gastos.store') }}">@csrf
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Concepto</label><input name="concepto" class="form-control" maxlength="255" required value="{{ old('concepto') }}" placeholder="Ej. Servicio de internet"></div>
<div class="col-md-6"><label class="form-label">Categoría</label><select name="categoria_gasto_id" class="form-select" required><option value="">Seleccionar...</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id }}" @selected(old('categoria_gasto_id')==$categoria->id)>{{ $categoria->nombre }}</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">Proveedor (opcional)</label><select name="proveedor_id" class="form-select"><option value="">Sin proveedor</option>@foreach($proveedores as $proveedor)<option value="{{ $proveedor->id }}" @selected(old('proveedor_id')==$proveedor->id)>{{ $proveedor->nombre }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" required value="{{ old('fecha', now()->toDateString()) }}"></div>
<div class="col-md-3"><label class="form-label">Vencimiento</label><input type="date" name="fecha_vencimiento" class="form-control" value="{{ old('fecha_vencimiento') }}"></div>
<div class="col-md-4"><label class="form-label">Importe total</label><input type="number" name="importe_total" class="form-control" min="0.01" step="0.01" required value="{{ old('importe_total') }}"></div>
<div class="col-md-4"><label class="form-label">N.º comprobante</label><input name="numero_comprobante" class="form-control" value="{{ old('numero_comprobante') }}"></div>
<div class="col-md-12"><label class="form-label">Observaciones</label><textarea name="observaciones" class="form-control" rows="3">{{ old('observaciones') }}</textarea></div>
</div>
<div class="alert alert-info mt-4 mb-3">El gasto quedará pendiente. Los pagos se registran luego y requieren una caja abierta.</div>
<div class="d-flex gap-2"><button class="btn btn-primary">Guardar gasto</button><a href="{{ route('gastos.index') }}" class="btn btn-outline-secondary">Cancelar</a></div>
</form></div></div>
@endsection
