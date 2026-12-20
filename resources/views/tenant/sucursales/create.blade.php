 @extends('layouts.admin')

 @section('title', 'Registrar Sucursal')

 @section('content')
     <div class="row">
         <div class="col-xl-12 col-lg-12 mx-auto">
             <div class="card mb-4 shadow-sm">
                 <div class="card-header d-flex justify-content-between align-items-center py-3">
                     <h5 class="mb-0 fw-bold">
                         <i class="bx bx-git-branch me-2 text-primary"></i> Registrar Nueva Sucursal
                     </h5>

                     <a href="{{ route('sucursales.index') }}" class="btn btn-sm btn-outline-secondary">
                         <i class="bx bx-arrow-back me-1"></i> Volver a Sucursales
                     </a>
                 </div>

                 <hr class="m-0" />

                 <div class="card-body pt-4">
                     <form action="{{ route('sucursales.store') }}" method="POST">
                         @csrf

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
                                         <span class="input-group-text">
                                             <i class="bx bx-store"></i>
                                         </span>

                                         <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                             id="nombre" name="nombre" value="{{ old('nombre') }}"
                                             placeholder="Ej: Sucursal Centro" required autofocus />
                                     </div>

                                     @error('nombre')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>

                                 <div class="col-md-6">
                                     <label class="form-label" for="direccion">
                                         Dirección
                                     </label>

                                     <div class="input-group input-group-merge">
                                         <span class="input-group-text">
                                             <i class="bx bx-map"></i>
                                         </span>

                                         <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                                             id="direccion" name="direccion" value="{{ old('direccion') }}"
                                             placeholder="Ej: Av. San Lorenzo 123" />
                                     </div>

                                     @error('direccion')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>

                                 <div class="col-md-6">
                                     <label class="form-label" for="telefono">
                                         Teléfono
                                     </label>

                                     <div class="input-group input-group-merge">
                                         <span class="input-group-text">
                                             <i class="bx bx-phone"></i>
                                         </span>

                                         <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                                             id="telefono" name="telefono" value="{{ old('telefono') }}"
                                             placeholder="Ej: 345 4123456" />
                                     </div>

                                     @error('telefono')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>

                                 <div class="col-md-6">
                                     <label class="form-label" for="email">
                                         Correo Electrónico
                                     </label>

                                     <div class="input-group input-group-merge">
                                         <span class="input-group-text">
                                             <i class="bx bx-envelope"></i>
                                         </span>

                                         <input type="email" class="form-control @error('email') is-invalid @enderror"
                                             id="email" name="email" value="{{ old('email') }}"
                                             placeholder="Ej: sucursal@comercio.com" />
                                     </div>

                                     @error('email')
                                         <div class="invalid-feedback d-block">{{ $message }}</div>
                                     @enderror
                                 </div>
                             </div>
                         </div>

                         <!-- Información adicional -->
                         <div class="alert alert-info d-flex align-items-start mb-3" role="alert">
                             <i class="bx bx-info-circle me-2 fs-4"></i>
                             <div>
                                 <strong>Importante:</strong>
                                 La nueva sucursal se creará como sucursal secundaria y quedará activa.
                                 La sucursal principal no se modifica.
                             </div>
                         </div>

                         <!-- Botones de acción -->
                         <div class="d-flex gap-2 pt-2">
                             <button type="submit" class="btn btn-primary px-4">
                                 <i class="bx bx-save me-1"></i> Guardar Sucursal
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
