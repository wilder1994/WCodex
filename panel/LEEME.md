# Panel WCodex

Aplicación PHP del panel. `panel.php` carga entorno, sesión, landing, ayudas y el módulo de soporte.

## Archivos

- `panel.php`: login, layout, módulos comerciales y reserva de subdominios.
- `landing.php`: portada pública con carrusel, texto de cómo empezar y mini tarjetas de producto.
- `landing-carousel.php`: diapositivas editables, dropzone y pestaña Carrusel de Ajustes.
- `public-plans.php`: páginas públicas de planes por producto, con niveles Bronce, Plata, Oro y Platino.
- `sql/local-landing-carousel.sql`: tabla `landing_carousel_slides`.
- `help.php`: ayudas contextuales por módulo. El botón Ayuda sale por el borde derecho. La ayuda de Ajustes incluye la medida recomendada de video 16:9.
- `zentra-console.php`: panel unificado y grilla compacta de Empresas.
- `sync.php`: sincronización bidireccional de la ficha.
- `apis.php`: manuales, alta, grilla, generar, regenerar, revocar y Ver API con copiar.
- `documentos.php`: Normativa, TRD, expedientes y documentos de Arzen y Forjatech.
- `comercial.php` y `comercial-pdf.php`: propuesta, cotización y presentación de los tres productos.
- `company-ficha.php`, `company-docs.php`, `company-plan.php`: ficha, expediente y plan.
- `staff-users.php`: usuarios del panel.
- `docs/sesion-unificacion-wcodex.md`: cierre de la unificación.
- `installations.php`: lectura de subdominios reservados y snapshot de cliente/licencia.
- `support.php`: ingreso desde la ficha, diagnóstico amigable y token SSO.
- `docs/automatizacion-subdominios.md`: análisis de DNS, Nginx, certificados y CloudPanel.

## Interfaz

Las vistas autenticadas usan `body.page-panel`. Inicio añade `page-dashboard`. Formularios y detalles van en grilla de 2 o 3 columnas. Las acciones de fila son texto café con ícono.

El pie fijo dice **WCodex Innovation Software Solution**, con altura mínima de 36 px.

Cada sección principal tiene el botón **Ayuda** en el borde derecho, con panel lateral.

## Bienvenida, planes públicos y Ajustes

La bienvenida lee el carrusel desde `landing_carousel_slides`. Las mini tarjetas abren `?p=planes-producto&producto=...`. Ajustes muestra las pestañas General, Tipos de documentos y Carrusel. En Carrusel, Crear y Editar usan un dropzone sin selector nativo visible.

## Subdominios

`page_subdominios` valida el slug, arma el host y consulta si `label` o `hostname` ya existen. Si existen, rechaza la reserva y no inserta.

En la base local de Laragon:

```sql
ALTER TABLE subdomains
  ADD UNIQUE KEY subdomains_label_unique (label),
  ADD UNIQUE KEY subdomains_hostname_unique (hostname);
```

Ese SQL no forma parte del despliegue al VPS.

## Empresas, Comercial, APIs y Documentos

Empresas muestra Empresa y NIT, Paquete, Contratado, Estado y Gestionar.

Comercial cubre Centra, Arzen y Forjatech en propuesta, cotización y presentación.

APIs sigue la estructura de Centra: manuales, Nueva API, grilla, generar, regenerar, revocar y Ver API con copiar.

Documentos es nativo. El header lleva Normativa, TRD y Expedientes. Los KPIs van en una fila y los accesos rápidos, también en una fila, cubren Centra, Arzen y Forjatech.

## Favicon, login y soporte

El favicon de WCodex está en `htdocs/favicon.ico` y `htdocs/favicon.svg`. Landing, planes públicos, login, ayudas y panel lo declaran en el `<head>`. `zentra-console.php` quita el favicon de Zentra del HTML reescrito y pone el de WCodex.

El login de WCodex solo acepta `staff_users`. El login de Zentra solo acepta usuarios de Zentra. Un usuario de WCodex no entra por Zentra. El súper admin de Zentra se queda en Zentra. Las cookies de sesión no usan el dominio padre.

El soporte se hace desde WCodex, con el login de WCodex. En la ficha, Soporte entra a la instalación con elevación de súper admin. No se habilita un login de soporte de WCodex dentro de Zentra.

## Soporte

- `support.php`: ingreso desde la ficha, diagnóstico amigable y token SSO.

**Soporte** ya no es un módulo del menú. En la ficha, el enlace entra de inmediato a esa empresa. Si falta secreto, ruta o host, el aviso enumera cada falla y pide contactar al administrador. No muestra códigos ni trazas.

El token viaja a `/soporte/acceso/{token}` de la instalación. Dura 90 segundos y no se reutiliza. La URL de retorno vuelve a la ficha de la empresa.

No suba `.env` al repositorio. En el servidor el secreto `SUPPORT_SSO_SECRET` debe coincidir con `WCODEX_SSO_SECRET` de Arzen, Nápoles y Forjatech.
