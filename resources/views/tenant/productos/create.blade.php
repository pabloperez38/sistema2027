@extends('layouts.admin')

@section('title', 'Registrar Producto')

@section('content')
    <div class="row">
        <div class="col-xl-12 col-lg-12 mx-auto">
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold">
                        <i class="bx bx-plus-circle me-2 text-primary"></i> Registrar Nuevo Producto
                    </h5>
                    <a href="{{ url('/productos') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back me-1"></i> Volver al Catálogo
                    </a>
                </div>
                <hr class="m-0" />

                <div class="card-body pt-4">
                    <form action="{{ url('/productos') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <!-- Información Principal -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label" for="codigo">Código <small
                                        class="text-muted">(Opcional)</small></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-barcode"></i></span>
                                    <input type="text" class="form-control @error('codigo') is-invalid @enderror"
                                        id="codigo" name="codigo" value="{{ old('codigo') }}"
                                        placeholder="Ej: PROD-001, 77512345" />
                                </div>
                                @error('codigo')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-8">
                                <label class="form-label" for="nombre">Nombre del Producto <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-package"></i></span>
                                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                                        id="nombre" name="nombre" value="{{ old('nombre') }}"
                                        placeholder="Ej: Zapatillas Deportivas" required autofocus />
                                </div>
                                @error('nombre')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label" for="categoria_id">Categoría <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-category"></i></span>
                                    <select class="form-select @error('categoria_id') is-invalid @enderror"
                                        id="categoria_id" name="categoria_id" required>
                                        <option value="">-- Seleccionar Categoría --</option>
                                        @foreach ($categorias as $cat)
                                            <option value="{{ $cat->id }}"
                                                {{ old('categoria_id') == $cat->id ? 'selected' : '' }}>
                                                {{ $cat->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('categoria_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                @if ($categorias->isEmpty())
                                    <small class="text-warning d-block mt-1">
                                        <i class="bx bx-info-circle"></i> No hay categorías activas. <a
                                            href="{{ url('/categorias/create') }}" target="_blank">Crea una categoría
                                            primero</a>.
                                    </small>
                                @endif
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="estado">Estado del Producto <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-toggle-left"></i></span>
                                    <select class="form-select @error('estado') is-invalid @enderror" id="estado"
                                        name="estado" required>
                                        <option value="1" {{ old('estado', '1') == '1' ? 'selected' : '' }}>🟢 Activo
                                            (Visible)</option>
                                        <option value="0" {{ old('estado') == '0' ? 'selected' : '' }}>🔴 Inactivo
                                            (Oculto)</option>
                                    </select>
                                </div>
                                @error('estado')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="categoria_id">Proveedor <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-merge">
                                    <span class="input-group-text"><i class="bx bx-category"></i></span>
                                    <select class="form-select @error('categoria_id') is-invalid @enderror"
                                        id="categoria_id" name="categoria_id" required>
                                        <option value="">-- Seleccionar Proveedor --</option>
                                        @foreach ($proveedores as $prov)
                                            <option value="{{ $prov->id }}"
                                                {{ old('categoria_id') == $prov->id ? 'selected' : '' }}>
                                                {{ $prov->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('categoria_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                @if ($proveedores->isEmpty())
                                    <small class="text-warning d-block mt-1">
                                        <i class="bx bx-info-circle"></i> No hay proveedores activos. <a
                                            href="{{ url('/proveedores/create') }}" target="_blank">Crea un proveedor
                                            primero</a>.
                                    </small>
                                @endif
                            </div>
                        </div>

                        <!-- Precios e Inventario -->
                        <div class="card bg-lighter border-0 p-3 mb-3">
                            <h6 class="fw-bold mb-3 text-secondary">
                                <i class="bx bx-dollar-circle me-1"></i> Precios e Inventario (Moneda:
                                {{ $ajuste->divisa ?? '$' }})
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="precio_compra">Precio de Costo / Compra</label>
                                    <div class="input-group">
                                        <span class="input-group-text">{{ $ajuste->divisa ?? '$' }}</span>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control @error('precio_compra') is-invalid @enderror"
                                            id="precio_compra" name="precio_compra"
                                            value="{{ old('precio_compra', '0.00') }}" placeholder="0.00" />
                                    </div>
                                    @error('precio_compra')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="precio_venta">Precio de Venta <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span
                                            class="input-group-text fw-bold text-success">{{ $ajuste->divisa ?? '$' }}</span>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control fw-bold @error('precio_venta') is-invalid @enderror"
                                            id="precio_venta" name="precio_venta" value="{{ old('precio_venta') }}"
                                            placeholder="0.00" required />
                                    </div>
                                    @error('precio_venta')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="stock">Stock Inicial <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group input-group-merge">
                                        <span class="input-group-text"><i class="bx bx-layer"></i></span>
                                        <input type="number" min="0"
                                            class="form-control @error('stock') is-invalid @enderror" id="stock"
                                            name="stock" value="{{ old('stock', 1) }}" required />
                                    </div>
                                    @error('stock')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Botones de Acción -->
                        <div class="d-flex gap-2 pt-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-save me-1"></i> Guardar Producto
                            </button>
                            <a href="{{ url('/productos') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function previewImages(event) {
            const files = event.target.files;
            const container = document.getElementById('preview-container');
            const grid = document.getElementById('preview-grid');
            const countSpan = document.getElementById('preview-count');

            grid.innerHTML = '';

            if (files.length === 0) {
                container.style.display = 'none';
                return;
            }

            container.style.display = 'block';
            countSpan.textContent = `${files.length} imagen(es) seleccionada(s)`;

            Array.from(files).forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const col = document.createElement('div');
                    col.className = 'position-relative rounded border p-1 bg-white shadow-sm';
                    col.style.width = '105px';
                    col.style.height = '105px';

                    col.innerHTML = `
                    <img src="${e.target.result}" alt="Preview" class="rounded w-100 h-100" style="object-fit: cover;" />
                    ${index === 0 ? '<span class="badge bg-primary position-absolute top-0 start-0 m-1" style="font-size: 0.65rem;">Principal</span>' : ''}
                `;
                    grid.appendChild(col);
                };
                reader.readAsDataURL(file);
            });
        }

        function clearImagePreview() {
            const input = document.getElementById('imagenes');
            input.value = '';
            document.getElementById('preview-grid').innerHTML = '';
            document.getElementById('preview-container').style.display = 'none';
        }
    </script>
@endpush
