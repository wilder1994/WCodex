# Panel WCodex

Aplicación PHP del panel. `panel.php` carga entorno, sesión, landing, ayudas y el módulo de soporte.

## Archivos

- `panel.php`: login, layout, módulos comerciales y reserva de subdominios.
- `landing.php`: portada pública.
- `help.php`: ayudas contextuales por módulo.
- `installations.php`: lectura de subdominios reservados y snapshot de cliente/licencia.
- `support.php`: pantalla **Soporte**, licencia y emisión del token SSO.
- `docs/automatizacion-subdominios.md`: análisis de DNS, Nginx, certificados y CloudPanel.

## Interfaz

Las vistas autenticadas usan `body.page-panel`. Inicio añade `page-dashboard`. Formularios y detalles van en grilla de 2 o 3 columnas. Las acciones de fila son texto café con ícono.

El pie fijo dice **WCodex Innovation Software Solution**, con altura mínima de 36 px.

Cada módulo autenticado tiene el botón **Ayuda**, con panel lateral al estilo de Arzen.

## Subdominios

`page_subdominios` valida el slug, arma el host y consulta si `label` o `hostname` ya existen. Si existen, rechaza la reserva y no inserta.

En la base local de Laragon:

```sql
ALTER TABLE subdomains
  ADD UNIQUE KEY subdomains_label_unique (label),
  ADD UNIQUE KEY subdomains_hostname_unique (hostname);
```

Ese SQL no forma parte del despliegue al VPS.

## Soporte

- `installations.php`: arma el listado desde `subdomains`.
- `support.php`: detalle, licencia, avisos de SSO y token.

Solo un `superadmin` ve **Soporte**. **Abrir** usa el id del subdominio. Desde el detalle de Arzen, si el SSO está completo, puede guardar licencia y marca blanca o entrar con **Ingresar como soporte**. Si falta secreto, ruta o host, el detalle enumera lo que falta.

El token viaja a `/soporte/acceso/{token}` de la instalación. Dura 90 segundos y no se reutiliza. La URL de retorno apunta a `index.php?p=soporte&tenant={id}`.

No suba `.env` al repositorio. En el servidor el secreto `SUPPORT_SSO_SECRET` debe coincidir con `WCODEX_SSO_SECRET` de cada Arzen.
