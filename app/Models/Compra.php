<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
        'sucursal_id'
    ];

    protected function casts(): array\n    {\n        return ['gestionar_pagos' => 'boolean'];\n    }\n\n    public function pagos(): HasMany\n    {\n        return $this->hasMany(CompraPago::class);\n    }\n\n    public function getTotalPagadoAttribute(): float\n    {\n        return (float) $this->pagos()->sum('monto');\n    }\n\n    public function getSaldoPendienteAttribute(): float\n    {\n        if (!$this->gestionar_pagos || !$this->estado) {\n            return 0;\n        }\n\n        return max(0, round((float) $this->total - $this->total_pagado, 2));\n    }\n\n    public function proveedor()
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
