<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionArca;
use App\Services\Arca\PadronArcaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ConfiguracionArcaController extends Controller
{
    public function edit()
    {
        $configuracion = ConfiguracionArca::first();

        return view('tenant.arca.edit', compact('configuracion'));
    }

    public function update(
        Request $request,
        PadronArcaService $padronService
    ) {
        $configuracion = ConfiguracionArca::first();

        $datos = $request->validate([
            'cuit' => ['required', 'digits:11'],

            'ambiente' => [
                'required',
                Rule::in(['homologacion', 'produccion']),
            ],

            'certificado' => [
                $configuracion ? 'nullable' : 'required',
                'file',
                'max:100',
                'extensions:crt,pem',
            ],

            'clave_privada' => [
                $configuracion ? 'nullable' : 'required',
                'file',
                'max:100',
                'extensions:key,pem',
            ],
        ]);

        // Validar y normalizar CUIT.
        $cuit = $padronService->normalizarCuit($datos['cuit']);

        // Recuperar certificados nuevos o existentes.
        $certificado = $request->hasFile('certificado')
            ? file_get_contents(
                $request->file('certificado')->getRealPath()
            )
            : $configuracion?->certificado;

        $clavePrivada = $request->hasFile('clave_privada')
            ? file_get_contents(
                $request->file('clave_privada')->getRealPath()
            )
            : $configuracion?->clave_privada;

        if (! $certificado || ! $clavePrivada) {
            return back()
                ->withErrors([
                    'certificado' => 'Debés cargar el certificado y la clave privada.',
                ])
                ->withInput();
        }

        // Validar certificado.
        $certificadoOpenSSL = openssl_x509_read($certificado);

        if (! $certificadoOpenSSL) {
            return back()
                ->withErrors([
                    'certificado' => 'El certificado no es válido o no tiene formato PEM.',
                ])
                ->withInput();
        }

        // Validar clave privada.
        $claveOpenSSL = openssl_pkey_get_private($clavePrivada);

        if (! $claveOpenSSL) {
            return back()
                ->withErrors([
                    'clave_privada' => 'La clave privada no es válida o está protegida con contraseña.',
                ])
                ->withInput();
        }

        // Verificar correspondencia entre certificado y clave.
        if (! openssl_x509_check_private_key(
            $certificadoOpenSSL,
            $claveOpenSSL
        )) {
            return back()
                ->withErrors([
                    'clave_privada' => 'La clave privada no corresponde al certificado.',
                ])
                ->withInput();
        }

        // Comprobar vigencia.
        $datosCertificado = openssl_x509_parse(
            $certificadoOpenSSL
        );

        if (
            ! $datosCertificado ||
            $datosCertificado['validFrom_time_t'] > time() ||
            $datosCertificado['validTo_time_t'] < time()
        ) {
            return back()
                ->withErrors([
                    'certificado' => 'El certificado no está vigente o se encuentra vencido.',
                ])
                ->withInput();
        }

        // Comprobar CUIT del certificado si está disponible.
        $serialNumber = $datosCertificado['subject']['serialNumber'] ?? null;

        if (
            $serialNumber &&
            preg_match('/\d{11}/', $serialNumber, $coincidencia) &&
            $coincidencia[0] !== $cuit
        ) {
            return back()
                ->withErrors([
                    'cuit' => 'El CUIT ingresado no coincide con el CUIT del certificado.',
                ])
                ->withInput();
        }

        // Crear o recuperar configuración del tenant.
        $configuracion ??= new ConfiguracionArca();

        $cuitCambio = $configuracion->exists
            && $configuracion->cuit !== $cuit;

        $configuracion->cuit = $cuit;
        $configuracion->ambiente = $datos['ambiente'];
        $configuracion->certificado = $certificado;
        $configuracion->clave_privada = $clavePrivada;
        $configuracion->activo = true;

        // Invalidar datos fiscales anteriores si cambia el CUIT.
        if ($cuitCambio) {
            $configuracion->condicion_fiscal = null;
            $configuracion->tipo_persona = null;
            $configuracion->datos_padron = null;
            $configuracion->padron_consultado_at = null;
        }

        // Guardar credenciales antes de consultar el Padrón.
        $configuracion->save();

        try {
            // Consultar el CUIT del propio tenant mediante el servicio A5.
            $resultado = $padronService->consultarDocumento(
                'CUIT',
                $configuracion->cuit
            );

            if (! is_array($resultado)) {
                throw new RuntimeException(
                    'ARCA no devolvió información válida del contribuyente.'
                );
            }

            // Obtener condición fiscal y tipo de persona.
            $condicionFiscal = $this->obtenerValor(
                $resultado['condition'] ?? null
            );

            $tipoPersona = $this->obtenerValor(
                $resultado['personType'] ?? null
            );

            if (! $condicionFiscal || ! $tipoPersona) {
                throw new RuntimeException(
                    'La respuesta del Padrón no contiene la condición fiscal o el tipo de persona.'
                );
            }

            $configuracion->condicion_fiscal = $condicionFiscal;
            $configuracion->tipo_persona = $tipoPersona;
            $configuracion->datos_padron = $resultado;
            $configuracion->padron_consultado_at = now();

            $configuracion->save();

            return redirect()
                ->route('arca.edit')
                ->with(
                    'success',
                    'Configuración guardada y datos fiscales actualizados desde ARCA.'
                );
        } catch (Throwable $e) {

            Log::warning(
                'Error al consultar el Padrón ARCA del tenant.',
                [
                    'cuit' => $configuracion->cuit,
                    'error' => $e->getMessage(),
                ]
            );

            return redirect()
                ->route('arca.edit')
                ->with(
                    'warning',
                    'La configuración se guardó, pero no se pudieron actualizar los datos fiscales del Padrón. Podés volver a intentarlo.'
                );
        }
    }

    private function obtenerValor(mixed $valor): ?string
    {
        if (is_string($valor) || is_numeric($valor)) {
            return trim((string) $valor) ?: null;
        }

        if (is_array($valor)) {
            foreach (['description', 'name', 'label', 'value'] as $campo) {
                if (isset($valor[$campo])) {
                    return $this->obtenerValor($valor[$campo]);
                }
            }
        }

        return null;
    }
}
