<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProveedorCreditoAplicacion extends Model
{
    protected $table = 'proveedor_credito_aplicaciones';

    protected $fillable = [
        'proveedor_credito_id', 'compra_id', 'usuario_id',
        'fecha', 'monto', 'observaciones',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'monto' => 'decimal:2'];
    }

    public function credito(): BelongsTo
    {
        return $this->belongsTo(ProveedorCredito::class, 'proveedor_credito_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }
}
