 @extends('layouts.admin')

 @section('title', 'Listado de Sucursales')

 @section('content')
     <div class="card shadow-sm">
         <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
             <h5 class="mb-0 fw-bold">
                 <i class="bx bx-git-branch me-2 text-primary"></i> Administración de Sucursales
             </h5>

             <a href="{{ route('sucursales.create') }}" class="btn btn-primary">
                 <i class="bx bx-plus-circle me-1"></i> Nueva Sucursal
             </a>
         </div>

         <hr class="m-0" />

         <div class="table-responsive text-nowrap">
             <table class="table table-striped table-hover align-middle">
                 <thead class="table-light">
                     <tr>
                         <th>#</th>
                         <th>Sucursal</th>
                         <th>Contacto</th>
                         <th>Tipo</th>
                         <th>Estado</th>
                         <th class="text-center">Acciones</th>
                     </tr>
                 </thead>

                 <tbody class="table-border-bottom-0">
                     @forelse ($sucursales as $sucursal)
                         <tr>
                             <td class="fw-bold text-muted">
                                 {{ $sucursales->firstItem() + $loop->index }}
                             </td>

                             <td>
                                 <div class="d-flex flex-column">
                                     <span class="fw-bold text-dark fs-6">
                                         {{ $sucursal->nombre }}
                                     </span>

                                     @if ($sucursal->direccion)
                                         <small class="text-muted">
                                             <i class="bx bx-map me-1"></i>
                                             {{ $sucursal->direccion }}
                                         </small>
                                     @endif
                                 </div>
                             </td>

                             <td>
                                 @if ($sucursal->telefono)
                                     <div>
                                         <i class="bx bx-phone me-1 text-muted"></i>
                                         {{ $sucursal->telefono }}
                                     </div>
                                 @endif

                                 @if ($sucursal->email)
                                     <small class="text-muted">
                                         <i class="bx bx-envelope me-1"></i>
                                         {{ $sucursal->email }}
                                     </small>
                                 @endif

                                 @if (!$sucursal->telefono && !$sucursal->email)
                                     <span class="text-muted">Sin contacto</span>
                                 @endif
                             </td>

                             <td>
                                 @if ($sucursal->principal)
                                     <span class="badge bg-label-primary fw-semibold">
                                         <i class="bx bx-star me-1"></i> Principal
                                     </span>
                                 @else
                                     <span class="badge bg-label-secondary">
                                         <i class="bx bx-store me-1"></i> Sucursal
                                     </span>
                                 @endif
                             </td>

                             <td>
                                 @if ($sucursal->activa)
                                     <span class="badge bg-label-success">
                                         <i class="bx bx-check-circle me-1"></i> Activa
                                     </span>
                                 @else
                                     <span class="badge bg-label-danger">
                                         <i class="bx bx-x-circle me-1"></i> Inactiva
                                     </span>
                                 @endif
                             </td>

                             <td class="text-center">
                                 <a href="{{ route('sucursales.edit', $sucursal->id) }}"
                                     class="btn btn-sm btn-icon btn-outline-warning me-1" title="Editar sucursal">
                                     <i class="bx bx-edit-alt"></i>
                                 </a>

                                 @if (!$sucursal->principal)
                                     <form action="{{ route('sucursales.destroy', $sucursal->id) }}" method="POST"
                                         class="d-inline form-delete">
                                         @csrf
                                         @method('DELETE')

                                         <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-delete"
                                             title="Eliminar sucursal">
                                             <i class="bx bx-trash"></i>
                                         </button>
                                     </form>
                                 @endif
                             </td>
                         </tr>
                     @empty
                         <tr>
                             <td colspan="6" class="text-center py-5 text-muted">
                                 <i class="bx bx-git-branch display-4 d-block mb-2 text-secondary"></i>
                                 <p class="mb-0 fs-6">No hay sucursales registradas.</p>
                                 <small>Haz clic en "Nueva Sucursal" para agregar una.</small>
                             </td>
                         </tr>
                     @endforelse
                 </tbody>
             </table>
         </div>

         @if ($sucursales->hasPages())
             <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                 <div class="text-muted small">
                     Mostrando <strong>{{ $sucursales->firstItem() }}</strong> a
                     <strong>{{ $sucursales->lastItem() }}</strong> de
                     <strong>{{ $sucursales->total() }}</strong> sucursales
                 </div>

                 <div>
                     {{ $sucursales->links() }}
                 </div>
             </div>
         @endif
     </div>
 @endsection

 @push('scripts')
     <script>
         document.querySelectorAll('.btn-delete').forEach(button => {
             button.addEventListener('click', function() {
                 const form = this.closest('form');

                 Swal.fire({
                     title: '¿Estás seguro?',
                     text: 'La sucursal será eliminada de forma permanente.',
                     icon: 'warning',
                     showCancelButton: true,
                     confirmButtonColor: '#ff3e1d',
                     cancelButtonColor: '#8592a3',
                     confirmButtonText: 'Sí, eliminar',
                     cancelButtonText: 'Cancelar'
                 }).then((result) => {
                     if (result.isConfirmed) {
                         form.submit();
                     }
                 });
             });
         });
     </script>
 @endpush
