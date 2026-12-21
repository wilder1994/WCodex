<?php

declare(strict_types=1);

function panel_help_catalog(): array
{
    return [
        'dashboard' => [
            'title' => 'Cómo usar Inicio',
            'intro' => 'Inicio resume el panel y muestra las empresas leídas en cada base de producto. No crea clientes ni publica sitios.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Revise las cifras de Productos, Planes, Clientes, Licencias y Subdominios.',
                        'Baje a Empresas en las bases de producto. Cada bloque es una instalación: Zentra, Arzen y Nápoles.',
                        'Si una empresa aún no está enlazada, use Enlazar. El panel guarda solo el identificador en source_links.',
                    ],
                ],
                [
                    'title' => 'Qué muestra cada bloque',
                    'steps' => [
                        'Las tarjetas superiores cuentan filas del panel, no de las bases de producto.',
                        'Id, Nombre, Correo y Ciudad se leen de la instalación. No se copian a Clientes.',
                        'Enlazado significa que esa fila ya tiene puntero. Enlazar es texto café con ícono de cadena.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'La lectura de producto es de solo consulta. Enlazar no modifica la empresa en Arzen, Nápoles o Zentra.',
                        'Si una base no está disponible, el bloque lo indica y no ofrece Enlazar.',
                        'No existe una sección de menú llamada Enlace. El enlace se hace desde esta vista.',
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
                        'Código: identificador interno en minúsculas, de 2 a 32 caracteres. Use letras, números o guion. Ejemplos actuales: arzen, centra, forjatech.',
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
            'intro' => 'Un plan define precio, duración y ciclo de cobro de un producto. Las licencias se apoyan en estos planes.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Cree el producto antes que el plan.',
                        'En Identificación elija Producto y complete Código, Nombre y Tipo.',
                        'En Cobro indique Precio COP, Duración en días y Ciclo.',
                        'Pulse Agregar plan y revise la tabla inferior.',
                    ],
                ],
                [
                    'title' => 'Campos',
                    'steps' => [
                        'Producto: producto al que pertenece el plan.',
                        'Código y Nombre: identifican el plan en el registro comercial.',
                        'Tipo: clasificación libre del plan, por ejemplo standard o taller.',
                        'Precio COP: valor en pesos. El panel lo guarda en centavos.',
                        'Duración en días: vigencia del plan. Si queda vacío, la tabla muestra sin vencimiento.',
                        'Ciclo: Mes, Año o Único.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Producto, Código, Nombre, Tipo y Precio son obligatorios.',
                        'Esta vista no edita planes existentes.',
                        'Un plan solo puede asignarse a licencias del mismo producto.',
                    ],
                ],
            ],
        ],
        'clientes' => [
            'title' => 'Cómo usar Clientes',
            'intro' => 'Clientes guarda la ficha comercial del panel. No reemplaza la empresa que vive dentro de Arzen, Zentra o Forjatech.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Cree el cliente antes de una licencia o un subdominio.',
                        'Complete Empresa y Contacto, elija Estado y pulse Agregar cliente.',
                        'Use la tabla para confirmar razón social, contacto, correo, ciudad y estado.',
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
                        'Esta vista no edita clientes existentes.',
                        'Enlazar una empresa de producto en Inicio no crea automáticamente este cliente.',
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
                        'Cree producto, plan y cliente antes de registrar una licencia comercial.',
                        'Revise la tabla de talleres. Si Forjatech no responde, el aviso aparece en esa tabla.',
                        'Para un taller nuevo use Nueva marca blanca: subdominio, datos del taller, vigencia y administrador.',
                        'Para el contrato del panel use Registro comercial: cliente, plan, estado, fechas, precio y marca blanca.',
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
                        'Cliente y Plan: deben existir de antemano. El plan debe ser del producto contratado.',
                        'Estado: Prueba, Activa, En mora, Suspendida o Cancelada.',
                        'Inicio y Fin: vigencia comercial. Fin puede quedar vacío.',
                        'Precio pactado COP: valor acordado con el cliente.',
                        'Compró marca blanca: márquelo solo si el cliente pagó marca propia.',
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
            'intro' => 'Subdominios reserva el nombre público de un cliente. Hoy esa reserva solo guarda una fila en el panel.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Cree producto y cliente antes de reservar.',
                        'En Asignación escriba el Subdominio y elija Producto y Cliente.',
                        'En Presentación elija Nombre del producto o Marca blanca. Si es marca blanca, complete Nombre de marca.',
                        'Pulse Reservar subdominio y confirme el host en la tabla.',
                    ],
                ],
                [
                    'title' => 'Campos',
                    'steps' => [
                        'Subdominio: etiqueta en minúsculas. Puede llevar números y guiones. No puede empezar ni terminar en guion.',
                        'Producto: define el host. Forjatech usa {label}.forjatech.wcodex.cloud. Los demás usan {label}.wcodex.cloud.',
                        'Cliente: empresa comercial dueña de la reserva.',
                        'Presentación: product_name muestra el nombre del producto. white_label muestra la marca del cliente.',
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
                        'Configure el SSO de Arzen y Nápoles y pruébelo antes de publicar hosts nuevos.',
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
            'intro' => 'Soporte lista los subdominios reservados, ajusta licencia cuando el producto lo permite y entra a Arzen con una sesión firmada.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra Soporte. Solo un superadministrador ve este módulo.',
                        'El listado muestra cada subdominio reservado en la tabla.',
                        'Revise instalación, producto, host, cliente, licencia y marca blanca.',
                        'Pulse Abrir en la fila. Eso entra al detalle; todavía no inicia la sesión en el producto.',
                        'Si falta el secreto SSO, la ruta /soporte/acceso o el host no responde, el detalle indica qué falta.',
                        'En una instalación Arzen disponible y con SSO completo, pulse Ingresar como soporte para abrir el SSO.',
                        'Al terminar, use Volver a WCodex dentro de la instalación.',
                    ],
                ],
                [
                    'title' => 'Qué se puede cambiar',
                    'steps' => [
                        'Arzen: estado, fin de prueba, vencimiento, etiqueta, notas y marca blanca.',
                        'Forjatech: estado y vencimiento del tenant.',
                        'Zentra: solo consulta. Su licencia se administra en el producto.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Soporte y Personal no aparecen para roles que no son superadmin.',
                        'El ingreso automático está habilitado solo para instalaciones Arzen.',
                        'El token dura 90 segundos, se usa una vez y exige que el host coincida con la instalación.',
                        'Abrir no crea el subdominio ni el certificado. Si el host no está publicado, el SSO no puede completar el ingreso.',
                    ],
                ],
            ],
        ],
        'personal' => [
            'title' => 'Cómo usar Personal',
            'intro' => 'Personal crea las cuentas del panel. No crea usuarios dentro de Arzen, Zentra o Forjatech.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Entre como superadministrador. Los demás roles no ven este módulo.',
                        'Complete Nombre, Correo, Clave y Rol.',
                        'Pulse Crear usuario y confirme la fila en la tabla.',
                        'Entregue el correo y la clave por un canal seguro. La persona ingresa en el login del panel.',
                    ],
                ],
                [
                    'title' => 'Campos',
                    'steps' => [
                        'Nombre: nombre visible de la persona.',
                        'Correo: debe ser válido y único. Se guarda en minúsculas.',
                        'Clave: mínimo 10 caracteres.',
                        'Rol: Soporte, Ventas o Superadministrador.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Solo un superadministrador puede abrir Personal y crear usuarios.',
                        'Soporte del panel no es el usuario oculto de una instalación Arzen.',
                        'Esta vista no desactiva ni edita cuentas existentes.',
                        'Si el correo ya existe, el panel rechaza el alta.',
                    ],
                ],
            ],
        ],
    ];
}

function panel_help_for(string $page): ?array
{
    $catalog = panel_help_catalog();

    return $catalog[$page] ?? null;
}

function panel_help_trigger(array $help): string
{
    return '<button type="button" class="help-trigger" data-help-open aria-expanded="false" aria-controls="panel-help" title="Ayuda">'
        .'<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2-3 4"/><path d="M12 17h.01"/></svg>'
        .'<span>Ayuda</span></button>';
}

function panel_help_drawer(array $help): string
{
    $html = '<div id="panel-help" class="help-drawer" hidden>'
        .'<div class="help-drawer__backdrop" data-help-close></div>'
        .'<aside class="help-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="panel-help-title">'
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
    $html .= '</div></aside></div>'
        .'<script>(function(){var d=document.getElementById("panel-help");if(!d)return;var o=document.querySelector("[data-help-open]");function setOpen(v){d.hidden=!v;document.body.classList.toggle("help-lock",v);if(o)o.setAttribute("aria-expanded",v?"true":"false");if(v){var c=d.querySelector(".help-drawer__close");if(c)c.focus();}}if(o)o.addEventListener("click",function(){setOpen(true);});d.querySelectorAll("[data-help-close]").forEach(function(b){b.addEventListener("click",function(){setOpen(false);});});document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!d.hidden)setOpen(false);});})();</script>';

    return $html;
}
