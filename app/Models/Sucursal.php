<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'sucursal_producto')
            ->withPivot('stock')
            ->withTimestamps();
    }

    public function cajas(): HasMany
    {
        return $this->hasMany(Caja::class);
    }

    public function puntosVenta(): HasMany
    {
        return $this->hasMany(PuntoVenta::class);
    }
}
