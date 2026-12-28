<?php

declare(strict_types=1);

function panel_help_catalog(): array
{
    return [
        'dashboard' => [
            'title' => 'Cómo usar Inicio',
            'intro' => 'Inicio es el resumen del panel general de WCodex. Muestra la cartera, los planes y el estado comercial de las empresas.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Revise las cifras de empresas activas, cartera y facturación.',
                        'Use el menú lateral para entrar a Empresas, Planes, Comercial o Pagos.',
                        'La flecha del borde izquierdo oculta o muestra el menú. El botón Ayuda sale por el borde derecho.',
                    ],
                ],
                [
                    'title' => 'Qué muestra',
                    'steps' => [
                        'El resumen junta la operación comercial del panel unificado.',
                        'Empresas de Zentra, Arzen y Forjatech se administran en el módulo Empresas.',
                        'Los clientes operativos de una empresa de seguridad se consultan dentro de esa empresa, no como ficha del panel.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Inicio no crea empresas, licencias ni subdominios.',
                        'Si una instalación no responde, el detalle queda en su propio módulo.',
                    ],
                ],
            ],
        ],
        'productos' => [
            'title' => 'Cómo usar Productos',
            'intro' => 'Productos es el catálogo comercial del panel. Cada producto agrupa planes, licencias y subdominios.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Cree primero el producto. Después podrá crear planes y reservar subdominios para ese producto.',
                        'Complete Código y Nombre, y pulse Agregar producto.',
                        'Confirme que la fila aparece en la tabla inferior.',
                    ],
                ],
                [
                    'title' => 'Campos',
                    'steps' => [
                        'Código: identificador interno en minúsculas, de 2 a 32 caracteres. Use letras, números o guion. Ejemplos actuales: arzen, zentra, forjatech.',
                        'Nombre: nombre visible del producto en listados y formularios.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Si el código no cumple el formato, el panel no guarda el producto.',
                        'Esta vista no edita ni borra productos ya creados.',
                        'El código forjatech hace que un subdominio se arme como {label}.forjatech.wcodex.cloud.',
                    ],
                ],
            ],
        ],
        'planes' => [
            'title' => 'Cómo usar Planes',
            'intro' => 'Planes muestra la misma tabla de Zentra para cada producto: Plan, Rango, cantidad, puestos, descuento, valor por unidad, desde y estado.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Use Mensual o Anual para cambiar la periodicidad de todas las tablas.',
                        'Revise las filas Bronce, Plata, Oro y Platino de cada producto.',
                        'En Zentra la columna de cantidad es Empleados. En Arzen es Armas. En Forjatech es Talleres.',
                        'En Arzen y Forjatech cada fila muestra el despliegue inicial del rango y la administración. El despliegue se edita en la cotización y no se cobra en esta vista.',
                        'Rangos locales: Bronce 1–50, Plata 50–100, Oro 100–300 y Platino 500 o más. Por encima de 500 el despliegue se mantiene fijo.',
                        'El despliegue parte de 10 millones: Bronce 10%, Plata 20%, Oro 60% y Platino 100%. Luego aplica el descuento de metal 5%, 8%, 10% o 12%. En anual aplica además el 17% de Zentra.',
                        'Pulse Editar planes para actualizar nombre, tipo, duración y periodicidad de los planes locales.',
                        'Pulse Incremento anual si necesita subir el valor guardado de los planes locales.',
                    ],
                ],
                [
                    'title' => 'Columnas',
                    'steps' => [
                        'Plan: Bronce, Plata, Oro o Platino.',
                        'Rango: cantidad que cubre ese plan.',
                        'En Zentra, Empleados va después de Rango. En Arzen y Forjatech, Empleados también va después de Rango: Bronce 1.000, Plata 2.000, Oro 3.500 y Platino 3.500. Platino mantiene 3.500 aunque haya más de 500 armas o talleres.',
                        'Armas o Talleres: tope de ese rango en Arzen y Forjatech.',
                        'Puestos / instalación y Empleados / puesto: en Zentra, Arzen y Forjatech son Bronce 2 y 3, Plata 5 y 5, Oro 7 y 7, Platino 10 y 10.',
                        'Dto.: en todos los productos se muestra igual que en Arzen: Bronce −5%, Plata −8%, Oro −10% y Platino −12%.',
                        'Dto.: descuento del plan. Por unidad: valor de cada unidad. Desde: valor mínimo del rango. Estado: Disponible o No disponible.',
                        'En Arzen y Forjatech, Por unidad muestra la administración del ciclo y el despliegue del rango ya descontado.',
                        'Dto. muestra el descuento de metal del rango: Bronce 5%, Plata 8%, Oro 10% y Platino 12%.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Esta vista no muestra un formulario de nuevo plan.',
                        'Editar planes actualiza nombre, tipo, duración y periodicidad de los planes locales.',
                        'Un plan solo puede asignarse a licencias del mismo producto.',
                        'Los planes de Zentra / Centra se leen del catálogo comercial de ese producto.',
                    ],
                ],
            ],
        ],
        'empresas' => [
            'title' => 'Cómo usar Empresas',
            'intro' => 'Empresas reúne en una grilla compacta las compañías de Centra, Arzen y Forjatech. Cada fila muestra empresa y NIT, paquete, contratado, estado y Gestionar.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Cree la empresa antes de una licencia o un subdominio.',
                        'Use Crear empresa para el alta. En cada fila, Gestionar abre la ficha completa.',
                        'Al guardar una ficha enlazada, el producto queda con los mismos datos.',
                        'En Resumen, Ampliar cupo permite contratar Arzen o Forjatech si la empresa todavía no lo tiene.',
                    ],
                ],
                [
                    'title' => 'Campos',
                    'steps' => [
                        'Razón social: nombre legal. Es obligatorio.',
                        'Nombre comercial y NIT: opcionales.',
                        'Contacto y Correo: persona y correo de contacto. Son obligatorios.',
                        'Teléfono y Ciudad: opcionales.',
                        'Estado: Prospecto, Activo, Suspendido o Terminado.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'El correo se guarda en minúsculas.',
                        'La grilla muestra Empresa con el NIT, Paquete, Contratado, Estado y Gestionar.',
                        'Soporte, en la ficha, entra de inmediato al panel de esa empresa. Si la instalación está mal configurada, el aviso enumera cada falla y pide contactar al administrador.',
                        'Al guardar el perfil, la ficha enlazada del producto queda con los mismos datos.',
                        'Integraciones API solo aparece si la empresa tiene Centra contratado.',
                    ],
                ],
            ],
        ],
        'licencias' => [
            'title' => 'Cómo usar Licencias',
            'intro' => 'Licencias tiene dos altas distintas: abrir una marca blanca de Forjatech y registrar la licencia comercial del panel.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Cree producto, plan y empresa antes de registrar una licencia comercial.',
                        'Revise la tabla de talleres. Si Forjatech no responde, el aviso aparece en esa tabla.',
                        'Para un taller nuevo use Nueva marca blanca: subdominio, datos del taller, vigencia y administrador.',
                        'Para el contrato del panel use Registro comercial: empresa, plan, estado, fechas, precio y marca blanca.',
                    ],
                ],
                [
                    'title' => 'Campos de marca blanca',
                    'steps' => [
                        'Subdominio: slug del taller. El host previsto es {slug}.forjatech.wcodex.cloud.',
                        'Nombre del taller y Lema: identidad visible del taller.',
                        'Plan: Estándar o Taller.',
                        'Inicio y Vencimiento: vigencia de la licencia del taller.',
                        'Administrador, Correo y Clave inicial: primer usuario del taller.',
                    ],
                ],
                [
                    'title' => 'Campos del registro comercial',
                    'steps' => [
                        'Empresa y Plan: deben existir de antemano. El plan debe ser del producto contratado.',
                        'Estado: Prueba, Activa, En mora, Suspendida o Cancelada.',
                        'Inicio y Fin: vigencia comercial. Fin puede quedar vacío.',
                        'Precio pactado COP: valor acordado con la empresa.',
                        'Compró marca blanca: márquelo solo si la empresa pagó marca propia.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Abrir marca blanca llama al taller de Forjatech. Si el taller no responde, no se crea el host.',
                        'Reservar el nombre en Subdominios no publica DNS, Nginx ni certificado.',
                        'Forjatech se abre en forjatech.wcodex.cloud. La marca blanca usa {subdominio}.forjatech.wcodex.cloud.',
                    ],
                ],
            ],
        ],
        'subdominios' => [
            'title' => 'Cómo usar Subdominios',
            'intro' => 'Subdominios reserva el nombre público de una empresa. Hoy esa reserva solo guarda una fila en el panel.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Cree producto y empresa antes de reservar.',
                        'En Asignación escriba el Subdominio y elija Producto y Empresa.',
                        'En Presentación elija Nombre del producto o Marca blanca. Si es marca blanca, complete Nombre de marca.',
                        'Pulse Reservar subdominio y confirme el host en la tabla.',
                    ],
                ],
                [
                    'title' => 'Campos',
                    'steps' => [
                        'Subdominio: etiqueta en minúsculas. Puede llevar números y guiones. No puede empezar ni terminar en guion.',
                        'Producto: define el host. Forjatech usa {label}.forjatech.wcodex.cloud. Los demás usan {label}.wcodex.cloud.',
                        'Empresa: compañía comercial dueña de la reserva.',
                        'Presentación: product_name muestra el nombre del producto. white_label muestra la marca de la empresa.',
                        'Nombre de marca: obligatorio en la práctica cuando la presentación es marca blanca.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'No use estos slugs: www, app, admin, plataforma, soporte, localhost, forjatech.',
                        'Tampoco reserve nombres ya publicados: arzen, napoles, zentra, wcodexia, decowandy, indicadores.',
                        'El slug y el host deben ser únicos. Si ya existen, la reserva se rechaza.',
                        'La reserva no crea DNS, vhost de Nginx ni certificado SSL.',
                        'No hay una sección Enlace que una esta reserva con el tenant real. El enlace actual solo guarda source_links desde Inicio.',
                    ],
                ],
                [
                    'title' => 'Qué falta para publicar el host',
                    'steps' => [
                        'El VPS usa CloudPanel, Nginx y certificados Let’s Encrypt por host. No hay DNS comodín ni certificado comodín.',
                        'Hoy cada sitio publicado, como arzen.wcodex.cloud o napoles.wcodex.cloud, tiene su propio server_name y su propio certificado.',
                        'Un slug nuevo de marca blanca sigue pendiente de alta manual: registro DNS, vhost y SSL.',
                        'Un comodín *.wcodex.cloud no conviene: chocaría con los hosts de producto ya publicados.',
                    ],
                ],
                [
                    'title' => 'Orden recomendado para automatizar',
                    'steps' => [
                        'Primero complete el panel: slugs prohibidos y una asignación que una subdominio, licencia e instalación.',
                        'Soporte ya lee los subdominios reservados. Falta unir cada reserva con la instalación real.',
                        'Configure el SSO de Arzen, Nápoles y Forjatech y pruébelo antes de publicar hosts nuevos.',
                        'Separe los dos caminos: sitio CloudPanel nuevo para una instalación Arzen; comodín solo para *.forjatech.wcodex.cloud.',
                        'Para Forjatech: wildcard DNS, vhost que acepte esos hosts, y certbot con desafío DNS-01.',
                        'Para una instalación Arzen: API o clpctl de CloudPanel, registro DNS del slug y certificado por host.',
                        'Ejecute DNS, vhost y certificado con un worker privilegiado. El formulario del panel no debe recargar Nginx.',
                        'Deje la reserva en pendiente hasta que HTTPS responda. Recién entonces Soporte debe abrir ese host.',
                    ],
                ],
            ],
        ],
        'soporte' => [
            'title' => 'Cómo usar Soporte',
            'intro' => 'Soporte se abre desde la ficha de la empresa. El ingreso entra de inmediato al panel de esa empresa, sin un módulo intermedio.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra Empresas y pulse Gestionar en la empresa.',
                        'En la ficha, pulse Soporte. Entra de inmediato a esa empresa.',
                        'Al terminar, salga del modo soporte para volver a la ficha.',
                    ],
                ],
                [
                    'title' => 'Si no puede entrar',
                    'steps' => [
                        'El aviso lista cada falla de configuración, sin códigos ni detalle técnico.',
                        'Comuníquese con el administrador para corregir esas fallas.',
                    ],
                ],
            ],
        ],
        'usuarios' => [
            'title' => 'Cómo usar Usuarios',
            'intro' => 'Usuarios lista las cuentas que entran al panel de WCodex. Las cuentas de las empresas y de cada subdominio se quedan en su producto.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'El listado muestra solo usuarios del panel, tomados de las cuentas de acceso a WCodex.',
                        'Solo un superadministrador puede crear, editar o archivar esas cuentas.',
                        'Pulse Crear, complete los datos, asigne empresas y guarde.',
                        'Editar abre el mismo formulario. Ver historial muestra las acciones de esa cuenta.',
                        'Archivar deja la cuenta inactiva. No borra el historial.',
                    ],
                ],
                [
                    'title' => 'Campos',
                    'steps' => [
                        'Nombre completo, tipo y número de documento.',
                        'Correo personal: login del panel. Debe ser válido y único.',
                        'Correo de soporte: obligatorio para el rol Soporte.',
                        'Clave: mínimo 10 caracteres. En edición puede dejarse vacía.',
                        'Rol: Soporte, Ventas o Superadministrador.',
                        'Empresas asignadas: el usuario solo entra a esas empresas, salvo el superadministrador.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Solo un superadministrador puede crear cuentas de acceso al panel.',
                        'Soporte del panel no es el usuario oculto de una instalación Arzen.',
                        'Acceso al panel no desactiva ni edita cuentas existentes.',
                        'Si el correo ya existe, el panel rechaza el alta.',
                    ],
                ],
            ],
        ],
        'comercial' => [
            'title' => 'Cómo usar Comercial',
            'intro' => 'Comercial arma la propuesta, la cotización y la presentación de Centra, Arzen y Forjatech.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra Propuesta comercial, complete fecha, ciudad, dirigido a, asunto, textos y presentador, y descargue el PDF.',
                        'Abra Cotización, elija uno, dos o los tres productos, indique cantidades y descargue el PDF.',
                        'Abra Presentación comercial para las láminas del producto elegido.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Comercial no registra pagos. El cobro está en Pagos.',
                        'Los precios salen del catálogo de Planes.',
                        'Centra cotiza Accesos, Supervisión, Indexación y Observatorio. Arzen cotiza armas. Forjatech cotiza Estándar o Taller.',
                    ],
                ],
            ],
        ],
        'pagos' => [
            'title' => 'Cómo usar Pagos',
            'intro' => 'Pagos reúne los expedientes y el registro de cobros de las empresas.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra el expediente de la empresa.',
                        'Confirme que la aceptación contractual esté completa antes de registrar un pago.',
                        'Registre la consignación con referencia y soporte.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Un pago no se registra si el expediente contractual está incompleto.',
                        'El precio pactado de una empresa no cambia con el catálogo.',
                    ],
                ],
            ],
        ],
        'apis' => [
            'title' => 'Cómo usar APIs',
            'intro' => 'APIs administra las llaves de integración de cada empresa con Centra: manuales, alta, consulta, regeneración y revocación.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra el Manual de API Key o el Manual de Integración si necesita el detalle.',
                        'Pulse Nueva API, elija usuario y permisos, y cree la key.',
                        'Use Ver API y el icono de copiar cuando necesite volver a copiar la key.',
                        'Regenere si la key se perdió. Revoque cuando termine la integración.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Una llave revocada deja de autenticar.',
                        'El corte de servicio bloquea la API aunque la llave siga existiendo.',
                    ],
                ],
            ],
        ],
        'documentos' => [
            'title' => 'Cómo usar Documentos',
            'intro' => 'Documentos es el módulo nativo de WCodex. El header muestra Normativa, TRD y Expedientes. Debajo van los KPIs en una fila y los accesos rápidos de Centra, Arzen y Forjatech.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Use Normativa, TRD o Expedientes en el header.',
                        'En Normativa revise el documento vigente y publique una versión nueva cuando el texto cambie.',
                        'En Expedientes abra el expediente de la empresa para ver aceptación y documentos legales.',
                        'Los accesos de Arzen y Forjatech listan documentos de armas y de órdenes.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Una versión publicada no se reescribe. El cambio sale en una versión nueva.',
                        'Pagos usa el expediente contractual de esta misma documentación.',
                    ],
                ],
            ],
        ],
        'ajustes' => [
            'title' => 'Cómo usar Ajustes',
            'intro' => 'Ajustes concentra la configuración del panel de plataforma, incluido el carrusel de la bienvenida.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra Ajustes y use las pestañas General, Tipos de documentos y Carrusel.',
                        'General y Tipos de documentos conservan los ajustes originales.',
                        'En Carrusel, Editar abre el modal de la diapositiva y Crear da de alta una nueva.',
                        'Videos del carrusel: use relación 16:9. Medida ideal 1920 × 1080 px (también sirve 1280 × 720 px). El carrusel ocupa el ancho completo y la mitad del alto de la pantalla (mínimo 300 px). En escritorio el marco es más ancho que 16:9, así que los lados del video se ven completos; si hay recorte, es arriba y abajo. Deje el contenido importante al centro. En pantallas estrechas el marco es más alto y puede recortar los lados: deje margen a izquierda y derecha.',
                        'Guarde solo el bloque que cambió.',
                        'Las cuentas que entran a WCodex se crean en Usuarios, en Acceso al panel.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Ajustes no reemplaza la ficha de una empresa.',
                        'Un cambio de catálogo de planes se hace en Planes, no aquí.',
                    ],
                ],
            ],
        ],
    ];
}

function panel_help_page(string $here, string $platformPath = ''): string
{
    if ($platformPath === '') {
        $platformPath = (string) ($_GET['path'] ?? '');
    }
    if ($here === 'personal' || $here === 'usuarios') {
        return 'usuarios';
    }
    if ($here === 'catalogos') {
        return 'planes';
    }
    if (str_starts_with($platformPath, '/company')) {
        return '';
    }
    if (str_starts_with($platformPath, '/admin/companies')) {
        return 'empresas';
    }
    if (str_starts_with($platformPath, '/admin/pricing')) {
        return 'planes';
    }
    if ($here === 'comercial' || str_starts_with($platformPath, '/admin/comercial')) {
        return 'comercial';
    }
    if (str_starts_with($platformPath, '/admin/documents/expedientes') || str_starts_with($platformPath, '/billing')) {
        return 'pagos';
    }
    if (str_starts_with($platformPath, '/admin/documents')) {
        return 'documentos';
    }
    if (str_starts_with($platformPath, '/admin/users')) {
        return 'usuarios';
    }
    if ($here === 'ajustes' || str_starts_with($platformPath, '/admin/settings')) {
        return 'ajustes';
    }
    if ($here === 'dashboard' || $here === 'plataforma' || $here === 'zentra' || $platformPath === '/admin/dashboard' || $platformPath === '/admin') {
        return 'dashboard';
    }

    return $here;
}

function panel_help_for(string $page): ?array
{
    $catalog = panel_help_catalog();
    $page = panel_help_page($page);

    return $catalog[$page] ?? null;
}

function panel_help_css(): string
{
    return '<style id="wcodex-help">'
        .'button.help-edge{position:fixed;top:50%;right:0;z-index:76;transform:translateY(-50%);box-sizing:border-box;display:flex;align-items:center;justify-content:center;width:22px;min-width:22px;height:auto;min-height:0;margin:0;padding:8px 0;border:0;border-radius:5px 0 0 5px;background:#8a6232;color:#fff;cursor:pointer;box-shadow:none;font:600 14px/1 sans-serif;letter-spacing:.04em;writing-mode:vertical-rl;text-orientation:mixed;white-space:nowrap;overflow:visible;-webkit-font-smoothing:antialiased}'
        .'body.help-lock button.help-edge{display:none}'
        .'button.help-edge:hover{background:#6f4e28}'
        .'button.help-edge:focus{outline:none}'
        .'button.help-edge:focus-visible{outline:1px solid #f0e2cc;outline-offset:-3px}'
        .'.help-drawer{position:fixed;inset:0;z-index:80}'
        .'.help-drawer[hidden]{display:none}'
        .'.help-drawer__backdrop{position:absolute;inset:0;background:rgba(28,25,21,.35)}'
        .'.help-drawer__panel{position:absolute;top:0;right:0;bottom:0;width:min(28rem,100vw);display:flex;flex-direction:column;background:#f6f3ee!important;color:#1c1915!important;border-left:1px solid #e4ddd2;box-shadow:-12px 0 28px rgba(28,25,21,.16)}'
        .'.help-drawer__panel h2,.help-drawer__panel h3,.help-drawer__panel p,.help-drawer__panel li,.help-drawer__panel button{color:#1c1915!important}'
        .'.help-drawer__eyebrow,.help-drawer__body h3{color:#6d645b!important}'
        .'.help-drawer__header{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:12px 14px;border-bottom:1px solid #e4ddd2;background:#fff}'
        .'.help-drawer__eyebrow{margin:0 0 2px;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}'
        .'.help-drawer__header h2{margin:0;font:16px/1.25 Georgia,serif;color:#1c1915}'
        .'.help-drawer__close{background:none;border:1px solid #e4ddd2;color:#1c1915;padding:4px 8px;min-height:28px;cursor:pointer}'
        .'.help-drawer__body{flex:1 1 auto;overflow:auto;padding:12px 14px 20px;font:13px/1.4 sans-serif;color:#1c1915}'
        .'.help-drawer__body h3{margin:12px 0 6px;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}'
        .'.help-drawer__body p,.help-drawer__body li{margin:0 0 6px}'
        .'.help-drawer__body ol{margin:0;padding-left:18px}'
        .'body.help-lock{overflow:hidden}'
        .'</style>';
}

function panel_help_trigger(array $help): string
{
    unset($help);

    return '<button type="button" class="help-edge" data-help-open aria-expanded="false" aria-controls="panel-help" title="Ayuda">Ayuda</button>';
}

function panel_help_chrome(string $here, string $platformPath = ''): string
{
    $help = panel_help_catalog()[panel_help_page($here, $platformPath)] ?? null;
    if ($help === null) {
        return '';
    }

    return panel_help_css().panel_help_trigger($help).panel_help_drawer($help);
}

function panel_help_drawer(array $help): string
{
    $html = '<div id="panel-help" class="help-drawer" hidden>'
        .'<div class="help-drawer__backdrop" data-help-close></div>'
        .'<div class="help-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="panel-help-title">'
        .'<header class="help-drawer__header"><div><p class="help-drawer__eyebrow">Ayuda</p>'
        .'<h2 id="panel-help-title">'.e($help['title']).'</h2></div>'
        .'<button type="button" class="help-drawer__close" data-help-close aria-label="Cerrar ayuda">Cerrar</button></header>'
        .'<div class="help-drawer__body"><p>'.e($help['intro']).'</p>';
    foreach ($help['sections'] as $section) {
        $html .= '<h3>'.e($section['title']).'</h3><ol>';
        foreach ($section['steps'] as $step) {
            $html .= '<li>'.e($step).'</li>';
        }
        $html .= '</ol>';
    }
    $html .= '</div></div></div>'
        .'<script>(function(){var d=document.getElementById("panel-help");if(!d)return;var o=document.querySelector("[data-help-open]");function setOpen(v){d.hidden=!v;document.body.classList.toggle("help-lock",v);if(o)o.setAttribute("aria-expanded",v?"true":"false");if(v){var c=d.querySelector(".help-drawer__close");if(c)c.focus();}}if(o)o.addEventListener("click",function(){setOpen(true);});d.querySelectorAll("[data-help-close]").forEach(function(b){b.addEventListener("click",function(){setOpen(false);});});document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!d.hidden)setOpen(false);});})();</script>';

    return $html;
}
