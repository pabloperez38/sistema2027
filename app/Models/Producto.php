<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'categoria_id',
        'codigo',
        'nombre',
        'slug',
        'proveedor_id',
        'estado',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function proveedores()
    {
        return $this->belongsToMany(Proveedor::class);
    }

    public function compraDetalles()
    {
        return $this->hasMany(CompraDetalle::class);
    }

    // Stock independiente por sucursal
    public function sucursales(): BelongsToMany
    {
        return $this->belongsToMany(Sucursal::class, 'sucursal_producto')
            ->withPivot('stock')
            ->withTimestamps();
    }

    // Precios del producto en las distintas listas
    public function listasPrecios(): BelongsToMany
    {
        return $this->belongsToMany(ListaPrecio::class, 'lista_precio_producto')
            ->withPivot('precio')
            ->withTimestamps();
    }
}
