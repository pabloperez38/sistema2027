@extends('layouts.admin')

@section('title', 'Planes y Suscripciones SaaS')

@section('content')
    <div class="row">
        <!-- Encabezado y Botón Crear -->
        <div class="col-12 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h4 class="fw-bold py-1 mb-0">
                        <span class="text-muted fw-light">SaaS /</span> Planes y Precios
                    </h4>
                    <p class="text-muted mb-0">
                        Administra los paquetes de suscripción, límites de recursos y precios de tu plataforma.
                    </p>
                </div>
                <a href="{{ route('admin.planes.create') }}" class="btn btn-primary">
                    <i class="bx bx-plus-circle me-1"></i> Crear Nuevo Plan
                </a>
            </div>
        </div>

        <!-- Tarjetas Visuales de Planes -->
        @foreach ($planes as $plan)
            <div class="col-lg-4 col-md-6 mb-4">
                <div
                    class="card h-100 shadow-sm border-{{ $plan->destacado ? 'primary' : 'light' }} {{ $plan->destacado ? 'border-2' : '' }}">

                    @if ($plan->destacado)
                        <div class="position-absolute top-0 end-0 p-2">
                            <span class="badge bg-primary text-white">
                                <i class="bx bx-star me-1"></i> Popular / Destacado
                            </span>
                        </div>
                    @endif

                    <div class="card-body d-flex flex-column">

                        <!-- Nombre y estado -->
                        <div class="d-flex align-items-center mb-3">
                            <div class="avatar avatar-md me-3">
                                <span class="avatar-initial rounded-circle bg-label-{{ $plan->color ?? 'primary' }}">
                                    <i class="bx bx-package fs-4"></i>
                                </span>
                            </div>
                            <div>
                                <h5 class="card-title mb-0 fw-bold">{{ $plan->nombre }}</h5>
                                <span class="badge bg-label-{{ $plan->activo ? 'success' : 'secondary' }}">
                                    {{ $plan->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </div>
                        </div>

                        <!-- Descripción -->
                        <p class="card-text text-muted small mb-3">
                            {{ $plan->descripcion ?? 'Sin descripción configurada.' }}
                        </p>

                        <!-- Precio -->
                        <div class="my-3 py-2 text-center bg-lighter rounded">
                            <div class="d-flex justify-content-center align-items-baseline">
                                <span class="fs-4 fw-bold text-primary">$</span>
                                <span class="display-6 fw-bolder text-primary">
                                    {{ number_format($plan->precio, 2, ',', '.') }}
                                </span>
                                <span class="text-muted ms-1">/ {{ $plan->intervalo }}</span>
                            </div>
                        </div>

                        <!-- Lista de Características / Límites -->
                        <ul class="list-unstyled my-3 flex-grow-1">

                            <!-- Productos -->
                            <li class="mb-2 d-flex align-items-center">
                                <i class="bx bx-check-circle text-success me-2 fs-5"></i>
                                <span>
                                    <strong>
                                        {{ is_null($plan->limite_productos) ? 'Ilimitados' : number_format($plan->limite_productos, 0, ',', '.') }}
                                    </strong>
                                    Productos
                                </span>
                            </li>

                            <!-- Categorías -->
                            <li class="mb-2 d-flex align-items-center">
                                <i class="bx bx-check-circle text-success me-2 fs-5"></i>
                                <span>
                                    <strong>
                                        {{ is_null($plan->limite_categorias) ? 'Ilimitadas' : number_format($plan->limite_categorias, 0, ',', '.') }}
                                    </strong>
                                    Categorías
                                </span>
                            </li>

                            <!-- Sucursales -->
                            <li class="mb-2 d-flex align-items-center">
                                <i class="bx bx-check-circle text-success me-2 fs-5"></i>
                                <span>
                                    <strong>
                                        {{ is_null($plan->limite_sucursales) ? 'Ilimitadas' : number_format($plan->limite_sucursales, 0, ',', '.') }}
                                    </strong>
                                    {{ $plan->limite_sucursales === 1 ? 'Sucursal' : 'Sucursales' }}
                                </span>
                            </li>

                            <!-- Listas de precios -->
                            <li class="mb-2 d-flex align-items-center">
                                <i class="bx bx-check-circle text-success me-2 fs-5"></i>
                                <span>
                                    <strong>
                                        {{ is_null($plan->limite_listas_precios) ? 'Ilimitadas' : number_format($plan->limite_listas_precios, 0, ',', '.') }}
                                    </strong>
                                    {{ $plan->limite_listas_precios === 1 ? 'Lista de precios' : 'Listas de precios' }}
                                </span>
                            </li>

                            <!-- Soporte WhatsApp -->
                            <li class="mb-2 d-flex align-items-center">
                                <i
                                    class="bx {{ $plan->soporte_whatsapp ? 'bx-check-circle text-success' : 'bx-x-circle text-muted' }} me-2 fs-5"></i>
                                <span
                                    class="{{ $plan->soporte_whatsapp ? '' : 'text-muted text-decoration-line-through' }}">
                                    Soporte directo por WhatsApp
                                </span>
                            </li>

                            <!-- Tiendas activas -->
                            <li class="mt-3 pt-2 border-top d-flex align-items-center justify-content-between">
                                <span class="text-muted small">
                                    <i class="bx bx-store me-1"></i> Tiendas activas:
                                </span>
                                <span class="badge bg-label-info fw-bold">
                                    {{ $plan->tenants_count }}
                                </span>
                            </li>
                        </ul>

                        <!-- Acciones -->
                        <div class="d-flex gap-2 mt-2">
                            <a href="{{ route('admin.planes.edit', $plan->id) }}" class="btn btn-outline-warning w-100">
                                <i class="bx bx-edit-alt me-1"></i> Editar
                            </a>

                            <form action="{{ route('admin.planes.destroy', $plan->id) }}" method="POST"
                                class="d-inline form-delete-plan">
                                @csrf
                                @method('DELETE')

                                <button type="button" class="btn btn-outline-danger btn-delete-plan"
                                    data-name="{{ $plan->nombre }}" data-tenants="{{ $plan->tenants_count }}"
                                    title="Eliminar Plan">
                                    <i class="bx bx-trash"></i>
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        @endforeach

        <!-- Sin planes registrados -->
        @if ($planes->isEmpty())
            <div class="col-12">
                <div class="card text-center py-5">
                    <div class="card-body">
                        <i class="bx bx-package bx-lg text-secondary mb-3"></i>
                        <h5>No hay planes registrados</h5>
                        <p class="text-muted">
                            Crea planes para que tus clientes puedan suscribir sus tiendas.
                        </p>
                        <a href="{{ route('admin.planes.create') }}" class="btn btn-primary">
                            <i class="bx bx-plus-circle me-1"></i> Crear Primer Plan
                        </a>
                    </div>
                </div>
            </div>
        @endif

    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.btn-delete-plan').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();

                const form = this.closest('form');
                const planName = this.getAttribute('data-name');
                const tenantsCount = parseInt(this.getAttribute('data-tenants') || '0');

                if (tenantsCount > 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No se puede eliminar',
                        text: `El plan "${planName}" tiene ${tenantsCount} tienda(s) suscrita(s). Debes reasignar las tiendas a otro plan antes de poder eliminarlo.`,
                        confirmButtonText: 'Entendido',
                        confirmButtonColor: '#696cff',
                        scrollbarPadding: false,
                        heightAuto: false
                    });
                    return;
                }

                Swal.fire({
                    title: '¿Eliminar Plan?',
                    text: `¿Estás seguro de eliminar el plan "${planName}"? Esta acción no se puede deshacer.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ff3e1d',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    scrollbarPadding: false,
                    heightAuto: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
