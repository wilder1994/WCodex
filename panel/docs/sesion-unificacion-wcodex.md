# Unificación del panel WCodex

Cierre local del 21 de diciembre de 2026. WCodex es el panel general. El panel que era de Zentra quedó dentro de WCodex. Arzen y Forjatech siguen como productos.

Este documento describe el código local. No describe un cambio de base de datos de producción.

## Menú

El menú lateral es uno solo: Inicio, Productos, Empresas, Licencias, Subdominios, Soporte, Planes, Comercial, Pagos, APIs, Documentos, Usuarios, Descargas, Ajustes, y las instalaciones Arzen, Nápoles y Forjatech.

La flecha del borde izquierdo oculta o muestra ese menú. El contenido principal se expande cuando el menú está oculto.

## Fusiones

- Clientes y Empresas quedaron en **Empresas**. La grilla es una sola: empresas de seguridad y fichas de Arzen, Forjatech y el panel.
- Planes y Planes comerciales quedaron en **Planes**. El catálogo de plataforma va arriba. Los planes que se asignan en Licencias van debajo.
- Usuarios y Personal quedaron en **Usuarios**. Las cuentas de las empresas van arriba. Acceso al panel va debajo.

En Arzen y Forjatech, **Clientes** sigue siendo el cliente operativo de la empresa o del taller. La ficha de la compañía sigue en Datos de la empresa o en Configuración.

## Ficha y sincronización

La ficha canónica vive en `customers` de WCodex y se enlaza con:

- Zentra: `zentra.security_companies`
- Arzen y Nápoles: `company_settings`
- Forjatech: `shop_settings`

Un guardado en WCodex actualiza el producto enlazado. Un guardado en el producto actualiza WCodex. No hay botón manual de sincronización. Una pestaña ya abierta no se refresca sola: hay que recargarla.

Gestionar abre Resumen, Perfil y ubicación, Expediente, Historial e Integraciones API. En una empresa de seguridad, **Soporte** entra al panel de esa empresa. **Salir al panel plataforma** cierra esa sesión de soporte y vuelve a la ficha.

## Interfaz

- El encabezado ya no muestra la hamburguesa. El control real es la flecha de colapso.
- Empresas muestra dos tarjetas en una fila: Riesgo comercial y Total empresas. La tarjeta de Clientes se retiró.
- El código del producto se escribe `zentra`, con Z. Si una base ya guardó `centra`, el panel lo muestra como `zentra` y no reescribe esa fila.

## Ayudas

Cada sección principal muestra el botón **Ayuda** pegado al borde derecho. Al pulsarlo se abre el panel lateral con el orden de uso, los campos y las restricciones de esa vista. El catálogo está en `panel/help.php`.

Secciones con ayuda: Inicio, Productos, Empresas, Planes, Comercial, Pagos, APIs, Documentos, Usuarios, Ajustes, Soporte, Licencias y Subdominios.

## Límites locales que siguen

- Licencias no lista talleres de Forjatech en Windows porque la consulta local no puede ejecutar el comando del servidor.
- La base local de Nápoles no existe, así que esa instalación muestra base no disponible.
