@extends('layouts.admin')

@section('title', 'Listado de Productos')

@section('content')
    <div class="card shadow-sm">

        {{-- Encabezado --}}
        <div class="card-header d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
            <div>
                <h5 class="mb-0 fw-bold">
                    <i class="bx bx-package me-2 text-primary"></i>
                    Catálogo de Productos
                </h5>
                <small class="text-muted">
                    Productos, precios y stock de la sucursal activa.
                </small>
            </div>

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
                        <i class="bx bx-x me-1"></i> Limpiar
                    </button>
                </div>

                <small class="text-muted">
                    Escribí el nombre o código del producto para buscar.
                </small>
            </form>
        </div>

        {{-- Resultados --}}
        <div class="productos-resultados">
            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="min-width: 180px;">Producto</th>
                            <th style="min-width: 130px;">Categoría</th>

                            {{-- Una columna por cada lista --}}
                            @foreach ($listasPrecios ?? collect() as $lista)
                                <th class="text-end" style="min-width: 125px;">
                                    <div class="d-flex flex-column align-items-end">
                                        <span>{{ $lista->nombre }}</span>

                                        @if ($lista->predeterminada)
                                            <small class="text-primary">
                                                <i class="bx bx-star"></i> Predeterminada
                                            </small>
                                        @endif
                                    </div>
                                </th>
                            @endforeach

                            <th class="text-center" style="min-width: 115px;">Stock</th>
                            <th class="text-center" style="width: 95px;">Estado</th>
                            <th class="text-center" style="width: 100px;">Acciones</th>
                        </tr>
                    </thead>

                    <tbody class="table-border-bottom-0">
                        @forelse ($productos as $producto)

                            @php
                                $stockSucursal = (int) ($producto->sucursales->first()?->pivot->stock ?? 0);
                            @endphp

                            <tr>
                                {{-- Número --}}
                                <td class="text-muted fw-semibold">
                                    {{ $productos->firstItem() + $loop->index }}
                                </td>

                                {{-- Producto --}}
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold text-dark">
                                            {{ $producto->nombre }}
                                        </span>

                                        @if ($producto->codigo)
                                            <small class="text-muted mt-1">
                                                <i class="bx bx-barcode me-1"></i>
                                                {{ $producto->codigo }}
                                            </small>
                                        @endif
                                    </div>
                                </td>

                                {{-- Categoría --}}
                                <td>
                                    @if ($producto->categoria)
                                        <span class="badge bg-label-primary">
                                            {{ $producto->categoria->nombre }}
                                        </span>
                                    @else
                                        <span class="text-muted small">Sin categoría</span>
                                    @endif
                                </td>

                                {{-- Precios por lista --}}
                                @foreach ($listasPrecios ?? collect() as $lista)
                                    @php
                                        $precio = $producto->listasPrecios->firstWhere('id', $lista->id);
                                    @endphp

                                    <td class="text-end">
                                        @if ($precio)
                                            <span
                                                class="fw-bold {{ $lista->predeterminada ? 'text-success' : 'text-dark' }} text-nowrap">
                                                $ {{ number_format($precio->pivot->precio, 2, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="badge bg-label-warning">
                                                Sin precio
                                            </span>
                                        @endif
                                    </td>
                                @endforeach

                                {{-- Stock --}}
                                <td class="text-center">
                                    @if ($stockSucursal <= 0)
                                        <span class="badge bg-label-danger">
                                            <i class="bx bx-error-circle me-1"></i>
                                            Agotado
                                        </span>
                                    @elseif ($stockSucursal <= 5)
                                        <span class="badge bg-label-warning">
                                            <i class="bx bx-error me-1"></i>
                                            {{ $stockSucursal }} unidades
                                        </span>
                                    @else
                                        <span class="badge bg-label-success">
                                            <i class="bx bx-check-circle me-1"></i>
                                            {{ $stockSucursal }} unidades
                                        </span>
                                    @endif
                                </td>

                                {{-- Estado --}}
                                <td class="text-center">
                                    @if ($producto->estado)
                                        <span class="badge bg-label-success">Activo</span>
                                    @else
                                        <span class="badge bg-label-danger">Inactivo</span>
                                    @endif
                                </td>

                                {{-- Acciones --}}
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="{{ route('inventario.productos.movimientos', $producto->id) }}"
                                            class="btn btn-sm btn-icon btn-outline-info" title="Historial de stock">
                                            <i class="bx bx-history"></i>
                                        </a>

                                        <a href="{{ url('/productos/' . $producto->id . '/edit') }}"
                                            class="btn btn-sm btn-icon btn-outline-warning" title="Editar producto">
                                            <i class="bx bx-edit-alt"></i>
                                        </a>

                                        <form action="{{ url('/productos/' . $producto->id) }}" method="POST"
                                            class="d-inline form-delete">
                                            @csrf
                                            @method('DELETE')

                                            <button type="button" class="btn btn-sm btn-icon btn-outline-danger btn-delete"
                                                title="Eliminar producto">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="{{ 6 + ($listasPrecios ?? collect())->count() }}"
                                    class="text-center py-5 text-muted">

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
                                            Hacé clic en "Nuevo Producto" para agregar tu primer artículo.
                                        </small>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Paginación --}}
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

            async function cargarResultados(url, actualizarHistorial = true, agregarHistorial = false) {

                if (controlador) {
                    controlador.abort();
                }

                const nuevoControlador = new AbortController();
                controlador = nuevoControlador;

                const contenedorActual = document.querySelector('.productos-resultados');

                if (!contenedorActual) return;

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

                    const resultadosVigentes = document.querySelector('.productos-resultados');

                    if (resultadosVigentes) {
                        resultadosVigentes.replaceWith(nuevosResultados);
                    }

                    if (actualizarHistorial) {
                        if (agregarHistorial) {
                            history.pushState({}, '', url);
                        } else {
                            history.replaceState({}, '', url);
                        }
                    }

                } catch (error) {

                    if (error.name === 'AbortError') return;

                    console.error(error);
                    window.location.href = url;

                } finally {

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

            function obtenerUrlBusqueda() {

                const url = new URL(formulario.action, window.location.origin);
                const texto = input.value.trim();

                if (texto !== '') {
                    url.searchParams.set('buscar', texto);
                }

                return url.toString();
            }

            input.addEventListener('input', function() {
                clearTimeout(temporizador);

                temporizador = setTimeout(function() {
                    cargarResultados(obtenerUrlBusqueda());
                }, 300);
            });

            formulario.addEventListener('submit', function(event) {
                event.preventDefault();
                clearTimeout(temporizador);
                cargarResultados(obtenerUrlBusqueda());
            });

            limpiar.addEventListener('click', function(event) {
                event.preventDefault();

                clearTimeout(temporizador);
                input.value = '';

                if (controlador) controlador.abort();

                cargarResultados(formulario.action);
                input.focus();
            });

            document.addEventListener('click', function(event) {

                const enlace = event.target.closest('.productos-resultados .pagination a');

                if (!enlace) return;

                event.preventDefault();
                clearTimeout(temporizador);

                cargarResultados(enlace.href, true, true);
            });

            window.addEventListener('popstate', function() {
                clearTimeout(temporizador);

                const url = new URL(window.location.href);
                input.value = url.searchParams.get('buscar') || '';

                cargarResultados(window.location.href, false);
            });

            document.addEventListener('click', function(event) {

                const button = event.target.closest('.btn-delete');

                if (!button) return;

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
