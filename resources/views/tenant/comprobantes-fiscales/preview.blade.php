<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Previsualización - Factura C</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px; color: #202124; background: #f1f3f5; font-family: Arial, Helvetica, sans-serif; }
        .toolbar { max-width: 900px; margin: 0 auto 18px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .toolbar a, .toolbar button { border: 0; border-radius: 6px; padding: 10px 16px; font-size: 14px; text-decoration: none; cursor: pointer; }
        .back { color: #30343b; background: #fff; }
        .print { color: #fff; background: #2457a7; }
        .sheet { position: relative; overflow: hidden; max-width: 900px; min-height: 1050px; margin: 0 auto; padding: 42px; background: #fff; border: 1px solid #d9dde3; box-shadow: 0 4px 22px #00000012; }
        .watermark { position: absolute; top: 45%; left: 50%; transform: translate(-50%, -50%) rotate(-28deg); color: #d92323; opacity: .10; font-size: 76px; font-weight: 800; letter-spacing: 5px; white-space: nowrap; pointer-events: none; }
        .top { display: grid; grid-template-columns: 1fr 100px 1fr; gap: 18px; align-items: start; padding-bottom: 24px; border-bottom: 2px solid #222; }
        .issuer h1 { margin: 0 0 12px; font-size: 23px; }
        .issuer p, .meta p, .recipient p { margin: 5px 0; font-size: 13px; }
        .letter { border: 1px solid #222; text-align: center; padding: 8px 0; }
        .letter strong { display: block; font-size: 42px; line-height: 1; }
        .letter span { font-size: 11px; }
        .meta { text-align: right; }
        .meta h2 { margin: 0 0 12px; font-size: 21px; }
        .meta strong { font-size: 13px; }
        .recipient { margin: 24px 0; padding: 16px; border: 1px solid #cfd4da; }
        .recipient h3, .section-title { margin: 0 0 10px; font-size: 14px; text-transform: uppercase; letter-spacing: .4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13px; }
        th { padding: 11px 8px; text-align: left; background: #f0f2f4; border-top: 1px solid #555; border-bottom: 1px solid #555; }
        td { padding: 12px 8px; border-bottom: 1px solid #e2e5e9; }
        .right { text-align: right; }
        .totals { width: 310px; margin: 22px 0 0 auto; font-size: 14px; }
        .totals div { display: flex; justify-content: space-between; padding: 7px 0; }
        .grand { margin-top: 8px; padding-top: 12px !important; border-top: 2px solid #222; font-size: 19px; font-weight: 700; }
        .notice { margin-top: 42px; padding: 13px; border: 1px solid #d92323; color: #a51e1e; text-align: center; font-size: 13px; font-weight: 700; }
        .qr-section { margin: 28px auto 0; text-align: center; page-break-inside: avoid; }
        .qr-section h3 { margin-bottom: 12px; }
        #arca-qr { display: flex; justify-content: center; min-height: 180px; }
        #arca-qr img, #arca-qr canvas { width: 180px !important; height: 180px !important; }
        .qr-help { margin: 10px 0 4px; color: #60656d; font-size: 12px; }
        .qr-section a { color: #2457a7; font-size: 12px; overflow-wrap: anywhere; }
        .foot { margin-top: 22px; color: #60656d; text-align: center; font-size: 11px; }
        @media print {
            @page { size: A4; margin: 12mm; }
            body { padding: 0; background: #fff; }
            .toolbar { display: none !important; }
            .sheet { width: 100%; max-width: none; min-height: 0; margin: 0; padding: 8mm; border: 0; box-shadow: none; }
            .watermark { opacity: .12; }
        }
        @media (max-width: 650px) {
            body { padding: 10px; }
            .sheet { min-height: 0; padding: 20px; }
            .top { grid-template-columns: 1fr 70px; }
            .meta { grid-column: 1 / -1; text-align: left; }
            .letter strong { font-size: 32px; }
        }
    </style>
</head>
<body>
    @php
        $venta = $comprobanteFiscal->venta;
        $nombreEmisor = data_get($configuracion?->datos_padron, 'name')
            ?? data_get($configuracion?->datos_padron, 'businessName')
            ?? data_get($configuracion?->datos_padron, 'business_name')
            ?? 'Emisor';
    @endphp

    <div class="toolbar">
        <a class="back" href="{{ route('ventas.show', $venta) }}">← Volver a la venta</a>
        <button class="print" type="button" onclick="window.print()">Imprimir / Guardar como PDF</button>
    </div>

    <main class="sheet">
        @if ($comprobanteFiscal->estado !== 'autorizado')
            <div class="watermark">BORRADOR</div>
        @endif

        <header class="top">
            <section class="issuer">
                <h1>{{ $nombreEmisor }}</h1>
                <p><strong>CUIT:</strong> {{ $configuracion?->cuit ?? 'No informado' }}</p>
                <p><strong>Condición frente al IVA:</strong> Monotributo</p>
                <p><strong>Documento:</strong> Factura C</p>
            </section>

            <div class="letter">
                <strong>C</strong>
                <span>COD. 011</span>
            </div>

            <section class="meta">
                <h2>FACTURA</h2>
                <p><strong>Punto de venta:</strong> {{ str_pad((string) $comprobanteFiscal->puntoVenta->numero, 5, '0', STR_PAD_LEFT) }}</p>
                <p><strong>Número:</strong> {{ $comprobanteFiscal->numero_comprobante ? str_pad((string) $comprobanteFiscal->numero_comprobante, 8, '0', STR_PAD_LEFT) : 'Sin asignar' }}</p>
                <p><strong>Fecha:</strong> {{ $comprobanteFiscal->fecha_emision?->format('d/m/Y') }}</p>
                <p><strong>Estado:</strong> {{ match ($comprobanteFiscal->estado) { 'autorizado' => 'Autorizado', 'rechazado' => 'Rechazado por ARCA', 'indeterminado' => 'Resultado pendiente de conciliación', 'conflicto' => 'Conflicto para revisión', default => 'Pendiente de autorización' } }}</p>
            </section>
        </header>

        <section class="recipient">
            <h3>Datos del receptor</h3>
            <p><strong>Nombre / Razón social:</strong> {{ $comprobanteFiscal->receptor_nombre }}</p>
            <p><strong>Condición frente al IVA:</strong> Consumidor Final</p>
            <p><strong>Documento:</strong>
                @if ($comprobanteFiscal->documento_tipo === 96)
                    DNI
                @elseif ($comprobanteFiscal->documento_tipo === 80)
                    CUIT
                @else
                    Consumidor Final sin identificación
                @endif
                @if ($comprobanteFiscal->documento_numero)
                    {{ $comprobanteFiscal->documento_numero }}
                @endif
            </p>
        </section>

        <h3 class="section-title">Detalle</h3>
        <table>
            <thead>
                <tr>
                    <th>Descripción</th>
                    <th class="right">Cantidad</th>
                    <th class="right">Precio unitario</th>
                    <th class="right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($venta->detalles as $detalle)
                    <tr>
                        <td>{{ $detalle->producto_nombre ?: ($detalle->producto?->nombre ?? 'Producto') }}</td>
                        <td class="right">{{ rtrim(rtrim(number_format((float) $detalle->cantidad, 3, ',', '.'), '0'), ',') }}</td>
                        <td class="right">$ {{ number_format((float) $detalle->precio_unitario, 2, ',', '.') }}</td>
                        <td class="right">$ {{ number_format((float) $detalle->subtotal, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <section class="totals">
            <div><span>Subtotal</span><strong>$ {{ number_format((float) $venta->subtotal, 2, ',', '.') }}</strong></div>
            <div><span>Descuento</span><strong>- $ {{ number_format((float) $venta->descuento, 2, ',', '.') }}</strong></div>
            <div class="grand"><span>Total</span><span>$ {{ number_format((float) $comprobanteFiscal->importe_total, 2, ',', '.') }}</span></div>
        </section>

        @if ($comprobanteFiscal->estado === 'autorizado')
            <div class="notice" style="border-color: #198754; color: #146c43;">
                COMPROBANTE AUTORIZADO POR ARCA<br>
                CAE: {{ $comprobanteFiscal->cae }} · Vencimiento: {{ $comprobanteFiscal->cae_vencimiento?->format('d/m/Y') }}
            </div>
        @else
            <div class="notice">
                BORRADOR – SIN VALIDEZ FISCAL<br>
                Este documento es una previsualización. No fue enviado ni autorizado por ARCA. No posee número definitivo ni CAE.
            </div>
        @endif

        @if ($comprobanteFiscal->estado === 'autorizado' && $comprobanteFiscal->qr)
            <section class="qr-section" aria-label="Código QR del comprobante">
                <h3 class="section-title">Código QR de ARCA</h3>
                <div id="arca-qr"
                    data-qr-url="{{ $comprobanteFiscal->qr }}"
                    role="img"
                    aria-label="Código QR para consultar el comprobante en ARCA"></div>
                <p class="qr-help">Escaneá este código para consultar el comprobante en ARCA.</p>
                <a href="{{ $comprobanteFiscal->qr }}" target="_blank" rel="noopener noreferrer">
                    Consultar comprobante en ARCA
                </a>
            </section>
        @endif

        <footer class="foot">
            Venta interna N.º {{ $venta->numero }} · Comprobante fiscal {{ $comprobanteFiscal->estado }}
        </footer>
    </main>

@if ($comprobanteFiscal->estado === 'autorizado' && $comprobanteFiscal->qr)
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('arca-qr');
            if (!container || typeof QRCode === 'undefined') return;

            new QRCode(container, {
                text: container.dataset.qrUrl,
                width: 180,
                height: 180,
                correctLevel: QRCode.CorrectLevel.M
            });
        });
    </script>
@endif
</body>
</html>
