<?php

namespace App\Services\Arca;

use Illuminate\Validation\ValidationException;
use RuntimeException;

class PadronArcaService
{
    public function consultarCuit(string $cuit): ?array
    {
        if (! tenant()) {
            throw new RuntimeException(
                'La consulta del padrón debe realizarse dentro de un comercio.'
            );
        }

        if (! preg_match('/^[0-9 -]+$/D', $cuit)) {
            throw ValidationException::withMessages([
                'cuit' => 'El CUIT solo puede contener números, espacios o guiones.',
            ]);
        }

        $cuit = str_replace([' ', '-'], '', $cuit);

        if (! preg_match('/^\d{11}$/', $cuit)) {
            throw ValidationException::withMessages([
                'cuit' => 'El CUIT debe tener exactamente 11 dígitos.',
            ]);
        }

        // Validar dígito verificador.
        $multiplicadores = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $suma = 0;

        for ($i = 0; $i < 10; $i++) {
            $suma += (int) $cuit[$i] * $multiplicadores[$i];
        }

        $verificador = 11 - ($suma % 11);

        if ($verificador === 11) {
            $verificador = 0;
        } elseif ($verificador === 10) {
            $verificador = 9;
        }

        if ((int) $cuit[10] !== $verificador) {
            throw ValidationException::withMessages([
                'cuit' => 'El CUIT ingresado no es válido.',
            ]);
        }

        // Obtener el cliente ARCA configurado para el tenant.
        $arca = app(ArcaTenantClient::class)->crear();

        // Consultar el padrón A5/A13.
        $contribuyente = $arca->padron->getTaxpayerDetails($cuit);

        return $contribuyente;
    }
}
