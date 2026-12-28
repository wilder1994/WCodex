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

## Constancia del 23 de diciembre de 2026

El modelo de cobro de Forjatech queda pendiente hasta que el proyecto Forjatech esté terminado. Eso incluye rangos, unidad de cobro y almacenamiento. No se hacen más cambios de Forjatech por ahora.

Arzen y Zentra se mantienen como quedaron en esta sesión:

- Arzen: despliegue proporcional por rango, con descuento de metal y, en anual, el 17%. Columna Empleados 1.000 / 2.000 / 3.500 / 3.500. Puestos por instalación 2 / 5 / 7 / 10. Empleados por puesto 3 / 5 / 7 / 10. Descuento 5% / 8% / 10% / 12%.
- Zentra: igual a su admin de planes.

Producción no se tocó.

## Constancia del 27 de diciembre de 2026

En Arzen, el dominio `arcen.wcodex.cloud` se mantiene tal cual por ahora. La empresa se llama SJ Seguridad Privada, pero el dominio no cambia.

Más adelante se evaluará renombrar el dominio a algo como `sjseguridad.wcodex.cloud`. Eso queda pendiente.

No se hace ningún cambio de dominio ahora. Esta constancia no autoriza DNS, vhost, certificado ni redirección.

## Cierre local del 27 de diciembre de 2026

Estos ajustes quedaron en el código local del panel:

- **Empresas.** Grilla compacta: Empresa con NIT, Paquete, Contratado, Estado y Gestionar en texto café.
- **Soporte.** El menú ya no abre un listado. Desde la ficha se entra de inmediato a la empresa. Si la instalación está mal configurada, el aviso enumera cada falla y pide contactar al administrador.
- **Comercial.** Propuesta, cotización y presentación quedan alineadas con Centra, Arzen y Forjatech. La cotización admite uno, dos o los tres productos. Vista previa abre el PDF en un modal.
- **APIs.** Misma estructura que Integraciones API de Centra: manuales, Nueva API, grilla, generar, regenerar, revocar y Ver API con copiar. En HTTP local el copiado tiene respaldo.
- **Documentos.** Módulo nativo. El header muestra Normativa, TRD y Expedientes. Los KPIs van en una fila y los accesos rápidos, también en una fila, cubren Centra, Arzen y Forjatech. Normativa, TRD y expediente replican campos, listados y acciones de Centra.

El cobro de Forjatech sigue pendiente. El dominio `arcen.wcodex.cloud` no cambia.

## Bienvenida, planes públicos y carrusel del 27 de diciembre de 2026

La bienvenida pública quedó compacta: carrusel arriba, bloque **Cómo empezar** y siete mini tarjetas en una fila (Acceso, Supervisión, Observatorio, Indexación, Armerías, Armamento y Control de armamento) con ícono y **Conoce más**. Los planes ya no van embebidos en esa vista. **Conoce más** abre `?p=planes-producto&producto=...` con los niveles Bronce, Plata, Oro y Platino del catálogo existente.

Ajustes tiene tres pestañas: General, Tipos de documentos y Carrusel. Carrusel muestra tarjetas con vista previa, Editar y Quitar, más Volver en dorado y Crear. Crear y Editar abren un modal con dropzone: clic abre el explorador, arrastrar y soltar funciona, y el selector nativo no queda visible. Las diapositivas viven en `landing_carousel_slides`. La ayuda recomienda video 16:9, 1920 × 1080 px o 1280 × 720 px, porque el carrusel usa ancho completo, mitad del alto y recorte `cover`.

## Favicon, aislamiento de login y soporte del 27 de diciembre de 2026

WCodex tiene favicon propio en `htdocs/favicon.ico` y `htdocs/favicon.svg`. Las páginas públicas y el panel dejan de usar el favicon de Zentra.

El login queda aislado por subdominio. Zentra autentica solo usuarios de Zentra. WCodex autentica solo `staff_users`. El súper admin que entra por Zentra permanece en Zentra. La ruta `/admin` ya no redirige a `wcodex.cloud`. La URL intended de otro host se descarta. Las cookies de sesión quedan ligadas al host.

Decisión de soporte: el personal de WCodex no inicia sesión en Zentra para dar soporte. Entra a WCodex, abre la ficha y usa el módulo de soporte con elevación de súper admin en la instalación. No se implementa login cruzado entre subdominios.
