<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\ListaPrecio;
use App\Models\Venta;
use App\Models\Cobro;
use App\Services\Arca\PadronArcaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Pabloperez38\Facturas\Exceptions\ArcaException;

class ClienteController extends Controller
{
    private function esConsumidorFinal(Cliente $cliente): bool
    {
        return $cliente->id == 1 || $cliente->es_consumidor_final;
    }

    private function reglasValidacion(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],

            'tipo_documento' => [
                'nullable',
                Rule::in(['DNI', 'CUIT']),
                'required_with:numero_documento',
            ],

            'numero_documento' => [
                'nullable',
                'required_with:tipo_documento',
                'string',
                'regex:/^\d+$/',
                'max:11',
            ],

            // Condición frente al IVA informada para ARCA.
            'condicion_iva' => [
                'nullable',
                'integer',
                Rule::in([1, 4, 5, 6, 7, 8, 9, 10, 13, 15, 16]),
            ],

            'lista_precio_id' => [
                'required',
                'integer',
                Rule::exists('listas_precios', 'id')
                    ->where(fn($query) => $query->where('activa', true)),
            ],
        ];
    }

    private function mensajesValidacion(): array
    {
        return [
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'telefono.max' => 'El teléfono no puede superar los 255 caracteres.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',

            'tipo_documento.in' => 'El tipo de documento debe ser DNI o CUIT.',
            'tipo_documento.required_with' => 'Seleccioná el tipo de documento.',
            'numero_documento.required_with' => 'Ingresá el número de documento.',
            'numero_documento.regex' => 'El documento debe contener solamente números.',
            'numero_documento.max' => 'El documento no puede superar los 11 dígitos.',

            'condicion_iva.integer' => 'La condición frente al IVA seleccionada no es válida.',
            'condicion_iva.in' => 'La condición frente al IVA seleccionada no es válida.',

            'lista_precio_id.required' => 'Debés seleccionar una lista de precios.',
            'lista_precio_id.exists' => 'La lista de precios seleccionada no existe o está inactiva.',
        ];
    }

    private function validarDocumento(Request $request): void
    {
        $tipo = $request->input('tipo_documento');
        $numero = $request->input('numero_documento');

        if (! $tipo || ! $numero) {
            return;
        }

        if ($tipo === 'DNI' && ! preg_match('/^\d{7,8}$/', $numero)) {
            throw ValidationException::withMessages([
                'numero_documento' => 'El DNI debe tener 7 u 8 dígitos.',
            ]);
        }

        if ($tipo === 'CUIT') {
            if (! preg_match('/^\d{11}$/', $numero)) {
                throw ValidationException::withMessages([
                    'numero_documento' => 'El CUIT debe tener exactamente 11 dígitos.',
                ]);
            }

            $multiplicadores = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
            $suma = 0;

            for ($i = 0; $i < 10; $i++) {
                $suma += (int) $numero[$i] * $multiplicadores[$i];
            }

            $verificador = 11 - ($suma % 11);

            if ($verificador === 11) {
                $verificador = 0;
            } elseif ($verificador === 10) {
                $verificador = 9;
            }

            if ((int) $numero[10] !== $verificador) {
                throw ValidationException::withMessages([
                    'numero_documento' => 'El CUIT ingresado no es válido.',
                ]);
            }
        }
    }

    public function index()
    {
        $clientes = Cliente::with('listaPrecio')
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('tenant.clientes.index', compact('clientes'));
    }

    public function create()
    {
        $listasPrecios = ListaPrecio::where('activa', true)
            ->orderByDesc('predeterminada')
            ->orderBy('nombre')
            ->get();

        return view('tenant.clientes.create', compact('listasPrecios'));
    }

    public function consultarCuit(Request $request, PadronArcaService $padron): JsonResponse
    {
        $validated = $request->validate([
            'tipo_documento' => ['required', Rule::in(['DNI', 'CUIT'])],
            'numero_documento' => ['required', 'string', 'max:20', 'regex:/^[0-9 -]+$/D'],
            'selected_tax_id' => ['nullable', 'string', 'regex:/^\d{11}$/D'],
        ], [
            'tipo_documento.required' => 'Seleccioná si vas a consultar por DNI o CUIT.',
            'tipo_documento.in' => 'El tipo de documento debe ser DNI o CUIT.',
            'numero_documento.regex' => 'El documento solo puede contener números, espacios o guiones.',
        ]);

        try {
            $contribuyente = $padron->consultarDocumento(
                $validated['tipo_documento'],
                $validated['numero_documento'],
                $validated['selected_tax_id'] ?? null
            );
        } catch (ArcaException $error) {
            report($error);

            return response()->json([
                'message' => 'No se pudo consultar el Padrón de ARCA.',
            ], 502);
        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'message' => 'Ocurrió un error al consultar el Padrón de ARCA.',
            ], 500);
        }

        if ($contribuyente === null) {
            return response()->json([
                'message' => 'ARCA no encontró una persona asociada a ese documento.',
            ], 404);
        }

        if (($contribuyente['multiple'] ?? false) === true) {
            return response()->json([
                'multiple' => true,
                'taxIds' => $contribuyente['taxIds'] ?? [],
            ], 409);
        }

        $errores = is_array($contribuyente['errors'] ?? null)
            ? array_values(array_filter(
                $contribuyente['errors'],
                fn($error) => is_string($error) && trim($error) !== ''
            ))
            : [];

        $direccion = array_filter([
            $contribuyente['address']['street'] ?? null,
            $contribuyente['address']['city'] ?? null,
            $contribuyente['address']['postalCode'] ?? null,
            $contribuyente['address']['province'] ?? null,
        ], fn($parte) => is_string($parte) && trim($parte) !== '');

        return response()->json([
            'data' => [
                'taxId' => $contribuyente['taxId'] ?? null,
                'name' => $contribuyente['name'] ?? null,
                'personType' => $contribuyente['personType'] ?? null,
                'address' => $direccion === [] ? null : implode(', ', $direccion),
                'condition' => $contribuyente['condition'] ?? null,
                'taxes' => $contribuyente['taxes'] ?? [],
                'activities' => $contribuyente['activities'] ?? [],
                'errors' => $errores,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->reglasValidacion(),
            $this->mensajesValidacion()
        );

        $this->validarDocumento($request);

        $validated['tipo_documento'] = $validated['tipo_documento'] ?? null;
        $validated['numero_documento'] = $validated['numero_documento'] ?? null;
        $validated['condicion_iva'] = $validated['condicion_iva'] ?? null;

        Cliente::create($validated);

        return redirect()->route('clientes.index')->with('swal', [
            'icon' => 'success',
            'title' => '¡Éxito!',
            'text' => 'El cliente se registró correctamente.',
        ]);
    }

    public function show(Cliente $cliente)
    {
        return view('tenant.clientes.show', compact('cliente'));
    }

    public function edit(Cliente $cliente)
    {
        if ($this->esConsumidorFinal($cliente)) {
            return redirect()->route('clientes.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'Cliente protegido',
                'text' => 'El cliente Consumidor Final no se puede editar.',
            ]);
        }

        $listasPrecios = ListaPrecio::where('activa', true)
            ->orderByDesc('predeterminada')
            ->orderBy('nombre')
            ->get();

        return view('tenant.clientes.edit', compact('cliente', 'listasPrecios'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        if ($this->esConsumidorFinal($cliente)) {
            return redirect()->route('clientes.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'Cliente protegido',
                'text' => 'El cliente Consumidor Final no se puede modificar.',
            ]);
        }

        $validated = $request->validate(
            $this->reglasValidacion(),
            $this->mensajesValidacion()
        );

        $this->validarDocumento($request);

        $validated['tipo_documento'] = $validated['tipo_documento'] ?? null;
        $validated['numero_documento'] = $validated['numero_documento'] ?? null;
        $validated['condicion_iva'] = $validated['condicion_iva'] ?? null;

        $cliente->update($validated);

        return redirect()->route('clientes.index')->with('swal', [
            'icon' => 'success',
            'title' => '¡Actualizado!',
            'text' => 'El cliente se actualizó correctamente.',
        ]);
    }

    public function destroy(Cliente $cliente)
    {
        if ($this->esConsumidorFinal($cliente)) {
            return redirect()->route('clientes.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'Cliente protegido',
                'text' => 'El cliente Consumidor Final no se puede eliminar.',
            ]);
        }

        if (
            Venta::where('cliente_id', $cliente->id)->exists() ||
            Cobro::where('cliente_id', $cliente->id)->exists()
        ) {
            return redirect()->route('clientes.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'Cliente con movimientos',
                'text' => 'No se puede eliminar un cliente que tiene ventas o cobros registrados. Conservá el cliente para mantener el historial contable.',
            ]);
        }

        $cliente->delete();

        return redirect()->route('clientes.index')->with('swal', [
            'icon' => 'success',
            'title' => '¡Eliminado!',
            'text' => 'El cliente se eliminó correctamente.',
        ]);
    }
}
