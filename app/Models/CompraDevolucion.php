<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompraDevolucion extends Model
{
    protected $table = 'compra_devoluciones';

    protected $fillable = [
        'compra_id', 'sucursal_id', 'usuario_id', 'caja_apertura_id',
        'fecha', 'medio_pago', 'monto_devuelto', 'credito_generado', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto_devuelto' => 'decimal:2',
            'credito_generado' => 'decimal:2',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    public function apertura(): BelongsTo
    {
        return $this->belongsTo(CajaApertura::class, 'caja_apertura_id');
    }

    public function credito(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ProveedorCredito::class, 'compra_devolucion_id');
    }
}
