<?php

namespace App\Services\Arca;

use App\Models\PuntoVenta;
use App\Models\Venta;
use RuntimeException;

class ComprobanteFiscalService
{
    /**
     * Prepara una Factura C para previsualización.
     *
     * No emite ni autoriza comprobantes.
     */
    public function prepararFacturaC(Venta $venta): array
    {
        if (! tenant()) {
            throw new RuntimeException(
                'No se puede preparar una factura fuera de un comercio.'
            );
        }

        if ($venta->estado !== 'confirmada') {
            throw new RuntimeException(
                'Solo se pueden facturar ventas confirmadas.'
            );
        }

        if ($venta->comprobantesFiscales()
            ->where('estado', 'autorizado')
            ->exists()
        ) {
            throw new RuntimeException(
                'Esta venta ya tiene un comprobante autorizado.'
            );
        }

        $venta->loadMissing('cliente');

        $cliente = $venta->cliente;

        if (! $cliente) {
            throw new RuntimeException(
                'La venta no tiene un cliente asociado.'
            );
        }

        /*
         * Por ahora solo se contempla la condición fiscal
         * Consumidor Final.
         *
         * No se debe inferir la condición fiscal a partir
         * del tipo de documento.
         */
        if (! $cliente->es_consumidor_final) {
            throw new RuntimeException(
                'La condición fiscal del cliente todavía no está contemplada. Por ahora solo se pueden preparar facturas para Consumidor Final.'
            );
        }

        /*
         * Construcción del destinatario.
         *
         * La librería distingue:
         * - condition: condición frente al IVA.
         * - dni/cuit: identificación documental.
         */
        $destinatario = [
            'condition' => 'consumidor_final',
        ];

        $tipoDocumento = strtoupper(
            trim((string) $cliente->tipo_documento)
        );

        $numeroDocumento = trim(
            (string) $cliente->numero_documento
        );

        if ($numeroDocumento !== '') {
            if ($tipoDocumento === 'DNI') {
                if (! preg_match('/^\d{7,8}$/', $numeroDocumento)) {
                    throw new RuntimeException(
                        'El DNI del cliente debe tener 7 u 8 dígitos.'
                    );
                }

                $destinatario['dni'] = $numeroDocumento;
            } elseif ($tipoDocumento === 'CUIT') {
                if (! preg_match('/^\d{11}$/', $numeroDocumento)) {
                    throw new RuntimeException(
                        'El CUIT del cliente debe tener 11 dígitos.'
                    );
                }

                $destinatario['cuit'] = $numeroDocumento;
            } else {
                throw new RuntimeException(
                    'El tipo de documento del cliente debe ser DNI o CUIT.'
                );
            }
        }

        $puntoVenta = PuntoVenta::where(
            'sucursal_id',
            $venta->sucursal_id
        )
            ->where('activo', true)
            ->first();

        if (! $puntoVenta) {
            throw new RuntimeException(
                'No hay un punto de venta activo asociado a la sucursal de la venta.'
            );
        }

        // VentaNexo almacena importes en pesos.
        // La librería ARCA recibe los importes en centavos.
        $totalCentavos = (int) round(
            (float) $venta->total * 100
        );

        if ($totalCentavos <= 0) {
            throw new RuntimeException(
                'El total de la venta debe ser mayor a cero.'
            );
        }

        $input = [
            'issuer' => 'monotributo',
            'salesPoint' => (int) $puntoVenta->numero,
            'to' => $destinatario,
            'items' => [
                [
                    'amount' => $totalCentavos,
                ],
            ],
        ];

        return [
            'input' => $input,
            'venta' => $venta,
            'punto_venta' => $puntoVenta,
            'cliente' => $cliente,
            'total' => $venta->total,
        ];
    }

    /**
     * Previsualiza la factura sin autorizarla.
     */
    public function previsualizarFacturaC(Venta $venta): array
    {
        $preparacion = $this->prepararFacturaC($venta);

        $arca = app(ArcaTenantClient::class)->crear();

        $preview = $arca->preview($preparacion['input']);

        return [
            'preview' => $preview,
            'venta_id' => $venta->id,
            'punto_venta' => $preparacion['punto_venta']->numero,
            'total' => $preparacion['total'],
        ];
    }
}
