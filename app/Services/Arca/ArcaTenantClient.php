<?php

namespace App\Services\Arca;

use App\Models\ConfiguracionArca;
use Facturas\ArcaClient;
use Facturas\Store\DatabaseStore;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ArcaTenantClient
{
    public function crear(): ArcaClient
    {
        if (! tenant()) {
            throw new RuntimeException(
                'No se puede iniciar ARCA fuera de un comercio.'
            );
        }

        $configuracion = ConfiguracionArca::first();

        if (! $configuracion || ! $configuracion->activo) {
            throw new RuntimeException(
                'El comercio todavía no tiene configurado ARCA.'
            );
        }

        if (
            empty($configuracion->certificado) ||
            empty($configuracion->clave_privada)
        ) {
            throw new RuntimeException(
                'Faltan el certificado o la clave privada.'
            );
        }

        // La conexión activa corresponde a la base de datos del tenant.
        $store = new DatabaseStore(
            DB::connection(),
            'arca_store'
        );

        return ArcaClient::create([
            'taxId' => $configuracion->cuit,
            'certificatePem' => $configuracion->certificado,
            'privateKeyPem' => $configuracion->clave_privada,
            'environment' => $configuracion->ambiente === 'produccion'
                ? 'production'
                : 'test',
            'store' => $store,
        ]);
    }
}
