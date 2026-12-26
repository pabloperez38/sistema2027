<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionArca;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConfiguracionArcaController extends Controller
{
    public function edit()
    {
        $configuracion = ConfiguracionArca::first();

        return view('tenant.arca.edit', compact('configuracion'));
    }

    public function update(Request $request)
    {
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

        $certificado = $request->hasFile('certificado')
            ? file_get_contents($request->file('certificado')->getRealPath())
            : $configuracion?->certificado;

        $clavePrivada = $request->hasFile('clave_privada')
            ? file_get_contents($request->file('clave_privada')->getRealPath())
            : $configuracion?->clave_privada;

        // Validar el certificado y la clave privada.
        $certificadoOpenSSL = openssl_x509_read($certificado);

        if (! $certificadoOpenSSL) {
            return back()
                ->withErrors(['certificado' => 'El certificado no es válido o no tiene formato PEM.'])
                ->withInput();
        }

        $claveOpenSSL = openssl_pkey_get_private($clavePrivada);

        if (! $claveOpenSSL) {
            return back()
                ->withErrors(['clave_privada' => 'La clave privada no es válida o está protegida con contraseña.'])
                ->withInput();
        }

        // Comprobar que el certificado y la clave correspondan.
        if (! openssl_x509_check_private_key($certificadoOpenSSL, $claveOpenSSL)) {
            return back()
                ->withErrors([
                    'clave_privada' => 'La clave privada no corresponde al certificado cargado.',
                ])
                ->withInput();
        }

        // Comprobar vigencia del certificado.
        $datosCertificado = openssl_x509_parse($certificadoOpenSSL);

        if (
            ! $datosCertificado ||
            $datosCertificado['validFrom_time_t'] > time() ||
            $datosCertificado['validTo_time_t'] < time()
        ) {
            return back()
                ->withErrors([
                    'certificado' => 'El certificado todavía no está vigente o se encuentra vencido.',
                ])
                ->withInput();
        }

        // Comprobar CUIT cuando está informado en el número de serie.
        $serialNumber = $datosCertificado['subject']['serialNumber'] ?? null;

        if ($serialNumber && preg_match('/\d{11}/', $serialNumber, $coincidencia)) {
            if ($coincidencia[0] !== $datos['cuit']) {
                return back()
                    ->withErrors([
                        'cuit' => 'El CUIT ingresado no coincide con el CUIT del certificado.',
                    ])
                    ->withInput();
            }
        }

        $configuracion ??= new ConfiguracionArca;

        $configuracion->cuit = $datos['cuit'];
        $configuracion->ambiente = $datos['ambiente'];
        $configuracion->certificado = $certificado;
        $configuracion->clave_privada = $clavePrivada;
        $configuracion->activo = true;

        $configuracion->save();

        return redirect()
            ->route('arca.edit')
            ->with('success', 'Configuración de ARCA guardada y certificados validados correctamente.');
    }
}
