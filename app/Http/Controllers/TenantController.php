<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\Plan;

class TenantController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tenants = Tenant::with(['domains', 'plan'])
            ->latest()
            ->get();

        $planes = Plan::where('activo', true)
            ->orderBy('precio')
            ->get();

        return view('admin.tenants.index', compact('tenants', 'planes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $planes = Plan::where('activo', true)
            ->orderBy('precio')
            ->get();

        return view('admin.tenants.create', compact('planes'));
    }

    /**
     * Store a newly created resource in storage.
     */


    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',

            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'unique:tenants,id',
                'regex:/^[a-zA-Z0-9-]+$/',
                Rule::notIn([
                    'www',
                    'admin',
                    'api',
                    'mail',
                    'ftp',
                    'cpanel',
                    'webmail',
                    'autodiscover',
                    'autoconfig',
                ]),
            ],

            'plan_id' => [
                'required',
                Rule::exists('planes', 'id')->where('activo', 1),
            ],

            'dias_suscripcion' => 'required|integer|min:1',

            'owner_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',

        ], [
            'subdomain.regex' => 'El subdominio solo puede contener letras, números y guiones.',
            'subdomain.not_in' => 'El subdominio está reservado y no se puede utilizar.',
            'subdomain.unique' => 'El subdominio ya está en uso. Por favor, elegí otro.',
            'plan_id.required' => 'Debés seleccionar un plan.',
            'plan_id.exists' => 'El plan seleccionado no existe o está inactivo.',
            'dias_suscripcion.required' => 'Debés indicar los días de suscripción.',
        ]);

        // Fechas de suscripción
        $fechaInicio = now();

        $fechaFin = $fechaInicio->copy()->addDays(
            (int) $request->dias_suscripcion
        );

        $tenantId = strtolower($request->subdomain);
        $tenant = null;

        try {
            // El tenant se mantiene cancelado mientras se aprovisiona.
            // Así no puede operar antes de completar todos los pasos.
            // Mantener la instancia antes de guardar: Tenant::save() dispara
            // TenantCreated de forma síncrona y puede lanzar una excepción
            // antes de devolver el modelo si falla la creación/migración de la BD.
            $tenant = new Tenant([
                'id' => $tenantId,
                'name' => $request->name,
                'plan_id' => $request->plan_id,
                'estado_suscripcion' => 'cancelada',
                'fecha_inicio_suscripcion' => $fechaInicio->toDateString(),
                'fecha_fin_suscripcion' => $fechaFin->toDateString(),
            ]);
            $tenant->save();

            // Guardar también los datos dentro del JSON.
            $datos = $tenant->data ?? [];

            $tenant->data = array_merge($datos, [
                'name' => $request->name,
                'plan_id' => (int) $request->plan_id,
                'estado_suscripcion' => 'cancelada',
                'fecha_inicio_suscripcion' => $fechaInicio->toDateString(),
                'fecha_fin_suscripcion' => $fechaFin->toDateString(),
            ]);

            $tenant->save();

            // Crear primero el usuario dentro de la base tenant.
            // TenantCreated ejecuta de forma síncrona la creación de la BD,
            // las migraciones y los seeders (ver TenancyServiceProvider).
            $tenant->run(function () use ($request) {
                User::create([
                    'name' => $request->owner_name,
                    'email' => $request->email,
                    // La contraseña real la establece el cliente desde el enlace.
                    'password' => Str::random(64),
                ]);
            });

            // Registrar el dominio solamente cuando la base y el usuario
            // ya están preparados.
            $centralDomain = config('tenancy.central_domains.0');

            if (!$centralDomain) {
                throw new \RuntimeException('No hay un dominio central configurado para crear el subdominio.');
            }

            $tenant->domains()->create([
                'domain' => $tenantId . '.' . $centralDomain,
            ]);

            // Habilitar el comercio como último paso.
            $datos = $tenant->data ?? [];
            $tenant->data = array_merge($datos, [
                'estado_suscripcion' => 'activa',
            ]);
            $tenant->estado_suscripcion = 'activa';
            $tenant->save();
        } catch (\Throwable $exception) {
            report($exception);

            // La inicialización del tenant puede haber cambiado la conexión
            // predeterminada. Antes de limpiar, volver explícitamente al
            // contexto central, incluso si la BD tenant nunca se creó.
            try {
                if (tenancy()->initialized) {
                    tenancy()->end();
                }
            } catch (\Throwable $contextException) {
                report($contextException);
            }

            // La instancia se conserva incluso si TenantCreated lanza una
            // excepción durante la creación o migración de la base tenant.
            // Solo limpiar si esta misma instancia alcanzó a insertarse.
            $falloLimpieza = false;

            if ($tenant && $tenant->exists) {
                try {
                    $tenant->domains()->delete();
                } catch (\Throwable $cleanupException) {
                    report($cleanupException);
                    $falloLimpieza = true;
                }

                try {
                    // TenantDeleted ejecuta DeleteDatabase de Stancl Tenancy.
                    $tenant->delete();
                } catch (\Throwable $cleanupException) {
                    report($cleanupException);
                    $falloLimpieza = true;

                    // Si Stancl eliminó el registro central antes de fallar
                    // al borrar la base, conservar un tenant cancelado para
                    // que el recurso pendiente siga siendo visible y recuperable.
                    try {
                        $tenant->estado_suscripcion = 'cancelada';
                        $datos = $tenant->data ?? [];
                        $tenant->data = array_merge($datos, [
                            'estado_suscripcion' => 'cancelada',
                        ]);
                        $tenant->saveQuietly();
                    } catch (\Throwable $recordException) {
                        report($recordException);
                    }
                }
            }

            $mensaje = $falloLimpieza
                ? 'El alta falló y la limpieza automática no pudo completarse por completo. Revisá el registro de errores antes de volver a intentarlo.'
                : 'No se pudo crear el comercio. Se revirtieron los recursos generados durante el alta. Revisá el error registrado antes de volver a intentarlo.';

            return redirect()
                ->route('admin.tenants.create')
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('swal', [
                    'icon' => 'error',
                    'title' => 'No se pudo crear el comercio',
                    'text' => $mensaje,
                ]);
        }

        // El comercio ya está aprovisionado. Si el correo falla, no se elimina
        // la tienda: el superadmin podrá reenviar la invitación desde su edición.
        $invitacionEnviada = false;

        try {
            $this->enviarEnlaceEstablecerPassword($tenant);
            $invitacionEnviada = true;
        } catch (\\Throwable $exception) {
            report($exception);
        }

        return redirect()->route('admin.tenants.index')->with(
            'swal',
            [
                'icon' => $invitacionEnviada ? 'success' : 'warning',
                'title' => $invitacionEnviada ? '¡Tienda creada!' : 'Tienda creada; invitación pendiente',
                'text' => $invitacionEnviada
                    ? 'La tienda ' . $request->name . ' se creó correctamente. Se envió un enlace al administrador para que establezca su contraseña.'
                    : 'La tienda ' . $request->name . ' se creó correctamente, pero no se pudo enviar el correo. Podés reenviar el enlace desde la edición de la tienda.',
            ]
        );
    }

    public function checkSubdomain(Request $request)
    {
        $subdomain = strtolower(trim($request->query('subdomain', '')));

        if (empty($subdomain)) {
            return response()->json([
                'status' => 'empty',
                'message' => 'Solo letras minúsculas, números y guiones.',
            ]);
        }

        if (strlen($subdomain) < 3) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'El subdominio debe tener al menos 3 caracteres.',
            ]);
        }

        if (!preg_match('/^[a-z0-9-]+$/', $subdomain)) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'Solo se permiten letras minúsculas, números y guiones (sin espacios).',
            ]);
        }

        $reserved = [
            'admin',
            'api',
            'www',
            'mail',
            'root',
            'superadmin',
            'app',
            'dashboard',
            'login',
            'register'
        ];

        if (in_array($subdomain, $reserved)) {
            return response()->json([
                'status' => 'reserved',
                'message' => 'Este subdominio es una palabra reservada del sistema.',
            ]);
        }

        $exists = Tenant::where('id', $subdomain)->exists();

        if ($exists) {
            return response()->json([
                'status' => 'taken',
                'message' => "El subdominio '{$subdomain}' ya está ocupado.",
            ]);
        }

        return response()->json([
            'status' => 'available',
            'message' => '¡El subdominio está disponible!',
        ]);
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Tenant $tenant)
    {
        $tenant->load('domains');

        $planes = Plan::where('activo', true)
            ->orderBy('precio')
            ->get();

        $adminUser = $tenant->run(function () {
            return User::first();
        });
        return view('admin.tenants.edit', compact('tenant', 'adminUser', 'planes'));
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Tenant $tenant)
    {
        $request->validate([
            'name' => 'required|string|max:255',

            'plan_id' => [
                'required',
                Rule::exists('planes', 'id')->where('activo', 1),
            ],
            'estado_suscripcion' => 'required|in:activa,prueba_gratis,vencida,cancelada',
            'fecha_fin_suscripcion' => 'nullable|date',

            'owner_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ], [
            'plan_id.required' => 'Debés seleccionar un plan.',
            'plan_id.exists' => 'El plan seleccionado no existe o está inactivo.',
        ]);

        // 1. Actualizar el tenant sin modificar su ID ni su dominio
        $tenant->update([
            'name' => $request->name,
            'plan_id' => $request->plan_id,
            'estado_suscripcion' => $request->estado_suscripcion,
            'fecha_fin_suscripcion' => $request->fecha_fin_suscripcion,
        ]);

        // 2. Actualizar el usuario administrador
        $tenant->run(function () use ($request) {
            $user = User::first();

            if ($user) {
                $user->update([
                    'name' => $request->owner_name,
                    'email' => $request->email,
                ]);
            }
        });

        return redirect()->route('admin.tenants.index')->with(
            'swal',
            [
                'icon' => 'success',
                'title' => '¡Éxito!',
                'text' => 'La tienda ' . $request->name . ' se actualizó correctamente.',
            ]
        );
    }

    /**
     * Envía al administrador del comercio un enlace seguro para establecer
     * o restablecer su contraseña en el dominio de su propio tenant.
     */
    private function enviarEnlaceEstablecerPassword(Tenant $tenant): void
    {
        $credenciales = $tenant->run(function () {
            $usuario = User::firstOrFail();
            $token = Password::broker('users')->createToken($usuario);

            return [
                'email' => $usuario->email,
                'token' => $token,
            ];
        });

        $dominio = $tenant->domains()->firstOrFail()->domain;
        $url = request()->getScheme() . '://' . $dominio . '/reset-password/' .
            urlencode($credenciales['token']) . '?' .
            http_build_query(['email' => $credenciales['email']]);

        Notification::route('mail', $credenciales['email'])->notify(
            new PasswordResetNotification($credenciales['token'], $url, true)
        );
    }

    /**
     * Reenvía el enlace para que el administrador establezca o restablezca
     * su contraseña sin que el superadmin tenga que conocerla.
     */
    public function enviarInvitacion(Tenant $tenant)
    {
        try {
            $this->enviarEnlaceEstablecerPassword($tenant);
        } catch (\\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.tenants.edit', $tenant)
                ->with('swal', [
                    'icon' => 'error',
                    'title' => 'No se pudo enviar el enlace',
                    'text' => 'Revisá la configuración del correo e intentá nuevamente.',
                ]);
        }

        return redirect()
            ->route('admin.tenants.edit', $tenant)
            ->with('swal', [
                'icon' => 'success',
                'title' => 'Enlace enviado',
                'text' => 'Se envió un enlace seguro al correo del administrador del comercio.',
            ]);
    }

    public function renovar(Request $request, Tenant $tenant)
    {
        $request->validate([
            'plan_id' => [
                'required',
                Rule::exists('planes', 'id')->where('activo', 1),
            ],
            'meses' => 'required|integer|in:1,3,6,12',
        ], [
            'plan_id.required' => 'Debés seleccionar un plan.',
            'plan_id.exists' => 'El plan seleccionado no existe o está inactivo.',
            'meses.required' => 'Debés seleccionar el período de renovación.',
            'meses.in' => 'El período de renovación seleccionado no es válido.',
        ]);

        // Obtener la fecha de vencimiento actual.
        $hoy = now()->startOfDay();

        $vencimientoActual = $tenant->fecha_fin_suscripcion
            ? \Carbon\Carbon::parse($tenant->fecha_fin_suscripcion)->startOfDay()
            : $hoy;

        // Si todavía está vigente, extender desde su vencimiento.
        // Si venció, comenzar desde hoy.
        $fechaBase = $vencimientoActual->greaterThan($hoy)
            ? $vencimientoActual
            : $hoy;

        $nuevaFechaFin = $fechaBase->copy()->addMonthsNoOverflow(
            (int) $request->meses
        );

        // Actualizar sin modificar la fecha de inicio original.
        $tenant->update([
            'plan_id' => $request->plan_id,
            'estado_suscripcion' => 'activa',
            'fecha_fin_suscripcion' => $nuevaFechaFin->toDateString(),
        ]);

        return redirect()->route('admin.tenants.index')->with('swal', [
            'icon' => 'success',
            'title' => '¡Suscripción renovada!',
            'text' => 'La tienda ' . $tenant->name .
                ' fue renovada hasta el ' . $nuevaFechaFin->format('d/m/Y') . '.',
        ]);
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // 1. Buscar el tenant
        $tenant = Tenant::findOrFail($id);

        $name = $tenant->name;

        // 2. Eliminar el tenant
        // Stancl elimina también su base de datos y dominios asociados
        $tenant->delete();

        return redirect()->route('admin.tenants.index')->with(
            'swal',
            [
                'icon' => 'success',
                'title' => '¡Éxito!',
                'text' => 'La tienda ' . $name . ' se eliminó correctamente.',
            ]
        );
    }
}
