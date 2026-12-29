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
         * Preparar los importes de cada renglón en centavos.
         * El descuento general de la venta se distribuye proporcionalmente
         * sin modificar los importes comerciales originales.
         */
        $venta->loadMissing(['detalles.producto']);

        if ($venta->detalles->isEmpty()) {
            throw new RuntimeException(
                'La venta no tiene productos asociados.'
            );
        }

        $itemsBase = [];
        $subtotalDetallesCentavos = 0;

        foreach ($venta->detalles as $detalle) {
            $importeCentavos = (int) round(
                (float) $detalle->subtotal * 100
            );

            if ($importeCentavos < 0) {
                throw new RuntimeException(
                    'La venta contiene un importe de producto inválido.'
                );
            }

            $itemsBase[] = [
                'amount' => $importeCentavos,
                'description' => $detalle->producto_nombre
                    ?: ($detalle->producto?->nombre ?? 'Producto'),
            ];

            $subtotalDetallesCentavos += $importeCentavos;
        }

        $subtotalVentaCentavos = (int) round(
            (float) $venta->subtotal * 100
        );

        /*
         * Normalizar cualquier diferencia de redondeo de un centavo
         * para que los renglones coincidan con el subtotal registrado.
         */
        $diferenciaSubtotal = $subtotalVentaCentavos - $subtotalDetallesCentavos;
        $ultimoIndice = count($itemsBase) - 1;

        $itemsBase[$ultimoIndice]['amount'] += $diferenciaSubtotal;

        if ($itemsBase[$ultimoIndice]['amount'] < 0) {
            throw new RuntimeException(
                'No se pudieron conciliar los importes de los productos con el subtotal de la venta.'
            );
        }

        $totalCentavos = (int) round(
            (float) $venta->total * 100
        );

        $descuentoCentavos = (int) round(
            (float) $venta->descuento * 100
        );

        if (
            $totalCentavos <= 0 ||
            $subtotalVentaCentavos <= 0 ||
            $descuentoCentavos < 0 ||
            $descuentoCentavos > $subtotalVentaCentavos
        ) {
            throw new RuntimeException(
                'Los importes de la venta no son válidos para preparar el comprobante.'
            );
        }

        /*
         * Distribución proporcional mediante división entera.
         * Los centavos restantes se asignan según los mayores restos,
         * garantizando que la suma de los descuentos sea exacta.
         */
        $descuentosAsignados = [];
        $restos = [];
        $descuentoDistribuido = 0;

        foreach ($itemsBase as $indice => $item) {
            $numerador = $item['amount'] * $descuentoCentavos;
            $descuentoLinea = intdiv($numerador, $subtotalVentaCentavos);

            $descuentosAsignados[$indice] = $descuentoLinea;
            $descuentoDistribuido += $descuentoLinea;

            $restos[] = [
                'indice' => $indice,
                'resto' => $numerador % $subtotalVentaCentavos,
            ];
        }

        usort($restos, function ($a, $b) {
            return $b['resto'] <=> $a['resto'];
        });

        $centavosPendientes = $descuentoCentavos - $descuentoDistribuido;

        for ($i = 0; $i < $centavosPendientes; $i++) {
            $indice = $restos[$i]['indice'];
            $descuentosAsignados[$indice]++;
        }

        $items = [];
        $importeDistribuido = 0;

        foreach ($itemsBase as $indice => $item) {
            $importeFinal = $item['amount'] - $descuentosAsignados[$indice];

            if ($importeFinal < 0) {
                throw new RuntimeException(
                    'La distribución del descuento produjo un importe de producto inválido.'
                );
            }

            if ($importeFinal > 0) {
                $items[] = [
                    'amount' => $importeFinal,
                ];
            }

            $importeDistribuido += $importeFinal;
        }

        if ($importeDistribuido !== $totalCentavos) {
            throw new RuntimeException(
                'La suma de los productos no coincide con el total de la venta.'
            );
        }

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
