<?php

namespace App\Services\Arca;

use App\Models\ComprobanteFiscal;
use App\Models\ConfiguracionArca;
use App\Models\PuntoVenta;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
         * Construcción y validación del destinatario.
         * El SDK actual admite DNI y CUIT; la validación aplica el umbral
         * normativo de identificación para Consumidor Final.
         */
        $totalCentavos = (int) round((float) $venta->total * 100);

        $destinatario = app(ComprobanteFiscalDestinatario::class)->preparar(
            (string) $cliente->tipo_documento,
            (string) $cliente->numero_documento,
            $totalCentavos
        );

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
            'date' => now('America/Argentina/Buenos_Aires')->toDateString(),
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

    /**
     * Genera una previsualización y guarda el comprobante como pendiente.
     * No realiza llamadas de autorización ni reserva números en ARCA.
     */
    public function crearComprobantePendiente(Venta $venta): ComprobanteFiscal
    {
        if (! tenant()) {
            throw new RuntimeException('No se puede guardar un comprobante fuera de un comercio.');
        }

        return DB::connection('tenant')->transaction(function () use ($venta) {
            $ventaBloqueada = Venta::whereKey($venta->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($ventaBloqueada->estado !== 'confirmada') {
                throw new RuntimeException('Solo se pueden facturar ventas confirmadas.');
            }

            $existente = ComprobanteFiscal::where('venta_id', $ventaBloqueada->id)
                ->lockForUpdate()
                ->first();

            if ($existente) {
                return $existente;
            }

            $preparacion = $this->prepararComprobante($ventaBloqueada);
            $arca = app(ArcaTenantClient::class)->crear();
            $preview = $arca->preview($preparacion['input']);

            $cliente = $preparacion['cliente'];
            $tipoDocumento = strtoupper(trim((string) $cliente->tipo_documento));
            $numeroDocumento = trim((string) $cliente->numero_documento);
            $documentoTipo = match ($tipoDocumento) {
                'DNI' => 96,
                'CUIT' => 80,
                default => 99,
            };

            return ComprobanteFiscal::create([
                'venta_id' => $ventaBloqueada->id,
                'punto_venta_id' => $preparacion['punto_venta']->id,
                'tipo_comprobante' => (int) $preview['voucherType'],
                'concepto' => (int) $preview['header']['concept'],
                'documento_tipo' => $documentoTipo,
                'documento_numero' => $numeroDocumento !== '' ? $numeroDocumento : null,
                'fecha_emision' => $preview['date'],
                'receptor_nombre' => $cliente->nombre,
                'receptor_tipo_documento' => $tipoDocumento !== '' ? $tipoDocumento : null,
                'receptor_numero_documento' => $numeroDocumento !== '' ? $numeroDocumento : null,
                'importe_total' => $preparacion['total'],
                'estado' => 'pendiente',
                'clave_idempotencia' => (string) Str::uuid(),
                'datos_solicitud' => [
                    'input' => $preparacion['input'],
                    'preview' => [
                        'voucherClass' => $preview['voucherClass'],
                        'voucherType' => $preview['voucherType'],
                        'date' => $preview['date'],
                        'header' => $preview['header'],
                        'amounts' => $preview['amounts'],
                    ],
                ],
            ]);
        });
    }


    /**
     * Emite en ARCA un comprobante que ya fue preparado y guardado.
     *
     * La clave de idempotencia se conserva entre intentos para evitar
     * duplicar comprobantes si la respuesta de ARCA se pierde.
     */
    public function emitirComprobante(ComprobanteFiscal $comprobanteFiscal): array
    {
        if (! tenant()) {
            throw new RuntimeException('No se puede emitir un comprobante fuera de un comercio.');
        }

        $comprobanteFiscal->loadMissing(['venta', 'puntoVenta']);

        if ($comprobanteFiscal->venta->estado !== 'confirmada') {
            throw new RuntimeException('Solo se pueden emitir comprobantes de ventas confirmadas.');
        }

        if ($comprobanteFiscal->estado === 'autorizado') {
            return $comprobanteFiscal->respuesta_arca ?? [
                'kind' => 'authorized',
                'voucher' => [
                    'number' => $comprobanteFiscal->numero_comprobante,
                    'cae' => $comprobanteFiscal->cae,
                    'caeExpiry' => $comprobanteFiscal->cae_vencimiento?->toDateString(),
                    'qr' => $comprobanteFiscal->qr,
                ],
            ];
        }

        if (! in_array($comprobanteFiscal->estado, ['pendiente', 'indeterminado'], true)) {
            throw new RuntimeException(
                'Este comprobante no se puede emitir nuevamente porque su estado es '.$comprobanteFiscal->estado.'.'
            );
        }

        $configuracion = ConfiguracionArca::first();

        if (! $configuracion || ! $configuracion->activo) {
            throw new RuntimeException('La configuración ARCA del comercio no está activa.');
        }

        if ($configuracion->ambiente !== 'homologacion') {
            throw new RuntimeException(
                'La emisión de comprobantes está habilitada únicamente en homologación durante esta etapa de pruebas. No se envió nada a producción.'
            );
        }

        $datosSolicitud = $comprobanteFiscal->datos_solicitud;
        $input = $datosSolicitud['input'] ?? null;

        if (! is_array($input) || empty($comprobanteFiscal->clave_idempotencia)) {
            throw new RuntimeException('El comprobante no conserva los datos originales necesarios para emitirlo de forma segura.');
        }

        $arca = app(ArcaTenantClient::class)->crear();

        $resultado = $arca->issue($input, [
            'idempotencyKey' => $comprobanteFiscal->clave_idempotencia,
        ]);

        $kind = $resultado['kind'] ?? 'indeterminate';
        $actualizacion = [
            'respuesta_arca' => $resultado,
            'resultado_arca' => null,
            'observaciones_arca' => null,
        ];

        if ($kind === 'authorized') {
            $voucher = $resultado['voucher'] ?? [];

            if (empty($voucher['number']) || empty($voucher['cae'])) {
                throw new RuntimeException(
                    'ARCA informó una autorización, pero la respuesta no contiene el número y el CAE esperados. Reintentá sobre este mismo comprobante para recuperar la autorización.'
                );
            }

            $actualizacion = array_merge($actualizacion, [
                'estado' => 'autorizado',
                'numero_comprobante' => (int) ($voucher['number'] ?? 0),
                'cae' => $voucher['cae'] ?? null,
                'cae_vencimiento' => $voucher['caeExpiry'] ?? null,
                'qr' => $voucher['qr'] ?? null,
                'resultado_arca' => data_get($resultado, 'authorization.Resultado', 'A'),
            ]);
        } elseif ($kind === 'rejected') {
            $actualizacion = array_merge($actualizacion, [
                'estado' => 'rechazado',
                'resultado_arca' => data_get($resultado, 'authorization.Resultado', 'R'),
                'observaciones_arca' => json_encode(
                    $resultado['issues'] ?? data_get($resultado, 'authorization.Observaciones', []),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ),
            ]);
        } elseif ($kind === 'conflict') {
            $actualizacion = array_merge($actualizacion, [
                'estado' => 'conflicto',
                'observaciones_arca' => $resultado['reason'] ?? 'Conflicto con un comprobante existente en ARCA.',
            ]);
        } elseif ($kind === 'indeterminate') {
            $actualizacion = array_merge($actualizacion, [
                'estado' => 'indeterminado',
                'observaciones_arca' => data_get($resultado, 'attempt.reason', 'ARCA no confirmó el resultado de la solicitud.'),
            ]);
        } elseif ($kind === 'not_sent') {
            $actualizacion = array_merge($actualizacion, [
                'estado' => 'pendiente',
                'observaciones_arca' => data_get($resultado, 'attempt.message', 'La solicitud no llegó a enviarse a ARCA.'),
            ]);
        } else {
            $actualizacion = array_merge($actualizacion, [
                'estado' => 'indeterminado',
                'observaciones_arca' => 'ARCA devolvió una respuesta no reconocida. Se requiere conciliación.',
            ]);
        }

        $comprobanteFiscal->update($actualizacion);

        return $resultado;
    }

}
