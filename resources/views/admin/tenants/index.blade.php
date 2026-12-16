@extends('layouts.admin')

@section('title', 'Listado de Tiendas (Tenants)')

@section('content')
    <div class="row">
        <div class="col-12">

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Tiendas Registradas</h5>
                    <a href="{{ route('admin.tenants.create') }}" class="btn btn-primary">
                        <i class="bx bx-plus-circle me-1"></i> Nueva Tienda
                    </a>
                </div>

                <div class="table-responsive text-nowrap">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 60px;">#</th>
                                <th>Nombre de la Tienda</th>
                                <th>Subdominio / URL</th>
                                <th>Plan SaaS</th>
                                <th>Suscripción</th>
                                <th>Base de Datos</th>
                                <th class="text-center" style="width: 150px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="table-border-bottom-0">
                            @forelse ($tenants as $tenant)
                                <tr>
                                    <!-- Número Correlativo -->
                                    <td class="text-center">
                                        <span class="badge badge-center rounded-pill bg-label-secondary fw-bold">
                                            {{ $loop->iteration }}
                                        </span>
                                    </td>

                                    <!-- Nombre de la Tienda con Avatar -->
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar avatar-sm me-3">
                                                <span class="avatar-initial rounded-circle bg-label-primary">
                                                    <i class="bx bx-store-alt"></i>
                                                </span>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 fw-semibold">{{ $tenant->name ?? $tenant->id }}</h6>
                                                <small class="text-muted">ID: {{ $tenant->id }}</small>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Subdominio / URL -->
                                    <td>
                                        @foreach ($tenant->domains as $domain)
                                            <a href="http://{{ $domain->domain }}" target="_blank"
                                                class="badge bg-label-info text-decoration-none py-2 px-3">
                                                <i class="bx bx-link-external me-1"></i> {{ $domain->domain }}
                                            </a>
                                        @endforeach
                                    </td>

                                    <!-- Plan SaaS -->
                                    <td>
                                        @if ($tenant->plan)
                                            <span class="badge bg-label-{{ $tenant->plan->color ?? 'primary' }} py-2 px-3">
                                                <i class="bx bx-package me-1"></i> {{ $tenant->plan->nombre }}
                                            </span>
                                        @else
                                            <span class="badge bg-label-secondary py-2 px-3">Sin Plan</span>
                                        @endif
                                    </td>

                                    <!-- Estado de Suscripción -->
                                    <td>
                                        @php
                                            $dias = $tenant->diasRestantes();
                                            $estaVencido = $tenant->estaVencido();
                                            $estado = $tenant->estado_suscripcion;
                                        @endphp

                                        @if ($estado === 'cancelada')
                                            <span class="badge bg-label-danger">
                                                <i class="bx bx-x-circle me-1"></i> Cancelada
                                            </span>
                                        @elseif ($estado === 'vencida' || $estaVencido)
                                            <span class="badge bg-label-danger">
                                                <i class="bx bx-x-circle me-1"></i> Vencida
                                            </span>
                                        @elseif ($estado === 'prueba_gratis')
                                            @if ($dias !== null && $dias <= 3)
                                                <span class="badge bg-label-danger">
                                                    <i class="bx bx-error-circle me-1"></i> Prueba por vencer
                                                    ({{ $dias }}d)
                                                </span>
                                            @elseif ($dias !== null && $dias <= 7)
                                                <span class="badge bg-label-warning">
                                                    <i class="bx bx-time-five me-1"></i> Prueba ({{ $dias }}d)
                                                </span>
                                            @else
                                                <span class="badge bg-label-warning">
                                                    <i class="bx bx-time-five me-1"></i> Prueba ({{ $dias ?? '-' }}d)
                                                </span>
                                            @endif
                                        @elseif ($estado === 'activa')
                                            @if ($dias === 0)
                                                <span class="badge bg-label-danger">
                                                    <i class="bx bx-alarm-exclamation me-1"></i> Vence hoy
                                                </span>
                                            @elseif ($dias !== null && $dias <= 3)
                                                <span class="badge bg-label-danger">
                                                    <i class="bx bx-error-circle me-1"></i> Vence pronto
                                                    ({{ $dias }}d)
                                                </span>
                                            @elseif ($dias !== null && $dias <= 7)
                                                <span class="badge bg-label-warning">
                                                    <i class="bx bx-time-five me-1"></i> Por vencer ({{ $dias }}d)
                                                </span>
                                            @else
                                                <span class="badge bg-label-success">
                                                    <i class="bx bx-check-circle me-1"></i> Activa ({{ $dias ?? '-' }}d)
                                                </span>
                                            @endif
                                        @else
                                            <span class="badge bg-label-secondary">
                                                Estado desconocido
                                            </span>
                                        @endif

                                        @if ($tenant->fecha_fin_suscripcion)
                                            <div class="small text-muted mt-1">
                                                Vence:
                                                {{ \Carbon\Carbon::parse($tenant->fecha_fin_suscripcion)->format('d/m/Y') }}
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Base de Datos -->
                                    <td>
                                        <span class="badge bg-label-dark py-2 px-3">
                                            <i class="bx bx-data me-1"></i>
                                            {{ config('tenancy.database.prefix', 'tenant') }}{{ $tenant->id }}
                                        </span>
                                    </td>

                                    <!-- Acciones -->
                                    <td class="text-center">
                                        <div class="d-inline-flex align-items-center gap-1">

                                            <!-- Botón Renovación Rápida -->
                                            <button type="button"
                                                class="btn btn-icon btn-sm btn-outline-success btn-renovar-tenant"
                                                data-bs-toggle="modal" data-bs-target="#modalRenovarSuscripcion"
                                                data-id="{{ $tenant->id }}"
                                                data-name="{{ $tenant->name ?? $tenant->id }}"
                                                data-plan-id="{{ $tenant->plan_id ?? '' }}"
                                                data-plan-nombre="{{ $tenant->plan->nombre ?? 'Sin Plan' }}"
                                                data-fecha-vence="{{ $tenant->fecha_fin_suscripcion ? \Carbon\Carbon::parse($tenant->fecha_fin_suscripcion)->format('d/m/Y') : 'Sin fecha' }}"
                                                data-vencido="{{ $estaVencido ? '1' : '0' }}" title="Renovar Suscripción">
                                                <i class="bx bx-calendar-plus"></i>
                                            </button>

                                            <a href="{{ route('admin.tenants.edit', $tenant->id) }}"
                                                class="btn btn-icon btn-sm btn-outline-warning" title="Editar Tienda">
                                                <i class="bx bx-edit-alt"></i>
                                            </a>

                                            <form action="{{ route('admin.tenants.destroy', $tenant->id) }}" method="POST"
                                                class="d-inline form-delete-tenant">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                    class="btn btn-icon btn-sm btn-outline-danger btn-delete-tenant"
                                                    data-name="{{ $tenant->name ?? $tenant->id }}" title="Eliminar Tienda">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bx bx-info-circle bx-md mb-2 d-block text-secondary"></i>
                                        <p class="mb-0">No hay tiendas registradas aún.</p>
                                        <small>Haz clic en <strong>"Nueva Tienda"</strong> para crear la primera.</small>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Renovación Rápida de Suscripción -->
    <div class="modal fade" id="modalRenovarSuscripcion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formRenovarSuscripcion" method="POST" class="modal-content border-0 shadow-lg">
                @csrf
                <div class="modal-header bg-success text-white py-3">
                    <h5 class="modal-title text-white d-flex align-items-center gap-2 mb-0">
                        <i class="bx bx-calendar-check fs-4"></i> Renovar Suscripción SaaS
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Resumen de la Tienda -->
                    <div class="p-3 mb-4 rounded-3" style="background: #f8f9fa; border: 1px solid #e9ecef;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-semibold">Tienda:</span>
                            <strong class="text-dark fs-6" id="modalTenantNombre"></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-semibold">Plan Actual:</span>
                            <span class="badge bg-label-primary" id="modalTenantPlan"></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-semibold">Vencimiento Actual:</span>
                            <span class="fw-semibold text-muted" id="modalTenantVence"></span>
                        </div>
                    </div>

                    <!-- Selección de Plan -->
                    <div class="mb-3">
                        <label for="modalPlanId" class="form-label fw-bold">Plan a Asignar / Mantener:</label>
                        <select name="plan_id" id="modalPlanId" class="form-select" required>
                            @foreach ($planes as $plan)
                                <option value="{{ $plan->id }}">
                                    {{ $plan->nombre }} — ${{ number_format($plan->precio, 2) }}/{{ $plan->intervalo }}
                                    ({{ $plan->limite_productos ? $plan->limite_productos . ' prod.' : 'Prod. Ilimitados' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Tiempo a Extender -->
                    <div class="mb-3">
                        <label for="modalMeses" class="form-label fw-bold">Tiempo de Renovación:</label>
                        <select name="meses" id="modalMeses" class="form-select" required>
                            <option value="1" selected>+1 Mes (30 días)</option>
                            <option value="3">+3 Meses (Trimestral)</option>
                            <option value="6">+6 Meses (Semestral)</option>
                            <option value="12">+1 Año (12 Meses)</option>
                        </select>
                        <small class="text-muted">
                            <i class="bx bx-info-circle me-1"></i> La fecha se extenderá automáticamente y el estado pasará
                            a <strong>Activo</strong>.
                        </small>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bx bx-check-circle me-1"></i> Confirmar y Reactivar
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Manejador del Modal de Renovación Rápida
        document.querySelectorAll('.btn-renovar-tenant').forEach(button => {
            button.addEventListener('click', function() {
                const tenantId = this.getAttribute('data-id');
                const tenantName = this.getAttribute('data-name');
                const planId = this.getAttribute('data-plan-id');
                const planNombre = this.getAttribute('data-plan-nombre');
                const fechaVence = this.getAttribute('data-fecha-vence');
                const isVencido = this.getAttribute('data-vencido') === '1';

                // Configurar acción del formulario
                const form = document.getElementById('formRenovarSuscripcion');
                form.action = "{{ url('/admin/tenants') }}/" + encodeURIComponent(tenantId) + "/renovar";

                // Rellenar datos en el modal
                document.getElementById('modalTenantNombre').textContent = tenantName;
                document.getElementById('modalTenantPlan').textContent = planNombre;
                document.getElementById('modalTenantVence').innerHTML = isVencido ?
                    `<span class="badge bg-label-danger"><i class="bx bx-error-circle me-1"></i> Vencido (${fechaVence})</span>` :
                    `<span class="badge bg-label-success">${fechaVence}</span>`;

                // Seleccionar el plan actual por defecto
                if (planId) {
                    document.getElementById('modalPlanId').value = planId;
                }
            });
        });

        // Manejador de Eliminación de Tienda
        document.querySelectorAll('.btn-delete-tenant').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const form = this.closest('form');
                const tenantName = this.getAttribute('data-name');

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: `Se eliminará la tienda "${tenantName}" y toda su base de datos de forma permanente.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ff3e1d',
                    cancelButtonColor: '#8592a3',
                    confirmButtonText: 'Sí, eliminar tienda',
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
