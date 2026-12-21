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
            'intro' => 'Planes es un solo módulo. Arriba está el catálogo comercial de plataforma. Debajo, Planes para licencias, que se asignan en Licencias.',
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
        'empresas' => [
            'title' => 'Cómo usar Empresas',
            'intro' => 'Empresas reúne en una sola grilla las compañías contratadas de Zentra, Arzen y Forjatech. Gestionar abre el resumen, el perfil y el expediente de cada una.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Cree la empresa antes de una licencia o un subdominio.',
                        'Use Crear empresa para el alta. En cada fila, Gestionar abre la ficha completa.',
                        'Al guardar una ficha enlazada, el producto queda con los mismos datos.',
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
                        'La grilla muestra en la misma tabla a SJ Seguridad, Arzen, Forjatech y las fichas del panel.',
                        'Soporte, en la ficha de una empresa de seguridad, entra al panel de esa empresa.',
                        'Al guardar el perfil, la ficha enlazada del producto queda con los mismos datos.',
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
            'intro' => 'Soporte lista los subdominios reservados, ajusta licencia cuando el producto lo permite y entra a Arzen, Nápoles o Forjatech con una sesión firmada.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra Soporte. Solo un superadministrador ve este módulo.',
                        'El listado muestra cada subdominio reservado en la tabla.',
                        'Revise instalación, producto, host, empresa, licencia y marca blanca.',
                        'Pulse Abrir en la fila. Eso entra al detalle; todavía no inicia la sesión en el producto.',
                        'Si falta el secreto SSO, la ruta /soporte/acceso o el host no responde, el detalle indica qué falta.',
                        'En Arzen, Nápoles o Forjatech, si el SSO está completo, pulse Ingresar como soporte para abrir la sesión.',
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
                        'Soporte y el alta de cuentas del panel no aparecen para roles que no son superadmin.',
                        'El ingreso automático está habilitado para Arzen, Nápoles y Forjatech.',
                        'El token dura 90 segundos, se usa una vez y exige que el host coincida con la instalación.',
                        'Abrir no crea el subdominio ni el certificado. Si el host no está publicado, el SSO no puede completar el ingreso.',
                    ],
                ],
            ],
        ],
        'usuarios' => [
            'title' => 'Cómo usar Usuarios',
            'intro' => 'Usuarios es un solo módulo. Arriba están las cuentas de las empresas. Debajo, Acceso al panel, con las cuentas que entran a WCodex.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'El listado de arriba busca, crea y edita usuarios de las empresas del producto.',
                        'Solo un superadministrador ve Acceso al panel, debajo de ese listado.',
                        'Complete Nombre, Correo, Clave y Rol, y pulse Crear usuario del panel.',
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
            'intro' => 'Comercial arma la propuesta, la cotización y la presentación comercial.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra Propuesta comercial para el PDF con los planes.',
                        'Abra Cotización para un plan personalizado y su total.',
                        'Abra Presentación comercial para el PowerPoint.',
                    ],
                ],
                [
                    'title' => 'Restricciones',
                    'steps' => [
                        'Comercial no registra pagos. El cobro está en Pagos.',
                        'Los precios salen del catálogo de Planes.',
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
            'intro' => 'APIs administra las llaves de integración de cada empresa. La solicitud nace en el producto y la entrega se hace desde WCodex.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Revise las solicitudes pendientes de cada empresa.',
                        'Cree la llave con los permisos pedidos.',
                        'Entregue la llave por el mismo canal de la solicitud.',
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
            'intro' => 'Documentos guarda el corpus legal, las versiones y los expedientes de aceptación.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Revise el documento y su versión vigente.',
                        'Publique una versión nueva cuando el texto cambie.',
                        'El expediente de la empresa muestra qué aceptó y cuándo.',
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
            'intro' => 'Ajustes concentra la configuración del panel de plataforma.',
            'sections' => [
                [
                    'title' => 'Orden de uso',
                    'steps' => [
                        'Abra Ajustes y revise cada bloque de configuración.',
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
    if ($here === 'personal') {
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
    if (str_starts_with($platformPath, '/admin/comercial')) {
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
    if (str_starts_with($platformPath, '/admin/settings')) {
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
        .'.help-edge{position:fixed;top:50%;right:0;z-index:76;transform:translateY(-50%);display:flex;align-items:center;justify-content:center;width:28px;min-height:92px;margin:0;padding:10px 0;border:1px solid #e4ddd2;border-right:0;border-radius:8px 0 0 8px;background:#8a6232;color:#fff;cursor:pointer;box-shadow:-2px 0 8px rgba(28,25,21,.16);font:12px/1 sans-serif;letter-spacing:.08em;writing-mode:vertical-rl;text-orientation:mixed}'
        .'.help-edge:focus{outline:2px solid #1c1915;outline-offset:2px}'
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
