@extends('layouts.admin')

@section('title', 'Listado de Productos')

@section('content')
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">
                <i class="bx bx-package me-2 text-primary"></i> Catálogo de Productos
            </h5>

            <a href="{{ url('/productos/create') }}" class="btn btn-primary">
                <i class="bx bx-plus-circle me-1"></i> Nuevo Producto
            </a>
        </div>

        <hr class="m-0" />

        {{-- Buscador --}}
        <div class="card-body pb-2">
            <form id="formBuscarProductos" action="{{ route('productos.index') }}" method="GET">
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bx bx-search"></i>
                    </span>

                    <input type="search" name="buscar" id="buscarProducto" class="form-control"
                        placeholder="Buscar por nombre o código..." value="{{ request('buscar') }}" autocomplete="off">

                    <button type="button" id="limpiarBusqueda" class="btn btn-secondary">
                        Limpiar
                    </button>
                </div>

                <small class="text-muted">
                    Escribí el nombre o código del producto para buscar.
                </small>
            </form>
        </div>

        {{-- Resultados --}}
        <div class="productos-resultados">

            <div class="table-responsive text-nowrap">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio Venta</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>

                    <tbody class="table-border-bottom-0">
                        @forelse ($productos as $producto)
                            <tr>
                                <td class="fw-bold text-muted">
                                    {{ $productos->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold text-dark fs-6">
                                            {{ $producto->nombre }}
                                        </span>

                                        @if ($producto->codigo)
                                            <small class="text-muted">
                                                <i class="bx bx-barcode me-1"></i>
                                                <code>{{ $producto->codigo }}</code>
                                            </small>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    @if ($producto->categoria)
                                        <span class="badge bg-label-primary fw-semibold">
                                            <i class="bx bx-category-alt me-1"></i>
                                            {{ $producto->categoria->nombre }}
                                        </span>
                                    @else
                                        <span class="badge bg-label-secondary">
                                            Sin categoría
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <span class="fw-bold text-success fs-6">
                                        $ {{ number_format($producto->precio_venta, 2) }}
                                    </span>

                                    @if ($producto->precio_compra > 0)
                                        <br>
                                        <small class="text-muted">
                                            Costo: $ {{ number_format($producto->precio_compra, 2) }}
                                        </small>
                                    @endif
                                </td>

                                <td>
                                    @php
                                        $stockSucursal = $producto->sucursales->first()?->pivot->stock ?? 0;
                                    @endphp

                                    @if ($stockSucursal <= 0)
                                        <span class="badge bg-label-danger fw-bold">
                                            <i class="bx bx-error-circle me-1"></i>
                                            Agotado (0)
                                        </span>
                                    @elseif($stockSucursal <= 5)
                                        <span class="badge bg-label-warning fw-bold">
                                            <i class="bx bx-time-five me-1"></i>
                                            Bajo ({{ $stockSucursal }})
                                        </span>
                                    @else
                                        <span class="badge bg-label-success fw-bold">
                                            <i class="bx bx-check-circle me-1"></i>
                                            {{ $stockSucursal }} unid.
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if ($producto->estado)
                                        <span class="badge bg-label-success">
                                            <i class="bx bx-check me-1"></i> Activo
                                        </span>
                                    @else
                                        <span class="badge bg-label-danger">
                                            <i class="bx bx-x me-1"></i> Inactivo
                                        </span>
                                    @endif
                                </td>

                                <td class="text-center">
                                    <a href="{{ url('/productos/' . $producto->id . '/edit') }}"
                                        class="btn btn-sm btn-icon btn-outline-warning me-1" title="Editar Producto">
                                        <i class="bx bx-edit-alt"></i>
                                    </a>

                                    <form action="{{ url('/productos/' . $producto->id) }}" method="POST"
                                        class="d-inline form-delete">
                                        @csrf
                                        @method('DELETE')

                                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-delete"
                                            title="Eliminar Producto">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bx bx-package display-4 d-block mb-2 text-secondary"></i>

                                    @if (request('buscar'))
                                        <p class="mb-0 fs-6">
                                            No se encontraron productos.
                                        </p>
                                        <small>
                                            No hay coincidencias para "{{ request('buscar') }}".
                                        </small>
                                    @else
                                        <p class="mb-0 fs-6">
                                            No hay productos registrados en esta tienda.
                                        </p>
                                        <small>
                                            Haz clic en "Nuevo Producto" para agregar tu primer artículo al catálogo.
                                        </small>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($productos->hasPages() || $productos->total() > 0)
                <div class="card-footer py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="text-muted small">
                        Mostrando
                        <strong>{{ $productos->firstItem() }}</strong>
                        a
                        <strong>{{ $productos->lastItem() }}</strong>
                        de
                        <strong>{{ $productos->total() }}</strong>
                        productos
                    </div>

                    <div>
                        {{ $productos->links() }}
                    </div>
                </div>
            @endif

        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const formulario = document.getElementById('formBuscarProductos');
            const input = document.getElementById('buscarProducto');
            const limpiar = document.getElementById('limpiarBusqueda');

            let temporizador;
            let controlador = null;

            // Realizar la búsqueda sin recargar toda la página.
            async function cargarResultados(url, actualizarHistorial = true, agregarHistorial = false) {

                // Cancelar la petición anterior si todavía está en curso.
                if (controlador) {
                    controlador.abort();
                }

                const nuevoControlador = new AbortController();
                controlador = nuevoControlador;

                const contenedorActual = document.querySelector('.productos-resultados');

                if (!contenedorActual) {
                    return;
                }

                contenedorActual.style.opacity = '0.5';
                contenedorActual.setAttribute('aria-busy', 'true');

                try {

                    const respuesta = await fetch(url, {
                        method: 'GET',
                        cache: 'no-store',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        signal: nuevoControlador.signal
                    });

                    if (!respuesta.ok) {
                        throw new Error('Error al buscar productos.');
                    }

                    const html = await respuesta.text();

                    const documento = new DOMParser().parseFromString(html, 'text/html');

                    const nuevosResultados = documento.querySelector('.productos-resultados');

                    if (!nuevosResultados) {
                        throw new Error('No se encontraron los resultados.');
                    }

                    // Obtener siempre el contenedor vigente.
                    const resultadosVigentes = document.querySelector('.productos-resultados');

                    if (resultadosVigentes) {
                        resultadosVigentes.replaceWith(nuevosResultados);
                    }

                    // Actualizar la dirección del navegador.
                    if (actualizarHistorial) {
                        if (agregarHistorial) {
                            history.pushState({}, '', url);
                        } else {
                            history.replaceState({}, '', url);
                        }
                    }

                } catch (error) {

                    if (error.name === 'AbortError') {
                        return;
                    }

                    console.error(error);

                    window.location.href = url;

                } finally {

                    // Solo la petición más reciente puede modificar el estado visual.
                    if (controlador === nuevoControlador) {

                        const resultadosActuales = document.querySelector('.productos-resultados');

                        if (resultadosActuales) {
                            resultadosActuales.style.opacity = '1';
                            resultadosActuales.removeAttribute('aria-busy');
                        }

                        controlador = null;
                    }
                }
            }

            // Construir la URL con el texto ingresado.
            function obtenerUrlBusqueda() {

                const url = new URL(formulario.action, window.location.origin);

                const texto = input.value.trim();

                if (texto !== '') {
                    url.searchParams.set('buscar', texto);
                }

                return url.toString();
            }

            // Búsqueda dinámica con debounce de 300 ms.
            input.addEventListener('input', function() {

                clearTimeout(temporizador);

                temporizador = setTimeout(function() {
                    cargarResultados(obtenerUrlBusqueda());
                }, 300);

            });

            // Evitar recarga al enviar el formulario.
            formulario.addEventListener('submit', function(event) {

                event.preventDefault();

                clearTimeout(temporizador);

                cargarResultados(obtenerUrlBusqueda());

            });

            // Limpiar búsqueda.
            limpiar.addEventListener('click', function(event) {

                event.preventDefault();

                clearTimeout(temporizador);

                input.value = '';

                // Cancelar cualquier búsqueda pendiente.
                if (controlador) {
                    controlador.abort();
                }

                // Volver a cargar el listado completo.
                cargarResultados(formulario.action);

                input.focus();

            });

            // Paginación dinámica.
            document.addEventListener('click', function(event) {

                const enlace = event.target.closest('.productos-resultados .pagination a');

                if (!enlace) {
                    return;
                }

                event.preventDefault();

                clearTimeout(temporizador);

                cargarResultados(enlace.href, true, true);

            });

            // Permitir navegar con los botones atrás y adelante del navegador.
            window.addEventListener('popstate', function() {

                clearTimeout(temporizador);

                const url = new URL(window.location.href);

                input.value = url.searchParams.get('buscar') || '';

                cargarResultados(window.location.href, false);

            });

            // Confirmación de eliminación.
            document.addEventListener('click', function(event) {

                const button = event.target.closest('.btn-delete');

                if (!button) {
                    return;
                }

                const form = button.closest('form');

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: 'El producto será eliminado de forma permanente.',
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
