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

        dd([
            'tenant_id' => $tenant?->id,
            'estado_suscripcion' => $tenant?->estado_suscripcion,
            'fecha_fin_suscripcion' => $tenant?->fecha_fin_suscripcion,
            'esta_vencido' => $tenant?->estaVencido(),
        ]);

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
            return redirect()->route('suscripcion.vencida');
        }

        return $next($request);
    }
}
