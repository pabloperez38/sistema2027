<?php

namespace App\\Services\\Arca;

use RuntimeException;

class ComprobanteFiscalImportes
{
    /**
     * Valida la coherencia monetaria y distribuye el descuento general
     * entre los renglones sin modificar los importes comerciales.
     *
     * Todos los importes se reciben y devuelven en centavos.
     */
    public function prepararItems(
        array $itemsBase,
        int $subtotalCentavos,
        int $descuentoCentavos,
        int $impuestosCentavos,
        int $totalCentavos
    ): array {
        if (
            $subtotalCentavos <= 0 ||
            $totalCentavos <= 0 ||
            $descuentoCentavos < 0 ||
            $descuentoCentavos > $subtotalCentavos
        ) {
            throw new RuntimeException(
                'Los importes de la venta no son válidos para preparar el comprobante.'
            );
        }

        if ($impuestosCentavos !== 0) {
            throw new RuntimeException(
                'La venta contiene impuestos, pero la facturación actual solo contempla ventas sin impuestos.'
            );
        }

        if ($totalCentavos !== $subtotalCentavos - $descuentoCentavos) {
            throw new RuntimeException(
                'El total de la venta no coincide con el subtotal menos el descuento.'
            );
        }

        if ($itemsBase === []) {
            throw new RuntimeException('La venta no tiene productos asociados.');
        }

        $subtotalDetallesCentavos = 0;

        foreach ($itemsBase as $item) {
            if (! isset($item['amount']) || ! is_int($item['amount']) || $item['amount'] < 0) {
                throw new RuntimeException(
                    'La venta contiene un importe de producto inválido.'
                );
            }

            $subtotalDetallesCentavos += $item['amount'];
        }

        $diferenciaSubtotal = $subtotalCentavos - $subtotalDetallesCentavos;

        // Solo se tolera un centavo por redondeo. Diferencias mayores
        // indican datos comerciales inconsistentes y no deben ocultarse.
        if (abs($diferenciaSubtotal) > 1) {
            throw new RuntimeException(
                'La suma de los productos no coincide con el subtotal de la venta.'
            );
        }

        $indiceAjuste = array_key_last($itemsBase);

        if ($diferenciaSubtotal < 0) {
            foreach (array_reverse(array_keys($itemsBase)) as $indice) {
                if ($itemsBase[$indice]['amount'] >= abs($diferenciaSubtotal)) {
                    $indiceAjuste = $indice;
                    break;
                }
            }
        }

        $itemsBase[$indiceAjuste]['amount'] += $diferenciaSubtotal;

        if ($itemsBase[$indiceAjuste]['amount'] < 0) {
            throw new RuntimeException(
                'No se pudieron conciliar los importes de los productos con el subtotal de la venta.'
            );
        }

        // Distribución proporcional por mayores restos para que el
        // descuento asignado cierre exactamente en centavos.
        $descuentosAsignados = [];
        $restos = [];
        $descuentoDistribuido = 0;

        foreach ($itemsBase as $indice => $item) {
            $numerador = $item['amount'] * $descuentoCentavos;
            $descuentoLinea = intdiv($numerador, $subtotalCentavos);

            $descuentosAsignados[$indice] = $descuentoLinea;
            $descuentoDistribuido += $descuentoLinea;

            $restos[] = [
                'indice' => $indice,
                'resto' => $numerador % $subtotalCentavos,
            ];
        }

        usort($restos, static fn ($a, $b) => $b['resto'] <=> $a['resto']);

        $centavosPendientes = $descuentoCentavos - $descuentoDistribuido;

        for ($i = 0; $i < $centavosPendientes; $i++) {
            $descuentosAsignados[$restos[$i]['indice']]++;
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
                $items[] = ['amount' => $importeFinal];
            }

            $importeDistribuido += $importeFinal;
        }

        if ($importeDistribuido !== $totalCentavos) {
            throw new RuntimeException(
                'La suma de los productos no coincide con el total de la venta.'
            );
        }

        return $items;
    }
}
