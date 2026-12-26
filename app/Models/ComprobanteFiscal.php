<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprobanteFiscal extends Model
{
    protected $table = 'comprobantes_fiscales';

    protected $fillable = [
        'venta_id',
        'punto_venta_id',
        'tipo_comprobante',
        'numero_comprobante',
        'concepto',
        'documento_tipo',
        'documento_numero',
        'fecha_emision',
        'receptor_nombre',
        'receptor_tipo_documento',
        'receptor_numero_documento',
        'importe_total',
        'estado',
        'cae',
        'cae_vencimiento',
        'resultado_arca',
        'observaciones_arca',
        'qr',
        'clave_idempotencia',
        'datos_solicitud',
        'respuesta_arca',
    ];

    protected $casts = [
        'tipo_comprobante' => 'integer',
        'numero_comprobante' => 'integer',
        'concepto' => 'integer',
        'documento_tipo' => 'integer',
        'fecha_emision' => 'date',
        'cae_vencimiento' => 'date',
        'importe_total' => 'decimal:2',
        'datos_solicitud' => 'array',
        'respuesta_arca' => 'array',
    ];

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }

    public function puntoVenta(): BelongsTo
    {
        return $this->belongsTo(PuntoVenta::class);
    }

    public function esAutorizado(): bool
    {
        return $this->estado === 'autorizado'
            && ! empty($this->cae);
    }

    public function esFacturaC(): bool
    {
        return $this->tipo_comprobante === 11;
    }

    public function esNotaCreditoC(): bool
    {
        return $this->tipo_comprobante === 13;
    }
}
