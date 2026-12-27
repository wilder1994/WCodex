# Esquema de la base `wcodex`

Diseño para revisar. La base no se crea en este paso. Ninguna tabla va dentro de `zentra`, `arzen` ni `napoles`. No hay `FOREIGN KEY` hacia esas bases: MySQL no cruza ese enlace y el panel no debe poder borrar ni alterar sus filas.

Motor previsto: MySQL 8, InnoDB, `utf8mb4`. Los identificadores son `bigint unsigned`. Las marcas de tiempo son `created_at` y `updated_at` en todas las tablas.

Este documento sustituye el bosquejo de `docs/tablas-nuevas.md`.

## Criterio

El panel guarda el contrato comercial: quién compró, qué plan, en qué subdominio y con qué marca. La operación de la empresa sigue en su base de producto.

El enlace es una terna, sin duplicar la ficha:

| Producto | `source_database` | `source_table` | `source_key` |
|---|---|---|---|
| Zentra | `zentra` | `security_companies` | id numérico de esa tabla |
| Arzen | `arzen` | `company_settings` | id de la ficha única |
| Nápoles | `napoles` | `company_settings` | id de la ficha única |
| Forjatech | `forjatech` | `tenants` | id de texto del tenant, cuando exista |

`source_key` es `varchar(64)` para aceptar el id numérico de Zentra y Arzen y el id de texto de Forjatech.

## Tablas

### `products`

Catálogo fijo de productos.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `code` | varchar(32) | no | único: `zentra`, `arzen`, `forjatech` |
| `name` | varchar(80) | no | nombre visible si no hay marca blanca |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

### `plans`

Planes de licencia de un producto.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `product_id` | bigint unsigned | no | FK → `products.id` |
| `code` | varchar(64) | no | único junto con `product_id` |
| `name` | varchar(120) | no | |
| `plan_type` | varchar(32) | no | `standard`, `seat`, `module` |
| `price_cents` | bigint unsigned | no | precio de lista |
| `currency` | char(3) | no | `COP` por defecto |
| `duration_days` | int unsigned | sí | vacío si no vence |
| `billing_cycle` | varchar(16) | no | `month`, `year`, `once` |
| `billing_unit` | varchar(32) | sí | `arma`, `usuario`, `sede`; vacío si el precio es fijo |
| `price_per_unit_cents` | int | sí | precio de cada unidad; vacío si el precio es fijo |
| `is_active` | tinyint(1) | no | |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

Índice único: (`product_id`, `code`).

### `customers`

Empresa contratada por WCodex. Es el cliente comercial, no una copia de `security_companies` ni de `company_settings`.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `legal_name` | varchar(180) | no | |
| `trade_name` | varchar(180) | sí | |
| `tax_id` | varchar(32) | sí | |
| `contact_name` | varchar(120) | no | |
| `contact_email` | varchar(180) | no | |
| `contact_phone` | varchar(40) | sí | |
| `city` | varchar(80) | sí | |
| `status` | varchar(16) | no | `prospect`, `active`, `suspended`, `ended` |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

### `licenses`

Venta de un plan a un cliente. El estado de la licencia vive aquí.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `customer_id` | bigint unsigned | no | FK → `customers.id` |
| `plan_id` | bigint unsigned | no | FK → `plans.id` |
| `status` | varchar(16) | no | `trial`, `active`, `past_due`, `suspended`, `cancelled` |
| `starts_on` | date | no | |
| `ends_on` | date | sí | |
| `price_cents` | bigint unsigned | no | precio pactado, puede diferir del de lista |
| `currency` | char(3) | no | |
| `white_label_purchased` | tinyint(1) | no | 1 si compró marca blanca |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

Índice: (`customer_id`, `status`).

### `source_links`

Puntero a una fila que ya existe. No guarda nombre, NIT ni usuarios de esa fila.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `product_id` | bigint unsigned | no | FK → `products.id` |
| `source_database` | varchar(64) | no | `zentra`, `arzen`, `napoles`, `forjatech` |
| `source_table` | varchar(64) | no | tabla de origen |
| `source_key` | varchar(64) | no | id en esa tabla |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

Índice único: (`source_database`, `source_table`, `source_key`).

Sin `FOREIGN KEY` hacia la otra base. Borrar un cliente del panel no borra la empresa en Zentra ni la ficha en Arzen.

### `subdomains`

Nombre público del cliente.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `label` | varchar(63) | no | único, por ejemplo `napoles`. El panel rechaza el duplicado antes de insertar. |
| `hostname` | varchar(253) | no | único, por ejemplo `napoles.wcodex.cloud`. El panel rechaza el duplicado antes de insertar. |
| `product_id` | bigint unsigned | no | FK → `products.id` |
| `customer_id` | bigint unsigned | no | FK → `customers.id` |
| `presentation` | varchar(16) | no | `white_label` o `product_name` |
| `brand_name` | varchar(180) | sí | obligatorio si `presentation` es `white_label` |
| `is_active` | tinyint(1) | no | |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

`presentation = product_name` muestra `products.name`. `white_label` muestra `brand_name`. Solo se permite `white_label` si la licencia de esa asignación tiene `white_label_purchased = 1`.

Índices únicos previstos: `label` y `hostname`. En la base local de Laragon ya existen `subdomains_label_unique` y `subdomains_hostname_unique`. El despliegue de código al VPS no aplica ese SQL.

### `product_assignments`

Qué empresa tiene qué producto, en qué subdominio y contra qué fila real.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `customer_id` | bigint unsigned | no | FK → `customers.id` |
| `product_id` | bigint unsigned | no | FK → `products.id` |
| `license_id` | bigint unsigned | no | FK → `licenses.id`, único |
| `subdomain_id` | bigint unsigned | sí | FK → `subdomains.id`, único; vacío hasta reservar el nombre |
| `source_link_id` | bigint unsigned | sí | FK → `source_links.id`, único; vacío si el producto aún no está instalado |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

Índice: (`customer_id`, `product_id`). No es único: un mismo cliente comercial puede tener dos instalaciones del mismo producto.

`license.plan_id` debe pertenecer al mismo `product_id` de la asignación. `subdomains.customer_id` y `subdomains.product_id` deben coincidir con esta fila.

### `staff_users`

Personas del panel. El soporte es un rol de esta tabla. No usa `users` de Zentra ni de Arzen.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `name` | varchar(120) | no | |
| `email` | varchar(180) | no | único |
| `password_hash` | varchar(255) | no | |
| `role` | varchar(16) | no | `superadmin`, `sales`, `support` |
| `is_active` | tinyint(1) | no | |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

`superadmin` ve todas las empresas. `sales` opera planes y licencias. `support` solo entra a las empresas de `staff_grants`.

### `staff_grants`

A qué empresas está asignada una persona de soporte.

| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| `id` | bigint unsigned | no | PK |
| `staff_user_id` | bigint unsigned | no | FK → `staff_users.id` |
| `customer_id` | bigint unsigned | no | FK → `customers.id` |
| `product_id` | bigint unsigned | sí | FK → `products.id`; vacío si cubre todos los productos de esa empresa |
| `created_at` | timestamp | no | |
| `updated_at` | timestamp | no | |

Índice único: (`staff_user_id`, `customer_id`, `product_id`).

## Relaciones

```text
products 1──* plans
products 1──* subdomains
products 1──* source_links
products 1──* product_assignments

customers 1──* licenses
customers 1──* subdomains
customers 1──* product_assignments
customers 1──* staff_grants

plans 1──* licenses
licenses 1──1 product_assignments
subdomains 1──1 product_assignments
source_links 1──1 product_assignments

staff_users 1──* staff_grants
```

Al borrar un `customer` se eliminan en cascada sus licencias, subdominios, asignaciones y grants. `source_links` no se borra en cascada desde la base de producto, porque esa base no tiene llave hacia aquí. Si se retira una instalación del panel, se borra la fila de `source_links` en `wcodex` y la fila real de Zentra o Arzen permanece.

## Lectura de producción

Cuando el panel se conecte, será con un usuario MySQL de solo `SELECT` sobre `zentra`, `arzen` y `napoles`. Esa conexión no se crea en este paso. El panel muestra el nombre operativo leyendo la fila indicada por `source_links` y guarda el contrato en sus propias tablas.
