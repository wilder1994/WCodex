# WCodex

Panel corporativo de WCodex (`wcodex.cloud`) y landing pública.

## Estructura

- `htdocs/`: entrada pública. En local, `index.php` carga `panel/panel.php`. `router.php` sirve el panel con `php -S`.
- `panel/`: aplicación del panel (login de staff, productos, empresas, licencias, subdominios, usuarios y soporte).
- `panel/zentra-console.php`: sirve el panel unificado y reescribe las vistas de plataforma.
- `panel/sync.php`: sincroniza la ficha de empresa con Zentra, Arzen, Nápoles y Forjatech.
- `panel/docs/sesion-unificacion-wcodex.md`: cierre de la unificación, las fusiones y la interfaz.
- `panel/.env`: configuración local o del servidor. No se versiona.
- `panel/help.php`: ayudas contextuales de cada módulo autenticado.
- `panel/docs/`: notas operativas del panel.

## Interfaz del panel

Las vistas autenticadas usan densidad compacta: cabecera más baja, tablas con menos padding, formularios y detalles en grilla de 2 o 3 columnas, y acciones de texto café con ícono (`Enlazar`, `Abrir`). Se conservan los colores WCodex (`--ink`, `--paper`, `--line`, `--gold`).

El pie es fijo, con una sola línea: **WCodex Innovation Software Solution**. En el panel autenticado usa `.panel-foot`; en la landing, `.dock`. Ambos tienen `min-height: 36px` y el cuerpo deja espacio inferior para no tapar el contenido.

La landing pública mantiene su propio estilo. El menú autenticado es uno solo: Inicio, Productos, Empresas, Licencias, Subdominios, Soporte, Planes, Comercial, Pagos, APIs, Documentos, Usuarios, Descargas y Ajustes. La flecha del borde izquierdo oculta el menú.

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

El módulo **Soporte** es solo para `superadmin`. Lista las instalaciones desde la tabla `subdomains`, no desde un catálogo fijo de cuatro entradas. Cada fila muestra el host reservado, el producto, el cliente y la licencia leída en la base de producto cuando está disponible.

**Abrir** entra al detalle de esa fila (`index.php?p=soporte&tenant={id}`), donde `{id}` es el identificador del subdominio.

Los slugs conocidos (`arzen`, `napoles`, `zentra`, `forjatech`) resuelven host, URL y base con `ARZEN_*`, `NAPOLES_*`, `ZENTRA_*` y `FORJATECH_*`. Un slug nuevo usa el hostname reservado y, en local, HTTP.

### Qué se movió desde Arzen

- Consulta de cliente y licencia de cada instalación Arzen.
- Cambio de estado, vencimientos, notas y marca blanca.
- Ingreso de soporte a la instalación. Arzen ya no tiene pantalla ni login de soporte.

### Licencia y marca blanca

En el detalle de una instalación Arzen el superadministrador edita estado (`trial`, `active`, `suspended`, `expired`), fechas, etiqueta, notas y **Marca blanca habilitada**. El panel escribe esos campos en la tabla `licenses` de la base de esa instalación. Forjatech admite estado y vencimiento del tenant. Zentra se consulta; su licencia sigue en el producto.

### SSO de soporte con token firmado

1. El superadministrador pulsa **Ingresar como soporte**.
2. El panel firma un token HMAC-SHA256 con `SUPPORT_SSO_SECRET`. El payload incluye emisor, audiencia, host, staff, URL de retorno, vigencia de 90 segundos y un `jti` de un solo uso.
3. El navegador abre `{url_instalacion}/soporte/acceso/{token}`.
4. La instalación valida el token, inicia la sesión de soporte y muestra **Volver a WCodex**.

El ingreso automático está habilitado para Arzen, Nápoles y Forjatech. Si falta `SUPPORT_SSO_SECRET`, `WCODEX_SSO_SECRET`, la URL del panel, el host no responde o no existe la ruta `/soporte/acceso`, **Abrir** muestra en el detalle qué falta. Zentra se consulta desde el mismo listado; su detalle indica que el SSO no aplica a ese producto.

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
