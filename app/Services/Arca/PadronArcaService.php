<?php

namespace App\\Services\\Arca;

use Illuminate\\Validation\\ValidationException;
use RuntimeException;

class PadronArcaService
{
    public function consultarDocumento(
        string $tipoDocumento,
        string $numeroDocumento,
        ?string $cuitSeleccionado = null
    ): ?array {
        if (! tenant()) {
            throw new RuntimeException(
                'La consulta del padrón debe realizarse dentro de un comercio.'
            );
        }

        $numero = preg_replace('/\\D/', '', $numeroDocumento);

        if (! is_string($numero)) {
            throw ValidationException::withMessages([
                'numero_documento' => 'El documento ingresado no es válido.',
            ]);
        }

        $arca = app(ArcaTenantClient::class)->crear();
        $padron = $arca->padron();

        if ($tipoDocumento === 'CUIT') {
            $cuit = $this->normalizarCuit($numero);

            return $padron->getTaxpayerDetails($cuit);
        }

        if ($tipoDocumento !== 'DNI' || ! preg_match('/^\\d{7,8}$/', $numero)) {
            throw ValidationException::withMessages([
                'numero_documento' => 'El DNI debe tener 7 u 8 dígitos.',
            ]);
        }

        // El servicio A13 relaciona un documento nacional con uno o más CUIT.
        $resultado = $padron->getTaxIdByDocument($numero);
        $cuitList = $resultado['taxIds'] ?? [];

        $cuits = array_values(array_unique(array_filter(
            array_map(
                fn ($id) => preg_replace('/\\D/', '', (string) $id),
                is_array($cuitList) ? $cuitList : []
            ),
            fn ($id) => is_string($id) && preg_match('/^\\d{11}$/', $id)
        )));

        if ($cuits === []) {
            return null;
        }

        if ($cuitSeleccionado !== null) {
            $seleccionado = $this->normalizarCuit($cuitSeleccionado);

            if (! in_array($seleccionado, $cuits, true)) {
                throw ValidationException::withMessages([
                    'selected_tax_id' => 'El CUIT seleccionado no corresponde al DNI consultado.',
                ]);
            }

            return $padron->getTaxpayerDetails($seleccionado);
        }

        if (count($cuits) > 1) {
            return [
                'multiple' => true,
                'taxIds' => $cuits,
            ];
        }

        return $padron->getTaxpayerDetails($cuits[0]);
    }

    public function normalizarCuit(string $cuit): string
    {
        if (! preg_match('/^[0-9 -]+$/D', $cuit)) {
            throw ValidationException::withMessages([
                'numero_documento' => 'El CUIT solo puede contener números, espacios o guiones.',
            ]);
        }

        $cuit = str_replace([' ', '-'], '', $cuit);

        if (! preg_match('/^\\d{11}$/', $cuit)) {
            throw ValidationException::withMessages([
                'numero_documento' => 'El CUIT debe tener exactamente 11 dígitos.',
            ]);
        }

        $multiplicadores = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $suma = 0;

        for ($i = 0; $i < 10; $i++) {
            $suma += (int) $cuit[$i] * $multiplicadores[$i];
        }

        $verificador = 11 - ($suma % 11);

        if ($verificador === 11) {
            $verificador = 0;
        } elseif ($verificador === 10) {
            $verificador = 9;
        }

        if ((int) $cuit[10] !== $verificador) {
            throw ValidationException::withMessages([
                'numero_documento' => 'El CUIT ingresado no es válido.',
            ]);
        }

        return $cuit;
    }
}