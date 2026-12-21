# Ventanexo - Sistema de Ventas

Ventanexo es una aplicación web Laravel para administrar múltiples comercios desde una plataforma central. Cada comercio funciona como un tenant independiente, identificado por dominio y con su propia base de datos.

## Capacidades implementadas

### Administración central

- Administración de tenants con alta, edición, consulta y eliminación.
- Creación automática de la base de datos y dominio del tenant.
- Ejecución automática de migraciones tenant y de datos iniciales al crear una tienda.
- Administración de planes con precio, periodicidad, estado, características y límites.
- Configuración de límites de productos, categorías y sucursales por plan.
- Opciones de soporte por WhatsApp y dominio personalizado en los planes.
- Gestión del estado y las fechas de vigencia de cada suscripción.
- Renovación de suscripciones desde el panel central.
- Restricción de las rutas administrativas centrales.
- Comprobación de disponibilidad de subdominios y bloqueo de nombres reservados.

### Operación por tenant

- Inicio de sesión, registro, recuperación de contraseña y verificación de correo.
- Perfil de usuario y modificación de contraseña.
- Ajustes generales del negocio.
- Gestión de categorías.
- Gestión de productos, código, proveedor, precio de compra y precio de venta.
- Gestión de proveedores y clientes.
- Gestión de sucursales y selección de la sucursal activa.
- Stock principal y stock separado por sucursal.
- Compras con proveedores, sucursales y detalles de productos.
- Registro de ventas y sus detalles.
- Confirmación y anulación de ventas.
- Registro de pagos y cobranza de saldos de clientes.
- Consulta de cuenta corriente de clientes.
- Apertura y cierre de caja.
- Registro de movimientos de caja e historial de aperturas.
- Consulta de movimientos asociados a una apertura.
- Actualización masiva y previsualización de precios.
- Transferencias de productos entre sucursales.
- Dashboard con totales operativos y uso de los límites contratados.
- Página de suscripción vencida y bloqueo de rutas operativas por el estado de suscripción.

### Arquitectura multi-tenant

- Stancl Tenancy identifica el tenant por su dominio.
- Los dominios centrales se configuran con `CENTRAL_DOMAIN`.
- Las rutas centrales usan `routes/web.php`.
- Las rutas de negocio tenant usan `routes/tenant.php`.
- El middleware de tenancy inicializa el tenant antes de resolver las operaciones.
- Las rutas tenant quedan aisladas de los dominios centrales.
- Cada tenant utiliza una base de datos propia con contexto separado.
- Tenancy configura aislamiento de base de datos, caché, archivos y colas.
- El prefijo configurado para las bases tenant es `admin_ventanexo_`.
- La sucursal activa se conserva en la sesión y se restablece entre principal y disponibles.

## Tecnologías

- PHP 8.4 para el entorno actual.
- Laravel 13.
- Stancl Tenancy 3.
- Laravel Breeze para autenticación.
- Blade y componentes de vistas.
- Tailwind CSS, Alpine.js y Vite.
- Pest y PHPUnit para pruebas.
- Composer y npm.
- SQLite, MySQL/MariaDB o PostgreSQL según la configuración central y el sistema de base tenant.

## Requisitos

- PHP 8.3 o superior.
- Composer.
- Node.js y npm.
- Una base de datos central disponible.
- Permisos de creación de bases de datos si se administran tenants en MySQL/MariaDB.
- DNS o virtual host local para el dominio central y los subdominios.

## Instalación local

Desde PowerShell, en la raíz del proyecto:

1. Instalar dependencias:

   ```powershell
   composer install
   npm install
   ```

2. Crear la configuración local y la clave:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Configurar el dominio central. `APP_URL` y `CENTRAL_DOMAIN` deben usar el mismo dominio:

   ```dotenv
   APP_URL=http://sistemadeventas.localhost
   CENTRAL_DOMAIN=sistemadeventas.localhost
   ```

4. Para usar SQLite, que es la configuración de ejemplo, crear el archivo central si todavía no existe:

   ```powershell
   if (-not (Test-Path 'database\database.sqlite')) {
       New-Item 'database\database.sqlite' -ItemType File
   }
   ```

   Para MySQL/MariaDB, configurar la conexión central:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistemadeventas
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Crear las tablas centrales:

   ```powershell
   php artisan migrate
   ```

6. Compilar los recursos y crear el enlace de almacenamiento público:

   ```powershell
   npm run build
   php artisan storage:link
   ```

7. Iniciar Laravel y Vite en terminales separadas:

   ```powershell
   php artisan serve
   npm run dev
   ```

Si se usa WAMP/Apache, configurar el virtual host para que apunte al directorio `public` y resolver tanto el dominio central como los subdominios tenant.

## Configuración de dominios

Con el ejemplo local:

- Dominio central: `http://sistemadeventas.localhost`
- Panel central: `http://sistemadeventas.localhost/dashboard`
- Administración de tenants: `http://sistemadeventas.localhost/admin/tenants`
- Administración de planes: `http://sistemadeventas.localhost/admin/planes`
- Tenant: `http://<subdominio>.sistemadeventas.localhost`
- Dashboard tenant: `http://<subdominio>.sistemadeventas.localhost/dashboard`

El dominio central se configura en `config/tenancy.php` mediante `CENTRAL_DOMAIN`. Las bases de datos creadas por tenancy reciben el prefijo `admin_ventanexo_` y el identificador del tenant como sufijo de nombre.

## Rutas centrales

- `/dashboard`: dashboard central autenticado.
- `/admin/tenants`: listado y gestión de tenants.
- `/admin/tenants/create`: creación de tenants.
- `/admin/tenants/{tenant}`: consulta de un tenant.
- `/admin/tenants/{tenant}/edit`: edición de un tenant.
- `/tenants/check-subdomain`: comprobación de subdominios.
- `/admin/planes`: listado y gestión de planes.
- `/admin/planes/create`: creación de planes.
- `/admin/planes/{plan}/edit`: edición de planes.
- `/up`: comprobación de salud incluida por Laravel.

## Rutas principales de cada tenant

- `/dashboard`: resumen del tenant.
- `/ajustes`: ajustes del comercio.
- `/categorias`: categorías de productos.
- `/productos`: catálogo y stock.
- `/proveedores`: proveedores.
- `/clientes`: clientes y cuenta corriente.
- `/compras`: compras y detalles.
- `/ventas`: ventas, pagos y confirmaciones.
- `/caja`: caja, aperturas y movimientos.
- `/sucursales`: sucursales.
- `/transferencias`: movimientos de stock entre sucursales.
- `/actualizacion-precios`: actualización masiva de precios.
- `/suscripcion-vencida`: aviso de suspensión por suscripción.

Las rutas operativas tenant requieren autenticación, correo verificado y suscripción vigente o de prueba permitida.

## Creación y administración de tenants

Desde `/admin/tenants/create` se solicita:

- Nombre comercial.
- Subdominio.
- Plan.
- Duración inicial de la suscripción.
- Nombre, correo y contraseña del usuario propietario.

Al crear el tenant, el sistema:

1. Crea el tenant central.
2. Crea su dominio.
3. Crea la base de datos tenant.
4. Ejecuta las migraciones de `database/migrations/tenant`.
5. Ejecuta el seeder configurado.
6. Crea el usuario propietario dentro del tenant.

## Migraciones y seeders

Ejecutar las migraciones pendientes en todos los tenants:

```powershell
php artisan tenants:migrate
```

Limitar la operación a un tenant:

```powershell
php artisan tenants:migrate --tenants=<tenant-id>
```

Ejecutar las migraciones centrales:

```powershell
php artisan migrate
```

Consultar el estado de las migraciones centrales:

```powershell
php artisan migrate:status
```

Ejecutar el seeder configurado en un tenant:

```powershell
php artisan tenants:seed --tenants=<tenant-id>
```

El seeder predeterminado crea el cliente **Consumidor Final** mediante `DatabaseSeeder`.

Existe además `TenantDatabaseSeeder`, orientado a datos demostrativos. Genera categorías y 1000 productos de ejemplo. Antes de ejecutarlo se recomienda usarlo únicamente sobre una base que pueda ser modificada o recreada, porque elimina categorías y productos existentes.

## Suscripciones y límites

El tenant almacena:

- Plan contratado.
- Estado de suscripción.
- Fecha de inicio.
- Fecha de finalización.

El middleware `suscripcion` permite continuar a las rutas protegidas cuando el estado es válido y la suscripción no está vencida. Cuando no está vigente, redirige a `/suscripcion-vencida`.

Los planes pueden establecer límites para:

- Productos.
- Categorías.
- Sucursales.

Un límite `null` representa una cantidad ilimitada.

## Aislamiento y seguridad

- Las rutas central y tenant se separan por dominio.
- Las rutas administrativas centrales están protegidas por autenticación, verificación y `central.admin`.
- Las operaciones tenant están protegidas por autenticación, verificación y suscripción.
- Stancl Tenancy usa el dominio para inicializar la base de datos correspondiente.
- Las bases tenant tienen tablas y datos independientes.
- El sistema utiliza bloqueos transaccionales en operaciones sensibles de inventario y caja.

## Pruebas

La suite usa Pest sobre Laravel:

```powershell
php artisan test
```

También puede ejecutarse directamente:

```powershell
vendor/bin/pest
```

Ejecutar una prueba específica:

```powershell
php artisan test --filter=TenantSuscripcionTest
```

## Comandos útiles

Consultar rutas:

```powershell
php artisan route:list
```

Consultar tenants registrados:

```powershell
php artisan tenants:list
```

Limpiar cachés:

```powershell
php artisan optimize:clear
```

Compilar los recursos para producción:

```powershell
npm run build
```

## Estructura principal

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   └── Tenant/
│   ├── Middleware/
│   │   └── Tenant/
│   └── Requests/
├── Models/
└── Providers/

config/
database/
├── factories/
├── migrations/
│   └── tenant/
└── seeders/

resources/
└── views/
    ├── admin/
    ├── tenant/
    ├── auth/
    └── profile/

routes/
├── web.php
├── tenant.php
└── auth.php

tests/
└── Feature/
    └── Tenant/
```
