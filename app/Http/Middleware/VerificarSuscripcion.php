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

        if (!$tenant) {
            return $next($request);
        }

        // Estados que permiten utilizar el sistema
        $estadosPermitidos = ['activa', 'prueba_gratis'];

        $estadoPermitido = in_array(
            $tenant->estado_suscripcion,
            $estadosPermitidos
        );

        $vencido = $tenant->estaVencido();

        if (!$estadoPermitido || $vencido) {
            dd('BLOQUEADO POR MIDDLEWARE', [
                'estadoPermitido' => $estadoPermitido,
                'vencido' => $vencido,
            ]);
        }

        return $next($request);
    }
}
