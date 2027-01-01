<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProveedorCredito extends Model
{
    protected $table = 'proveedor_creditos';

    protected $fillable = [
        'proveedor_id', 'compra_id', 'compra_devolucion_id', 'usuario_id',
        'fecha', 'monto', 'saldo', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'saldo' => 'decimal:2',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    public function devolucion(): BelongsTo
    {
        return $this->belongsTo(CompraDevolucion::class, 'compra_devolucion_id');
    }

    public function aplicaciones(): HasMany
    {
        return $this->hasMany(ProveedorCreditoAplicacion::class);
    }
}
