<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ComprobanteFiscal;
use App\Models\ConfiguracionArca;
use App\Models\Sucursal;
use App\Models\Venta;
use App\Services\Arca\ComprobanteFiscalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ComprobanteFiscalController extends Controller
{
    /**
     * Genera la previsualización y guarda un comprobante pendiente.
     * Esta acción no envía solicitudes de autorización a ARCA.
     */
    public function store(Venta $venta, ComprobanteFiscalService $service): RedirectResponse
    {
        $sucursalId = (int) session('sucursal_activa');

        abort_unless(
            $sucursalId > 0
                && Sucursal::where('activa', true)->whereKey($sucursalId)->exists()
                && (int) $venta->sucursal_id === $sucursalId,
            404
        );

        try {
            $comprobante = $service->crearComprobantePendiente($venta);

            return redirect()
                ->route('ventas.show', $venta)
                ->with(
                    'success',
                    $comprobante->estado === 'pendiente'
                        ? 'El comprobante fiscal quedó guardado como pendiente. Todavía no fue enviado a ARCA.'
                        : 'La venta ya tiene un comprobante fiscal registrado.'
                );
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('ventas.show', $venta)
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('ventas.show', $venta)
                ->with('error', 'No se pudo preparar el comprobante fiscal. No se realizó ninguna emisión ante ARCA.');
        }
    }


    /**
     * Envía a ARCA un comprobante previamente preparado.
     * Durante esta etapa de pruebas solo se permite el ambiente de homologación.
     */
    public function emitir(ComprobanteFiscal $comprobanteFiscal, ComprobanteFiscalService $service): RedirectResponse
    {
        $sucursalId = (int) session('sucursal_activa');
        $comprobanteFiscal->loadMissing('venta');

        abort_unless(
            $sucursalId > 0
                && Sucursal::where('activa', true)->whereKey($sucursalId)->exists()
                && (int) $comprobanteFiscal->venta->sucursal_id === $sucursalId,
            404
        );

        try {
            $resultado = $service->emitirComprobante($comprobanteFiscal);

            return match ($resultado['kind'] ?? null) {
                'authorized' => redirect()
                    ->route('ventas.show', $comprobanteFiscal->venta_id)
                    ->with('success', 'Factura C autorizada por ARCA en homologación. CAE: '.($resultado['voucher']['cae'] ?? '')),
                'rejected' => redirect()
                    ->route('ventas.show', $comprobanteFiscal->venta_id)
                    ->with('error', 'ARCA rechazó la factura. Revisá las observaciones del comprobante.'),
                'conflict' => redirect()
                    ->route('ventas.show', $comprobanteFiscal->venta_id)
                    ->with('error', 'Se detectó un conflicto con el número reservado en ARCA. La emisión quedó bloqueada para revisión.'),
                'indeterminate' => redirect()
                    ->route('ventas.show', $comprobanteFiscal->venta_id)
                    ->with('warning', 'ARCA todavía no confirmó el resultado. El comprobante conserva su clave de idempotencia; reintentá sobre este mismo comprobante, no prepares otro.'),
                default => redirect()
                    ->route('ventas.show', $comprobanteFiscal->venta_id)
                    ->with('warning', 'La solicitud no llegó a autorizarse. Podés volver a intentar sobre el mismo comprobante.'),
            };
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('ventas.show', $comprobanteFiscal->venta_id)
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('ventas.show', $comprobanteFiscal->venta_id)
                ->with('error', 'No se pudo completar la solicitud a ARCA. Antes de preparar otro comprobante, verificá el estado de este comprobante y reintentá usando el mismo registro.');
        }
    }

    /**
     * Muestra el comprobante guardado en formato imprimible.
     * No consulta ni envía información a ARCA.
     */
    public function preview(ComprobanteFiscal $comprobanteFiscal): View
    {
        $sucursalId = (int) session('sucursal_activa');

        abort_unless(
            $sucursalId > 0
                && Sucursal::where('activa', true)->whereKey($sucursalId)->exists(),
            404
        );

        $comprobanteFiscal->load(['venta.cliente', 'venta.detalles.producto', 'puntoVenta']);

        abort_unless(
            (int) $comprobanteFiscal->venta->sucursal_id === $sucursalId,
            404
        );

        $configuracion = ConfiguracionArca::first();

        return view('tenant.comprobantes-fiscales.preview', compact(
            'comprobanteFiscal',
            'configuracion'
        ));
    }
}
