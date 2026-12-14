<div align="center">

# Segunda Marcha

### Alquiler de coches, furgonetas y motos con varias sucursales

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Livewire](https://img.shields.io/badge/Livewire-4.x-FB70A9?style=for-the-badge&logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
![Cobertura](https://img.shields.io/badge/Cobertura-94%25-22C55E?style=for-the-badge)

Aplicación web y API REST en Laravel: el cliente busca un vehículo libre y lo reserva,
y el personal de cada sucursal gestiona la flota, las entregas y el taller.

Demo: [proyecto-php-suk0.onrender.com](https://proyecto-php-suk0.onrender.com) (plan gratuito: la primera carga puede tardar)

</div>

## Contenido

- [Qué hace](#qué-hace)
- [Roles](#roles)
- [Ponerlo en marcha](#ponerlo-en-marcha)
- [Correo, cola y tareas programadas](#correo-cola-y-tareas-programadas)
- [Comandos propios](#comandos-propios)
- [API REST](#api-rest)
- [Cómo está organizado](#cómo-está-organizado)
- [Base de datos](#base-de-datos)
- [Tests](#tests)
- [Despliegue](#despliegue)

## Qué hace

**Para el cliente**

- Buscador en tiempo real por fechas, marca, modelo, tipo, combustible, año, kilómetros, precio, sucursal y equipamiento. Con fechas solo salen los vehículos libres.
- Solicitud de reserva con el precio y la fianza fijados al reservar.
- Lista de sus reservas, con el contrato y la factura en PDF.
- Favoritos con notas personales.

**Para el personal**

- Flota: alta, edición, fotos y publicación en el catálogo.
- Reservas: confirmar o rechazar, entregar el vehículo (firmas y kilómetros) y recibirlo. Al devolverlo se emite la factura.
- Taller: averías, revisiones e inspecciones. Un vehículo en el taller no se puede reservar.
- Sucursales, personal e informes de actividad por periodo, en pantalla y en PDF.
- Panel de administración: usuarios, tareas automáticas y correos que no se pudieron enviar.

**En general**

- Interfaz en inglés y español.
- Avisos por correo en cada paso, enviados desde una cola con reintentos.
- Al cerrar una cuenta con historial de alquileres se borran los datos personales y se conservan las facturas.

### Recorrido de una reserva

```
Solicitada ──► Confirmada ──► En curso ──► Completada (factura)
    │           (personal)    (entrega)     (devolución)
    ├──► Rechazada   (personal)
    └──► Cancelada   (cliente, o automática si nadie la confirma antes de la recogida)
```

## Roles

| Rol | Valor en `users.rol` | Qué puede hacer |
|---|---|---|
| Cliente | `user` | Reservar, ver y cancelar sus solicitudes pendientes, favoritos |
| Agente de entrega | `agente_entrega` | Reservas de su sucursal; consultar y editar sus vehículos |
| Mecánico | `mecanico_taller` | Órdenes de taller de los vehículos de su sucursal |
| Gerente | `gerente_sucursal` | Todo lo de su sucursal: flota, reservas, taller, personal, horario e informes |
| Administrador | `admin` | Todas las sucursales, los usuarios y las tareas automáticas |

Los permisos están en las cinco policies de `app/Policies` y valen igual para la web y para la API.

## Ponerlo en marcha

Hace falta PHP 8.2 o superior (con las extensiones `pdo_mysql`, `mbstring` y `gd`), Composer, Node.js 20.19 o superior y MySQL 8 o MariaDB.

```bash
git clone https://github.com/Tortousa/Proyecto-PHP.git segunda-marcha
cd segunda-marcha

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Crea la base de datos:

```sql
CREATE DATABASE laravel_coches CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Revisa estas líneas de `.env`:

```ini
APP_URL=http://localhost:8000   # con el puerto: se usa en los enlaces y en las fotos subidas

DB_DATABASE=laravel_coches
DB_USERNAME=root
DB_PASSWORD=
```

Crea las tablas con datos de ejemplo y arranca:

```bash
php artisan migrate --seed
composer dev
```

`composer dev` lanza a la vez el servidor, la cola de correos y Vite. La web queda en **http://localhost:8000**.

Si prefieres hacerlo por separado: `php artisan serve`, `php artisan queue:work` y `npm run dev` (o `npm run build` para compilar los estilos una sola vez).

### Cuentas de prueba

La contraseña de todas es `password`.

| Correo | Rol |
|---|---|
| `admin@example.com` | Administrador |
| `gerente@example.com` | Gerente de Valencia Centro |
| `agente@example.com` | Agente de Valencia Centro |
| `mecanico@example.com` | Mecánico de Valencia Centro |
| `test@example.com` | Cliente |

Los datos de ejemplo incluyen 5 sucursales, 50 vehículos de 18 modelos y 12 reservas en distintos estados.

### Fotos de los vehículos

Un vehículo sin foto propia muestra la de su modelo, guardada en `public/images/cars`. Vienen de Wikimedia Commons;
sus autores y licencias están en la página `/photo-credits`, enlazada en el pie.

## Correo, cola y tareas programadas

Por defecto los correos no se envían: se escriben en `storage/logs/laravel.log` (`MAIL_MAILER=log`).
Ahí está también el enlace para verificar una cuenta nueva. Para enviarlos de verdad, rellena las variables `MAIL_*` de `.env`.

Los avisos salen desde una cola, así que necesitan `php artisan queue:work` (o `composer dev`).
Si un envío falla tres veces, se avisa al administrador y queda en su panel para reintentarlo o descartarlo.

Las tareas automáticas necesitan `php artisan schedule:work` en local, o un cron con `schedule:run` en un servidor.

## Comandos propios

| Comando | Qué hace | Cuándo |
|---|---|---|
| `app:expire-rental-requests {--dry-run}` | Cancela las solicitudes sin confirmar cuya recogida ya ha llegado | Cada día, 00:15 |
| `app:cars-stats` | Estadísticas de flota y clientes, con informe por correo al administrador | Cada día, 08:00 |
| `app:send-rental-reminders {--date=}` | Recuerda la recogida a quien tiene reserva para mañana | Cada día, 10:00 |
| `app:overdue-returns {--branch=}` | Lista los alquileres con la devolución vencida | A mano |
| `app:overdue-work-orders` | Lista las órdenes de taller retrasadas | A mano |
| `app:resend-invoice {number}` | Reenvía una factura con su PDF | A mano |
| `app:fleet-availability {start} {end}` | Vehículos libres por sucursal entre dos fechas | A mano |
| `app:fetch-car-photos {--only=} {--file=} {--force}` | Descarga una foto por modelo de Wikimedia Commons | Al añadir modelos |

Los tres primeros se pueden lanzar también desde el panel de administración.

## API REST

La documentación completa, con parámetros y ejemplos, está en **`/docs`** con el proyecto en marcha en local.
Se genera con Scribe; después de cambiar la API hay que ejecutar `php artisan scribe:generate`.

| Recurso | Lectura | Escritura |
|---|---|---|
| `/api/cars` | Pública | Administrador, gerente y agente, según `CarPolicy` |
| `/api/branches` | Pública | Administrador; el gerente, el contacto y el horario de la suya |
| `/api/extras` | Pública | Administrador |
| `/api/insurances` | Pública | Administrador |
| `/api/favourites` | Con token | Con token, solo los propios |
| `/api/catalog/makers`, `fuel-types`, `car-types` | Pública | — |
| `/api/user/me`, `/api/user/favourites`, `/api/auth/me` | Con token | — |
| `/api/admin/users` | Administrador | — |

`cars`, `branches`, `extras`, `insurances` y `favourites` son CRUD completos.

`GET /api/cars` admite estos filtros: `maker`, `car_type`, `fuel_type`, `branch`, `state`, `min_price`, `max_price`, `start_date` y `end_date`.

```bash
# 1. Pedir un token (también con /api/auth/register)
curl -X POST http://localhost:8000/api/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password"}'

# {"data":{"user":{...},"token":"1|abc123..."},"meta":[]}

# 2. Usarlo
curl http://localhost:8000/api/favourites \
  -H "Accept: application/json" -H "Authorization: Bearer 1|abc123..."
```

## Cómo está organizado

```
app/
├── Console/Commands/   Comandos propios
├── Events/             Registro, publicación de un vehículo, pasos de una reserva, alta de personal
├── Listeners/          Reaccionan a los eventos y ponen los correos en cola
├── Jobs/               Envío de correos en segundo plano, con reintentos
├── Mail/               Correos
├── Http/
│   ├── Controllers/    Web/ y Api/
│   ├── Middleware/     Rol e idioma
│   ├── Requests/       Validación de formularios y de la API
│   └── Resources/      Formato de las respuestas de la API
├── Livewire/           Componentes en tiempo real; Forms/ guarda sus formularios
├── Models/             Modelos, relaciones y scopes
├── Policies/           Permisos
└── Services/           Reservas, taller, informes, PDF, imágenes y cierre de cuentas

resources/views/        Vistas Blade; components/ tiene los campos de formulario reutilizables
lang/                   Traducciones al español (los textos del código están en inglés)
routes/                 web.php, auth.php, api.php y console.php (tareas programadas)
```

### Componentes Livewire

| Componente | Dónde se usa |
|---|---|
| `CarSearch` | Buscador de la portada, el dashboard y la flota |
| `FavouriteButton` | Corazón para guardar un vehículo |
| `FavouritesList` | Favoritos del dashboard: añadir, anotar y quitar |
| `CarImages` | Fotos de un vehículo: subir, ordenar, sustituir y borrar |
| `AdminUsers` | Usuarios del panel de administración |
| `BranchManager` | Sucursales |
| `ReportsPanel` | Informes de actividad |

### PDF

Ficha del vehículo, informe de la flota, informe de actividad de una sucursal, contrato y factura.

### Tecnologías

Laravel 12, Livewire 4 (incluye Alpine.js), Tailwind CSS 3, Vite 7, Sanctum para los tokens de la API,
Breeze como base del registro y el acceso, DomPDF para los PDF, Scribe para documentar la API y Pest para los tests.

## Base de datos

El diagrama entidad-relación y la explicación de cada tabla, sus restricciones e índices están en
**[docs/base-de-datos.md](docs/base-de-datos.md)**.

| Tablas | Contenido |
|---|---|
| `users` | Clientes y personal, con su rol y su sucursal |
| `branches`, `cities`, `states` | Sucursales y dónde están |
| `cars`, `car_images` | Flota y sus fotos |
| `makers`, `models`, `car_types`, `fuel_types` | Marcas, modelos, tipos y combustibles |
| `features`, `car_feature` | Equipamiento de cada vehículo (n:m) |
| `favourite_cars` | Favoritos (n:m), con nota y fecha |
| `rentals` | Reservas, con los precios fijados al reservar |
| `extras`, `rental_extra` | Extras contratados (n:m), con cantidad y precio |
| `insurances` | Seguros, con precio diario y franquicia |
| `invoices` | Una factura por reserva completada, con IVA |
| `work_orders` | Averías, revisiones e inspecciones |

## Tests

Usan una base de datos MySQL propia, así que no tocan la de desarrollo. Hay que crearla vacía una sola vez:

```sql
CREATE DATABASE laravel_coches_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Su nombre y su usuario se configuran en `phpunit.xml`.

```bash
php artisan test                        # todos
php artisan test --parallel             # más rápido
php artisan test --filter=CarApiTest    # solo un archivo
php artisan test --coverage             # cobertura (necesita PCOV o Xdebug)
```

Hay más de 500 tests, que cubren en torno al 94 % de las líneas.

Se usa MySQL porque las restricciones `CHECK` (fechas en orden, importes no negativos…) no se crean en SQLite.
Con SQLite, los 4 tests que las comprueban se omiten y el resto pasa igual.

## Despliegue

La demo está en Render, con Docker y PostgreSQL. Los pasos están en **[DEPLOY_RENDER.md](DEPLOY_RENDER.md)**.

> Cada vez que arranca el contenedor se borra la base de datos y se vuelven a crear los datos de ejemplo
> (`docker-entrypoint.sh`). Sirve para una demo, no para datos reales.

Para instalarlo en un servidor propio:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Además hay que dejar en marcha `php artisan queue:work` (por ejemplo, con Supervisor) y un cron que ejecute
`php artisan schedule:run` cada minuto. En `.env`, `APP_ENV=production` y `APP_DEBUG=false`.
