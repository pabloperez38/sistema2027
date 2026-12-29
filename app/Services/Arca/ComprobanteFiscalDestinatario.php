<?php

namespace App\Services\Arca;

use RuntimeException;

class ComprobanteFiscalDestinatario
{
    /**
     * Construye el destinatario según el contrato actualmente soportado
     * por el SDK. Los importes se expresan en centavos de pesos.
     */
    public function preparar(
        string $tipoDocumento,
        string $numeroDocumento,
        int $totalCentavos
    ): array {
        $destinatario = ['condition' => 'consumidor_final'];
        $tipoDocumento = strtoupper(trim($tipoDocumento));
        $numeroDocumento = trim($numeroDocumento);

        if ($numeroDocumento === '') {
            if ($totalCentavos >= 1_000_000_000) {
                throw new RuntimeException(
                    'Para operaciones de $10.000.000 o más, ARCA exige identificar al Consumidor Final con DNI, CUIL, CDI o CUIT. La integración actual admite DNI o CUIT.'
                );
            }

            return $destinatario;
        }

        if ($tipoDocumento === 'DNI') {
            if (! preg_match('/^\d{7,8}$/', $numeroDocumento)) {
                throw new RuntimeException('El DNI del cliente debe tener 7 u 8 dígitos.');
            }

            $destinatario['dni'] = $numeroDocumento;

            return $destinatario;
        }

        if ($tipoDocumento === 'CUIT') {
            if (! preg_match('/^\d{11}$/', $numeroDocumento)) {
                throw new RuntimeException('El CUIT del cliente debe tener 11 dígitos.');
            }

            $destinatario['cuit'] = $numeroDocumento;

            return $destinatario;
        }

        throw new RuntimeException(
            'El tipo de documento del cliente debe ser DNI o CUIT para la integración ARCA actual.'
        );
    }
}
