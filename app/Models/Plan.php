<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Tenant;

class Plan extends Model
{
    protected $table = 'planes';

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'precio',
        'intervalo',
        'limite_productos',
        'limite_categorias',
        'color',
        'soporte_whatsapp',
        'dominio_personalizado',
        'destacado',
        'activo',
        'limite_sucursales',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'limite_productos' => 'integer',
            'limite_categorias' => 'integer',
            'soporte_whatsapp' => 'boolean',
            'dominio_personalizado' => 'boolean',
            'destacado' => 'boolean',
            'activo' => 'boolean',
            'limite_sucursales' => 'integer',
        ];
    }
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'plan_id');
    }

    public function puedeCrearSucursales(int $cantidadActual): bool
    {
        if ($this->limite_sucursales === null) {
            return true;
        }

        return $cantidadActual < $this->limite_sucursales;
    }
}
