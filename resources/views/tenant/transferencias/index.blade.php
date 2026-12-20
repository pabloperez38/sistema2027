 @extends('layouts.admin')

 @section('title', 'Listado de Transferencias')

 @section('content')
     <div class="card shadow-sm">
         <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
             <h5 class="mb-0 fw-bold">
                 <i class="bx bx-transfer me-2 text-primary"></i> Transferencias entre Sucursales
             </h5>

             <a href="{{ route('transferencias.create') }}" class="btn btn-primary">
                 <i class="bx bx-plus-circle me-1"></i> Nueva Transferencia
             </a>
         </div>

         <hr class="m-0" />

         <div class="table-responsive text-nowrap">
             <table class="table table-striped table-hover align-middle">
                 <thead class="table-light">
                     <tr>
                         <th style="width: 70px;">#</th>
                         <th>Fecha</th>
                         <th>Sucursal de Origen</th>
                         <th>Sucursal de Destino</th>
                         <th>Productos</th>
                         <th>Usuario</th>
                         <th style="width: 110px;" class="text-center">Acciones</th>
                     </tr>
                 </thead>

                 <tbody class="table-border-bottom-0">
                     @forelse ($transferencias as $transferencia)
                         <tr>
                             <td class="fw-bold">
                                 {{ $transferencias->firstItem() + $loop->index }}
                             </td>

                             <td>
                                 <i class="bx bx-calendar me-1 text-muted"></i>
                                 {{ \Carbon\Carbon::parse($transferencia->fecha)->format('d/m/Y') }}
                             </td>

                             <td>
                                 <span class="badge bg-label-warning fs-6 fw-semibold">
                                     <i class="bx bx-store me-1"></i>
                                     {{ $transferencia->sucursalOrigen->nombre ?? 'Sucursal no disponible' }}
                                 </span>
                             </td>

                             <td>
                                 <span class="badge bg-label-success fs-6 fw-semibold">
                                     <i class="bx bx-store me-1"></i>
                                     {{ $transferencia->sucursalDestino->nombre ?? 'Sucursal no disponible' }}
                                 </span>
                             </td>

                             <td>
                                 <span class="badge bg-label-primary fs-6">
                                     {{ $transferencia->detalles->count() }}
                                     {{ $transferencia->detalles->count() === 1 ? 'producto' : 'productos' }}
                                 </span>
                             </td>

                             <td>
                                 <i class="bx bx-user me-1 text-muted"></i>
                                 {{ $transferencia->usuario->name ?? 'Usuario no disponible' }}
                             </td>

                             <td class="text-center">
                                 <a href="{{ route('transferencias.show', $transferencia->id) }}"
                                     class="btn btn-sm btn-icon btn-outline-primary" title="Ver detalle de transferencia">
                                     <i class="bx bx-show"></i>
                                 </a>
                             </td>
                         </tr>
                     @empty
                         <tr>
                             <td colspan="7" class="text-center py-5 text-muted">
                                 <i class="bx bx-transfer display-4 d-block mb-2 text-secondary"></i>

                                 <p class="mb-0 fs-6">
                                     No hay transferencias registradas.
                                 </p>

                                 <small>
                                     Haz clic en "Nueva Transferencia" para realizar la primera.
                                 </small>
                             </td>
                         </tr>
                     @endforelse
                 </tbody>
             </table>
         </div>

         @if ($transferencias->hasPages())
             <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                 <div class="text-muted small">
                     Mostrando <strong>{{ $transferencias->firstItem() }}</strong> a
                     <strong>{{ $transferencias->lastItem() }}</strong> de
                     <strong>{{ $transferencias->total() }}</strong> transferencias
                 </div>

                 <div>
                     {{ $transferencias->links() }}
                 </div>
             </div>
         @endif
     </div>
 @endsection
