<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light-style layout-menu-fixed" dir="ltr"
    data-theme="theme-default" data-assets-path="{{ asset('assets') }}/" data-template="vertical-menu-template-free">

<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>@yield('title', 'Dashboard') | {{ config('app.name', 'Mi Tienda SaaS') }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}" />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
        rel="stylesheet" />

    <!-- Icons -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/boxicons.css') }}" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" class="template-customizer-core-css" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/theme-default.css') }}"
        class="template-customizer-theme-css" />
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/ventanexo-admin.css') }}?v=1" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />

    <!-- Helpers -->
    <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>

    @stack('styles')
</head>

<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">

            <!-- Menu Lateral (Sidebar) -->
            @include('components.layouts.sidebar')
            <!-- / Menu Lateral -->

            <!-- Layout Container -->
            <div class="layout-page">

                <!-- Navbar Superior -->
                <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme"
                    id="layout-navbar">
                    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
                        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                            <i class="bx bx-menu bx-sm"></i>
                        </a>
                    </div>

                    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
                        <!-- Título de la Página -->
                        <div class="navbar-nav align-items-center">
                            <div class="nav-item d-flex align-items-center">
                                <h4 class="fw-bold mb-0 text-primary">
                                    @yield('title', 'Dashboard Central')
                                </h4>
                            </div>
                        </div>

                        <ul class="navbar-nav flex-row align-items-center ms-auto">
                            @if (tenant() && Auth::check())
                                <li class="nav-item me-3">
                                    <a href="{{ route('ventas.create') }}" class="btn btn-dark btn-sm">
                                        <i class="bx bx-shopping-bag me-1"></i>
                                        Vender
                                    </a>
                                </li>
                            @endif
                            @if (tenant() && Auth::check())
                                @php
                                    $sucursales = \App\Models\Sucursal::where('activa', true)->orderBy('nombre')->get();
                                @endphp

                                @if ($sucursales->count() > 0)
                                    <li class="nav-item me-3">
                                        <form action="{{ route('sucursal.cambiar') }}" method="POST">
                                            @csrf
                                            <select name="sucursal_id" class="form-select form-select-sm"
                                                onchange="this.form.submit()">

                                                @foreach ($sucursales as $sucursal)
                                                    <option value="{{ $sucursal->id }}"
                                                        {{ session('sucursal_activa') == $sucursal->id ? 'selected' : '' }}>
                                                        {{ $sucursal->nombre }}
                                                    </option>
                                                @endforeach

                                            </select>
                                        </form>
                                    </li>
                                @endif
                            @endif
                            <!-- Dropdown Usuario -->
                            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);"
                                    data-bs-toggle="dropdown">
                                    <div class="avatar avatar-online">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-label-secondary"
                                            style="width: 40px; height: 40px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="25" height="25"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="8" r="4" />
                                                <path d="M5 21v-2a7 7 0 0 1 14 0v2" />
                                            </svg>
                                        </div>
                                    </div>
                                </a>

                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="#">
                                            <div class="d-flex">
                                                <div class="flex-shrink-0 me-3">
                                                    <div class="avatar avatar-online">
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-label-secondary"
                                                            style="width: 40px; height: 40px;">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="25"
                                                                height="25" viewBox="0 0 24 24" fill="none"
                                                                stroke="currentColor" stroke-width="1.7"
                                                                stroke-linecap="round" stroke-linejoin="round">
                                                                <circle cx="12" cy="8" r="4" />
                                                                <path d="M5 21v-2a7 7 0 0 1 14 0v2" />
                                                            </svg>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="flex-grow-1">
                                                    <span class="fw-semibold d-block">
                                                        {{ Auth::user()->name ?? 'Administrador' }}
                                                    </span>
                                                    <small class="text-muted">
                                                        {{ Auth::user()->email ?? 'admin@mitienda.test' }}
                                                    </small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>

                                    <li>
                                        <div class="dropdown-divider"></div>
                                    </li>

                                    <li>
                                        <form method="POST" action="{{ url('/logout') }}">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="bx bx-power-off me-2"></i>
                                                <span class="align-middle">Cerrar Sesión</span>
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                            <!-- / Dropdown Usuario -->
                        </ul>
                    </div>
                </nav>
                <!-- / Navbar Superior -->

                <!-- Content wrapper -->
                <div class="content-wrapper">

                    <!-- Contenido Dinámico de la Vista -->
                    <div class="container-xxl flex-grow-1 container-p-y">
                        @yield('content')
                    </div>
                    <!-- / Contenido Dinámico -->

                    <!-- Footer -->
                    <footer class="content-footer footer bg-footer-theme">
                        <div
                            class="container-xxl d-flex flex-wrap justify-content-between py-2 flex-md-row flex-column">
                            <div class="mb-2 mb-md-0">
                                © {{ date('Y') }}
                            </div>
                        </div>
                    </footer>
                    <!-- / Footer -->

                    <div class="content-backdrop fade"></div>
                </div>
                <!-- / Content wrapper -->

            </div>
            <!-- / Layout Page -->

        </div>

        <!-- Overlay móvil -->
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    <!-- / Layout wrapper -->

    <!-- Core JS -->
    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>

    <!-- Main JS -->
    <script src="{{ asset('assets/js/main.js') }}"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .swal2-container {
            z-index: 100000 !important;
        }
    </style>

    @if (session('swal'))
        <script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: {!! json_encode(session('swal.icon', 'success')) !!},
                title: {!! json_encode(session('swal.title', '¡Éxito!')) !!},
                text: {!! json_encode(session('swal.text', '')) !!},
                timer: 4000,
                showConfirmButton: false,
                timerProgressBar: true
            });
        </script>
    @elseif (session('success'))
        <script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: '¡Operación Exitosa!',
                text: {!! json_encode(session('success')) !!},
                timer: 4000,
                showConfirmButton: false,
                timerProgressBar: true
            });
        </script>
    @elseif (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: {!! json_encode(session('error')) !!},
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#696cff',
                scrollbarPadding: false,
                heightAuto: false
            });
        </script>
    @elseif ($errors->any())
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Error de validación',
                html: {!! json_encode(implode('<br>', $errors->all())) !!},
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#696cff',
                scrollbarPadding: false,
                heightAuto: false
            });
        </script>
    @endif

    @stack('scripts')
</body>

</html>
