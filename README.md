# Sistema de Ventas

Aplicación web Laravel para administrar tiendas independientes desde una plataforma central. Cada tienda (tenant) se identifica por su dominio y utiliza una base de datos propia.

## Funcionalidades

### Administración central

- Alta, edición, consulta y eliminación de tiendas.
- Creación del subdominio y de la base de datos de cada tienda.
- Gestión de planes con precio, periodicidad, límites de productos y categorías y características comerciales.
- Asignación y renovación de suscripciones.

### Operación de cada tienda

- Inicio de sesión, registro, recuperación de contraseña, verificación de correo y perfil.
- Ajustes del negocio.
- Categorías, productos, proveedores y clientes.
- Compras y gestión de sus detalles.
- Caja: apertura, cierre, movimientos e historial.
- Ventas: registro, edición, confirmación, anulación y registro de pagos.
- Cobro de saldos de clientes y actualización masiva de precios.

## Arquitectura

- **Aplicación central:** sus rutas se definen en `routes/web.php`. Administra tiendas y planes.
- **Aplicación tenant:** sus rutas se definen en `routes/tenant.php`. Stancl Tenancy identifica la tienda por dominio e inicializa su contexto.
- **Aislamiento:** cada tenant tiene su propia base de datos. Tenancy también configura el contexto de caché, archivos y colas.
- **Creación de tenants:** el evento de creación crea la base, ejecuta las migraciones de `database/migrations/tenant` y ejecuta `DatabaseSeeder`.
- **Suscripciones:** el sistema guarda plan, estado y fechas de vigencia. Los límites de productos y categorías se configuran desde los planes.

## Tecnologías y requisitos

- PHP 8.3 o superior y Composer.
- Laravel 13.
- Node.js y npm para compilar los recursos de frontend.
- Base de datos compatible con el driver configurado. La configuración de tenancy incluye SQLite, MySQL/MariaDB y PostgreSQL.
- Para desarrollo con subdominios, un dominio local o virtual host que resuelva tanto el dominio central como sus subdominios.

Paquetes principales: Stancl Tenancy 3, Laravel Breeze, Blade, Tailwind CSS, Alpine.js, Vite y Pest.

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

3. Configurar `.env`. El dominio central debe ser el mismo para `APP_URL`, `CENTRAL_DOMAIN` y los dominios locales:

   ```dotenv
   APP_URL=http://sistemadeventas.localhost
   CENTRAL_DOMAIN=sistemadeventas.localhost
   ```

   Para MySQL/MariaDB, configurar también la conexión central:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistemadeventas
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   La configuración de ejemplo usa SQLite. Si se mantiene, crear el archivo local antes de migrar, si todavía no existe:

   ```powershell
   if (-not (Test-Path 'database\database.sqlite')) {
       New-Item 'database\database.sqlite' -ItemType File
   }
   ```

4. Crear las tablas centrales:

   ```powershell
   php artisan migrate
   ```

5. Compilar los recursos y crear el enlace de almacenamiento público:

   ```powershell
   npm run build
   php artisan storage:link
   ```

6. Iniciar Laravel y Vite en terminales separadas:

   ```powershell
   php artisan serve
   npm run dev
   ```

   Si se usa WAMP/Apache, configurar el virtual host para que apunte al directorio `public` y resolver el dominio central y los subdominios de tenants.

## Acceso y rutas

Con el ejemplo anterior:

- Inicio central: `http://sistemadeventas.localhost`
- Panel central: `http://sistemadeventas.localhost/dashboard`
- Tiendas: `http://<subdominio>.sistemadeventas.localhost`
- Panel de una tienda: `http://<subdominio>.sistemadeventas.localhost/dashboard`

Rutas centrales principales:

- `/admin/tenants`: administración de tiendas.
- `/admin/planes`: administración de planes.
- `/tenants/check-subdomain`: comprobación de disponibilidad del subdominio.

Rutas de negocio dentro de cada tenant:

- `/ajustes`
- `/categorias`
- `/productos`
- `/proveedores`
- `/clientes`
- `/compras`
- `/caja`
- `/ventas`
- `/actualizacion-precios`

Las rutas de autenticación se comparten entre los dominios central y tenant. El acceso a cada dominio depende de la configuración DNS/virtual host y de `CENTRAL_DOMAIN`.

## Tiendas, migraciones y datos iniciales

Una tienda se crea desde `/admin/tenants`. Se solicitan el nombre comercial, subdominio, plan, duración de suscripción y los datos de su usuario propietario. Al crearla, la aplicación crea su base de datos, aplica las migraciones tenant, ejecuta el seeder configurado y crea el usuario propietario.

Ejecutar o actualizar migraciones en todos los tenants:

```powershell
php artisan tenants:migrate
```

Limitar la migración a un tenant:

```powershell
php artisan tenants:migrate --tenants=<tenant-id>
```

Ejecutar el seeder configurado para un tenant:

```powershell
php artisan tenants:seed --tenants=<tenant-id>
```

El seeder configurado por defecto ejecuta `DatabaseSeeder`, que crea el cliente **Consumidor Final**. Existe también `TenantDatabaseSeeder` para datos de demostración, pero no es el seeder predeterminado: elimina las categorías y productos existentes antes de regenerarlos y contiene una instrucción específica de MySQL. No ejecutarlo sobre datos que se quieran conservar.

Las bases de datos tenant usan el prefijo `sistemadeventas_` seguido del identificador del tenant, según `config/tenancy.php`.

## Estructura principal

```text
app/
├── Http/Controllers/
│   ├── Auth/
│   ├── Tenant/
│   ├── PlanController.php
│   └── TenantController.php
├── Models/
└── Providers/

database/
├── migrations/
│   └── tenant/
├── seeders/
└── factories/

resources/views/
├── admin/
└── tenant/

routes/
├── web.php
├── tenant.php
└── auth.php
```

## Pruebas y comandos útiles

Ejecutar las pruebas:

```powershell
php artisan test
```

Consultar rutas, tenants y migraciones:

```powershell
php artisan route:list
php artisan tenants:list
php artisan migrate:status
```

Limpiar cachés de Laravel:

```powershell
php artisan optimize:clear
```

Compilar los recursos para producción:

```powershell
npm run build
```
