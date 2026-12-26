<?php

namespace App\Services\Arca;

use App\Models\ConfiguracionArca;
use Facturas\Console\Support\Check;
use Facturas\Console\Support\CliEnvironment;
use Facturas\Console\Support\CliIo;
use RuntimeException;

class DiagnosticoArcaService
{
    public function diagnosticar(): array
    {
        if (! tenant()) {
            throw new RuntimeException(
                'El diagnóstico ARCA debe ejecutarse dentro de un comercio.'
            );
        }

        $configuracion = ConfiguracionArca::first();

        if (! $configuracion || ! $configuracion->activo) {
            throw new RuntimeException(
                'El comercio no tiene ARCA configurado o está desactivado.'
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

        $ambiente = $configuracion->ambiente === 'produccion'
            ? 'production'
            : 'test';

        // El paquete recibe los PEM directamente, sin archivos temporales.
        $datosConfiguracion = [
            'taxId' => $configuracion->cuit,
            'environment' => $ambiente,
            'certificatePem' => $configuracion->certificado,
            'privateKeyPem' => $configuracion->clave_privada,
        ];

        $entorno = app(CliEnvironment::class);

        // Adaptamos la interfaz CLI del paquete a una ejecución desde Laravel.
        $io = new CliIo(
            stdout: static function (string $text): void {},
            stderr: static function (string $text): void {},
            stdin: null,
            interactive: false,
            config: $datosConfiguracion,
            cwd: base_path(),
            defaultDirectory: storage_path('app/private/arca'),
            ask: static fn (string $question, bool $onStderr): string => '',
            environment: $entorno,
        );

        // Reutilizamos las cinco capas originales del paquete.
        // El ticket WSAA se guarda en la caché temporal del sistema,
        // nunca en la base de datos del comercio.
        $resultado = Check::runCheckLayers($io, []);

        return $resultado['report'];
    }
}
