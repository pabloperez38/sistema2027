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
                <div>Dashboard</div>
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
            {{-- CONFIGURACIÓN --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Configuración</span>
            </li>

            <li class="menu-item {{ request()->is('ajustes*') ? 'active' : '' }}">
                <a href="{{ url('/ajustes') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-cog"></i>
                    <div>Ajustes</div>
                </a>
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
                    <div>Puntos de Venta</div>
                </a>
            </li>
            <li class="menu-item {{ request()->routeIs('arca.*') ? 'active' : '' }}">
                <a href="{{ route('arca.edit') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-file"></i>
                    <div>Configuración ARCA</div>
                </a>
            </li>

            {{-- PERSONAS --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Personas</span>
            </li>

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

            {{-- CATÁLOGO --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Catálogo</span>
            </li>

            <li
                class="menu-item {{ request()->is('categorias*') || request()->is('productos*') || request()->is('actualizacion-precios*') || request()->is('listas-precios*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-package"></i>
                    <div>Productos</div>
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
                            <i class="menu-icon tf-icons bx bx-list-ul"></i>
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

            {{-- INVENTARIO --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Inventario</span>
            </li>

            <li class="menu-item {{ request()->routeIs('transferencias.*') ? 'active' : '' }}">
                <a href="{{ route('transferencias.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-transfer"></i>
                    <div>Transferencias</div>
                </a>
            </li>

            {{-- OPERACIONES --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Operaciones</span>
            </li>

            <li class="menu-item {{ request()->routeIs('compras.*') ? 'active' : '' }}">
                <a href="{{ url('/compras') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-shopping-bag"></i>
                    <div>Compras</div>
                </a>
            </li>

            <li class="menu-item {{ request()->routeIs('ventas.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-cart"></i>
                    <div>Ventas</div>
                </a>

                <ul class="menu-sub">

                    <li class="menu-item {{ request()->routeIs('ventas.index') ? 'active' : '' }}">
                        <a href="{{ route('ventas.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-list-ul"></i>
                            <div>Lista de ventas</div>
                        </a>
                    </li>

                    <li class="menu-item {{ request()->routeIs('ventas.create') ? 'active' : '' }}">
                        <a href="{{ route('ventas.create') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-plus-circle"></i>
                            <div>Nueva venta</div>
                        </a>
                    </li>

                </ul>
            </li>

            {{-- CAJA --}}
            <li class="menu-header small text-uppercase">
                <span class="menu-header-text">Finanzas</span>
            </li>

            <li class="menu-item {{ request()->routeIs('caja.*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-wallet"></i>
                    <div>Caja</div>
                </a>

                <ul class="menu-sub">

                    <li class="menu-item {{ request()->routeIs('caja.index') ? 'active' : '' }}">
                        <a href="{{ route('caja.index') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-calculator"></i>
                            <div>Estado de caja</div>
                        </a>
                    </li>

                    <li
                        class="menu-item {{ request()->routeIs('caja.historial') || request()->routeIs('caja.movimientos') ? 'active' : '' }}">
                        <a href="{{ route('caja.historial') }}" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-history"></i>
                            <div>Historial</div>
                        </a>
                    </li>

                </ul>
            </li>
        @endif

    </ul>
</aside>
