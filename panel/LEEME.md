# Panel WCodex

Aplicación PHP del panel. `panel.php` carga entorno, sesión, landing y el módulo de soporte.

## Soporte

- `installations.php`: catálogo de instalaciones y lectura de cliente/licencia.
- `support.php`: pantalla **Soporte**, alta/edición de licencia y emisión del token SSO.

Solo un `superadmin` ve **Soporte**. Desde el detalle de Arzen puede guardar licencia y marca blanca, o entrar a la instalación con **Ingresar como soporte**.

El token viaja a `/soporte/acceso/{token}` de la instalación. Dura 90 segundos y no se reutiliza. La URL de retorno apunta a `index.php?p=soporte&tenant={id}`.

No suba `.env` al repositorio. En el servidor el secreto `SUPPORT_SSO_SECRET` debe coincidir con `WCODEX_SSO_SECRET` de cada Arzen.
