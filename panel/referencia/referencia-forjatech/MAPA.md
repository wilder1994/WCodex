# Mapa de Forjatech

Resumen de arquitectura del proyecto local `c:\laragon\www\forjatech`. No incluye el código. No hay sitio Forjatech en el VPS. Este archivo no conecta bases ni cambia Nginx.

## Dos admins distintos

El dominio central viene de `CENTRAL_DOMAINS` (`config/tenancy.php`). Hoy el ejemplo es `localhost,127.0.0.1,forjatech.test`. En ese dominio vive el panel de plataforma, en `routes/web.php`:

| Ruta | Controlador | Qué hace |
|---|---|---|
| `GET /` | `PlatformAuthController@create` | Ingreso de plataforma |
| `POST /ingresar` | `PlatformAuthController@store` | |
| `POST /salir` | `PlatformAuthController@destroy` | |
| `GET /licencias` | `LicenseController@index` | Lista de talleres |
| `GET /licencias/nueva` | `LicenseController@create` | |
| `POST /licencias` | `LicenseController@store` | Crea tenant, dominio y admin del taller |
| `PUT /licencias/{tenant}` | `LicenseController@update` | Estado `active` o `suspended`, y vencimiento |
| `POST /licencias/{tenant}/soporte` | `LicenseController@enter` | Enlace corto de soporte hacia el taller |

El guard es `platform`. El usuario es `App\Models\PlatformUser`, tabla `users` de la base central, conexión `mysql`.

Cualquier otro host pasa por `routes/tenant.php`, con `InitializeTenancyBySubdomain` y `PreventAccessFromCentralDomains`. Ese es el taller:

| Ruta | Pieza | Qué hace |
|---|---|---|
| `GET /ingresar` | Livewire `Auth\Login` | Ingreso del taller |
| `GET /` | `Dashboard` | Tablero |
| `/ordenes` | `Orders\Board` y `Editor` | Órdenes |
| `/clientes` | `Clients\Directory` y `Profile` | Clientes del taller |
| `/catalogo/{category}` | `Catalog\Board` | Personalización, mantenimiento, reparación |
| `/usuarios` | `Users\Directory` | Usuarios del taller |
| `/configuracion` | `Settings\Workshop` | Marca del taller: logo y encabezado |
| `/notificaciones` | `Alerts\Inbox` | |
| `/indumil` | `Indumil\Report` | |
| `GET /marca/{kind}` | `ShopLogoController` | `logo` o `header` |
| `GET /soporte/acceso/{token}` | `SupportEntryController` | Entrada que abre el panel de plataforma |

## Multi-tenant

Stancl Tenancy 3. El modelo es `App\Models\Tenant`. Columnas propias: `id`, `name`, `plan` (`standard` o `taller`), `status`, `license_starts_at`, `license_ends_at`, `tagline`.

El dominio guardado es el slug (`demo`), no el host completo. La base del taller se llama `forjatech_` más el id del tenant. La base central guarda `tenants`, `domains` y los usuarios de plataforma. Cada taller tiene su propia base con `users`, `shop_settings`, órdenes y catálogo.

No hay marca blanca como bandera de licencia. La marca del taller es `ShopSetting` dentro de su base (`logo_path`, `header_path`).

## Qué se fusiona con el panel de wcodex.cloud

Pasa al panel corporativo:

- El ingreso de plataforma y `/licencias`.
- `plan`, `status` y las fechas de licencia, hacia `plans` y `licenses`.
- El slug, hacia `subdomains`.
- El id del tenant, hacia `source_links` con `source_database=forjatech`, `source_table=tenants`, `source_key` igual al id.
- La entrada de soporte, hacia `staff_users` y `staff_grants`.

Se queda en la app del taller:

- `/configuracion`, `/usuarios`, órdenes, clientes, catálogo, Indumil y la marca en `ShopSetting`.
- Los usuarios del taller no son los usuarios del panel.

## Cómo servirlo sin chocar con lo que ya está publicado

El host del producto es `forjatech.wcodex.cloud` y ese valor va en `CENTRAL_DOMAINS`. Los talleres quedan en `{slug}.forjatech.wcodex.cloud`.

No usar `{slug}.wcodex.cloud`. `napoles.wcodex.cloud` ya es Arzen. Un comodín `*.wcodex.cloud` también taparía Zentra, Arzen, DecoWandy, Indicadores y WCodexIA.

Hace falta, cuando se despliegue de verdad:

- Un sitio nuevo de CloudPanel, con su usuario y su directorio. No reutilizar los de Zentra, Arzen ni Nápoles.
- Una base central nueva, `forjatech`. Las bases `forjatech_{id}` nacen solo al crear un taller.
- PHP 8.3, el mismo Nginx que ya proxea a `127.0.0.1:8080`.
- Certificado solo para `forjatech.wcodex.cloud`. El certificado de cada taller va después, y solo para `{slug}.forjatech.wcodex.cloud`.

## Orden seguro

1. Crear el sitio y la base vacía, sin DNS público todavía.
2. Confirmar que `zentra.wcodex.cloud`, `arzen.wcodex.cloud` y `napoles.wcodex.cloud` siguen respondiendo.
3. Publicar el código con el dominio central `forjatech.wcodex.cloud` y sin talleres.
4. Agregar el registro A y el certificado de ese único nombre.
5. Dejar `/licencias` fuera de ese host cuando el panel de `wcodex.cloud` ya lea los tenants. Hasta entonces el host del producto puede mostrar el ingreso del taller, no el de plataforma.
6. El primer taller real se prueba en `{slug}.forjatech.wcodex.cloud`.
