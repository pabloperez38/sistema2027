@extends('layouts.admin')

@section('title', 'Editar Plan - ' . $plan->nombre)

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-edit text-warning me-1"></i> Editar Plan:
                        <span class="text-primary">{{ $plan->nombre }}</span>
                    </h5>
                    <a href="{{ route('admin.planes.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver a Planes
                    </a>
                </div>

                <div class="card-body">
                    <form action="{{ route('admin.planes.update', $plan->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- Sección 1: Datos Básicos -->
                        <h6 class="fw-bold text-primary mb-3">
                            <i class="bx bx-info-circle me-1"></i> Información General
                        </h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="nombre">
                                    Nombre del Plan <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                    id="nombre" name="nombre" value="{{ old('nombre', $plan->nombre) }}"
                                    placeholder="Ej: Básico, Pro, Empresarial" required autofocus />
                                @error('nombre')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="slug">Slug / Identificador</label>
                                <input type="text" class="form-control @error('slug') is-invalid @enderror"
                                    id="slug" name="slug" value="{{ old('slug', $plan->slug) }}"
                                    placeholder="ej: plan-basico" />
                                @error('slug')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 mb-3">
                                <label class="form-label" for="descripcion">Descripción Breve</label>
                                <textarea class="form-control @error('descripcion') is-invalid @enderror" id="descripcion" name="descripcion"
                                    rows="2" placeholder="Describe a quién va dirigido este paquete...">{{ old('descripcion', $plan->descripcion) }}</textarea>
                                @error('descripcion')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Sección 2: Precios y Facturación -->
                        <hr class="my-3" />
                        <h6 class="fw-bold text-primary mb-3">
                            <i class="bx bx-dollar-circle me-1"></i> Precios y Ciclo de Facturación
                        </h6>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="precio">
                                    Precio <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" min="0" inputmode="decimal"
                                        class="form-control @error('precio') is-invalid @enderror" id="precio"
                                        name="precio" value="{{ old('precio', $plan->precio) }}" required />
                                </div>
                                <small class="text-muted">Ingresa 0.00 si es un plan gratuito o prueba.</small>
                                @error('precio')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="intervalo">
                                    Intervalo de Cobro <span class="text-danger">*</span>
                                </label>
                                <select class="form-select @error('intervalo') is-invalid @enderror" id="intervalo"
                                    name="intervalo" required>
                                    <option value="mensual"
                                        {{ old('intervalo', $plan->intervalo) === 'mensual' ? 'selected' : '' }}>
                                        Mensual
                                    </option>
                                    <option value="anual"
                                        {{ old('intervalo', $plan->intervalo) === 'anual' ? 'selected' : '' }}>
                                        Anual
                                    </option>
                                </select>
                                @error('intervalo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Sección 3: Límites de Recursos -->
                        <hr class="my-3" />
                        <h6 class="fw-bold text-primary mb-3">
                            <i class="bx bx-slider-alt me-1"></i> Límites de Recursos para la Tienda
                        </h6>

                        <div class="row">

                            <!-- Límite Productos -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="limite_productos">
                                    Límite Máximo de Productos
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-package"></i></span>
                                    <input type="number" min="1"
                                        class="form-control @error('limite_productos') is-invalid @enderror"
                                        id="limite_productos" name="limite_productos"
                                        value="{{ old('limite_productos', $plan->limite_productos) }}"
                                        {{ is_null($plan->limite_productos) ? 'disabled placeholder=Ilimitado' : '' }} />
                                </div>
                                <div class="form-check mt-1">
                                    <input type="hidden" name="unlimited_products" value="0">
                                    <input class="form-check-input" type="checkbox" id="unlimited_products"
                                        name="unlimited_products" value="1"
                                        {{ old('unlimited_products', is_null($plan->limite_productos)) ? 'checked' : '' }} />
                                    <label class="form-check-label small text-muted" for="unlimited_products">
                                        Productos Ilimitados (Sin límite)
                                    </label>
                                </div>
                                @error('limite_productos')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Límite Categorías -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="limite_categorias">
                                    Límite Máximo de Categorías
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-category"></i></span>
                                    <input type="number" min="1"
                                        class="form-control @error('limite_categorias') is-invalid @enderror"
                                        id="limite_categorias" name="limite_categorias"
                                        value="{{ old('limite_categorias', $plan->limite_categorias) }}"
                                        {{ is_null($plan->limite_categorias) ? 'disabled placeholder=Ilimitado' : '' }} />
                                </div>
                                <div class="form-check mt-1">
                                    <input type="hidden" name="unlimited_categories" value="0">
                                    <input class="form-check-input" type="checkbox" id="unlimited_categories"
                                        name="unlimited_categories" value="1"
                                        {{ old('unlimited_categories', is_null($plan->limite_categorias)) ? 'checked' : '' }} />
                                    <label class="form-check-label small text-muted" for="unlimited_categories">
                                        Categorías Ilimitadas (Sin límite)
                                    </label>
                                </div>
                                @error('limite_categorias')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Límite Sucursales -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="limite_sucursales">
                                    Límite Máximo de Sucursales
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-store"></i></span>
                                    <input type="number" min="1"
                                        class="form-control @error('limite_sucursales') is-invalid @enderror"
                                        id="limite_sucursales" name="limite_sucursales"
                                        value="{{ old('limite_sucursales', $plan->limite_sucursales) }}"
                                        {{ is_null($plan->limite_sucursales) ? 'disabled placeholder=Ilimitado' : '' }} />
                                </div>
                                <div class="form-check mt-1">
                                    <input type="hidden" name="unlimited_branches" value="0">
                                    <input class="form-check-input" type="checkbox" id="unlimited_branches"
                                        name="unlimited_branches" value="1"
                                        {{ old('unlimited_branches', is_null($plan->limite_sucursales)) ? 'checked' : '' }} />
                                    <label class="form-check-label small text-muted" for="unlimited_branches">
                                        Sucursales Ilimitadas (Sin límite)
                                    </label>
                                </div>
                                @error('limite_sucursales')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Límite Listas de Precios -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="limite_listas_precios">
                                    Límite Máximo de Listas de Precios
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-list-ul"></i></span>
                                    <input type="number" min="1"
                                        class="form-control @error('limite_listas_precios') is-invalid @enderror"
                                        id="limite_listas_precios" name="limite_listas_precios"
                                        value="{{ old('limite_listas_precios', $plan->limite_listas_precios) }}"
                                        {{ is_null($plan->limite_listas_precios) ? 'disabled placeholder=Ilimitado' : '' }} />
                                </div>
                                <div class="form-check mt-1">
                                    <input type="hidden" name="unlimited_price_lists" value="0">
                                    <input class="form-check-input" type="checkbox" id="unlimited_price_lists"
                                        name="unlimited_price_lists" value="1"
                                        {{ old('unlimited_price_lists', is_null($plan->limite_listas_precios)) ? 'checked' : '' }} />
                                    <label class="form-check-label small text-muted" for="unlimited_price_lists">
                                        Listas de Precios Ilimitadas (Sin límite)
                                    </label>
                                </div>
                                @error('limite_listas_precios')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        <!-- Sección 4: Características y Opciones -->
                        <hr class="my-3" />
                        <h6 class="fw-bold text-primary mb-3">
                            <i class="bx bx-check-shield me-1"></i> Características Adicionales y Visualización
                        </h6>

                        <div class="row mb-3">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="color">Color de Identificación / Badge</label>
                                <select class="form-select @error('color') is-invalid @enderror" id="color"
                                    name="color">
                                    <option value="primary"
                                        {{ old('color', $plan->color) == 'primary' ? 'selected' : '' }}>
                                        Azul (Primary)
                                    </option>
                                    <option value="success"
                                        {{ old('color', $plan->color) == 'success' ? 'selected' : '' }}>
                                        Verde (Success)
                                    </option>
                                    <option value="info" {{ old('color', $plan->color) == 'info' ? 'selected' : '' }}>
                                        Celeste (Info)
                                    </option>
                                    <option value="warning"
                                        {{ old('color', $plan->color) == 'warning' ? 'selected' : '' }}>
                                        Amarillo / Naranja (Warning)
                                    </option>
                                    <option value="danger" {{ old('color', $plan->color) == 'danger' ? 'selected' : '' }}>
                                        Rojo (Danger)
                                    </option>
                                    <option value="dark" {{ old('color', $plan->color) == 'dark' ? 'selected' : '' }}>
                                        Oscuro (Dark)
                                    </option>
                                </select>
                                @error('color')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="soporte_whatsapp"
                                        name="soporte_whatsapp" value="1"
                                        {{ old('soporte_whatsapp', $plan->soporte_whatsapp) ? 'checked' : '' }} />
                                    <label class="form-check-label fw-semibold" for="soporte_whatsapp">
                                        <i class="bx bxl-whatsapp text-success me-1"></i> Incluye Soporte por WhatsApp
                                    </label>
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="destacado" name="destacado"
                                        value="1" {{ old('destacado', $plan->destacado) ? 'checked' : '' }} />
                                    <label class="form-check-label fw-semibold" for="destacado">
                                        <i class="bx bx-star text-warning me-1"></i> Marcar como Plan Destacado / Popular
                                    </label>
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="activo" name="activo"
                                        value="1" {{ old('activo', $plan->activo) ? 'checked' : '' }} />
                                    <label class="form-check-label fw-semibold" for="activo">
                                        <i class="bx bx-check-circle text-success me-1"></i> Plan Activo y Disponible
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Botones de Acción -->
                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="{{ route('admin.planes.index') }}" class="btn btn-label-secondary">
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-warning px-4">
                                <i class="bx bx-save me-1"></i> Actualizar Plan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            function configurarLimite(checkboxId, inputId, valorPredeterminado) {
                const checkbox = document.getElementById(checkboxId);
                const input = document.getElementById(inputId);

                if (!checkbox || !input) {
                    return;
                }

                input.dataset.valorInicial = input.value || valorPredeterminado;

                function actualizarEstado() {
                    if (checkbox.checked) {
                        input.value = '';
                        input.disabled = true;
                        input.placeholder = 'Ilimitado';
                    } else {
                        input.disabled = false;
                        input.placeholder = '';

                        if (input.value === '') {
                            input.value = input.dataset.valorInicial;
                        }
                    }
                }

                checkbox.addEventListener('change', actualizarEstado);
                actualizarEstado();
            }

            configurarLimite('unlimited_products', 'limite_productos', 10);
            configurarLimite('unlimited_categories', 'limite_categorias', 3);
            configurarLimite('unlimited_branches', 'limite_sucursales', 1);
            configurarLimite('unlimited_price_lists', 'limite_listas_precios', 1);

        });
    </script>
@endpush
