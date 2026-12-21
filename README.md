# WCodex

Panel corporativo de WCodex (`wcodex.cloud`) y landing pública.

## Estructura

- `htdocs/`: entrada pública. En local, `index.php` carga `panel/panel.php`. `router.php` sirve el panel con `php -S`.
- `panel/`: aplicación del panel (login de staff, productos, clientes, licencias comerciales, subdominios, personal y soporte).
- `panel/.env`: configuración local o del servidor. No se versiona.

## Soporte centralizado

El módulo **Soporte** es solo para `superadmin`. Lista las instalaciones (Arzen, Nápoles, Zentra/Centra, Forjatech), muestra cliente y licencia, y permite actualizar licencia y marca blanca cuando el producto lo admite.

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
4. Arzen valida el token, inicia la sesión de soporte y muestra **Volver a WCodex**.

El ingreso automático está habilitado para instalaciones Arzen. Las demás se consultan desde el mismo listado.

## Variables del panel

- `DB_*`: base `wcodex` del panel.
- `READ_DB_*` / `PRODUCT_DB_*`: lectura y escritura de las bases de producto.
- `SUPPORT_SSO_SECRET`: secreto compartido con `WCODEX_SSO_SECRET` de Arzen.
- `WCODEX_PANEL_URL`: URL pública del panel, usada en el retorno SSO.
- `ARZEN_*`, `NAPOLES_*`, `ZENTRA_*`, `FORJATECH_*`: host, URL y base de cada instalación.

## Local

```text
php -S 127.0.0.1:8091 router.php
```

Ejecutar desde `htdocs/`. El `.env` local usa HTTP y cookie de sesión sin `secure`.
