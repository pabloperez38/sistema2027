@extends('layouts.admin')
@section('title', 'Categorías de gastos')
@section('content')
<div class="card shadow-sm"><div class="card-header"><h5 class="mb-0 fw-bold">Categorías de gastos</h5></div><div class="card-body">
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ route('gastos.categorias.store') }}" class="row g-3 mb-4">@csrf
<div class="col-md-4"><label class="form-label">Nombre</label><input name="nombre" class="form-control" maxlength="100" required value="{{ old('nombre') }}"></div>
<div class="col-md-6"><label class="form-label">Descripción</label><input name="descripcion" class="form-control" value="{{ old('descripcion') }}"></div>
<div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Agregar</button></div></form>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Categoría</th><th>Descripción</th><th>Gastos</th><th>Estado</th><th>Acción</th></tr></thead><tbody>
@forelse($categorias as $categoria)<tr><td class="fw-semibold">{{ $categoria->nombre }}</td><td>{{ $categoria->descripcion ?: '—' }}</td><td>{{ $categoria->gastos_count }}</td><td><span class="badge {{ $categoria->activa ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $categoria->activa ? 'Activa' : 'Inactiva' }}</span></td><td><form method="POST" action="{{ route('gastos.categorias.update', $categoria) }}">@csrf @method('PUT')<input type="hidden" name="nombre" value="{{ $categoria->nombre }}"><input type="hidden" name="descripcion" value="{{ $categoria->descripcion }}"><input type="hidden" name="activa" value="{{ $categoria->activa ? 0 : 1 }}"><button class="btn btn-sm btn-outline-{{ $categoria->activa ? 'warning' : 'success' }}">{{ $categoria->activa ? 'Desactivar' : 'Activar' }}</button></form></td></tr>
@empty<tr><td colspan="5" class="text-center text-muted py-4">Todavía no hay categorías.</td></tr>@endforelse
</tbody></table></div>{{ $categorias->links() }}</div></div>
@endsection
