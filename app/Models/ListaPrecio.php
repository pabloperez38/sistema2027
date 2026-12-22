<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ListaPrecio extends Model
{
    protected $table = 'listas_precios';

    protected $fillable = [
        'nombre',
        'descripcion',
        'predeterminada',
        'activa',
    ];

    protected $casts = [
        'predeterminada' => 'boolean',
        'activa' => 'boolean',
    ];

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'lista_precio_producto')
            ->withPivot('precio')
            ->withTimestamps();
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class, 'lista_precio_id');
    }
}
