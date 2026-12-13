# Sistema de Ventas

Sistema web multitenant para administrar negocios independientes desde una sola aplicación Laravel. Cada tienda se identifica por un subdominio y utiliza su propia base de datos.

## Funcionalidades

- Administración central de tiendas o tenants.
- Creación, edición y eliminación de tenants.
- Generación automática del dominio `<subdominio>.<dominio-central>`.
- Base de datos aislada para cada tenant.
- Registro, inicio de sesión y recuperación de contraseña.
- Perfil de usuario y verificación de correo.
- Ajustes comerciales por tenant:
  - Nombre, teléfono, dirección y correo.
  - Descripción del negocio.
  - Logo almacenado en disco público.
- Gestión de categorías con estado activo/inactivo.
- Gestión de productos:
  - Código, nombre y slug.
  - Categoría y proveedor.
  - Precios de compra y venta.
  - Stock y estado.
- Gestión de proveedores.
- Datos iniciales de categorías y productos para tenants.

## Arquitectura

La aplicación usa dos tipos de rutas y bases de datos:

- **Dominio central:** administra todos los tenants desde rutas como `/admin/tenants`.
- **Dominio de tenant:** identifica la tienda por el subdominio y ejecuta la operación sobre su propia base de datos.

El paquete `stancl/tenancy` configura automáticamente las bases de datos, cachés, archivos y colas de cada tenant.

## Tecnologías

- PHP 8.4
- Laravel 13
- Stancl Tenancy 3
- Laravel Breeze
- Blade
- Tailwind CSS
- Alpine.js
- Vite
- Pest y PHPUnit
- MySQL o SQLite según la configuración de `DB_CONNECTION`

## Requisitos

- PHP 8.3 o superior
- Composer
- Node.js y npm
- Una base de datos central compatible
- Extensiones PHP habituales de Laravel
- Para subdominios locales en Windows, WAMP con Apache configurado como virtual host o un servidor que respete `CENTRAL_DOMAIN`

## Instalación local

1. Instalar dependencias PHP:

```powershell
composer install
```

2. Crear el archivo de entorno:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

3. Configurar el dominio central y la base central en `.env`:

```dotenv
APP_URL=http://sistemadeventas.localhost
CENTRAL_DOMAIN=sistemadeventas.localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sistemadeventas
DB_USERNAME=root
DB_PASSWORD=
```

Para SQLite, ajustar `DB_CONNECTION=sqlite` y crear la base si todavía no existe:

```powershell
New-Item database\database.sqlite -ItemType File
```

4. Ejecutar las migraciones centrales:

```powershell
php artisan migrate
```

5. Instalar dependencias y assets:

```powershell
npm install
npm run build
```

6. Crear el enlace de almacenamiento público:

```powershell
php artisan storage:link
```

7. Iniciar la aplicación:

```powershell
composer run dev
```

También puede ejecutarse con:

```powershell
php artisan serve
npm run dev
```

## Configuración de tenants

Cada tenant se crea desde la sección central de administración:

```text
http://<CENTRAL_DOMAIN>/admin/tenants
```

Al crear una tienda se solicita:

- Nombre comercial.
- Subdominio.
- Nombre del propietario.
- Correo del propietario.
- Contraseña.

Stancl Tenancy crea el dominio y puede migrar automáticamente la base de datos del tenant.

### Migraciones de tenant

Las migraciones específicas se encuentran en `database/migrations/tenant`.

Ejecutar migraciones en todos los tenants:

```powershell
php artisan tenants:migrate
```

Ejecutar migraciones en un tenant específico:

```powershell
php artisan tenants:migrate --tenants=<tenant-id>
```

Cargar los datos iniciales de un tenant:

```powershell
php artisan tenants:seed --tenants=<tenant-id>
```

El seeder de tenant crea categorías predeterminadas y genera productos de ejemplo.

## Accesos

- Dominio central: `http://<CENTRAL_DOMAIN>`
- Panel central: `http://<CENTRAL_DOMAIN>/dashboard`
- Administración de tenants: `http://<CENTRAL_DOMAIN>/admin/tenants`
- Tienda tenant: `http://<subdominio>.<CENTRAL_DOMAIN>`
- Panel de tenant: `http://<subdominio>.<CENTRAL_DOMAIN>/dashboard`

Dentro de un tenant están disponibles:

- `/ajustes`
- `/categorias`
- `/productos`
- `/proveedores`

## Principales rutas

Las rutas centrales se encuentran en `routes/web.php` y las rutas de negocio en `routes/tenant.php`.

Módulos centrales:

- `GET /admin/tenants`
- `POST /admin/tenants`
- `GET /admin/tenants/{tenant}/edit`
- `PUT /admin/tenants/{tenant}`
- `DELETE /admin/tenants/{tenant}`
- `GET /tenants/check-subdomain`

Módulos de tenant:

- Ajustes: `ajustes.index`, `ajustes.store`
- Categorías: recurso `/categorias`
- Productos: recurso `/productos`
- Proveedores: recurso `/proveedores`

## Base de datos

### Datos centrales

Las migraciones centrales crean:

- Usuarios centrales.
- Caché y trabajos.
- Tenants.
- Dominios asociados.

### Datos de cada tenant

Las migraciones de tenant crean:

- Usuarios del tenant.
- Ajustes del negocio.
- Categorías.
- Productos.
- Proveedores.
- Relación entre productos y proveedores.

Las bases de datos dinámicas usan el prefijo configurado en `config/tenancy.php`:

```text
sistemadeventas_<tenant-id>
```

## Estructura principal

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   ├── Tenant/
│   │   └── TenantController.php
│   └── Requests/
├── Models/
└── Providers/

database/
├── migrations/
│   └── tenant/
├── seeders/
└── factories/

resources/
├── views/
│   ├── admin/
│   └── tenant/
├── css/
└── js/

routes/
├── web.php
├── tenant.php
└── auth.php
```

## Pruebas

Ejecutar todas las pruebas:

```powershell
php artisan test
```

Ejecutar una prueba específica:

```powershell
php artisan test --filter=NombreDeLaPrueba
```

## Calidad y formato

Laravel Pint puede formatear los archivos PHP modificados:

```powershell
vendor/bin/pint --dirty --format agent
```

## Comandos útiles

```powershell
php artisan route:list
php artisan migrate:status
php artisan tenants:list
php artisan optimize:clear
php artisan storage:link
npm run build
composer run dev
```

## Desarrollo con Laravel Boost

El proyecto incluye Laravel Boost para asistencia de desarrollo con IA.

```powershell
composer require laravel/boost --dev
php artisan boost:install
```
