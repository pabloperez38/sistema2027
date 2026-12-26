<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionArca extends Model
{
    protected $table = 'configuracion_arca';

    protected $fillable = [
        'cuit',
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
        ];
    }
}
