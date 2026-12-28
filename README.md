# WCodex

Panel corporativo de WCodex (`wcodex.cloud`) y landing pública.

## Estructura

- `htdocs/`: entrada pública. En local, `index.php` carga `panel/panel.php`. `router.php` sirve el panel con `php -S`. El favicon propio es `htdocs/favicon.ico` y `htdocs/favicon.svg`.
- `panel/`: aplicación del panel (login de staff, productos, empresas, licencias, subdominios, usuarios, comercial, APIs y documentos).
- `panel/zentra-console.php`: sirve el panel unificado y reescribe las vistas de plataforma.
- `panel/sync.php`: sincroniza la ficha de empresa con Zentra, Arzen, Nápoles y Forjatech.
- `panel/apis.php`: APIs de Centra, alineadas con el módulo de Integraciones API.
- `panel/documentos.php`: Documentos nativo de Normativa, TRD, expedientes y documentos de Arzen y Forjatech.
- `panel/comercial.php` y `panel/comercial-pdf.php`: propuesta, cotización y presentación de Centra, Arzen y Forjatech.
- `panel/company-ficha.php`, `panel/company-docs.php` y `panel/company-plan.php`: ficha, expediente y cambio de plan.
- `panel/staff-users.php`: usuarios del panel.
- `panel/support.php`: ingreso de soporte desde la ficha, con diagnóstico amigable.
- `panel/docs/sesion-unificacion-wcodex.md`: cierre de la unificación, las fusiones y la interfaz.
- `panel/.env`: configuración local o del servidor. No se versiona.
- `panel/help.php`: ayudas contextuales de cada módulo autenticado.
- `panel/landing.php`: bienvenida pública con carrusel y tarjetas de producto.
- `panel/landing-carousel.php`: diapositivas del carrusel, persistencia y Ajustes.
- `panel/public-plans.php`: páginas públicas de planes por producto.
- `panel/sql/local-landing-carousel.sql`: tabla `landing_carousel_slides`.
- `htdocs/js/platform-map.js`: mapa de Google del resumen de plataforma.
- `panel/docs/`: notas operativas del panel.

## Interfaz del panel

Las vistas autenticadas usan densidad compacta: cabecera más baja, tablas con menos padding, formularios y detalles en grilla de 2 o 3 columnas, y acciones de texto café con ícono (`Enlazar`, `Abrir`). Se conservan los colores WCodex (`--ink`, `--paper`, `--line`, `--gold`).

El pie es fijo, con una sola línea: **WCodex Innovation Software Solution**. En el panel autenticado usa `.panel-foot`; en la landing, `.dock`. Ambos tienen `min-height: 36px` y el cuerpo deja espacio inferior para no tapar el contenido.

La landing pública mantiene su propio estilo. El menú autenticado es uno solo: Inicio, Productos, Empresas, Licencias, Subdominios, Planes, Comercial, Pagos, APIs, Documentos, Usuarios, Descargas y Ajustes. La flecha del borde izquierdo oculta el menú. Soporte ya no es un destino del menú: se entra desde la ficha de la empresa.

## Bienvenida y planes públicos

La bienvenida (`/` o `?p=inicio`) muestra el carrusel arriba. Debajo va el bloque **Cómo empezar** con el texto introductorio y siete mini tarjetas en una fila horizontal: Acceso, Supervisión, Observatorio, Indexación, Armerías, Armamento y Control de armamento. Cada tarjeta tiene ícono y **Conoce más**.

**Conoce más** abre la página pública del producto: `/index.php?p=planes-producto&producto=acceso|supervision|observatorio|indexacion|armerias|armamento|control`. Esas páginas muestran los niveles Bronce, Plata, Oro y Platino del catálogo ya guardado. Los planes ya no van embebidos en la bienvenida. El catálogo autenticado sigue en `?p=planes`.

El carrusel ocupa el ancho completo y la mitad del alto de la pantalla, con mínimo de 300 px. Las diapositivas se leen de `landing_carousel_slides`. El marco usa `object-fit: cover`. Para video se recomienda 16:9, ideal 1920 × 1080 px o 1280 × 720 px, con el contenido importante al centro.

## Ajustes

Ajustes tiene tres pestañas: General, Tipos de documentos y Carrusel. General y Tipos de documentos conservan el radio de revistas y el catálogo de tipos. Debajo del encabezado están **Volver** en dorado y **Crear**.

Carrusel lista tarjetas con vista previa, **Editar** y **Quitar**. Crear y Editar abren un modal. El archivo se sube con un dropzone: el clic abre el explorador, se puede arrastrar y soltar, y el selector nativo no queda visible. Las diapositivas se guardan en base de datos. En local la tabla está en `panel/sql/local-landing-carousel.sql`. Los archivos nuevos quedan en `media/carousel/`.

## Empresas

La grilla es compacta. Columnas: Empresa con NIT, Paquete, Contratado, Estado y Gestionar. Gestionar es texto café, sin botón. Todas las empresas usan las mismas pestañas. Integraciones API solo aparece si la empresa tiene Centra.

## Comercial

Comercial arma propuesta, cotización y presentación para Centra, Arzen y Forjatech. La propuesta pide fecha, ciudad, dirigido a, asunto, textos y presentador. La cotización permite uno, dos o los tres productos. Vista previa abre el PDF en un modal con cierre y descarga.

## APIs

APIs replica Integraciones API de Centra: manuales, Nueva API, grilla, generar, regenerar, revocar y Ver API. Ver API muestra la key completa y el icono de copiar. En HTTP local el copiado usa un respaldo cuando el navegador bloquea `navigator.clipboard`.

## Documentos

Documentos es nativo. El header conserva el título y, en la misma línea, Normativa, TRD y Expedientes. Debajo van los cuatro KPIs en una fila y, después, los accesos rápidos en una fila: Normativa, TRD y Expedientes comerciales de Centra, documentos de armas de Arzen y documentos de órdenes de Forjatech. Normativa lista globales y contratos por plan, con versión, vigencia, texto, hash y Editar / versionar. TRD muestra serie, subserie, retención, días, disposición y base legal. Expedientes lista suscriptores y abre el detalle con documentos legales y aceptación.

## Favicon, login y soporte

WCodex usa solo su favicon: `htdocs/favicon.ico` y `htdocs/favicon.svg`. La bienvenida, los planes públicos, el login y el panel autenticado apuntan a esos archivos. El HTML de Zentra que el panel reescribe también recibe el favicon de WCodex.

Cada subdominio autentica solo a sus usuarios. El login de Zentra consulta la base de Zentra. El login de WCodex consulta `staff_users`. Un correo de WCodex en el login de Zentra recibe credenciales inválidas. Tras autenticar, Zentra permanece en `zentra.wcodex.cloud` (`/admin/dashboard` para el súper admin). Las cookies de sesión son del host actual, sin dominio padre `.wcodex.cloud`.

El personal de soporte entra a WCodex con el login de WCodex. Desde la ficha de la empresa abre el módulo de soporte, que eleva la sesión de súper admin en la instalación. No hay login cruzado de soporte en Zentra, Arzen ni Forjatech.

## Soporte

Soporte entra desde la ficha, sin pasar por un listado intermedio. Si la empresa está mal configurada, el aviso enumera cada falla y pide contactar al administrador. No muestra códigos ni trazas.

## Ayudas contextuales

Cada sección principal muestra el botón **Ayuda** pegado al borde derecho. Al abrirlo sale el panel lateral con el orden de uso, los campos y las restricciones. El catálogo vive en `panel/help.php`. En Subdominios incluye la unicidad del slug y del host, y el análisis de automatización de DNS, Nginx, certificados y CloudPanel.

## Subdominios

**Reservar subdominio** guarda `label`, `hostname`, producto, cliente y presentación. Forjatech arma `{label}.forjatech.wcodex.cloud`. Los demás productos arman `{label}.wcodex.cloud`.

Antes de insertar, el panel consulta si el slug o el host ya existen. Si existen, rechaza la reserva con un mensaje claro y no crea el duplicado. En la base local de Laragon también quedaron índices únicos:

```sql
ALTER TABLE subdomains
  ADD UNIQUE KEY subdomains_label_unique (label),
  ADD UNIQUE KEY subdomains_hostname_unique (hostname);
```

Ese `ALTER TABLE` se aplicó solo en la base local. El despliegue al VPS sube código y no ejecuta SQL.

La reserva no crea DNS, vhost ni certificado.

## Soporte centralizado

El ingreso de soporte sale de la ficha de la empresa. Ya no hay un listado intermedio en el menú. El SSO sigue firmando el token con `SUPPORT_SSO_SECRET`.

Los slugs conocidos (`arzen`, `napoles`, `zentra`, `forjatech`) resuelven host, URL y base con `ARZEN_*`, `NAPOLES_*`, `ZENTRA_*` y `FORJATECH_*`. Un slug nuevo usa el hostname reservado y, en local, HTTP.

### Qué se movió desde Arzen

- Consulta de cliente y licencia de cada instalación Arzen.
- Cambio de estado, vencimientos, notas y marca blanca.
- Ingreso de soporte a la instalación. Arzen ya no tiene pantalla ni login de soporte.

### Licencia y marca blanca

En el detalle de una instalación Arzen el superadministrador edita estado (`trial`, `active`, `suspended`, `expired`), fechas, etiqueta, notas y **Marca blanca habilitada**. El panel escribe esos campos en la tabla `licenses` de la base de esa instalación. Forjatech admite estado y vencimiento del tenant. Zentra se consulta; su licencia sigue en el producto.

### SSO de soporte con token firmado

1. Desde la ficha, el usuario pulsa **Soporte**.
2. El panel firma un token HMAC-SHA256 con `SUPPORT_SSO_SECRET`. El payload incluye emisor, audiencia, host, staff, URL de retorno, vigencia de 90 segundos y un `jti` de un solo uso.
3. El navegador abre `{url_instalacion}/soporte/acceso/{token}`.
4. La instalación valida el token, inicia la sesión de soporte y muestra **Volver a WCodex**.

El ingreso automático está habilitado para Centra, Arzen, Nápoles y Forjatech. Si falta configuración, el aviso enumera cada falla y pide contactar al administrador.

## Automatización de subdominios

Hoy la reserva solo escribe la fila. Publicar un host nuevo en el VPS sigue siendo manual:

- DNS: los nameservers son `hyperion.dns-parking.com` y `atlas.dns-parking.com`. No hay registro comodín.
- Nginx y CloudPanel: cada sitio publicado (`arzen.wcodex.cloud`, `napoles.wcodex.cloud`, etc.) tiene su propio `server_name`.
- Certificados: Let’s Encrypt por host, con certbot. No hay certificado comodín.
- Un comodín `*.wcodex.cloud` chocaría con los hosts de producto ya publicados.

Orden recomendado para automatizar:

1. Unir subdominio, licencia e instalación real.
2. Dejar Soporte leyendo esa asignación, como ya lee la tabla de subdominios.
3. Configurar y probar el SSO de Arzen, Nápoles y Forjatech antes de publicar hosts nuevos.
4. Separar caminos: sitio CloudPanel nuevo para una instalación Arzen; comodín solo para `*.forjatech.wcodex.cloud`.
5. Ejecutar DNS, vhost y certificado con un worker privilegiado. El formulario del panel no debe recargar Nginx.
6. Dejar la reserva pendiente hasta que HTTPS responda.

El detalle está en `panel/docs/automatizacion-subdominios.md`.

## Variables del panel

- `DB_*`: base `wcodex` del panel.
- `READ_DB_*` / `PRODUCT_DB_*`: lectura y escritura de las bases de producto.
- `SUPPORT_SSO_SECRET`: secreto compartido con `WCODEX_SSO_SECRET` de Arzen, Nápoles y Forjatech.
- `WCODEX_PANEL_URL`: URL pública del panel, usada en el retorno SSO.
- `ARZEN_*`, `NAPOLES_*`, `ZENTRA_*`, `FORJATECH_*`: host, URL y base de las instalaciones conocidas.

## Local

```text
php -S 127.0.0.1:8091 router.php
```

Ejecutar desde `htdocs/`. El `.env` local usa HTTP y cookie de sesión sin `secure`.
