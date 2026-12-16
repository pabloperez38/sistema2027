@extends('layouts.admin')

@section('title', 'Página no encontrada')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row justify-content-center align-items-center min-vh-75">
            <div class="col-12 col-md-9 col-lg-7">
                <div class="card shadow-sm border-0 text-center p-4 p-md-5">

                    <div class="mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-label-primary"
                            style="width: 110px; height: 110px;">
                            <i class="bx bx-error-alt text-primary" style="font-size: 65px;"></i>
                        </span>
                    </div>

                    <h1 class="display-1 fw-bold text-primary mb-0">404</h1>

                    <h3 class="fw-bold mb-3">¡Ups! Página no encontrada</h3>

                    <p class="text-muted fs-5 mb-4">
                        La página que estás buscando no existe, fue movida
                        o no tenés acceso a ella desde esta tienda.
                    </p>

                    <div class="alert alert-light border d-inline-block mx-auto mb-4">
                        <i class="bx bx-info-circle me-1 text-primary"></i>
                        Verificá la dirección o regresá al panel principal.
                    </div>

                    <div class="d-flex justify-content-center flex-wrap gap-2">
                        <a href="{{ url('/dashboard') }}" class="btn btn-primary">
                            <i class="bx bx-home-alt me-1"></i>
                            Volver al inicio
                        </a>

                        <button type="button" class="btn btn-outline-secondary" onclick="history.back()">
                            <i class="bx bx-arrow-back me-1"></i>
                            Volver atrás
                        </button>
                    </div>

                    <hr class="my-4">

                    <small class="text-muted">
                        <i class="bx bx-store me-1"></i>
                        VentaNexo · Sistema de gestión comercial
                    </small>

                </div>
            </div>
        </div>
    </div>
@endsection
