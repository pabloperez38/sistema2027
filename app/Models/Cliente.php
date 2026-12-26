<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cliente extends Model
{
    protected $fillable = [
        'nombre',
        'telefono',
        'direccion',
        'es_consumidor_final',
        'tipo_documento',
        'numero_documento',
        'condicion_iva',
        'lista_precio_id',
    ];

    protected $casts = [
        'es_consumidor_final' => 'boolean',
        'condicion_iva' => 'integer',
    ];

    public function listaPrecio(): BelongsTo
    {
        return $this->belongsTo(ListaPrecio::class, 'lista_precio_id');
    }

    public function cobros()
    {
        return $this->hasMany(Cobro::class);
    }
}
