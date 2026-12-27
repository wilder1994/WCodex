<?php

declare(strict_types=1);

require_once __DIR__.'/comercial-pdf.php';

function commercial_url(string $doc = '', string $product = '', string $cycle = ''): string
{
    $url = '/index.php?p=comercial';
    if ($doc !== '') {
        $url .= '&doc='.rawurlencode($doc);
    }
    if ($product !== '') {
        $url .= '&producto='.rawurlencode($product);
    }
    if ($cycle !== '') {
        $url .= '&ciclo='.rawurlencode($cycle);
    }

    return $url;
}

/** @return array<string, array{code: string, name: string, summary: string, image: string}> */
function commercial_products(): array
{
    return [
        'zentra' => [
            'code' => 'zentra',
            'name' => 'Centra',
            'summary' => 'Control de acceso, supervisión, indexación documental y observatorio para empresas de seguridad.',
            'image' => 'wcodex-hero-supervision.jpg',
        ],
        'arzen' => [
            'code' => 'arzen',
            'name' => 'Arzen',
            'summary' => 'Administración por arma. Nápoles usa este mismo catálogo.',
            'image' => 'wcodex-hero-armory.jpg',
        ],
        'forjatech' => [
            'code' => 'forjatech',
            'name' => 'Forjatech',
            'summary' => 'Software de armería con planes Estándar y Taller.',
            'image' => 'wcodex-hero-software.jpg',
        ],
    ];
}

function commercial_product_code(string $code): string
{
    $code = $code === 'centra' ? 'zentra' : $code;

    return isset(commercial_products()[$code]) ? $code : 'zentra';
}

function commercial_cycle(string $cycle): string
{
    return $cycle === 'anual' ? 'anual' : 'mensual';
}

function commercial_period_word(string $cycle): string
{
    return $cycle === 'anual' ? 'anual' : 'mensual';
}

function commercial_qty_label(int $qty, string $one, string $many): string
{
    return $qty.' '.($qty === 1 ? $one : $many);
}

function commercial_date_label(string $date): string
{
    $stamp = strtotime($date);
    if ($stamp === false) {
        return $date;
    }
    $months = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];

    return ((int) date('j', $stamp)).' de '.$months[(int) date('n', $stamp)].' de '.date('Y', $stamp);
}

function commercial_product_image_path(string $code): string
{
    $file = commercial_products()[$code]['image'] ?? '';
    $path = dirname(__DIR__).'/htdocs/media/'.$file;

    return is_file($path) ? $path : '';
}

function commercial_product_image_url(string $code): string
{
    $file = commercial_products()[$code]['image'] ?? '';

    return $file !== '' ? '/media/'.$file : '';
}

/** @param list<string> $codes */
function commercial_product_names(array $codes): string
{
    $names = [];
    foreach ($codes as $code) {
        $names[] = commercial_products()[$code]['name'];
    }
    if ($names === []) {
        return 'WCodex';
    }
    if (count($names) === 1) {
        return $names[0];
    }
    $last = array_pop($names);

    return implode(', ', $names).' y '.$last;
}

/**
 * @param array<string, mixed> $input
 * @return list<string>
 */
function commercial_selected_codes(array $input, bool $defaultAll = true): array
{
    $raw = $input['productos'] ?? null;
    if (!is_array($raw)) {
        $single = (string) ($input['producto'] ?? '');
        if ($single === 'todos' || $single === '') {
            return $defaultAll ? array_keys(commercial_products()) : [];
        }

        return [commercial_product_code($single)];
    }
    $codes = [];
    foreach (array_keys(commercial_products()) as $code) {
        if (in_array($code, $raw, true)) {
            $codes[] = $code;
        }
    }

    return $codes;
}

function commercial_local_plans(string $productCode): array
{
    $statement = db()->prepare(
        'SELECT plans.* FROM plans
         JOIN products ON products.id = plans.product_id
         WHERE products.code = ?
         ORDER BY plans.id'
    );
    $statement->execute([$productCode]);

    return $statement->fetchAll();
}

function commercial_deploy_price(string $productCode): ?float
{
    $code = plan_deploy_code($productCode);
    foreach (commercial_local_plans($productCode) as $plan) {
        if ((string) ($plan['code'] ?? '') === $code) {
            return ((int) ($plan['price_cents'] ?? 0)) / 100;
        }
    }

    return null;
}

function commercial_zentra_metal_key(string $module, int $qty): string
{
    if ($qty < 1) {
        return 'bronce';
    }
    if ($module === 'indexing') {
        return match (true) {
            $qty > 3000 => 'platino',
            $qty > 2000 => 'oro',
            $qty > 1000 => 'plata',
            default => 'bronce',
        };
    }

    return match (true) {
        $qty >= 41 => 'platino',
        $qty >= 16 => 'oro',
        $qty >= 6 => 'plata',
        default => 'bronce',
    };
}

function commercial_zentra_unit_net(string $module, string $metalKey): float
{
    $catalog = zentra_pricing_catalog();
    $units = is_array($catalog['units'] ?? null) ? $catalog['units'] : [];
    $discounts = is_array($catalog['discounts'] ?? null) ? $catalog['discounts'] : [];
    $unitKey = $module === 'hardware' ? 'access_hardware' : $module;
    $discountKey = $module === 'hardware' ? 'access' : $module;
    $discount = (float) ($discounts[$discountKey][$metalKey] ?? (plan_local_metal_defs()[$metalKey]['discount'] ?? 0));

    return round(((float) ($units[$unitKey] ?? 0)) * (1 - $discount), 2);
}

/** @return list<array{title: string, hint: string, rows: list<array<string, string>>}> */
function commercial_catalog_tables(string $productCode, string $cycle): array
{
    if ($productCode === 'zentra') {
        $catalog = zentra_pricing_catalog();
        $units = is_array($catalog['units'] ?? null) ? $catalog['units'] : [];
        $modules = [
            'access' => ['title' => 'Accesos', 'hint' => 'Por instalación. Accesos con hardware: unidad '.plan_money_amount((float) ($units['access_hardware'] ?? 0)).' con el mismo descuento.', 'unit' => 'instalaciones', 'unit_one' => 'instalación', 'employees' => false],
            'supervision' => ['title' => 'Supervisión', 'hint' => 'Por puesto supervisado. Se puede contratar sola.', 'unit' => 'puestos', 'unit_one' => 'puesto', 'employees' => false],
            'indexing' => ['title' => 'Indexación', 'hint' => 'Por empleado. Carpetas y documentos de empleados.', 'unit' => 'empleados', 'unit_one' => 'empleado', 'employees' => true],
            'observatory' => ['title' => 'Observatorio', 'hint' => 'Por instalación. Se puede contratar solo.', 'unit' => 'instalaciones', 'unit_one' => 'instalación', 'employees' => false],
        ];
        $tables = [];
        foreach ($modules as $key => $module) {
            $rows = [];
            foreach (plan_metal_defs() as $metalKey => $metal) {
                $discount = (float) (plan_local_metal_defs()[$metalKey]['discount'] ?? 0);
                $net = commercial_zentra_unit_net($key, $metalKey);
                $min = $module['employees'] ? (int) $metal['emp_min'] : (int) $metal['min'];
                $pack = $module['employees'] ? (int) $metal['employees'] : (int) $metal['pack'];
                $openEnd = $metalKey === 'platino';
                $range = $module['employees']
                    ? ($openEnd ? number_format($min, 0, ',', '.').' o más empleados' : number_format($min, 0, ',', '.').'–'.number_format($pack, 0, ',', '.').' empleados')
                    : plan_range_label($min, $pack, $module['unit'], $openEnd);
                $rows[] = [
                    'plan' => $metal['label'],
                    'range' => $range,
                    'discount' => '−'.number_format($discount * 100, 0).'%',
                    'unit' => plan_money_amount(plan_cycle_amount($net, $cycle)).' / '.$module['unit_one'].plan_period_suffix($cycle),
                    'from' => plan_money_amount(plan_cycle_amount(round($net * $min, 2), $cycle)).plan_period_suffix($cycle),
                ];
            }
            $tables[] = ['title' => $module['title'], 'hint' => $module['hint'], 'rows' => $rows];
        }

        return $tables;
    }

    $plans = commercial_local_plans($productCode);
    $deployPrice = commercial_deploy_price($productCode);
    $tables = [];
    $defs = $productCode === 'arzen'
        ? [['title' => 'Administración por arma', 'hint' => 'Administración por arma. El despliegue inicial se cotiza por rango.', 'unit' => 'armas', 'unit_one' => 'arma', 'needle' => 'arma']]
        : [
            ['title' => 'Estándar', 'hint' => 'Plan Estándar del taller de armería. El despliegue inicial se cotiza por rango.', 'unit' => 'talleres', 'unit_one' => 'taller', 'needle' => 'standard'],
            ['title' => 'Taller', 'hint' => 'Plan Taller del software de armería. El despliegue inicial se cotiza por rango.', 'unit' => 'talleres', 'unit_one' => 'taller', 'needle' => 'taller'],
        ];
    foreach ($defs as $def) {
        $source = local_plan_unit_price($plans, $cycle, $def['needle']);
        $unitPrice = (float) ($source['unit_pesos'] ?? 0);
        $rows = [];
        foreach (plan_local_metal_defs() as $metalKey => $metal) {
            $row = [
                'plan' => $metal['label'],
                'range' => plan_range_label((int) $metal['min'], (int) $metal['pack'], $def['unit'], $metalKey === 'platino'),
                'discount' => '−'.number_format(((float) $metal['discount']) * 100, 0).'%',
                'unit' => plan_money_amount($unitPrice).' / '.$def['unit_one'].plan_period_suffix($cycle),
                'from' => plan_money_amount($unitPrice * (int) $metal['min']).plan_period_suffix($cycle),
            ];
            if ($deployPrice !== null) {
                $deployAmount = plan_deploy_amount($deployPrice, (float) $metal['deploy_fraction'], (float) $metal['discount'], $cycle);
                $row['unit'] .= ' · Despliegue '.plan_money_amount($deployAmount);
            }
            $rows[] = $row;
        }
        $tables[] = ['title' => $def['title'], 'hint' => $def['hint'], 'rows' => $rows];
    }

    return $tables;
}

function commercial_tables_html(string $productCode, string $cycle): string
{
    $html = '';
    foreach (commercial_catalog_tables($productCode, $cycle) as $table) {
        $html .= '<section class="commercial-sheet"><h3>'.e($table['title']).' · '.e(ucfirst(commercial_period_word($cycle))).'</h3>'
            .'<p>'.e($table['hint']).'</p>'
            .'<table><tr><th>Plan</th><th>Rango</th><th>Dto.</th><th>Por unidad</th><th>Desde</th></tr>';
        foreach ($table['rows'] as $row) {
            $html .= '<tr><td>'.e($row['plan']).'</td><td>'.e($row['range']).'</td><td>'.e($row['discount']).'</td><td>'.e($row['unit']).'</td><td>'.e($row['from']).'</td></tr>';
        }
        $html .= '</table></section>';
    }

    return $html;
}

function commercial_cycle_picker(string $selected): string
{
    return '<div class="field"><label for="ciclo">Periodicidad</label><select id="ciclo" name="ciclo">'
        .'<option value="mensual"'.($selected === 'mensual' ? ' selected' : '').'>Mensual</option>'
        .'<option value="anual"'.($selected === 'anual' ? ' selected' : '').'>Anual (−17%)</option>'
        .'</select></div>';
}

/** @param list<string> $selected */
function commercial_product_checks(array $selected, string $legend): string
{
    $html = '<div class="field commercial-span"><p class="form-section">'.e($legend).'</p><div class="commercial-checks">';
    foreach (commercial_products() as $product) {
        $checked = in_array($product['code'], $selected, true) ? ' checked' : '';
        $html .= '<label class="commercial-check"><input type="checkbox" name="productos[]" value="'.e($product['code']).'"'.$checked.'> '.e($product['name']).'</label>';
    }

    return $html.'</div></div>';
}

/**
 * @param array<string, mixed> $user
 * @param list<string> $codes
 * @return array<string, string>
 */
function commercial_form_defaults(string $kind, array $user, array $codes): array
{
    $names = commercial_product_names($codes);
    $isQuote = $kind === 'quote';
    $intro = $isQuote
        ? 'De acuerdo con la conversación sostenida y las necesidades expresadas por su organización, presentamos la siguiente cotización de '.$names.'. El detalle contempla productos, cantidades y el valor comercial acordado para esta propuesta.'
        : 'Nos complace presentarle '.$names.', de WCodex. Esta propuesta resume el catálogo comercial vigente y el valor que aportamos a su operación.';
    $highlight = $isQuote
        ? 'Esta cotización refleja un plan personalizado: el sistema calcula el precio de catálogo según cantidades y plan, y el valor comercial final puede ajustarse por alianza o estrategia comercial.'
        : $names.(count($codes) === 1 ? ' se presenta' : ' se presentan').' con los planes Bronce, Plata, Oro y Platino del catálogo vigente de Planes.';
    $conclusions = $isQuote
        ? 'Los valores de catálogo se muestran como referencia. El total comercial indicado es el aplicable a esta propuesta. Quedamos atentos a sus comentarios para formalizar el acuerdo o ajustar cantidades y alcance.'
        : 'Estamos listos para acompañarle en la definición del plan que mejor se ajuste a su operación. Los valores aquí presentados corresponden al catálogo vigente. Quedamos atentos para agendar una demostración o construir una cotización a la medida de su empresa.';

    return [
        'date' => date('Y-m-d'),
        'city' => 'Cali',
        'directed_to' => '',
        'subject' => ($isQuote ? 'Cotización comercial' : 'Propuesta comercial').' — '.$names,
        'introduction' => $intro,
        'highlight' => $highlight,
        'conclusions' => $conclusions,
        'presenter_name' => (string) ($user['name'] ?? ''),
        'presenter_role' => 'Ejecutivo comercial',
        'presenter_phone' => '',
        'presenter_email' => (string) ($user['email'] ?? ''),
        'ciclo' => 'mensual',
        'commercial_amount' => '',
        'commercial_note' => '',
        'access' => $isQuote ? '5' : '0',
        'hardware' => '0',
        'supervision' => '0',
        'indexing' => '0',
        'observatory' => '0',
        'armas' => '1',
        'plan_forjatech' => 'standard',
        'talleres' => '1',
    ];
}

/**
 * @param array<string, mixed> $input
 * @param array<string, mixed> $user
 * @return array<string, string>
 */
function commercial_form_values(string $kind, array $input, array $user, array $codes): array
{
    $defaults = commercial_form_defaults($kind, $user, $codes);
    $values = $defaults;
    foreach ($defaults as $key => $default) {
        if (array_key_exists($key, $input)) {
            $values[$key] = trim((string) $input[$key]);
        }
    }
    $values['ciclo'] = commercial_cycle((string) ($input['ciclo'] ?? $values['ciclo']));

    return $values;
}

function commercial_field(string $id, string $label, string $value, string $type = 'text', string $placeholder = '', bool $span = false): string
{
    $min = $type === 'number' ? ' min="0" step="1"' : '';

    return '<div class="field'.($span ? ' commercial-span' : '').'"><label for="'.$id.'">'.e($label).'</label><input id="'.$id.'" name="'.$id.'" type="'.$type.'" value="'.e($value).'"'.$min
        .($placeholder !== '' ? ' placeholder="'.e($placeholder).'"' : '').'></div>';
}

function commercial_textarea(string $id, string $label, string $value, int $rows): string
{
    return '<div class="field commercial-span"><label for="'.$id.'">'.e($label).'</label><textarea id="'.$id.'" name="'.$id.'" rows="'.$rows.'">'.e($value).'</textarea></div>';
}

/** @param array<string, string> $values */
function commercial_document_fields_html(array $values): string
{
    return '<div class="form-grid cols-2">'
        .commercial_field('date', 'Fecha', $values['date'], 'date')
        .commercial_field('city', 'Ciudad', $values['city'])
        .commercial_field('directed_to', 'Dirigido a', $values['directed_to'], 'text', 'Empresa o contacto', true)
        .commercial_field('subject', 'Asunto', $values['subject'], 'text', '', true)
        .commercial_textarea('introduction', 'Introducción', $values['introduction'], 5)
        .commercial_textarea('highlight', 'Lo que destaca', $values['highlight'], 3)
        .commercial_textarea('conclusions', 'Conclusiones', $values['conclusions'], 4)
        .'<p class="form-section commercial-span">Quien presenta (texto, sin firma imagen)</p>'
        .commercial_field('presenter_name', 'Nombre', $values['presenter_name'])
        .commercial_field('presenter_role', 'Cargo', $values['presenter_role'])
        .commercial_field('presenter_phone', 'Teléfono', $values['presenter_phone'])
        .commercial_field('presenter_email', 'Correo', $values['presenter_email'], 'email')
        .'</div>';
}

/**
 * @param array<string, mixed> $input
 * @return array{ok: bool, data: array<string, string>, error: string}
 */
function commercial_validate_document(array $input): array
{
    $data = [
        'date' => trim((string) ($input['date'] ?? '')),
        'city' => trim((string) ($input['city'] ?? '')),
        'directed_to' => trim((string) ($input['directed_to'] ?? '')),
        'subject' => trim((string) ($input['subject'] ?? '')),
        'introduction' => trim((string) ($input['introduction'] ?? '')),
        'highlight' => trim((string) ($input['highlight'] ?? '')),
        'conclusions' => trim((string) ($input['conclusions'] ?? '')),
        'presenter_name' => trim((string) ($input['presenter_name'] ?? '')),
        'presenter_role' => trim((string) ($input['presenter_role'] ?? '')),
        'presenter_phone' => trim((string) ($input['presenter_phone'] ?? '')),
        'presenter_email' => trim((string) ($input['presenter_email'] ?? '')),
        'ciclo' => commercial_cycle((string) ($input['ciclo'] ?? 'mensual')),
        'commercial_amount' => trim((string) ($input['commercial_amount'] ?? '')),
        'commercial_note' => trim((string) ($input['commercial_note'] ?? '')),
        'access' => (string) max(0, (int) ($input['access'] ?? 0)),
        'hardware' => (string) max(0, (int) ($input['hardware'] ?? 0)),
        'supervision' => (string) max(0, (int) ($input['supervision'] ?? 0)),
        'indexing' => (string) max(0, (int) ($input['indexing'] ?? 0)),
        'observatory' => (string) max(0, (int) ($input['observatory'] ?? 0)),
        'armas' => (string) max(0, (int) ($input['armas'] ?? 0)),
        'plan_forjatech' => (($input['plan_forjatech'] ?? '') === 'taller') ? 'taller' : 'standard',
        'talleres' => (string) max(0, (int) ($input['talleres'] ?? 0)),
    ];
    $required = [
        'date' => 'Indique la fecha.',
        'city' => 'Indique la ciudad.',
        'directed_to' => 'Indique a quién va dirigido.',
        'subject' => 'Indique el asunto.',
        'introduction' => 'Indique la introducción.',
        'highlight' => 'Indique lo que destaca.',
        'conclusions' => 'Indique las conclusiones.',
        'presenter_name' => 'Indique el nombre de quien presenta.',
    ];
    foreach ($required as $key => $message) {
        if ($data[$key] === '') {
            return ['ok' => false, 'data' => $data, 'error' => $message];
        }
    }
    if (strtotime($data['date']) === false) {
        return ['ok' => false, 'data' => $data, 'error' => 'La fecha no es válida.'];
    }
    if ($data['presenter_email'] !== '' && filter_var($data['presenter_email'], FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'data' => $data, 'error' => 'El correo de quien presenta no es válido.'];
    }

    return ['ok' => true, 'data' => $data, 'error' => ''];
}

function commercial_index_html(): string
{
    $cards = [
        ['doc' => 'propuesta', 'kind' => 'PDF', 'title' => 'Propuesta comercial', 'text' => 'Catálogo vigente de Centra, Arzen y Forjatech, con textos editables, presentador y descarga PDF.'],
        ['doc' => 'cotizacion', 'kind' => 'PDF', 'title' => 'Cotización', 'text' => 'Uno, dos o los tres productos, cantidades, precio de catálogo y total comercial editable.'],
        ['doc' => 'presentacion', 'kind' => 'Presentación', 'title' => 'Presentación comercial', 'text' => 'Láminas del producto elegido: alcance, planes y siguientes pasos.'],
    ];
    $html = '<p class="note">Comercial arma la propuesta, la cotización y la presentación de Centra, Arzen y Forjatech. Los precios salen de Planes.</p>'
        .'<div class="commercial-products">';
    foreach (commercial_products() as $product) {
        $html .= '<article class="card"><p class="commercial-kicker">'.e($product['name']).'</p><p>'.e($product['summary']).'</p></article>';
    }
    $html .= '</div><div class="commercial-cards">';
    foreach ($cards as $card) {
        $html .= '<a class="commercial-card" href="'.e(commercial_url($card['doc'])).'">'
            .'<p class="commercial-kicker">'.e($card['kind']).'</p>'
            .'<h2>'.e($card['title']).'</h2>'
            .'<p>'.e($card['text']).'</p>'
            .'<span>Abrir</span></a>';
    }

    return $html.'</div>';
}

/**
 * @param array<string, mixed> $user
 * @param array<string, mixed> $input
 */
function commercial_proposal_form(array $user, array $input, string $notice = ''): string
{
    $codes = commercial_selected_codes($input, true);
    if ($codes === []) {
        $codes = array_keys(commercial_products());
    }
    $values = commercial_form_values('brochure', $input, $user, $codes);

    return $notice.'<p><a class="dash-link" href="'.e(commercial_url()).'">Volver a Comercial</a></p>'
        .'<p class="note">Genera un PDF con los planes vigentes del catálogo. Edita los textos antes de descargar. Productos: Centra, Arzen y Forjatech.</p>'
        .'<form class="card commercial-form" method="post" action="'.e(commercial_url('propuesta')).'">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="doc" value="propuesta">'
        .'<p class="form-title">Propuesta comercial</p>'
        .commercial_document_fields_html($values)
        .'<div class="form-grid cols-2">'
        .commercial_product_checks($codes, 'Productos de esta propuesta')
        .commercial_cycle_picker($values['ciclo'])
        .'<p class="form-actions"><button type="button" data-commercial-preview>Vista previa</button> '
        .'<button type="submit" name="accion" value="pdf">Descargar PDF</button> '
        .'<a class="dash-link" href="'.e(commercial_url()).'">Cancelar</a></p></div></form>'
        .commercial_preview_modal_html()
        .commercial_copy_script('propuesta')
        .commercial_preview_script();
}

/**
 * @param array<string, string> $data
 * @param list<string> $codes
 */
function commercial_proposal_doc(array $data, array $codes, bool $withActions = true): string
{
    $cycle = $data['ciclo'];
    $html = '<div class="commercial-doc">'
        .'<p class="commercial-kicker">WCodex · Propuesta comercial</p>'
        .'<h2>Propuesta comercial</h2>'
        .'<p>'.e($data['city']).', '.e(commercial_date_label($data['date'])).'</p>'
        .'<p><b>Dirigido a:</b> '.e($data['directed_to']).'</p>'
        .'<p><b>Asunto:</b> '.e($data['subject']).'</p>'
        .'<h3>Introducción</h3><p>'.e($data['introduction']).'</p>'
        .'<div class="commercial-highlight"><h3>Lo que destaca</h3><p>'.e($data['highlight']).'</p></div>';
    foreach ($codes as $code) {
        $info = commercial_products()[$code];
        $html .= '<section><h3>'.e($info['name']).'</h3><p>'.e($info['summary']).'</p>';
        $image = commercial_product_image_url($code);
        if ($image !== '') {
            $html .= '<p><img class="commercial-image" src="'.e($image).'" alt="'.e($info['name']).'"></p>';
        }
        $html .= commercial_tables_html($code, $cycle).'</section>';
    }
    $html .= '<h3>Conclusiones</h3><p>'.e($data['conclusions']).'</p>'
        .'<p>Atentamente,</p><p><b>'.e($data['presenter_name']).'</b><br>'
        .e($data['presenter_role'])
        .($data['presenter_phone'] !== '' ? '<br>'.e($data['presenter_phone']) : '')
        .($data['presenter_email'] !== '' ? '<br>'.e($data['presenter_email']) : '')
        .'<br>WCodex · Centra, Arzen y Forjatech</p>';
    if ($withActions) {
        $html .= '<form method="post" action="'.e(commercial_url('propuesta')).'" class="commercial-print">'
            .commercial_hidden_fields($data, $codes, 'propuesta')
            .'<button type="submit" name="accion" value="pdf">Descargar PDF</button> '
            .'<a class="dash-link" href="'.e(commercial_url('propuesta')).'">Volver al formulario</a></form>';
    }

    return $html.'</div>';
}

/**
 * @param array<string, string> $data
 * @param list<string> $codes
 */
function commercial_hidden_fields(array $data, array $codes, string $doc): string
{
    $html = '<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="doc" value="'.e($doc).'">';
    foreach ($data as $key => $value) {
        $html .= '<input type="hidden" name="'.e($key).'" value="'.e($value).'">';
    }
    foreach ($codes as $code) {
        $html .= '<input type="hidden" name="productos[]" value="'.e($code).'">';
    }

    return $html;
}

/**
 * @param array<string, mixed> $user
 * @param array<string, mixed> $input
 */
function commercial_quote_form(array $user, array $input, string $notice = ''): string
{
    $codes = commercial_selected_codes($input, true);
    if ($codes === [] && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        $codes = array_keys(commercial_products());
    }
    $values = commercial_form_values('quote', $input, $user, $codes === [] ? array_keys(commercial_products()) : $codes);
    $calcInput = $values;
    $calcInput['productos'] = $codes;
    $calc = $codes === [] ? ['catalog' => 0.0, 'error' => 'Seleccione al menos un producto.'] : commercial_quote_calc($calcInput);
    $catalogLabel = $calc['error'] === '' ? plan_money_amount((float) $calc['catalog']).plan_period_suffix($values['ciclo']) : $calc['error'];
    $catalogValue = $calc['error'] === '' ? (string) (int) round((float) $calc['catalog']) : '';
    $zentraHidden = in_array('zentra', $codes, true) ? '' : ' hidden';
    $arzenHidden = in_array('arzen', $codes, true) ? '' : ' hidden';
    $forjaHidden = in_array('forjatech', $codes, true) ? '' : ' hidden';
    $plan = $values['plan_forjatech'] === 'taller' ? 'taller' : 'standard';

    return $notice.'<p><a class="dash-link" href="'.e(commercial_url()).'">Volver a Comercial</a></p>'
        .'<p class="note">Arma la cotización de uno, dos o los tres productos. El PDF muestra el catálogo y el total comercial.</p>'
        .'<form class="card commercial-form" method="post" action="'.e(commercial_url('cotizacion')).'" id="commercial-quote-form" data-catalog="'.e($catalogValue).'">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="doc" value="cotizacion">'
        .'<p class="form-title">Cotización comercial</p>'
        .commercial_document_fields_html($values)
        .'<div class="form-grid cols-2">'
        .commercial_product_checks($codes, 'Productos de esta cotización')
        .commercial_cycle_picker($values['ciclo'])
        .'</div>'
        .'<div class="commercial-qty" data-product="zentra"'.$zentraHidden.'><p class="form-section">Centra</p><div class="form-grid cols-2">'
        .commercial_field('access', 'Accesos (instalaciones)', $values['access'], 'number')
        .commercial_field('hardware', 'Accesos con hardware', $values['hardware'], 'number')
        .commercial_field('supervision', 'Supervisión (puestos)', $values['supervision'], 'number')
        .commercial_field('indexing', 'Indexación (empleados)', $values['indexing'], 'number')
        .commercial_field('observatory', 'Observatorio (instalaciones)', $values['observatory'], 'number')
        .'</div></div>'
        .'<div class="commercial-qty" data-product="arzen"'.$arzenHidden.'><p class="form-section">Arzen</p><div class="form-grid cols-2">'
        .commercial_field('armas', 'Armas', $values['armas'], 'number')
        .'</div></div>'
        .'<div class="commercial-qty" data-product="forjatech"'.$forjaHidden.'><p class="form-section">Forjatech</p><div class="form-grid cols-2">'
        .'<div class="field"><label for="plan_forjatech">Plan</label><select id="plan_forjatech" name="plan_forjatech">'
        .'<option value="standard"'.($plan === 'standard' ? ' selected' : '').'>Estándar</option>'
        .'<option value="taller"'.($plan === 'taller' ? ' selected' : '').'>Taller</option>'
        .'</select></div>'
        .commercial_field('talleres', 'Talleres', $values['talleres'], 'number')
        .'</div></div>'
        .'<div class="form-grid cols-2">'
        .'<div class="field"><label for="commercial_amount">Total comercial (esta cotización)</label><input id="commercial_amount" name="commercial_amount" type="number" min="0" step="1" value="'.e($values['commercial_amount']).'" placeholder="Igual al catálogo si se deja vacío"></div>'
        .'<div class="field commercial-catalog-live"><label>Catálogo actual</label><p id="commercial-catalog-total">'.e($catalogLabel).'</p>'
        .'<button type="button" class="dash-link" id="commercial-use-catalog">Usar precio catálogo</button></div>'
        .commercial_textarea('commercial_note', 'Nota comercial (opcional)', $values['commercial_note'], 2)
        .'<p class="form-actions"><button type="button" data-commercial-preview>Vista previa</button> '
        .'<button type="submit" name="accion" value="pdf">Descargar PDF</button> '
        .'<a class="dash-link" href="'.e(commercial_url()).'">Cancelar</a></p></div></form>'
        .commercial_preview_modal_html()
        .commercial_quote_script()
        .commercial_copy_script('cotizacion')
        .commercial_preview_script();
}

function commercial_preview_modal_html(): string
{
    return '<div class="commercial-preview-modal" id="commercial-preview-modal" hidden>'
        .'<div class="commercial-preview-modal__backdrop" data-commercial-preview-close></div>'
        .'<div class="commercial-preview-modal__card" role="dialog" aria-modal="true" aria-labelledby="commercial-preview-title">'
        .'<div class="commercial-preview-modal__head"><h2 id="commercial-preview-title">Vista previa</h2>'
        .'<button type="button" class="commercial-preview-modal__close" data-commercial-preview-close>Cerrar</button></div>'
        .'<div class="commercial-preview-modal__body" id="commercial-preview-body"></div>'
        .'<div class="commercial-preview-modal__actions">'
        .'<button type="button" id="commercial-preview-pdf">Descargar PDF</button>'
        .'<button type="button" class="commercial-preview-modal__close" data-commercial-preview-close>Cerrar</button>'
        .'</div></div></div>';
}

function commercial_preview_script(): string
{
    return '<script>
(function(){
  var form = document.querySelector("form.commercial-form");
  var modal = document.getElementById("commercial-preview-modal");
  var body = document.getElementById("commercial-preview-body");
  var previewBtn = document.querySelector("[data-commercial-preview]");
  var pdfBtn = document.getElementById("commercial-preview-pdf");
  if (!form || !modal || !body || !previewBtn) return;
  function openModal(){ modal.hidden = false; document.body.style.overflow = "hidden"; }
  function closeModal(){ modal.hidden = true; document.body.style.overflow = ""; }
  function payload(accion){
    var data = new FormData(form);
    data.set("accion", accion);
    data.set("ajax", "1");
    return data;
  }
  previewBtn.addEventListener("click", function(){
    body.innerHTML = "<p>Preparando vista previa…</p>";
    openModal();
    fetch(form.action, {method:"POST", body: payload("vista"), credentials:"same-origin", headers:{"Accept":"application/json"}})
      .then(function(res){ return res.json(); })
      .then(function(data){
        if (!data || !data.ok) {
          body.innerHTML = "<p class=\\"commercial-preview-modal__error\\">" + ((data && data.error) || "No se pudo armar la vista previa.") + "</p>";
          return;
        }
        body.innerHTML = data.html;
      })
      .catch(function(){
        body.innerHTML = "<p class=\\"commercial-preview-modal__error\\">No se pudo armar la vista previa.</p>";
      });
  });
  if (pdfBtn) {
    pdfBtn.addEventListener("click", function(){
      fetch(form.action, {method:"POST", body: payload("pdf"), credentials:"same-origin"})
        .then(function(res){
          var type = res.headers.get("content-type") || "";
          if (type.indexOf("application/pdf") === -1) {
            return res.json().then(function(data){
              body.innerHTML = "<p class=\\"commercial-preview-modal__error\\">" + ((data && data.error) || "No se pudo descargar el PDF.") + "</p>";
            });
          }
          return res.blob().then(function(blob){
            var link = document.createElement("a");
            var name = "documento-wcodex.pdf";
            var disp = res.headers.get("content-disposition") || "";
            var match = disp.match(/filename=\"([^\"]+)\"/);
            if (match) name = match[1];
            link.href = URL.createObjectURL(blob);
            link.download = name;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(link.href);
          });
        })
        .catch(function(){
          body.innerHTML = "<p class=\\"commercial-preview-modal__error\\">No se pudo descargar el PDF.</p>";
        });
    });
  }
  modal.querySelectorAll("[data-commercial-preview-close]").forEach(function(el){
    el.addEventListener("click", closeModal);
  });
  document.addEventListener("keydown", function(ev){
    if (ev.key === "Escape" && !modal.hidden) closeModal();
  });
})();
</script>';
}

function commercial_is_ajax(): bool
{
    return (string) ($_POST['ajax'] ?? '') === '1';
}

/** @param array{ok: bool, html?: string, error?: string} $payload */
function commercial_json_exit(array $payload): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function commercial_copy_script(string $kind): string
{
    $quote = $kind === 'cotizacion' ? 'true' : 'false';

    return '<script>
(function(){
  var form = document.querySelector("form.commercial-form");
  if (!form) return;
  var namesMap = {zentra:"Centra", arzen:"Arzen", forjatech:"Forjatech"};
  function selected(){
    return Array.prototype.map.call(form.querySelectorAll("input[name=\'productos[]\']:checked"), function(el){ return el.value; });
  }
  function label(codes){
    var names = codes.map(function(code){ return namesMap[code]; }).filter(Boolean);
    if (!names.length) return "WCodex";
    if (names.length === 1) return names[0];
    return names.slice(0, -1).join(", ") + " y " + names[names.length - 1];
  }
  function defaults(codes){
    var names = label(codes);
    var quote = '.$quote.';
    return {
      subject: (quote ? "Cotización comercial" : "Propuesta comercial") + " — " + names,
      introduction: quote
        ? "De acuerdo con la conversación sostenida y las necesidades expresadas por su organización, presentamos la siguiente cotización de " + names + ". El detalle contempla productos, cantidades y el valor comercial acordado para esta propuesta."
        : "Nos complace presentarle " + names + ", de WCodex. Esta propuesta resume el catálogo comercial vigente y el valor que aportamos a su operación.",
      highlight: quote
        ? "Esta cotización refleja un plan personalizado: el sistema calcula el precio de catálogo según cantidades y plan, y el valor comercial final puede ajustarse por alianza o estrategia comercial."
        : names + (codes.length === 1 ? " se presenta" : " se presentan") + " con los planes Bronce, Plata, Oro y Platino del catálogo vigente de Planes."
    };
  }
  var current = defaults(selected());
  form.querySelectorAll("input[name=\'productos[]\']").forEach(function(el){
    el.addEventListener("change", function(){
      var next = defaults(selected());
      ["subject","introduction","highlight"].forEach(function(id){
        var field = document.getElementById(id);
        if (field && field.value === current[id]) field.value = next[id];
      });
      current = next;
    });
  });
})();
</script>';
}

function commercial_quote_script(): string
{
    return '<script>
(function(){
  var form = document.getElementById("commercial-quote-form");
  if (!form) return;
  function selected(){
    return Array.prototype.map.call(form.querySelectorAll("input[name=\'productos[]\']:checked"), function(el){ return el.value; });
  }
  function sync(){
    var codes = selected();
    form.querySelectorAll(".commercial-qty").forEach(function(block){
      block.hidden = codes.indexOf(block.getAttribute("data-product")) === -1;
    });
  }
  form.querySelectorAll("input[name=\'productos[]\']").forEach(function(el){
    el.addEventListener("change", sync);
  });
  sync();
  var useBtn = document.getElementById("commercial-use-catalog");
  if (useBtn) {
    useBtn.addEventListener("click", function(){
      var total = form.getAttribute("data-catalog") || "";
      var field = document.getElementById("commercial_amount");
      if (field && total !== "") field.value = total;
    });
  }
})();
</script>';
}

/** @return array{lines: list<array{label: string, qty: string, metal: string, amount: float}>, catalog: float, error: string, codes: list<string>} */
function commercial_quote_calc(array $input): array
{
    $codes = commercial_selected_codes($input, false);
    $cycle = commercial_cycle((string) ($input['ciclo'] ?? 'mensual'));
    if ($codes === []) {
        return ['lines' => [], 'catalog' => 0.0, 'error' => 'Seleccione al menos un producto.', 'codes' => []];
    }
    $lines = [];
    $catalog = 0.0;
    if (in_array('zentra', $codes, true)) {
        $zentra = commercial_quote_zentra($input, $cycle);
        if ($zentra['error'] !== '') {
            return ['lines' => [], 'catalog' => 0.0, 'error' => $zentra['error'], 'codes' => $codes];
        }
        $lines = array_merge($lines, $zentra['lines']);
        $catalog += $zentra['catalog'];
    }
    if (in_array('arzen', $codes, true)) {
        $arzen = commercial_quote_local('arzen', $input, $cycle);
        if ($arzen['error'] !== '') {
            return ['lines' => [], 'catalog' => 0.0, 'error' => $arzen['error'], 'codes' => $codes];
        }
        $lines = array_merge($lines, $arzen['lines']);
        $catalog += $arzen['catalog'];
    }
    if (in_array('forjatech', $codes, true)) {
        $forja = commercial_quote_local('forjatech', $input, $cycle);
        if ($forja['error'] !== '') {
            return ['lines' => [], 'catalog' => 0.0, 'error' => $forja['error'], 'codes' => $codes];
        }
        $lines = array_merge($lines, $forja['lines']);
        $catalog += $forja['catalog'];
    }

    return ['lines' => $lines, 'catalog' => $catalog, 'error' => '', 'codes' => $codes];
}

/** @return array{lines: list<array{label: string, qty: string, metal: string, amount: float}>, catalog: float, error: string} */
function commercial_quote_zentra(array $input, string $cycle): array
{
    $modules = [
        'access' => ['label' => 'Centra · Accesos', 'qty' => (int) ($input['access'] ?? 0), 'one' => 'instalación', 'many' => 'instalaciones'],
        'hardware' => ['label' => 'Centra · Accesos con hardware', 'qty' => (int) ($input['hardware'] ?? 0), 'one' => 'instalación', 'many' => 'instalaciones'],
        'supervision' => ['label' => 'Centra · Supervisión', 'qty' => (int) ($input['supervision'] ?? 0), 'one' => 'puesto', 'many' => 'puestos'],
        'indexing' => ['label' => 'Centra · Indexación', 'qty' => (int) ($input['indexing'] ?? 0), 'one' => 'empleado', 'many' => 'empleados'],
        'observatory' => ['label' => 'Centra · Observatorio', 'qty' => (int) ($input['observatory'] ?? 0), 'one' => 'instalación', 'many' => 'instalaciones'],
    ];
    $raw = [];
    foreach ($modules as $key => $module) {
        if ($module['qty'] < 1) {
            continue;
        }
        $metalKey = commercial_zentra_metal_key($key === 'hardware' ? 'access' : $key, $module['qty']);
        $amount = commercial_zentra_unit_net($key, $metalKey) * $module['qty'];
        $raw[] = [
            'label' => $module['label'],
            'qty' => commercial_qty_label($module['qty'], $module['one'], $module['many']),
            'metal' => plan_metal_defs()[$metalKey]['label'],
            'monthly' => $amount,
        ];
    }
    if ($raw === []) {
        return ['lines' => [], 'catalog' => 0.0, 'error' => 'Indique al menos una cantidad de Centra.'];
    }
    $combo = (float) (zentra_pricing_catalog()['combo_discount'] ?? 0);
    usort($raw, static fn (array $a, array $b): int => $b['monthly'] <=> $a['monthly']);
    $lines = [];
    $catalog = 0.0;
    foreach ($raw as $index => $line) {
        $monthly = $index > 0 && $combo > 0 ? round($line['monthly'] * (1 - $combo), 2) : $line['monthly'];
        $amount = plan_cycle_amount($monthly, $cycle);
        $lines[] = [
            'label' => $line['label'].($index > 0 && $combo > 0 ? ' · combinado' : ''),
            'qty' => $line['qty'],
            'metal' => $line['metal'],
            'amount' => $amount,
        ];
        $catalog += $amount;
    }

    return ['lines' => $lines, 'catalog' => $catalog, 'error' => ''];
}

/** @return array{lines: list<array{label: string, qty: string, metal: string, amount: float}>, catalog: float, error: string} */
function commercial_quote_local(string $product, array $input, string $cycle): array
{
    $qty = $product === 'arzen' ? (int) ($input['armas'] ?? 0) : (int) ($input['talleres'] ?? 0);
    if ($qty < 1) {
        return ['lines' => [], 'catalog' => 0.0, 'error' => $product === 'arzen' ? 'Indique la cantidad de armas.' : 'Indique la cantidad de talleres.'];
    }
    $metalKey = company_plan_local_metal($qty) ?? 'bronce';
    $metal = plan_local_metal_defs()[$metalKey];
    $needle = $product === 'arzen' ? 'arma' : ((($input['plan_forjatech'] ?? '') === 'taller') ? 'taller' : 'standard');
    $source = local_plan_unit_price(commercial_local_plans($product), $cycle, $needle);
    $unit = (float) ($source['unit_pesos'] ?? 0);
    $admin = $unit * $qty;
    $prefix = $product === 'arzen' ? 'Arzen' : 'Forjatech';
    $label = $product === 'arzen' ? $prefix.' · Administración por arma' : ($prefix.' · Plan '.($needle === 'taller' ? 'Taller' : 'Estándar'));
    $lines = [[
        'label' => $label,
        'qty' => commercial_qty_label($qty, $product === 'arzen' ? 'arma' : 'taller', $product === 'arzen' ? 'armas' : 'talleres'),
        'metal' => $metal['label'],
        'amount' => $admin,
    ]];
    $catalog = $admin;
    $deployPrice = commercial_deploy_price($product);
    if ($deployPrice !== null) {
        $deploy = plan_deploy_amount($deployPrice, (float) $metal['deploy_fraction'], (float) $metal['discount'], $cycle);
        $lines[] = [
            'label' => $prefix.' · Despliegue inicial',
            'qty' => 'Rango '.$metal['label'],
            'metal' => $metal['label'],
            'amount' => $deploy,
        ];
        $catalog += $deploy;
    }

    return ['lines' => $lines, 'catalog' => $catalog, 'error' => ''];
}

/**
 * @param array<string, string> $data
 * @param array{lines: list<array{label: string, qty: string, metal: string, amount: float}>, catalog: float, error: string, codes: list<string>} $calc
 */
function commercial_quote_doc(array $data, array $calc, bool $withActions = true): string
{
    $commercial = trim($data['commercial_amount']);
    $total = $commercial === '' ? $calc['catalog'] : (float) $commercial;
    $html = '<div class="commercial-doc">'
        .'<p class="commercial-kicker">WCodex · Cotización comercial</p>'
        .'<h2>Cotización comercial</h2>'
        .'<p>'.e($data['city']).', '.e(commercial_date_label($data['date'])).'</p>'
        .'<p><b>Dirigido a:</b> '.e($data['directed_to']).'</p>'
        .'<p><b>Asunto:</b> '.e($data['subject']).'</p>'
        .'<p>Productos: '.e(commercial_product_names($calc['codes'])).'. Periodicidad '.e(commercial_period_word($data['ciclo'])).'.</p>'
        .'<h3>Introducción</h3><p>'.e($data['introduction']).'</p>'
        .'<div class="commercial-highlight"><h3>Lo que destaca</h3><p>'.e($data['highlight']).'</p></div>'
        .'<table><tr><th>Concepto</th><th>Cantidad</th><th>Plan</th><th>Valor</th></tr>';
    foreach ($calc['lines'] as $line) {
        $html .= '<tr><td>'.e($line['label']).'</td><td>'.e($line['qty']).'</td><td>'.e($line['metal']).'</td><td>'.e(plan_money_amount((float) $line['amount'])).'</td></tr>';
    }
    $html .= '</table>'
        .'<p>Catálogo: <b>'.e(plan_money_amount($calc['catalog'])).'</b> · Total comercial: <b>'.e(plan_money_amount($total)).'</b></p>';
    if ($data['commercial_note'] !== '') {
        $html .= '<p>Nota comercial: '.e($data['commercial_note']).'</p>';
    }
    $html .= '<h3>Conclusiones</h3><p>'.e($data['conclusions']).'</p>'
        .'<p>Atentamente,</p><p><b>'.e($data['presenter_name']).'</b><br>'
        .e($data['presenter_role'])
        .($data['presenter_phone'] !== '' ? '<br>'.e($data['presenter_phone']) : '')
        .($data['presenter_email'] !== '' ? '<br>'.e($data['presenter_email']) : '')
        .'<br>WCodex · Centra, Arzen y Forjatech</p>';
    if ($withActions) {
        $html .= '<form method="post" action="'.e(commercial_url('cotizacion')).'" class="commercial-print">'
            .commercial_hidden_fields($data, $calc['codes'], 'cotizacion')
            .'<button type="submit" name="accion" value="pdf">Descargar PDF</button> '
            .'<a class="dash-link" href="'.e(commercial_url('cotizacion')).'">Volver al formulario</a></form>';
    }

    return $html.'</div>';
}

function commercial_product_picker(string $selected): string
{
    $html = '<div class="field"><label for="producto">Producto</label><select id="producto" name="producto" onchange="location.href=\''.e(commercial_url((string) ($_GET['doc'] ?? 'presentacion'))).'&producto=\'+this.value+\'&ciclo=\'+(document.getElementById(\'ciclo\')?document.getElementById(\'ciclo\').value:\'mensual\')">';
    foreach (commercial_products() as $product) {
        $html .= '<option value="'.e($product['code']).'"'.($selected === $product['code'] ? ' selected' : '').'>'.e($product['name']).'</option>';
    }

    return $html.'</select></div>';
}

function commercial_deck_form(string $product, string $cycle): string
{
    return '<p><a class="dash-link" href="'.e(commercial_url()).'">Volver a Comercial</a></p>'
        .'<form class="card" method="get" action="/index.php">'
        .'<input type="hidden" name="p" value="comercial">'
        .'<input type="hidden" name="doc" value="presentacion">'
        .'<input type="hidden" name="ver" value="1">'
        .'<p class="form-title">Presentación comercial</p>'
        .'<div class="form-grid cols-2">'
        .commercial_product_picker($product)
        .commercial_cycle_picker($cycle)
        .'<div class="field"><label for="dirigido">Dirigido a</label><input id="dirigido" name="dirigido" value="'.e((string) ($_GET['dirigido'] ?? '')).'"></div>'
        .'<p class="form-actions"><button type="submit">Ver presentación</button></p></div></form>';
}

function commercial_deck_doc(string $product, string $cycle, string $directedTo): string
{
    $info = commercial_products()[commercial_product_code($product)];
    $features = match ($info['code']) {
        'arzen' => [
            'Administración mensual o anual por arma.',
            'Despliegue inicial por rango Bronce, Plata, Oro o Platino.',
            'Nápoles usa el mismo catálogo de Arzen.',
        ],
        'forjatech' => [
            'Plan Estándar del taller de armería.',
            'Plan Taller del software de armería.',
            'Despliegue inicial por rango, igual que en Planes.',
        ],
        default => [
            'Accesos por instalación, con opción de hardware.',
            'Supervisión por puesto. Se puede contratar sola.',
            'Indexación por empleado, con carpetas y documentos.',
            'Observatorio por instalación. Se puede contratar solo.',
        ],
    };
    $html = '<div class="commercial-doc commercial-deck">'
        .'<section class="commercial-slide"><p class="commercial-kicker">WCodex</p><h2>'.e($info['name']).'</h2>'
        .'<p>'.e($info['summary']).'</p>'
        .($directedTo !== '' ? '<p>Dirigido a '.e($directedTo).'</p>' : '')
        .'</section>'
        .'<section class="commercial-slide"><h3>Alcance</h3><ul>';
    foreach ($features as $feature) {
        $html .= '<li>'.e($feature).'</li>';
    }
    $html .= '</ul></section>'
        .'<section class="commercial-slide"><h3>Planes '.e(commercial_period_word($cycle)).'</h3>'
        .commercial_tables_html($info['code'], $cycle).'</section>'
        .'<section class="commercial-slide"><h3>Siguientes pasos</h3>'
        .'<p>Revisar cantidades, emitir la cotización y activar el plan en Empresas.</p></section>'
        .'<p class="commercial-print"><button type="button" onclick="window.print()">Imprimir presentación</button> '
        .'<a class="dash-link" href="'.e(commercial_url('presentacion', $info['code'], $cycle)).'">Volver al formulario</a></p></div>';

    return $html;
}

function page_comercial_wcodex(array $user): void
{
    $doc = (string) ($_GET['doc'] ?? $_POST['doc'] ?? '');
    $product = (string) ($_GET['producto'] ?? $_POST['producto'] ?? 'zentra');
    $cycle = commercial_cycle((string) ($_GET['ciclo'] ?? $_POST['ciclo'] ?? 'mensual'));
    $directedTo = trim((string) ($_GET['dirigido'] ?? $_POST['dirigido'] ?? ''));
    $body = '';
    $title = 'Comercial';
    $input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;

    if ($doc === 'propuesta') {
        $title = 'Propuesta comercial';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $codes = commercial_selected_codes($input, false);
            $validated = commercial_validate_document($input);
            if ($codes === []) {
                if (commercial_is_ajax()) {
                    commercial_json_exit(['ok' => false, 'error' => 'Seleccione al menos un producto.']);
                }
                $body = commercial_proposal_form($user, $input, '<p class="err">Seleccione al menos un producto.</p>');
            } elseif (!$validated['ok']) {
                if (commercial_is_ajax()) {
                    commercial_json_exit(['ok' => false, 'error' => $validated['error']]);
                }
                $body = commercial_proposal_form($user, $input, '<p class="err">'.e($validated['error']).'</p>');
            } elseif ((string) ($_POST['accion'] ?? '') === 'pdf') {
                $filename = 'propuesta-comercial-wcodex-'.date('Ymd-His').'.pdf';
                commercial_pdf_download(commercial_pdf_proposal($validated['data'], $codes, $validated['data']['ciclo']), $filename);
            } else {
                $html = commercial_proposal_doc($validated['data'], $codes, !commercial_is_ajax());
                if (commercial_is_ajax()) {
                    commercial_json_exit(['ok' => true, 'html' => $html]);
                }
                $body = $html;
            }
        } else {
            $body = commercial_proposal_form($user, $input);
        }
    } elseif ($doc === 'cotizacion') {
        $title = 'Cotización comercial';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $validated = commercial_validate_document($input);
            $calc = commercial_quote_calc($input);
            if (!$validated['ok']) {
                if (commercial_is_ajax()) {
                    commercial_json_exit(['ok' => false, 'error' => $validated['error']]);
                }
                $body = commercial_quote_form($user, $input, '<p class="err">'.e($validated['error']).'</p>');
            } elseif ($calc['error'] !== '') {
                if (commercial_is_ajax()) {
                    commercial_json_exit(['ok' => false, 'error' => $calc['error']]);
                }
                $body = commercial_quote_form($user, $input, '<p class="err">'.e($calc['error']).'</p>');
            } elseif ((string) ($_POST['accion'] ?? '') === 'pdf') {
                $commercial = trim($validated['data']['commercial_amount']);
                $total = $commercial === '' ? $calc['catalog'] : (float) $commercial;
                $filename = 'cotizacion-wcodex-'.date('Ymd-His').'.pdf';
                commercial_pdf_download(commercial_pdf_quote($validated['data'], $calc, $total, $validated['data']['ciclo']), $filename);
            } else {
                $html = commercial_quote_doc($validated['data'], $calc, !commercial_is_ajax());
                if (commercial_is_ajax()) {
                    commercial_json_exit(['ok' => true, 'html' => $html]);
                }
                $body = $html;
            }
        } else {
            $body = commercial_quote_form($user, $input);
        }
    } elseif ($doc === 'presentacion') {
        $title = 'Presentación comercial';
        $body = ((string) ($_GET['ver'] ?? '') === '1')
            ? commercial_deck_doc(commercial_product_code($product), $cycle, $directedTo)
            : commercial_deck_form(commercial_product_code($product), $cycle);
    } else {
        $body = commercial_index_html();
    }

    layout($title, $body, $user, 'Centra, Arzen y Forjatech.');
}
