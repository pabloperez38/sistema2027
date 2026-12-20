@extends('layouts.admin')

@section('title', 'Dashboard de mi tienda')

@section('content')

    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="d-flex align-items-end row">
                    <div class="col-sm-7">
                        <div class="card-body">
                            <h5 class="card-title text-primary">
                                ¡Bienvenido de nuevo, {{ Auth::user()->name }}! 🚀
                            </h5>

                            <p class="mb-0">
                                Este es el panel de administración de tu tienda.
                            </p>

                            <p class="mt-2 mb-0">
                                Plan contratado:
                                <strong>{{ $tenant->plan?->nombre ?? 'Sin plan asignado' }}</strong>
                            </p>
                        </div>
                    </div>

                    <div class="col-sm-5 text-center text-sm-left">
                        <div class="card-body pb-0 px-0 px-md-4">
                            <img src="{{ asset('assets/img/illustrations/man-with-laptop-light.png') }}" height="140"
                                alt="Dashboard de la tienda" data-app-dark-img="illustrations/man-with-laptop-dark.png"
                                data-app-light-img="illustrations/man-with-laptop-light.png" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">

        {{-- Productos --}}
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="fw-semibold">Productos</span>
                        <span class="badge bg-label-primary rounded p-2">
                            <i class="bx bx-package fs-4"></i>
                        </span>
                    </div>

                    <h3 class="card-title mb-2 mt-3">
                        {{ $totalProductos }}
                    </h3>

                    <p class="mb-2 text-muted">
                        @if ($limiteProductos !== null)
                            De {{ $limiteProductos }} permitidos
                        @else
                            Límite ilimitado
                        @endif
                    </p>

                    @if ($limiteProductos !== null && $limiteProductos > 0)
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-primary" role="progressbar"
                                style="width: {{ $porcentajeProductos }}%" aria-valuenow="{{ $porcentajeProductos }}"
                                aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>

                        <small class="text-muted mt-2 d-block">
                            {{ $porcentajeProductos }}% utilizado
                        </small>
                    @endif
                </div>
            </div>
        </div>

        {{-- Categorías --}}
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="fw-semibold">Categorías</span>
                        <span class="badge bg-label-success rounded p-2">
                            <i class="bx bx-category fs-4"></i>
                        </span>
                    </div>

                    <h3 class="card-title mb-2 mt-3">
                        {{ $totalCategorias }}
                    </h3>

                    <p class="mb-2 text-muted">
                        @if ($limiteCategorias !== null)
                            De {{ $limiteCategorias }} permitidas
                        @else
                            Límite ilimitado
                        @endif
                    </p>

                    @if ($limiteCategorias !== null && $limiteCategorias > 0)
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" role="progressbar"
                                style="width: {{ $porcentajeCategorias }}%" aria-valuenow="{{ $porcentajeCategorias }}"
                                aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>

                        <small class="text-muted mt-2 d-block">
                            {{ $porcentajeCategorias }}% utilizado
                        </small>
                    @endif
                </div>
            </div>
        </div>

        {{-- Sucursales --}}
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="fw-semibold">Sucursales</span>
                        <span class="badge bg-label-warning rounded p-2">
                            <i class="bx bx-store fs-4"></i>
                        </span>
                    </div>

                    <h3 class="card-title mb-2 mt-3">
                        {{ $totalSucursales }}
                    </h3>

                    <p class="mb-2 text-muted">
                        @if ($limiteSucursales !== null)
                            De {{ $limiteSucursales }} permitidas
                        @else
                            Límite ilimitado
                        @endif
                    </p>

                    @if ($limiteSucursales !== null && $limiteSucursales > 0)
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-warning" role="progressbar"
                                style="width: {{ $porcentajeSucursales }}%" aria-valuenow="{{ $porcentajeSucursales }}"
                                aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>

                        <small class="text-muted mt-2 d-block">
                            {{ $porcentajeSucursales }}% utilizado
                        </small>
                    @endif
                </div>
            </div>
        </div>

        {{-- Plan contratado --}}
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="fw-semibold">Mi plan</span>
                        <span class="badge bg-label-info rounded p-2">
                            <i class="bx bx-credit-card fs-4"></i>
                        </span>
                    </div>

                    <h4 class="card-title mt-3 mb-2">
                        {{ $tenant->plan?->nombre ?? 'Sin plan' }}
                    </h4>

                    @if ($tenant->plan)
                        <p class="mb-0 text-muted">
                            ${{ number_format($tenant->plan->precio, 2, ',', '.') }}
                            / {{ $tenant->plan->intervalo }}
                        </p>
                    @else
                        <p class="mb-0 text-muted">
                            No hay un plan asignado.
                        </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Suscripción --}}
        <div class="col-md-6 col-lg-3 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="fw-semibold">Suscripción</span>
                        <span class="badge bg-label-warning rounded p-2">
                            <i class="bx bx-calendar fs-4"></i>
                        </span>
                    </div>

                    <h4 class="card-title mt-3 mb-2">
                        {{ ucfirst(str_replace('_', ' ', $tenant->estado_suscripcion ?? 'Sin estado')) }}
                    </h4>

                    <p class="mb-0 text-muted">
                        Vence:
                        {{ $tenant->fecha_fin_suscripcion
                            ? \Carbon\Carbon::parse($tenant->fecha_fin_suscripcion)->format('d/m/Y')
                            : 'Sin fecha definida' }}
                    </p>
                </div>
            </div>
        </div>

    </div>

    {{-- Características del plan --}}
    @if ($tenant->plan)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                            <div>
                                <h5 class="mb-1">
                                    <i class="bx bx-award text-primary me-2"></i>
                                    Características de tu plan
                                </h5>
                                <p class="text-muted mb-0">
                                    Servicios y beneficios incluidos en tu suscripción.
                                </p>
                            </div>

                            <span class="badge bg-label-primary fs-6">
                                {{ $tenant->plan->nombre }}
                            </span>
                        </div>

                        <div class="d-flex align-items-center p-3 rounded bg-lighter">
                            <div class="avatar me-3">
                                <span class="avatar-initial rounded bg-label-success">
                                    <i class="bx bxl-whatsapp fs-4"></i>
                                </span>
                            </div>
                            <div>
                                <h6 class="mb-1">Soporte por WhatsApp</h6>
                                @if ($tenant->plan->soporte_whatsapp)
                                    <span class="text-success small">
                                        <i class="bx bx-check-circle me-1"></i>
                                        Incluido en tu plan
                                    </span>
                                @else
                                    <span class="text-muted small">
                                        <i class="bx bx-x-circle me-1"></i>
                                        No incluido
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if ($tenant->plan->descripcion)
                            <hr>
                            <div class="d-flex align-items-start">
                                <i class="bx bx-info-circle text-primary fs-4 me-2"></i>
                                <p class="mb-0 text-muted">
                                    {{ $tenant->plan->descripcion }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

@endsection
