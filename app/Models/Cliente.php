<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $fillable = [
        'nombre',
        'telefono',
        'direccion',
        'es_consumidor_final',
    ];

    protected $casts = [
        'es_consumidor_final' => 'boolean',
    ];

    public function cobros()
    {
        return $this->hasMany(Cobro::class);
    }
}
