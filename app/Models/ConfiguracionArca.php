<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionArca extends Model
{
    protected $table = 'configuracion_arca';

    protected $fillable = [
        'cuit',
        'condicion_fiscal',
        'tipo_persona',
        'datos_padron',
        'padron_consultado_at',
        'certificado',
        'clave_privada',
        'ambiente',
        'activo',
    ];

    protected $hidden = [
        'certificado',
        'clave_privada',
    ];

    protected function casts(): array
    {
        return [
            'certificado' => 'encrypted',
            'clave_privada' => 'encrypted',
            'activo' => 'boolean',
            'datos_padron' => 'array',
            'padron_consultado_at' => 'datetime',
        ];
    }
}
