# Automatización de subdominios

Análisis del alta de un host nuevo para soporte. La reserva actual del panel no publica el sitio.

## Estado actual

1. **Subdominios** guarda `label`, `hostname`, producto, cliente y presentación.
2. El slug y el host deben ser únicos. El panel rechaza el duplicado antes de insertar.
3. **Soporte** lista esas filas. **Abrir** entra al detalle del subdominio.
4. El ingreso SSO usa el host y la URL resueltos para esa instalación. En los slugs conocidos (`arzen`, `napoles`, `zentra`, `forjatech`) se usan las variables de entorno del panel.
5. La reserva no crea DNS, vhost de Nginx ni certificado.

## Infraestructura del VPS

- Panel: CloudPanel (`clpctl`), Nginx y PHP-FPM.
- DNS: nameservers `hyperion.dns-parking.com` y `atlas.dns-parking.com`.
- Certificados: Let’s Encrypt por host, con certbot.
- No hay DNS comodín ni certificado comodín.
- Cada sitio publicado, como `arzen.wcodex.cloud` o `napoles.wcodex.cloud`, tiene su propio `server_name` y su propio certificado.

Un comodín `*.wcodex.cloud` no conviene: chocaría con los hosts de producto ya publicados.

## Qué falta para publicar un host

Un slug nuevo de marca blanca sigue pendiente de alta manual:

1. Registro DNS del host.
2. Sitio o vhost en CloudPanel/Nginx.
3. Certificado SSL de ese host.
4. Configuración SSO en Arzen, Nápoles o Forjatech: `WCODEX_SSO_SECRET`, `WCODEX_PANEL_URL` y la ruta `/soporte/acceso/{token}`.
5. En el panel: `SUPPORT_SSO_SECRET`, `WCODEX_PANEL_URL` y la base de producto accesible.

Si alguno de esos puntos falta, **Abrir** muestra el aviso en el detalle.

## Orden recomendado para automatizar

1. Unir subdominio, licencia e instalación real.
2. Mantener Soporte leyendo las reservas, y completar el enlace con la base de cada tenant.
3. Configurar y probar el SSO de Arzen, Nápoles y Forjatech antes de publicar hosts nuevos.
4. Separar caminos:
   - Instalación Arzen: sitio CloudPanel nuevo, registro DNS del slug y certificado por host.
   - Forjatech: comodín DNS, vhost que acepte `*.forjatech.wcodex.cloud` y certbot con desafío DNS-01.
5. Ejecutar DNS, vhost y certificado con un worker privilegiado. El formulario del panel no debe recargar Nginx.
6. Dejar la reserva en pendiente hasta que HTTPS responda. Recién entonces Soporte debe tratar ese host como publicado.

## Riesgos

- Publicar un host sin certificado deja el SSO y el login en HTTP o inaccesibles.
- Recargar Nginx desde el panel mezcla una acción comercial con privilegios de sistema.
- Un slug duplicado rompería el enrutado. Por eso la reserva rechaza slug y host repetidos.
- El despliegue de código no debe ejecutar migraciones ni alterar las bases.
