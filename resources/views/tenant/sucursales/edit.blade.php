 @extends('layouts.admin')

 @section('title', 'Editar Sucursal')

 @section('content')
     <div class="row">
         <div class="col-xl-12 col-lg-12 mx-auto">
             <div class="card mb-4 shadow-sm">
                 <div class="card-header d-flex justify-content-between align-items-center py-3">
                     <h5 class="mb-0 fw-bold">
                         <i class="bx bx-edit-alt me-2 text-primary"></i> Editar Sucursal
                     </h5>

                     <a href="{{ route('sucursales.index') }}" class="btn btn-sm btn-outline-secondary">
                         <i class="bx bx-arrow-back me-1"></i> Volver a Sucursales
                     </a>
                 </div>

                 <hr class="m-0" />

                 <div class="card-body pt-4">
                     <form action="{{ route('sucursales.update', ['sucursal' => $sucursal->id]) }}" method="POST">
                         @csrf
                         @method('PUT')

                         <!-- Información de la sucursal -->
                         <div class="card bg-lighter border-0 p-3 mb-3">
                             <h6 class="fw-bold mb-3 text-secondary">
                                 <i class="bx bx-store me-1"></i> Información de la Sucursal
                             </h6>

                             <div class="row g-3">
                                 <div class="col-md-6">
                                     <label class="form-label" for="nombre">
                                         Nombre de la Sucursal <span class="text-danger">*</span>
                                     </label>

                                     <div class="input-group input-group-merge">
                                         <span class="input-group-text"><i class="bx bx-store"></i></span>
                                         <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                             id="nombre" name="nombre" value="{{ old('nombre', $sucursal->nombre) }}"
                                             required />
                                     </div>

                                     @error('nombre')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>

                                 <div class="col-md-6">
                                     <label class="form-label" for="direccion">Dirección</label>

                                     <div class="input-group input-group-merge">
                                         <span class="input-group-text"><i class="bx bx-map"></i></span>
                                         <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                                             id="direccion" name="direccion"
                                             value="{{ old('direccion', $sucursal->direccion) }}" />
                                     </div>

                                     @error('direccion')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>

                                 <div class="col-md-6">
                                     <label class="form-label" for="telefono">Teléfono</label>

                                     <div class="input-group input-group-merge">
                                         <span class="input-group-text"><i class="bx bx-phone"></i></span>
                                         <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                                             id="telefono" name="telefono"
                                             value="{{ old('telefono', $sucursal->telefono) }}" />
                                     </div>

                                     @error('telefono')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>

                                 <div class="col-md-6">
                                     <label class="form-label" for="email">Correo Electrónico</label>

                                     <div class="input-group input-group-merge">
                                         <span class="input-group-text"><i class="bx bx-envelope"></i></span>
                                         <input type="email" class="form-control @error('email') is-invalid @enderror"
                                             id="email" name="email" value="{{ old('email', $sucursal->email) }}" />
                                     </div>

                                     @error('email')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>
                             </div>
                         </div>

                         <!-- Estado -->
                         <div class="card bg-lighter border-0 p-3 mb-3">
                             <h6 class="fw-bold mb-3 text-secondary">
                                 <i class="bx bx-toggle-left me-1"></i> Estado de la Sucursal
                             </h6>

                             @if ($sucursal->principal)
                                 <input type="hidden" name="activa" value="1">

                                 <div class="alert alert-info mb-0">
                                     <i class="bx bx-info-circle me-1"></i>
                                     Esta es la sucursal principal y debe permanecer activa.
                                 </div>
                             @else
                                 <div class="col-md-6">
                                     <label class="form-label" for="activa">Estado <span
                                             class="text-danger">*</span></label>

                                     <div class="input-group input-group-merge">
                                         <span class="input-group-text"><i class="bx bx-toggle-left"></i></span>
                                         <select class="form-select @error('activa') is-invalid @enderror" id="activa"
                                             name="activa" required>
                                             <option value="1"
                                                 {{ old('activa', $sucursal->activa ? '1' : '0') == '1' ? 'selected' : '' }}>
                                                 Activa
                                             </option>
                                             <option value="0"
                                                 {{ old('activa', $sucursal->activa ? '1' : '0') == '0' ? 'selected' : '' }}>
                                                 Inactiva
                                             </option>
                                         </select>
                                     </div>

                                     @error('activa')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>
                             @endif
                         </div>

                         <!-- Botones -->
                         <div class="d-flex gap-2 pt-2">
                             <button type="submit" class="btn btn-primary px-4">
                                 <i class="bx bx-save me-1"></i> Actualizar Sucursal
                             </button>

                             <a href="{{ route('sucursales.index') }}" class="btn btn-outline-secondary">
                                 Cancelar
                             </a>
                         </div>
                     </form>
                 </div>
             </div>
         </div>
     </div>
 @endsection
