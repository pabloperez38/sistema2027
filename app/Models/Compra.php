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
