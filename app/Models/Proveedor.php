<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $fillable = [
        'nombre',
        'telefono',
        'email',
        'direccion',
        'cuit',
    ];

    public function productos()
    {
        return $this->belongsToMany(Producto::class);
    }
}
