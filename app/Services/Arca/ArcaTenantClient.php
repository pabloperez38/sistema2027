<?php

namespace App\Services\Arca;

use App\Models\ConfiguracionArca;
use Illuminate\Support\Facades\DB;
use Pabloperez38\Facturas\ArcaClient;
use Pabloperez38\Facturas\ArcaClientFactory;
use RuntimeException;

class ArcaTenantClient
{
    public function crear(): ArcaClient
    {
        $tenant = tenant();

        if (! $tenant) {
            throw new RuntimeException(
                'No se puede iniciar ARCA fuera de un comercio.'
            );
        }

        // Garantizar que la conexión activa sea la del tenant.
        DB::connection('tenant')->getPdo();

        $configuracion = ConfiguracionArca::first();

        if (! $configuracion || ! $configuracion->activo) {
            throw new RuntimeException(
                'El comercio todavía no tiene configurado ARCA.'
            );
        }

        if (
            empty($configuracion->cuit) ||
            empty($configuracion->certificado) ||
            empty($configuracion->clave_privada)
        ) {
            throw new RuntimeException(
                'Faltan datos de configuración de ARCA.'
            );
        }

        $tenantId = (string) $tenant->getTenantKey();

        $credentials = [
            'tax_id' => $configuracion->cuit,
            'certificate' => $configuracion->certificado,
            'private_key' => $configuracion->clave_privada,
            'environment' => $configuracion->ambiente === 'produccion'
                ? 'production'
                : 'test',
        ];

        $options = [
            'timeout' => (int) config('facturas.timeout', 30),
        ];

        return (new ArcaClientFactory)->forTenant(
            $tenantId,
            $credentials,
            $options
        );
    }
}
