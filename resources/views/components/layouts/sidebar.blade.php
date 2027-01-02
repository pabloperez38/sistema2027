<style>
    /* El tema agrega un punto decorativo antes de cada enlace del submenú.
       Los iconos ya cumplen esa función visual y no necesitamos ambos. */
    #layout-menu .menu-sub > .menu-item > .menu-link::before {
        display: none !important;
        content: none !important;
    }
</style>

<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">

    <div class="app-brand demo">
        <a href="{{ url('/dashboard') }}" class="app-brand-link">
            <span class="app-brand-text demo menu-text fw-bolder ms-2">
                {{ tenant('name') ?? 'MiTienda' }}
            </span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">

        {{-- INICIO --}}
        <li class="menu-item {{ request()->is('dashboard') ? 'active' : '' }}">
            <a href="{{ url('/dashboard') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-circle"></i>
                <div>Inicio</div>
            </a>
        </li>

        @if (!tenant())
            {{-- ADMINISTRACIÓN SAAS --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Administración SaaS</span>
            </li>

            <li class="menu-item {{ request()->is('admin/tenants*') ? 'active' : '' }}">
                <a href="{{ url('/admin/tenants') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-store"></i>
                    <div>Tiendas</div>
                </a>
            </li>

            <li class="menu-item {{ request()->is('admin/planes*') ? 'active' : '' }}">
                <a href="{{ url('/admin/planes') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-credit-card"></i>
                    <div>Planes y precios</div>
                </a>
            </li>
        @else
            {{-- CATÁLOGO --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Catálogo</span>
            </li>
            <li class="menu-item {{ request()->is('categorias*') || request()->is('productos*') || request()->is('actualizacion-precios*') || request()->is('listas-precios*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-layer"></i>
                    <div>Catálogo</div>
                </a>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->is('categorias*') ? 'active' : '' }}">
                        <a href="{{ url('/categorias') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-category"></i>
                            <div>Categorías</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->is('productos*') ? 'active' : '' }}">
                        <a href="{{ url('/productos') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-package"></i>
                            <div>Lista de productos</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->is('listas-precios*') ? 'active' : '' }}">
                        <a href="{{ route('listas-precios.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-purchase-tag"></i>
                            <div>Listas de precios</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->is('actualizacion-precios*') ? 'active' : '' }}">
                        <a href="{{ url('/actualizacion-precios') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-trending-up"></i>
                            <div>Actualizar precios</div>
                        </a>
                    </li>

                </ul>
            </li>

            {{-- CONTACTOS --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Contactos</span>
            </li>
            <li class="menu-item {{ request()->routeIs('clientes.*') || request()->routeIs('proveedores.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-group"></i>
                    <div>Contactos</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('clientes.*') ? 'active' : '' }}">
                        <a href="{{ url('/clientes') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-user"></i>
                            <div>Clientes</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('proveedores.*') ? 'active' : '' }}">
                        <a href="{{ url('/proveedores') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-user-pin"></i>
                            <div>Proveedores</div>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- OPERACIONES COMERCIALES --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Operaciones comerciales</span>
            </li>

            {{-- VENTAS --}}
            <li class="menu-item {{ request()->routeIs('ventas.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-receipt"></i>
                    <div>Ventas</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('ventas.create') ? 'active' : '' }}">
                        <a href="{{ route('ventas.create') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-plus-circle"></i>
                            <div>Nueva venta</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('ventas.index') || request()->routeIs('ventas.show') ? 'active' : '' }}">
                        <a href="{{ route('ventas.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-list-ul"></i>
                            <div>Lista de ventas</div>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- COMPRAS: MISMA ESTRUCTURA QUE VENTAS --}}
            <li class="menu-item {{ request()->routeIs('compras.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-shopping-bag"></i>
                    <div>Compras</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('compras.create') ? 'active' : '' }}">
                        <a href="{{ route('compras.create') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-plus-circle"></i>
                            <div>Nueva compra</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('compras.index') || request()->routeIs('compras.show') ? 'active' : '' }}">
                        <a href="{{ route('compras.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-list-ul"></i>
                            <div>Lista de compras</div>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- INVENTARIO --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Inventario</span>
            </li>
            <li class="menu-item {{ request()->routeIs('transferencias.*') || request()->routeIs('inventario.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-box"></i>
                    <div>Inventario</div>
                </a>
                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('transferencias.*') ? 'active' : '' }}">
                        <a href="{{ route('transferencias.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-transfer"></i>
                            <div>Transferencias</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('inventario.movimientos.*') || request()->routeIs('inventario.productos.*') ? 'active' : '' }}">
                        <a href="{{ route('inventario.movimientos.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-history"></i>
                            <div>Movimientos de stock</div>
                        </a>
                    </li>
                    <li class="menu-item {{ request()->routeIs('inventario.ajustes.*') ? 'active' : '' }}">
                        <a href="{{ route('inventario.ajustes.create') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-slider-alt"></i>
                            <div>Ajustar stock</div>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- ADMINISTRACIÓN FINANCIERA --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Administración financiera</span>
            </li>
            <li class="menu-item {{ request()->routeIs('caja.*') || request()->routeIs('gastos.*') || request()->routeIs('informes.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-wallet"></i>
                    <div>Caja y finanzas</div>
                </a>

                <ul class="menu-sub">
                    <li class="menu-item {{ request()->routeIs('caja.index') ? 'active' : '' }}">
                        <a href="{{ route('caja.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-calculator"></i>
                            <div>Estado de caja</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('caja.historial') || request()->routeIs('caja.movimientos') ? 'active' : '' }}">
                        <a href="{{ route('caja.historial') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-history"></i>
                            <div>Historial de caja</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('gastos.index') || request()->routeIs('gastos.create') || request()->routeIs('gastos.show') || request()->routeIs('gastos.pagar') ? 'active' : '' }}">
                        <a href="{{ route('gastos.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-receipt"></i>
                            <div>Gastos</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('informes.*') ? 'active' : '' }}">
                        <a href="{{ route('informes.financieros') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-bar-chart-alt-2"></i>
                            <div>Informes financieros</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('gastos.categorias.*') ? 'active' : '' }}">
                        <a href="{{ route('gastos.categorias.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-category"></i>
                            <div>Categorías de gastos</div>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- MI NEGOCIO --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Mi negocio</span>
            </li>
            <li class="menu-item {{ request()->routeIs('sucursales.*') ? 'active' : '' }}">
                <a href="{{ route('sucursales.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-git-branch"></i>
                    <div>Sucursales</div>
                </a>
            </li>
            <li class="menu-item {{ request()->routeIs('puntos-venta.*') ? 'active' : '' }}">
                <a href="{{ route('puntos-venta.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-receipt"></i>
                    <div>Puntos de venta</div>
                </a>
            </li>

            {{-- CONFIGURACIÓN --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Configuración</span>
            </li>
            <li class="menu-item {{ request()->is('ajustes*') ? 'active' : '' }}">
                <a href="{{ url('/ajustes') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-slider-alt"></i>
                    <div>Ajustes</div>
                </a>
            </li>
            <li class="menu-item {{ request()->routeIs('arca.*') ? 'active' : '' }}">
                <a href="{{ route('arca.edit') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-file"></i>
                    <div>Configuración ARCA</div>
                </a>
            </li>
            <li class="menu-item {{ request()->routeIs('respaldos.*') ? 'active' : '' }}">
                <a href="{{ route('respaldos.descargar') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-download"></i>
                    <div>Descargar respaldo</div>
                </a>
            </li>
        @endif

        <li class="menu-item mt-auto">
            <form method="POST" action="{{ url('/logout') }}">
                @csrf
                <button type="submit" class="menu-link w-100 border-0 bg-transparent text-start text-danger">
                    <i class="menu-icon tf-icons bx bx-log-out"></i>
                    <div>Salir</div>
                </button>
            </form>
        </li>

    </ul>
</aside>
