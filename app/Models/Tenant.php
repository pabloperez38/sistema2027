<?php

namespace App\Models;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $fillable = [
        'id',
        'name',
        'plan_id',
        'estado_suscripcion',
        'fecha_inicio_suscripcion',
        'fecha_fin_suscripcion',
        'tenancy_db_name',
    ];

    /**
     * Columnas personalizadas de la tabla tenants.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'plan_id',
            'estado_suscripcion',
            'fecha_inicio_suscripcion',
            'fecha_fin_suscripcion',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function diasRestantes(): ?int
    {
        if (!$this->fecha_fin_suscripcion) {
            return null;
        }

        $fechaFin = Carbon::parse($this->fecha_fin_suscripcion)->startOfDay();

        return (int) Carbon::today()->diffInDays($fechaFin, false);
    }

    public function estaVencido(): bool
    {
        if (!$this->fecha_fin_suscripcion) {
            return false;
        }

        return Carbon::parse($this->fecha_fin_suscripcion)
            ->startOfDay()
            ->lt(Carbon::today());
    }
}
