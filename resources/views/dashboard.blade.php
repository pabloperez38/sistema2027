@extends('layouts.admin')

@section('title', 'Dashboard Central SaaS')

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
                                Este es el panel de control central del sistema de ventas SaaS.
                            </p>

                        </div>
                    </div>
                    <div class="col-sm-5 text-center text-sm-left">
                        <div class="card-body pb-0 px-0 px-md-4">
                            <img src="{{ asset('assets/img/illustrations/man-with-laptop-light.png') }}" height="140"
                                alt="View Badge User" data-app-dark-img="illustrations/man-with-laptop-dark.png"
                                data-app-light-img="illustrations/man-with-laptop-light.png" />
                        </div>
                    </div>


                </div>



            </div>

        </div>

    </div>

@endsection
