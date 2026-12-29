<?php

namespace App\Services\Arca;

use App\Models\ConfiguracionArca;
use App\Models\PuntoVenta;
use App\Models\Venta;
use RuntimeException;

class ComprobanteFiscalService
{
    /**
     * Prepara un comprobante fiscal para previsualización.
     *
     * No emite ni autoriza comprobantes.
     */
    public function prepararComprobante(Venta $venta): array
    {
        if (! tenant()) {
            throw new RuntimeException(
                'No se puede preparar un comprobante fuera de un comercio.'
            );
        }

        if ($venta->estado !== 'confirmada') {
            throw new RuntimeException(
                'Solo se pueden facturar ventas confirmadas.'
            );
        }

        if (
            $venta->comprobantesFiscales()
            ->where('estado', 'autorizado')
            ->exists()
        ) {
            throw new RuntimeException(
                'Esta venta ya tiene un comprobante autorizado.'
            );
        }

        /*
         * Configuración fiscal del emisor.
         */
        $configuracion = ConfiguracionArca::first();

        if (! $configuracion || ! $configuracion->activo) {
            throw new RuntimeException(
                'El comercio no tiene una configuración ARCA activa.'
            );
        }

        if (
            empty($configuracion->cuit) ||
            empty($configuracion->condicion_fiscal)
        ) {
            throw new RuntimeException(
                'La configuración fiscal del comercio está incompleta. Verificá el CUIT y consultá el Padrón ARCA.'
            );
        }

        $condicionEmisor = strtolower(
            trim($configuracion->condicion_fiscal)
        );

        /*
         * Por ahora el servicio contempla emisores monotributistas.
         * Se ampliará cuando incorporemos otros tipos de comprobantes.
         */
        if ($condicionEmisor !== 'monotributo') {
            throw new RuntimeException(
                'La condición fiscal del emisor es '
                    . $configuracion->condicion_fiscal
                    . '. Esta versión todavía no contempla la preparación de comprobantes para esta condición fiscal.'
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
         * Por ahora solo se contempla Consumidor Final.
         */
        if (! $cliente->es_consumidor_final) {
            throw new RuntimeException(
                'La condición fiscal del cliente todavía no está contemplada. Por ahora solo se pueden preparar comprobantes para Consumidor Final.'
            );
        }

        /*
         * Construcción del destinatario.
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

        $totalCentavos = (int) round((float) $venta->total * 100);

        if ($numeroDocumento !== '') {
            if ($tipoDocumento === 'DNI') {
                if (! preg_match('/^\\d{7,8}$/', $numeroDocumento)) {
                    throw new RuntimeException('El DNI del cliente debe tener 7 u 8 dígitos.');
                }

                $destinatario['dni'] = $numeroDocumento;
            } elseif ($tipoDocumento === 'CUIT') {
                if (! preg_match('/^\\d{11}$/', $numeroDocumento)) {
                    throw new RuntimeException('El CUIT del cliente debe tener 11 dígitos.');
                }

                $destinatario['cuit'] = $numeroDocumento;
            } else {
                throw new RuntimeException(
                    'El tipo de documento del cliente debe ser DNI o CUIT para la integración ARCA actual.'
                );
            }
        } elseif ($totalCentavos >= 1_000_000_000) {
            throw new RuntimeException(
                'Para operaciones de $10.000.000 o más, ARCA exige identificar al Consumidor Final con DNI, CUIL, CDI o CUIT. La integración actual admite DNI o CUIT.'
            );
        }

        /*
         * Punto de venta correspondiente a la sucursal.
         */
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

        /*
         * Preparar los importes originales de cada renglón en centavos.
         * La clase auxiliar valida la coherencia con subtotal, descuento,
         * impuestos y total, y distribuye el descuento general.
         */
        $venta->loadMissing(['detalles.producto']);

        if ($venta->detalles->isEmpty()) {
            throw new RuntimeException('La venta no tiene productos asociados.');
        }

        $itemsBase = [];

        foreach ($venta->detalles as $detalle) {
            $importeCentavos = (int) round((float) $detalle->subtotal * 100);

            $itemsBase[] = [
                'amount' => $importeCentavos,
                'description' => $detalle->producto_nombre
                    ?: ($detalle->producto?->nombre ?? 'Producto'),
            ];
        }

        $subtotalVentaCentavos = (int) round((float) $venta->subtotal * 100);
        $descuentoCentavos = (int) round((float) $venta->descuento * 100);
        $impuestosCentavos = (int) round((float) ($venta->impuestos ?? 0) * 100);

        $items = app(ComprobanteFiscalImportes::class)->prepararItems(
            $itemsBase,
            $subtotalVentaCentavos,
            $descuentoCentavos,
            $impuestosCentavos,
            $totalCentavos
        );

        /*
         * Preparación de datos para el SDK.
         */
        $input = [
            'issuer' => $condicionEmisor,
            'salesPoint' => (int) $puntoVenta->numero,
            'to' => $destinatario,
            'items' => $items,
        ];

        return [
            'input' => $input,
            'venta' => $venta,
            'punto_venta' => $puntoVenta,
            'cliente' => $cliente,
            'configuracion' => $configuracion,
            'total' => $venta->total,
        ];
    }

    /**
     * Previsualiza un comprobante sin autorizarlo.
     */
    public function previsualizarComprobante(Venta $venta): array
    {
        $preparacion = $this->prepararComprobante($venta);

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
