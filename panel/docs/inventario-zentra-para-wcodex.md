# Inventario del panel de administración Zentra para WCodex

Revisión de solo lectura del 20 de diciembre de 2026. Fuente: producción `https://zentra.wcodex.cloud` (`/home/wcodex-zentra/htdocs/zentra.wcodex.cloud`) y copia local `C:\laragon\www\Zentra`. El `sha256` de `routes/modules/admin.php` y `config/access.php` coincide entre producción, el código local y `panel/referencia/referencia`.

No se desplegó nada. No se modificó la base `zentra` ni la base `wcodex`.

Objetivo: adaptar el panel de plataforma de Zentra a WCodex y, después, limpiar Zentra. WCodex queda por encima de Zentra como panel general de toda la empresa, cubriendo Zentra, Arzen y Forjatech. Cada módulo queda con función, archivos clave y destino: conservar, adaptar o descartar del panel WCodex. Lo operativo de SJ Seguridad Privada permanece en Zentra.

## Decisión de alcance

Orden de trabajo:

1. Adaptar a WCodex los módulos de Zentra que el panel general necesita.
2. Dejar WCodex como panel superior: catálogos, pagos, licencias y API de Zentra adaptados, más la vista unificada de productos y clientes.
3. Recién entonces limpiar el panel de Zentra. La limpieza quita de Zentra lo que ya vive en WCodex; no borra la operación del tenant ni las conexiones de API.

Se conservan y se adaptan a WCodex, sin eliminar ni simplificar:

- Catálogos de plataforma
- Pagos en línea y registro manual
- Cortes, gracia, reactivación y archivo de licencia
- Valor de licencia, precio pactado y reprecio
- Documentación legal
- Usuarios y roles de plataforma
- Conexiones de API de Zentra
- El resto del panel de soporte y plataforma
- Vista unificada de productos y clientes

WCodex es el panel general. Zentra, Arzen y Forjatech siguen siendo productos. Nápoles entra en la misma regla porque usa la ficha de Arzen.

La ficha del cliente en WCodex es la misma que la del cliente principal en cada producto. Si el administrador cambia esa información en Arzen, Zentra o Forjatech, WCodex se actualiza solo. El detalle está en la sección de alineación.

Las conexiones de API de Zentra no se mueven, no se regeneran y no se reescriben. La administración de APIs sale desde WCodex. El administrador de Zentra solicita o pide crear la API en Ajustes; esa solicitud llega a WCodex. El administrador de WCodex crea la API de ese cliente y la entrega por el mismo canal, o habilita al admin de Zentra para verla e integrar su software. Los tokens siguen en `zentra.personal_access_tokens` y `zentra.api_integration_keys`.

## WCodex por encima de Zentra

WCodex es el panel de la empresa. Desde ahí se ven productos, clientes, licencias, pagos, catálogos y las API de Zentra. Zentra deja de ser el panel general y queda como producto, con su operación de empresa, portería, cliente y residente.

La vista unificada junta:

- Productos: Zentra, Arzen, Forjatech, y Nápoles como instalación Arzen
- Clientes: una ficha comercial por empresa contratada
- Licencias, subdominios y soporte de cada producto
- Catálogos, pagos y documentos adaptados desde Zentra
- API de Zentra en consulta, sin mover tokens

Hoy WCodex separa esas piezas. Inicio lista productos y clientes del panel, y aparte lee empresas de las bases de producto con el aviso «Solo lectura. No se copian a clientes del panel.» `source_links` guarda el identificador y no une la ficha. Esa separación queda sustituida por la regla de alineación.

## Alineación de la ficha del cliente

Regla: el cliente principal es uno solo. La ficha de WCodex y la ficha del producto muestran los mismos datos de identidad comercial. Un cambio en cualquiera de los lados actualiza al otro, porque es el mismo cliente.

Ejemplo: el administrador de Arzen cambia razón social, NIT, correo o ciudad en Mi empresa. Esa misma información queda actualizada en WCodex, sin un segundo alta.

### Dónde vive hoy el cliente principal

| Producto | Ficha del cliente principal | Quién la edita | Qué lee WCodex hoy |
|---|---|---|---|
| WCodex | `wcodex.customers` | Staff del panel, alta en Clientes | Su propia tabla, sin enlace a la ficha del producto |
| Arzen | `arzen.company_settings` | Admin en `/empresa` (`CompanySettingsController`) | `legal_name`, `email`, `city` en Soporte; Inicio lista y permite Enlazar |
| Nápoles | `napoles.company_settings` | Igual que Arzen | Igual que Arzen |
| Zentra | `zentra.security_companies` | Superadmin en `/admin/companies/{id}/profile` y admin empresa en `/settings` | `legal_name`, `email`, `city` |
| Forjatech | `shop_settings` de cada tenant | Admin del taller en Ajustes (`Workshop`) | Solo `tenants.name`; no lee NIT, correo ni ciudad de `shop_settings` |

Arzen, al guardar Mi empresa, ya copia la ficha a su cliente interno `is_own_company` (`OwnCompanyClientService`). Esa copia interna de Arzen no llega a WCodex.

`source_links` apunta a:

| Producto | Base | Tabla | Clave |
|---|---|---|---|
| Zentra | `zentra` | `security_companies` | id |
| Arzen | `arzen` | `company_settings` | id |
| Nápoles | `napoles` | `company_settings` | id |
| Forjatech | base del tenant | `shop_settings` | id de la ficha del taller; el tenant sigue en `tenants` |

El diseño anterior de `esquema-base.md` decía que `customers` no era copia de `company_settings` ni de `security_companies`, y que el panel solo leía el nombre. Esa regla queda reemplazada: la ficha comercial es la misma.

### Campos de la misma ficha

Estos campos son el cliente principal y deben coincidir:

| Campo canónico WCodex | Arzen / Nápoles | Zentra | Forjatech |
|---|---|---|---|
| `legal_name` | `legal_name` | `legal_name` | `shop_settings.legal_name` |
| `trade_name` | no existe; se usa `legal_name` | `trade_name` | `trade_name` |
| `tax_id` | `nit` | `tax_id` | `nit` |
| `contact_email` | `email` | `email` | `email` |
| `contact_phone` | `phone` | `phone` | `phone` |
| `city` | `city` | `city` | `city` |
| `address` | `address` | `address` | `address` |
| `department` | `department` | `department` | no existe |

### Mapa de campos por producto

Pantallas de edición del cliente principal:

| Producto | Pantalla | Archivo |
|---|---|---|
| WCodex | Clientes | `panel/panel.php` `page_clientes` |
| Arzen | `/empresa` Datos de la empresa | `CompanySettingsController`, `resources/views/company/edit.blade.php` |
| Nápoles | Igual que Arzen | misma estructura |
| Zentra empresa | `/settings` Mis datos | `Company\SettingsController`, `company-profile-form.blade.php` |
| Zentra plataforma | `/admin/companies/{id}/profile` | `CompanyController::updateProfile` |
| Forjatech | Ajustes, pestaña Taller | `Livewire\Settings\Workshop`, `workshop.blade.php` |

**WCodex `customers` hoy**

| Campo | En ficha compartida | Notas |
|---|---|---|
| `legal_name` | sí | obligatorio |
| `trade_name` | sí | opcional |
| `tax_id` | sí | opcional hoy |
| `contact_name` | contacto comercial | obligatorio en el alta |
| `contact_email` | sí | obligatorio |
| `contact_phone` | sí | opcional |
| `city` | sí | opcional |
| `status` | no | `prospect`, `active`, `suspended`, `ended` |
| `address` | sí, falta en la tabla | hay que agregarlo |
| `department` | sí, falta en la tabla | hay que agregarlo |

**Arzen / Nápoles `company_settings`**

| Campo | En ficha compartida | Equivale en WCodex |
|---|---|---|
| `legal_name` | sí | `legal_name` |
| `nit` | sí | `tax_id` |
| `email` | sí | `contact_email` |
| `phone` | sí | `contact_phone` |
| `address` | sí | `address` |
| `city` | sí | `city` |
| `department` | sí | `department` |
| `neighborhood` | no | barrio operativo |
| `latitude`, `longitude` | no | mapa de Arzen |
| `letter_city` | no | ciudad de la carta |
| `website` | no | sitio de Arzen |
| `legal_rep_name` | contacto si existe | `contact_name` |
| `legal_rep_document`, `legal_rep_document_city` | no | representante |
| `agent_name`, `agent_document`, `agent_document_city` | no | apoderado |
| `internal_code_prefix` | no | prefijo de armas |
| `logo_file_id`, `letterhead_file_id` | no | marca y membrete |

**Zentra `security_companies`**

| Campo | En ficha compartida | Equivale en WCodex |
|---|---|---|
| `legal_name` | sí | `legal_name` |
| `trade_name` | sí | `trade_name` |
| `tax_id` | sí | `tax_id`; queda fijo tras la aceptación contractual |
| `email` | sí | `contact_email` |
| `phone` | sí | `contact_phone` |
| `address` | sí | `address` |
| `city` | sí | `city` |
| `department` | sí | `department` |
| `party_type` | no | persona jurídica o natural; útil al contratar |
| `latitude`, `longitude` | no | mapa de Zentra |
| `logo_path` | no | logo operativo |
| `field_sheet_intro` | no | texto de fichas de revista |
| `observatory_chart_colors` | no | observatorio |

**Forjatech `shop_settings`**

| Campo | En ficha compartida | Equivale en WCodex |
|---|---|---|
| `legal_name` | sí | `legal_name` |
| `trade_name` | sí | `trade_name` |
| `nit` | sí | `tax_id` |
| `email` | sí | `contact_email` |
| `phone` | sí | `contact_phone` |
| `address` | sí | `address` |
| `city` | sí | `city` |
| `tagline` | no | lema del taller |
| `logo_path`, `header_path` | no | marca del taller |

`tenants.name` es el nombre de la instalación, no la ficha comercial. WCodex hoy lee solo ese nombre.

Campos que siguen en el producto y no forman la ficha comercial compartida:

- Arzen: representante legal (salvo el nombre como contacto), apoderado, membrete, prefijo interno, barrio, ciudad de la carta, sitio web, coordenadas
- Zentra: tipo de suscriptor, intro de ficha de campo, colores del observatorio, logo operativo, coordenadas
- Forjatech: lema, logo y encabezado del taller
- WCodex: `status` comercial

`contact_name` de WCodex se alinea con el representante legal de Arzen cuando ese dato exista. En Zentra y Forjatech, si no hay representante, el contacto comercial permanece en WCodex.

### Sentido de la actualización

1. Cambio en el producto → WCodex. Obligatorio y automático. Si el admin cambia el cliente principal en Arzen, Zentra o Forjatech, la ficha enlazada de WCodex se actualiza.
2. Cambio en WCodex → producto. Obligatorio para que la ficha siga siendo la misma. WCodex es el panel superior; al editar el cliente escribe los campos canónicos en la ficha enlazada.
3. El enlace es `source_links` más `customers.id`. Sin enlace no hay sincronización: el prospecto puede vivir solo en WCodex hasta que se instale el producto.
4. Un cliente con varios productos (por ejemplo Arzen y Forjatech) tiene una ficha WCodex y una ficha en cada producto. El cambio en un producto actualiza WCodex y, desde WCodex, las demás fichas enlazadas del mismo cliente.
5. Los clientes operativos de Zentra (`zentra.clients`, conjuntos e instalaciones) no son el cliente principal. Siguen en Zentra.
6. El cliente interno de Arzen `is_own_company` sigue el guardado de Mi empresa. La alineación con WCodex usa `company_settings`, no el censo de clientes de Arzen.

### Qué hay que construir, solo en local

- Ampliar `customers` con `address` y `department`
- Unir `customers` con `source_links` (hoy el enlace no guarda `customer_id`)
- Al enlazar, tomar la ficha del producto como origen y dejar ambas iguales
- En Arzen, Nápoles, Zentra y Forjatech, después de guardar la ficha del cliente principal, avisar a WCodex
- En WCodex, al guardar Clientes, escribir la ficha enlazada del producto
- En Forjatech, leer y escribir `shop_settings`, no solo `tenants.name`
- Registrar origen, fecha y campos cambiados para auditoría
- No escribir producción en este corte

## Qué hay hoy en producción

Panel Laravel en `/admin`. Menú de plataforma (`config/access.php`):

| Módulo | Ruta | Función |
|---|---|---|
| Resumen | `/admin/dashboard` | Mapa, empresas, clientes, indicadores comerciales |
| Descargas | `/admin/descargas` | PWA y APK de supervisión Zentra |
| Planes | `/admin/pricing` | Catálogo de precios, matrices, alzas, bloqueo |
| Comercial | `/admin/comercial` | Propuesta PDF, cotización PDF, presentación PPTX |
| Empresas | `/admin/companies` | Alta, ficha, plan, cupos, corte, archivo, soporte, pagos, integraciones |
| Usuarios | `/admin/users` | Alta y edición con roles asignables |
| Documentos | `/admin/documents` | Normativa, TRD, expedientes, aceptaciones, pagos del expediente |
| Ajustes | `/admin/settings` | Radio de revisión y tipos de documento |

Fuera del menú, el panel de plataforma también opera:

- Checkout de pasarela `/billing/checkout/{payment}`
- Facturación de empresa `/billing` (queda en el producto; WCodex la consulta)
- Integraciones de empresa `/ajustes/integraciones` (queda en el producto)
- Contratación pública `/planes` y `/contratar` (hoy cerrada: `BILLING_ALLOW_PUBLIC_REGISTER=false`)
- API HTTP `/api/*` con Bearer y abilities

Cliente de producción: **SJ SEGURIDAD PRIVADA LTDA**, NIT `900576718-6`, persona jurídica, Cali, Valle del Cauca, ciclo mensual, día de facturación 19, suscripción `grace`, paquete `pack_0_manual`. Periodo 2026-11-19 a 2026-12-19. Gracia hasta 2026-12-24. `is_active=1`. Precio pactado activo, nota «solo es de pruebas». Hay 1 empresa, 105 clientes, 72 usuarios, 58 activos.

Facturación de producción: `BILLING_MODE=demo`, `BILLING_GATEWAY_DRIVER=local`, prefijo `DEMO`. `commercial_payments` tiene 0 filas. `commercial_signup_intents` tiene 25 borradores. `quota_requests` tiene 0 filas. `company_price_changes` tiene 16 filas (15 cambios de plan, 1 ampliación de cupo).

### Roles de Zentra

| Rol | Cuentas | Uso |
|---|---|---|
| `super-admin` | 5 | Panel de plataforma |
| `company-admin` | 4 | Panel de la empresa SJ |
| `supervisor` | 47 | App de campo |
| `colaborador` | 15 | Permisos por módulo |
| `client-installation-admin` | 2 | Admin de instalación del cliente |
| `client-admin`, `guardia`, `resident`, `admin-accesos`, `anfitrion` | 0 en el conteo actual | Siguen definidos en `config/access.php` |

Superadministradores: `admin@zentra.wcodex.cloud` (activo), Karol Rivera (activo), Annie Gisell Gonzalez Aguirre (activo, ligado a la empresa 1), José Guerrero (inactivo), José Arley Remirez (inactivo).

Administradores de SJ: Wilder Rivera (activo), Johnny Mauricio Arenas Buitrago (inactivo), Heiver Andres Garcia Gualguan (inactivo).

WCodex hoy tiene tres roles de staff: `superadmin`, `sales`, `support`. Personal y Soporte solo los ve `superadmin`.

## 1. Alta y creación de clientes

### Cómo lo hace Zentra

El alta de plataforma crea un tenant, no una ficha comercial suelta.

1. Formulario `/admin/companies/create`.
2. `StoreCompanyRequest` exige razón social, nombre comercial, NIT único, tipo de suscriptor (`legal_entity` / `natural_person`), correo, teléfono, ciclo, al menos un cupo de Accesos, Supervisión, Indexación u Observatorio, y dirección geográfica con coordenadas.
3. `CreateCompanyService` abre transacción, crea `security_companies`, asigna paquete y productos, registra historial de precio con motivo `signup` y siembra perfiles de instalación.
4. Redirección obligatoria a `/admin/companies/{id}/primer-admin`.
5. `CreateCompanyFirstAdminService` crea empleado y usuario `company-admin`, genera usuario de acceso y puede crear cargo y tipo de colaborador al vuelo.
6. Si la empresa no tiene administrador, la ficha redirige otra vez al primer admin.

Archivos clave:

- `routes/modules/admin.php`
- `app/Http/Controllers/Platform/CompanyController.php` (`create`, `store`, `createFirstAdmin`, `storeFirstAdmin`)
- `app/Http/Requests/Platform/StoreCompanyRequest.php`
- `app/Services/Tenant/CreateCompanyService.php`
- `app/Services/Tenant/CreateCompanyFirstAdminService.php`
- `app/Services/Tenant/AssignCompanyPackageService.php`
- `resources/views/modules/admin/companies/create.blade.php`
- `resources/views/modules/admin/companies/first-admin.blade.php`

Hay un segundo alta, pública: `/contratar` con `commercial_signup_intents`, aceptación legal y checkout. En producción el registro público está apagado y los 25 intents siguen en `draft`.

### Cómo lo hace WCodex

`page_clientes` en `panel/panel.php` inserta en `customers`: razón social, nombre comercial, NIT opcional, contacto, correo, teléfono, ciudad y estado (`prospect`, `active`, `suspended`, `ended`). No crea tenant, no asigna plan, no calcula precio, no crea administrador del producto y no abre licencia.

La licencia se crea después en `page_licencias`, con cliente, plan, vigencia, `price_cents` y marca blanca. El taller Forjatech sí provisiona host y administrador; Arzen, Nápoles y Zentra se enlazan por `source_links`.

### Decisión

WCodex conserva el alta comercial y el estado de prospecto. Cuando el cliente ya tiene producto, esa ficha es la misma que la del producto. De Zentra se adapta el aprovisionamiento: plan, cupos, ciclo, primer administrador y valor.

| Pieza | Destino |
|---|---|
| Ficha `customers` de WCodex | Conservar como alta comercial y alinear con la ficha del producto |
| NIT único, tipo de suscriptor, correo y teléfono obligatorios al contratar | Adaptar sobre `customers` cuando el cliente pasa a licencia |
| Dirección geográfica con coordenadas | Adaptar solo para productos que la usan (Zentra) |
| Cupos y ciclo en el alta | Adaptar al crear la licencia, no al crear el cliente |
| Snapshot de precio e historial `signup` | Adaptar a la licencia WCodex |
| Primer administrador del producto | Adaptar por producto; Forjatech ya pide admin al abrir marca blanca |
| Semilla de cargos y tipos de colaborador | Descartar de WCodex; sigue en Zentra |
| Alta pública `/contratar` | Conservar en Zentra mientras el registro público siga allí; WCodex no la reemplaza en este corte |
| Datos de SJ | No se copian a `customers` en este inventario; el enlace futuro alinea la ficha, no importa el censo |

## 2. Pagos en línea

Hoy no hay pasarela externa. El único driver implementado es el simulador local. `RegisterCommercialPaymentService` rechaza cualquier otro `BILLING_GATEWAY_DRIVER`.

Canales:

- Registro manual desde la ficha de empresa: referencia, comprobante, intención. El monto sale de `contractedAmount()` salvo override. Exige aceptación de suscripción.
- Checkout local desde facturación de empresa `/billing/checkout` y desde el expediente `/admin/documents/expedientes/{company}/payments/local-checkout`.
- Checkout `/billing/checkout/{payment}` con aprobar y rechazar.
- Checkout público `/contratar/checkout/{intent}` ligado al alta pública.

Métodos: `gateway`, `manual`. Estados: `pending`, `completed`, `failed`. Intenciones: `renew`, `anticipate`, `reactivate`, `plan_change`, `supervision_change`. Al completar se emite factura demo (`BILLING_MODE=demo`) y se mueve el periodo de la licencia.

Producción: 0 pagos. El módulo está completo y vacío de movimientos.

Archivos clave:

- `config/billing.php`
- `app/Enums/PaymentMethod.php`, `PaymentStatus.php`, `ManualPaymentIntent.php`
- `app/Services/Platform/RegisterCommercialPaymentService.php`
- `app/Http/Controllers/Billing/CheckoutController.php`
- `app/Http/Controllers/Company/BillingController.php`
- `app/Http/Controllers/Company/BillingCheckoutController.php`
- `app/Http/Controllers/Platform/CompanyController.php` (`storeManualPayment`)
- `app/Http/Controllers/Platform/DocumentController.php` (`storeManualPayment`, `storeLocalCheckout`)
- `app/Models/CommercialPayment.php`
- `routes/modules/billing.php`, `routes/modules/company.php`, `routes/modules/public.php`

Destino:

| Pieza | Destino |
|---|---|
| Métodos, estados, intenciones, comprobante, periodo, factura | Adaptar a `payments` ligado a `customers` y `licenses` |
| Simulador local | Conservar como driver de prueba |
| Hueco de pasarela (`wompi`, `payu`) | Conservar el contrato; el proveedor real se conecta después |
| Facturación `/billing` de la empresa | Permanece en Zentra; WCodex muestra historial comercial |
| Escritura directa en `zentra.commercial_payments` | Queda para un adaptador explícito por producto |
| Pagos de SJ | No hay filas que migrar |

## 3. Cortes de licencia

El corte inmediato es `POST /admin/companies/{company}/cut` → `CompanyController::cutService` → `SuspendCompanyService`.

Efecto del corte:

- `is_active=false`, `subscription_status=suspended`, `suspended_at`
- Revoca tokens operativos (`is_integration=false`)
- Conserva las API keys de integración en base
- El middleware `company.service` responde 403 a cualquier API de esa empresa, incluidas las keys
- El admin de empresa puede entrar en solo lectura (GET)
- El resto de usuarios queda fuera
- Se registra evidencia de ciclo de vida

Reactivación: `POST /admin/companies/{company}/reactivate-service` → `ReactivateCompanyService`. Vuelve `active`, limpia suspensión y archivo, restaura clientes archivados.

Ciclo automático (`ProcessSubscriptionLifecycleService`, gracia 5 días, archivo a los 90 días de suspensión):

1. `active` vencida → `grace` hasta `grace_ends_at`
2. Gracia vencida → suspensión
3. Cancelación al fin de periodo → suspensión sin gracia comercial
4. Suspendida 90 días → archivo por falta de pago o por cancelación

También existen cancelar membresía, deshacer cancelación, archivo manual con motivo, y el recordatorio de pago a 5 días (canal aún no implementado).

SJ hoy está en `grace`, no cortada. El periodo vencío el 19 de diciembre de 2026; la gracia cierra el 24 de diciembre de 2026. Si no hay pago ni corte manual, el ciclo la suspende al vencer la gracia. Un corte ahora bloquearía también la API de la Secretaría.

Archivos clave:

- `app/Http/Controllers/Platform/CompanyController.php` (`cutService`, `reactivateService`, `archiveCompany`, `cancelMembership`)
- `app/Services/Platform/SuspendCompanyService.php`
- `app/Services/Platform/ReactivateCompanyService.php`
- `app/Services/Platform/ArchiveCompanyService.php`
- `app/Services/Platform/ProcessSubscriptionLifecycleService.php`
- `app/Support/Company/CompanyServiceAccess.php`
- `app/Http/Middleware/EnsureCompanyServiceAccess.php`
- `config/subscription.php`
- `resources/views/modules/admin/companies/partials/cut-service-modal.blade.php`
- `resources/views/modules/admin/companies/partials/reactivate-service-modal.blade.php`
- `resources/views/modules/admin/companies/partials/archive-company-modal.blade.php`

Destino:

| Pieza | Destino |
|---|---|
| Estados active / grace / expired / suspended / cancelled | Adaptar a `licenses.status` y fechas de gracia |
| Corte, reactivación, archivo, cancelación | Adaptar al panel WCodex; la ejecución sobre Zentra queda en el producto hasta el adaptador |
| Revocación de tokens operativos y bloqueo API | Conservar en Zentra; WCodex no toca tokens |
| Job de ciclo de vida | Conservar en Zentra; WCodex refleja el estado |
| Licencias WCodex actuales | Hoy solo guardan `status`, `starts_on`, `ends_on`; falta gracia, corte y archivo |

## 4. Valor de licencia

El valor cobrado no es el precio de lista del plan WCodex. En Zentra es la suma de precios contratados por producto, según ciclo:

`contractedAmount()` = acceso + supervisión + indexación + observatorio, tomando columnas `_monthly` o `_annual`.

Ese valor se congela al asignar paquete, se guarda en snapshots unitarios y puede quedar pactado (`price_locked`). Un cambio de catálogo o un alza programa reprecio para la próxima facturación; las empresas con precio pactado no se mueven. El pago manual cobra `contractedAmount()` salvo override.

SJ, ciclo mensual, precio pactado:

| Producto | Cupos | Precio mensual contratado |
|---|---|---|
| Accesos | 0 manual + 0 hardware | sin precio de paquete |
| Supervisión | 800 | 6.406.400 |
| Indexación | 1.500 | 1.835.400 |
| Observatorio | 500 | 50.600.000 |
| **Total contratado** | | **58.841.800 COP** |

Catálogo vigente de plataforma (unidades de lista): acceso 90.000, hardware 150.000, supervisión 13.000, indexación 1.900, observatorio 115.000, descuento combo 30 %. SJ no se recotiza con esa lista mientras el pacto siga activo.

WCodex hoy guarda `plans.price_cents` y `licenses.price_cents` como un solo número escrito a mano. Planes está vacío. No hay cupos, snapshot, pacto ni reprecio.

Archivos clave:

- `app/Http/Controllers/Platform/PricingController.php`
- `app/Services/Pricing/PriceCalculator.php`, `PlanQuoter.php`, `CompanyRepricingService.php`, `CompanyPriceHistory.php`
- `app/Support/Catalog/CatalogSettings.php`, `CatalogPricer.php`
- `app/Models/SecurityCompany.php` (`contractedAmount`, `contractedAmounts`)
- `app/Http/Controllers/Platform/CompanyController.php` (`updatePriceLock`, `applyPlan`, `expandProduct`)
- `resources/views/modules/admin/pricing/edit.blade.php`
- `resources/views/modules/admin/companies/partials/price-lock-modal.blade.php`
- Tabla `company_price_changes`

Destino:

| Pieza | Destino |
|---|---|
| Catálogo de unidades, matrices, alzas | Adaptar a Planes por producto |
| Precio contratado por producto y ciclo | Adaptar a la licencia; `price_cents` pasa a ser el total pactado o calculado |
| Bloqueo de precio e historial | Adaptar; el pacto de SJ no se copia como dato comercial de WCodex hasta enlazar la empresa |
| Recotización automática | Conservar en Zentra; WCodex la dispara o la consulta por adaptador |
| Precio manual de Licencias | Se reemplaza por el cálculo; no se deja como único origen del valor |

## 5. Conexiones de API

Críticas. No se pueden perder, regenerar ni reubicar.

Hay dos pantallas sobre el mismo servicio:

- Plataforma: `/admin/companies/{company}/integraciones`
- Empresa: `/ajustes/integraciones`

Alta, revocación y regeneración: `ManageApiIntegrationKeysService`. La key queda ligada a un usuario de la empresa, con abilities, vencimiento opcional y hint de 4 caracteres. El secreto en claro solo se muestra al crear o regenerar. Revocar borra el token Sanctum. Regenerar está bloqueado si la key está revocada o vencida. Un usuario de integración nuevo nace como `colaborador` y no entra al panel.

Abilities (`ApiAbilities`): Observatorio (eventos, tablero, colegios, riesgos, reportes, escritura de eventos) y Portería (preautorizaciones, correspondencia, visitantes). Las rutas `/api/*` exigen `api.ability`. El corte de servicio bloquea la API aunque la key siga existiendo.

Producción, empresa 1, sin secretos:

| Id | Nombre | Estado | Usuario | Abilities | Último uso |
|---|---|---|---|---|---|
| 1 | secretaria | Revocada 2026-12-03 | `api.sj-seguridad-privada-ltda.7pv9q8` | Observatorio lectura/reportes y Portería | nunca |
| 2 | SECRETARIA DE EDUCACION | Activa | `pruebassercretaria` | Observatorio lectura, riesgos, reportes y escritura de eventos | 2026-12-04 17:25:05 |

Hay 36 tokens Sanctum: 35 `supervision-pwa` y 1 `integration: SECRETARIA DE EDUCACION`. Manuales PDF: API Key e Integración. OpenAPI del Observatorio en `/api/observatory/openapi.json`.

Archivos clave:

- `app/Http/Controllers/Platform/ApiIntegrationController.php`
- `app/Http/Controllers/Company/ApiIntegrationController.php`
- `app/Services/Platform/ManageApiIntegrationKeysService.php`
- `app/Support/Api/ApiAbilities.php`
- `app/Models/ApiIntegrationKey.php`
- `app/Http/Middleware/EnsureApiKeyAbility.php`
- `routes/api.php`
- `resources/views/modules/admin/companies/integrations.blade.php`
- `resources/views/modules/admin/companies/manuals/`
- Tablas `api_integration_keys`, `personal_access_tokens`

Destino:

| Pieza | Destino |
|---|---|
| Keys, tokens, abilities, usuarios de integración, manuales | Conservar intactos en Zentra |
| Pantalla de plataforma | Pasa a WCodex: administración, alta y entrega |
| Pantalla de empresa | Queda en Zentra como solicitud y, si WCodex lo habilita, consulta de la key |
| Copia de hashes o secretos a la base `wcodex` | Descartar |
| Regenerar o revocar desde WCodex sin llamar a Zentra | Descartar |
| Tokens de la app de supervisión | Permanecen en Zentra; no son API de integración |
| Webhook Meta y login de app/residente | Permanecen en Zentra |

### Requisito: solicitud y entrega de APIs desde WCodex

Sin cambios de código en este corte. Queda como requisito del panel.

Hoy el administrador de Zentra entra a `/ajustes/integraciones` y crea la key en el acto. El secreto se muestra una sola vez en Zentra. El superadmin de plataforma hace lo mismo en `/admin/companies/{id}/integraciones`. WCodex no recibe esa solicitud y no administra las keys.

Flujo requerido:

1. El administrador de Zentra entra a Ajustes, Integraciones.
2. Llena el formulario de API: nombre, usuario existente o externo, clientes visibles, permisos de Observatorio y Portería, vencimiento. Puede enviarlo como solicitud y esperar, o pedir crear la API.
3. Ese mensaje o solicitud llega a WCodex, ligado al cliente alineado y a la empresa Zentra.
4. El administrador de WCodex revisa la solicitud y es quien crea la API de ese cliente de Zentra. La creación real sigue ocurriendo en Zentra, llamada desde WCodex, para no mover tokens ni hashes.
5. WCodex entrega la API por el mismo canal de la solicitud, o habilita al administrador de Zentra para verla en su panel e integrar su software.
6. El secreto en claro se muestra una sola vez, en el canal de entrega o en la vista habilitada de Zentra. Después solo queda el hint.
7. Revocar y regenerar también salen de WCodex. Zentra no emite una key nueva por su cuenta.
8. Las keys actuales de SJ, incluida `SECRETARIA DE EDUCACION`, siguen vivas. El cambio de flujo no las regenera ni las revoca.

Estados de la solicitud: enviada, en revisión, creada, entregada, visible en Zentra, rechazada.

Campos de la solicitud, tomados del formulario actual de Zentra:

| Campo | Uso |
|---|---|
| Cliente WCodex y empresa Zentra | a quién pertenece |
| Nombre de la key | ejemplo: Secretaría de Educación |
| Usuario existente o externo nuevo | identidad de la integración |
| Clientes visibles | alcance del observatorio |
| Permisos por módulo | Observatorio y Portería |
| Vencimiento | opcional |
| Canal de entrega | mismo canal o visibilidad en Zentra |

WCodex necesita una bandeja de solicitudes de API por cliente. Zentra necesita que Ajustes envíe la solicitud y muestre el estado. La pantalla de plataforma de Zentra deja de ser el sitio donde se administra la API.

## Mapa completo de módulos

| Módulo | Función | Archivos clave | Destino |
|---|---|---|---|
| Resumen | Indicadores y mapa de empresas y clientes | `DashboardController`, `PlatformDashboardService`, `dashboard.blade.php` | Adaptar a Inicio WCodex, multi-producto |
| Descargas | PWA y APK de supervisión | `DownloadsController`, `downloads/index.blade.php` | Adaptar por producto; el APK de Zentra se queda como descarga de ese producto |
| Planes | Catálogo, matrices, alzas, alcance de reprecio | `PricingController`, `PriceCalculator`, `pricing/edit.blade.php` | Adaptar; Planes WCodex deja de ser un alta simple |
| Comercial | Propuesta, cotización, presentación | `CommercialController`, `commercial/*.blade.php` | Adaptar textos y marca a WCodex; conservar PDF/PPTX |
| Empresas · listado | KPI y fichas | `CompanyController::index`, `companies/index.blade.php` | Adaptar sobre Clientes + Licencias |
| Empresas · alta | Tenant, plan, geo, primer admin | ver sección 1 | Ficha WCodex + aprovisionamiento Zentra |
| Empresas · ficha | Plan, cupos, valor, pagos, corte | `CompanyController::show`, `companies/show.blade.php` | Adaptar a detalle de licencia |
| Empresas · perfil | Datos fiscales, logo, NIT inmutable | `editProfile`, `profile.blade.php` | Adaptar a Clientes |
| Empresas · historial | Pagos, facturas, evidencias | `historial`, `historial.blade.php` | Adaptar |
| Empresas · cupos | Cupos extra, puestos, solicitudes | `CompanyQuotaController`, `quotas*.blade.php` | Conservar operación en Zentra; WCodex consulta y aprueba después |
| Empresas · plan | Aplicar, ampliar, programar, supervisión | `applyPlan`, `expandProduct`, `schedulePackageChange` | Adaptar a Licencias |
| Empresas · precio pactado | Bloqueo y nota | `updatePriceLock`, `price-lock-modal` | Adaptar |
| Empresas · corte | Corte, reactivar, archivar, cancelar | ver sección 3 | Adaptar |
| Empresas · soporte | Entrar y salir del tenant | `EnterCompanyAsSupportService` | Conservar para Zentra; Arzen/Nápoles/Forjatech siguen con SSO |
| Empresas · pagos | Manual desde ficha | `storeManualPayment` | Adaptar |
| Empresas · API | Keys de integración | ver sección 5 | Administrar desde WCodex; tokens siguen en Zentra |
| Empresas · liberar cliente | Retira conjunto y libera cupo | `DashboardController::releaseClient` | Descartar de WCodex; operación de tenant |
| Usuarios | Staff y usuarios de producto | `UserController`, `users/*.blade.php` | Adaptar staff a `staff_users`; usuarios de producto siguen en cada sistema |
| Documentos · hub | Normativa, TRD, expedientes | `DocumentController`, `documents/*.blade.php` | Adaptar |
| Documentos · normativa | 20 contratos, T&C, privacidad, menores, procedimiento | `LegalCorpusVersion`, `normativa*.blade.php` | Adaptar corpus WCodex |
| Documentos · TRD | 5 series | `trd.blade.php` | Conservar y adaptar |
| Documentos · expedientes | Aceptación, evidencias, pagos | `expediente*.blade.php` | Adaptar por cliente comercial |
| Ajustes · tipos de documento | 7 tipos de identidad | `IdentityDocumentTypeController` | Adaptar a Catálogos |
| Ajustes · radio de revisión | Radios de supervisión | `ReviewRadiusController` | Descartar de WCodex; permanece en Zentra |
| Facturación de empresa | Checkout, membresía, cupos | `BillingController`, `company/billing` | Permanece en Zentra |
| Checkout pasarela | Aprobar o rechazar pago local | `CheckoutController`, `billing.php` | Adaptar el contrato; el simulador puede vivir en WCodex |
| Contratación pública | Planes, datos, legal, pago | `SignupController`, `public.php` | Permanece en Zentra mientras el alta pública sea de ese producto |
| API HTTP | Observatorio, portería, supervisión | `routes/api.php` | Permanece en Zentra |
| Catálogos de empresa | Cargos, estructuras, observatorio | paneles `/ajustes` de empresa | Descartar de WCodex |
| Paneles empresa, portería, cliente, residente | Operación del tenant | `config/access.php` navigation company/access/client | Descartar de WCodex |

## Catálogos, legal, usuarios

Siguen vigentes las decisiones anteriores.

Catálogos de plataforma para WCodex: 7 tipos de identidad; unidades de acceso, indexación, observatorio, supervisión y hardware; tipos documentales de supervisión. Catálogos de empresa se quedan en Zentra.

Documentación legal: 20 contratos, términos 1.0, privacidad 1.0, procedimiento 1.0, menores 1.0, TRD de 5 series. `platform_documents` vacío. Publicar una versión no borra la anterior.

Usuarios: no se importan las 72 cuentas de Zentra como staff WCodex. Se toma el modelo de permisos de plataforma (`platform.dashboard`, `platform.companies.*`, `platform.users.*`, `platform.documents.*`, `platform.settings.manage`).

## Qué hay que descartar del panel WCodex

Descartar significa no llevarlo al panel de soporte, no borrarlo de Zentra:

- Datos operativos de SJ, 105 clientes, 72 usuarios, tokens y keys
- Paneles de empresa, portería, cliente y residente
- Radio de revisión y catálogos internos de Zentra
- Liberar conjunto / cupo operativo
- Marca, APK y SKU exclusivos cuando el módulo ya es multi-producto
- Semilla de cargos al crear el primer admin

## Plan de adaptación, alineación y limpieza local

1. Dejar este inventario como base. No tocar producción.
2. Adaptar primero a WCodex: catálogos, pagos, licencias, valor, cortes, documentos y administración de API de Zentra, con solicitud desde Ajustes de Zentra y entrega desde WCodex.
3. Unificar la vista de productos y clientes. WCodex queda como panel general de Zentra, Arzen y Forjatech.
4. Aplicar la alineación de ficha: `customers` enlazado a `company_settings`, `security_companies` y `shop_settings`. Un cambio en el producto actualiza WCodex; un cambio en WCodex actualiza el producto.
5. Ampliar el esquema local de `wcodex` con catálogos, pagos, documentos, TRD, expedientes, permisos, ciclo de licencia y valor contratado. Solo en Laragon.
6. Sembrar catálogos y corpus desde la lectura de Zentra, sin usuarios, censo, pagos ni keys de SJ.
7. Añadir el aprovisionamiento por producto al crear licencia.
8. Ampliar Personal a permisos por módulo.
9. Verificar en `http://127.0.0.1:8091` la vista unificada y la alineación de ficha.
10. Limpiar el panel de Zentra solo después de que WCodex ya cubra esos módulos. La limpieza no borra API, tokens ni operación del tenant.
11. Recién después, y con orden explícita, desplegar código. Las migraciones de producción quedan fuera hasta otra orden.

## Estado de WCodex local al cierre de este inventario

El inventario de arriba describe el punto de partida. El estado posterior quedó en `panel/docs/sesion-unificacion-wcodex.md`.

WCodex local ya es el panel general. El menú unificado incluye Inicio, Productos, Empresas, Licencias, Subdominios, Soporte, Planes, Comercial, Pagos, APIs, Documentos, Usuarios, Descargas y Ajustes. Clientes se fusionó en Empresas, Planes comerciales en Planes, y Personal en Usuarios. La ficha se sincroniza en ambos sentidos con Zentra, Arzen y Forjatech. El código del producto se escribe `zentra`.
