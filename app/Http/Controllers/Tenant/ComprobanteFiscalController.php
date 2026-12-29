<?php

namespace App\\Http\\Controllers\\Tenant;

use App\\Http\\Controllers\\Controller;
use App\\Models\\Sucursal;
use App\\Models\\Venta;
use App\\Services\\Arca\\ComprobanteFiscalService;
use Illuminate\\Http\\RedirectResponse;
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
}
