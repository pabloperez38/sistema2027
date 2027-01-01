<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GastoPago extends Model
{
    protected $table = 'gasto_pagos';

    protected $fillable = [
        'gasto_id', 'sucursal_id', 'caja_apertura_id', 'usuario_id',
        'fecha', 'medio_pago', 'monto', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
        ];
    }

    public function gasto(): BelongsTo
    {
        return $this->belongsTo(Gasto::class);
    }

    public function apertura(): BelongsTo
    {
        return $this->belongsTo(CajaApertura::class, 'caja_apertura_id');
    }
}
