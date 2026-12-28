<?php

namespace App\Services\Arca;

class DiagnosticoArcaService
{
    public function __construct(private ArcaTenantClient $arca) {}

    public function diagnosticar(): array
    {
        return $this->arca->crear()->check();
    }
}
