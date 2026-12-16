<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCentralAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->es_admin) {
            return redirect('/')
                ->with('swal', [
                    'icon' => 'error',
                    'title' => 'Acceso denegado',
                    'text' => 'No tenés autorización para acceder a esta sección.',
                ]);
        }

        return $next($request);
    }
}
