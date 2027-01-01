<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    protected $fillable = [
        'proveedor_id',
        'fecha',
        'tipo_comprobante',
        'numero_comprobante',
        'subtotal',
        'descuento',
        'impuestos',
        'total',
        'observaciones',
        'estado',
        'sucursal_id',
        'gestionar_pagos',
    ];

    protected function casts(): array
    {
        return ['gestionar_pagos' => 'boolean'];
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(CompraPago::class);
    }

    public function getTotalPagadoAttribute(): float
    {
        return (float) $this->pagos()->sum('monto');
    }

    public function getSaldoPendienteAttribute(): float
    {
        if (!$this->gestionar_pagos || !$this->estado) {
            return 0;
        }

        $aplicado = (float) $this->aplicacionesCredito()->sum('monto');
        return max(0, round((float) $this->total - $this->total_pagado - $aplicado, 2));
    }

    public function devolucion()
    {
        return $this->hasOne(CompraDevolucion::class);
    }

    public function aplicacionesCredito()
    {
        return $this->hasMany(ProveedorCreditoAplicacion::class);
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function detalles()
    {
        return $this->hasMany(CompraDetalle::class);
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class);
    }
}
