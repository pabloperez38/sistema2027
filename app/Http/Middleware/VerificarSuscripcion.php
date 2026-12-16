<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarSuscripcion
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        // Si no hay un tenant identificado, continuar.
        if (!$tenant) {
            return $next($request);
        }

        // Verificar el estado de la suscripción.
        $estadoActivo = $tenant->estado_suscripcion === 'activa';

        // Verificar la fecha de vencimiento.
        $vencido = $tenant->estaVencido();

        if (!$estadoActivo || $vencido) {
            return redirect()->route('suscripcion.vencida');
        }

        return $next($request);
    }
}
