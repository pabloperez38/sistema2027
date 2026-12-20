<?php

namespace App\Http\Middleware\Tenant;

use App\Models\Sucursal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EstablecerSucursalActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            $sucursalId = session('sucursal_activa');

            $sucursal = Sucursal::where('activa', true)
                ->find($sucursalId);

            if (!$sucursal) {
                $sucursal = Sucursal::where('principal', true)
                    ->where('activa', true)
                    ->first();
            }

            if (!$sucursal) {
                $sucursal = Sucursal::where('activa', true)->first();
            }

            if ($sucursal) {
                session(['sucursal_activa' => $sucursal->id]);
            }
        }

        return $next($request);
    }
}
