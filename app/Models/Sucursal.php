<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sucursal extends Model
{
    protected $table = 'sucursales';

    protected $fillable = [
        'nombre',
        'direccion',
        'telefono',
        'email',
        'principal',
        'activa',
    ];

    protected $casts = [
        'principal' => 'boolean',
        'activa' => 'boolean',
    ];

    public function productos()
    {
        return $this->belongsToMany(Producto::class, 'sucursal_producto')
            ->withPivot('stock')
            ->withTimestamps();
    }
}
