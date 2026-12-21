<?php

declare(strict_types=1);

function zentra_rows(string $sql): array
{
    $GLOBALS['zentra_query_error'] = '';
    if (!database_exists('zentra')) {
        $GLOBALS['zentra_query_error'] = 'La base local de Zentra no está disponible.';

        return [];
    }
    try {
        return product_reader()->query($sql)->fetchAll();
    } catch (Throwable $exception) {
        $GLOBALS['zentra_query_error'] = $exception->getMessage();

        return [];
    }
}

function zentra_query_notice(): string
{
    $error = trim((string) ($GLOBALS['zentra_query_error'] ?? ''));

    return $error === '' ? '' : '<p class="err">No se pudo leer Zentra: '.e($error).'</p>';
}

function zentra_pricing_catalog(): array
{
    $defaultsPath = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'Zentra'.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'catalog.php';
    $defaults = is_file($defaultsPath) ? require $defaultsPath : [];
    $rows = zentra_rows('SELECT catalog, currency, updated_at FROM zentra.pricing_settings ORDER BY id DESC LIMIT 1');
    $stored = [];
    if ($rows !== [] && is_string($rows[0]['catalog'] ?? null) && $rows[0]['catalog'] !== '') {
        $decoded = json_decode((string) $rows[0]['catalog'], true);
        if (is_array($decoded)) {
            $stored = $decoded;
        }
    }

    return [
        'source' => $stored === [] ? 'defaults' : 'stored',
        'updated_at' => (string) ($rows[0]['updated_at'] ?? ''),
        'currency' => (string) ($rows[0]['currency'] ?? 'COP'),
        'units' => is_array($stored['units'] ?? null) ? $stored['units'] : ($defaults['default_units'] ?? []),
        'discounts' => is_array($stored['discounts'] ?? null) ? $stored['discounts'] : ($defaults['default_discounts'] ?? []),
        'combo_discount' => (float) ($stored['combo_discount'] ?? $defaults['default_combo_discount'] ?? 0),
        'availability' => is_array($stored['availability'] ?? null) ? $stored['availability'] : ($defaults['default_availability'] ?? []),
    ];
}

function page_catalogos(array $user): void
{
    $notice = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'crear-tipo') {
            $result = zentra_internal_call('/wcodex/catalogs/document-types', [
                'name' => trim((string) ($_POST['name'] ?? '')),
                'is_active' => true,
            ]);
            $notice = !empty($result['ok'])
                ? '<p class="ok">Tipo de documento creado en Zentra.</p>'
                : '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo crear el tipo.')).'</p>';
        } elseif ($action === 'toggle-tipo') {
            $result = zentra_internal_call('/wcodex/catalogs/document-types/toggle', [
                'id' => (int) ($_POST['id'] ?? 0),
            ]);
            $notice = !empty($result['ok'])
                ? '<p class="ok">Estado del tipo actualizado.</p>'
                : '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo actualizar el tipo.')).'</p>';
        }
    }
    $types = zentra_rows('SELECT id, code, name, is_active, sort_order FROM zentra.identity_document_types ORDER BY sort_order, id');
    $typesError = zentra_query_notice();
    $catalog = zentra_pricing_catalog();
    $body = $notice.$typesError.'<p class="note">Catálogos de plataforma leídos de Zentra. La operación de cargos y observatorio sigue en el producto.</p>';
    $body .= '<h2>Catálogo de precios</h2>';
    $body .= $catalog['source'] === 'defaults'
        ? '<p class="note">Zentra no tiene un JSON de catálogo guardado. Se muestran los valores por defecto de <code>config/catalog.php</code>'.($catalog['updated_at'] !== '' ? ', fila de precios actualizada el '.e($catalog['updated_at']) : '').'.</p>'
        : '<p class="note">Catálogo guardado en Zentra, actualizado el '.e($catalog['updated_at']).'.</p>';
    $body .= '<table><tr><th>Unidad</th><th>Valor mensual</th></tr>';
    $unitLabels = [
        'access' => 'Accesos',
        'access_hardware' => 'Accesos con hardware',
        'supervision' => 'Supervisión',
        'indexing' => 'Indexación por empleado',
        'observatory' => 'Observatorio',
    ];
    foreach ($unitLabels as $key => $label) {
        $body .= '<tr><td>'.e($label).'</td><td>$'.number_format((float) ($catalog['units'][$key] ?? 0), 0, ',', '.').'</td></tr>';
    }
    $body .= '</table><h2>Descuentos por plan</h2><table><tr><th>Producto</th><th>Bronce</th><th>Plata</th><th>Oro</th><th>Platino</th></tr>';
    foreach (['access' => 'Accesos', 'supervision' => 'Supervisión', 'indexing' => 'Indexación', 'observatory' => 'Observatorio'] as $product => $label) {
        $row = is_array($catalog['discounts'][$product] ?? null) ? $catalog['discounts'][$product] : [];
        $body .= '<tr><td>'.e($label).'</td>';
        foreach (['bronce', 'plata', 'oro', 'platino'] as $metal) {
            $body .= '<td>'.number_format(((float) ($row[$metal] ?? 0)) * 100, 0).'%</td>';
        }
        $body .= '</tr>';
    }
    $body .= '</table><p class="note">Descuento por combinar: '.number_format($catalog['combo_discount'] * 100, 0).'%. Disponibilidad: ';
    $availability = [];
    foreach ($catalog['availability'] as $key => $enabled) {
        $availability[] = e((string) $key).' '.(filter_var($enabled, FILTER_VALIDATE_BOOLEAN) ? 'sí' : 'no');
    }
    $body .= implode(', ', $availability).'.</p>';
    $body .= '<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="action" value="crear-tipo">'
        .'<p class="form-title">Nuevo tipo de documento</p><div class="form-grid cols-2">'
        .'<div class="field"><label for="name">Nombre</label><input id="name" name="name" required></div>'
        .'<p class="form-actions"><button type="submit">Agregar tipo</button></p></div></form>';
    $body .= '<h2>Tipos de documento</h2><table><tr><th>Código</th><th>Nombre</th><th>Activo</th><th></th></tr>';
    foreach ($types as $row) {
        $toggle = '<form method="post" style="display:inline"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
            .'<input type="hidden" name="action" value="toggle-tipo"><input type="hidden" name="id" value="'.(int) $row['id'].'">'
            .'<button type="submit" class="dash-link">'.(((int) ($row['is_active'] ?? 0)) === 1 ? 'Desactivar' : 'Activar').'</button></form>';
        $body .= '<tr><td>'.e((string) ($row['code'] ?? '')).'</td><td>'.e((string) ($row['name'] ?? '')).'</td><td>'.(((int) ($row['is_active'] ?? 0)) === 1 ? 'Sí' : 'No').'</td><td>'.$toggle.'</td></tr>';
    }
    if ($types === []) {
        $body .= '<tr><td colspan="4">Sin tipos en la base local de Zentra.</td></tr>';
    }
    $body .= '</table>';
    layout('Catálogos', $body, $user);
}

function page_pagos(array $user): void
{
    $rows = zentra_rows(
        'SELECT commercial_payments.id, security_companies.legal_name, commercial_payments.amount, commercial_payments.method,
                commercial_payments.status, commercial_payments.payment_intent, commercial_payments.paid_at
         FROM zentra.commercial_payments
         LEFT JOIN zentra.security_companies ON security_companies.id = commercial_payments.security_company_id
         ORDER BY commercial_payments.id DESC'
    );
    $paymentsError = zentra_query_notice();
    $companies = zentra_rows(
        'SELECT id, legal_name, billing_cycle, subscription_status, is_active, package_ends_at,
                package_price_monthly, package_price_annual, supervision_package_price_monthly, supervision_package_price_annual,
                indexing_price_monthly, indexing_price_annual, observatory_price_monthly, observatory_price_annual
         FROM zentra.security_companies WHERE deleted_at IS NULL ORDER BY legal_name'
    );
    $body = $paymentsError.'<p class="note">Pagos de Zentra, incluidos checkout local y registro manual. El driver de producción sigue en el producto hasta conectar la pasarela.</p>';
    $body .= '<h2>Valor de licencia contratado</h2><table><tr><th>Empresa</th><th>Estado</th><th>Ciclo</th><th>Valor</th><th>Vence</th><th>Servicio</th></tr>';
    foreach ($companies as $company) {
        $body .= '<tr><td>'.e((string) $company['legal_name']).'</td><td>'.e((string) $company['subscription_status'])
            .'</td><td>'.e((string) $company['billing_cycle']).'</td><td>$'.number_format(zentra_contracted_amount($company), 0, ',', '.')
            .'</td><td>'.e((string) ($company['package_ends_at'] ?? '')).'</td><td>'.(((int) $company['is_active'] === 1) ? 'Activo' : 'Cortado').'</td></tr>';
    }
    if ($companies === []) {
        $body .= '<tr><td colspan="6">No hay empresas en Zentra local.</td></tr>';
    }
    $body .= '</table><h2>Movimientos de pago</h2><table><tr><th>Id</th><th>Empresa</th><th>Monto</th><th>Método</th><th>Estado</th><th>Intención</th><th>Fecha</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e((string) $row['id']).'</td><td>'.e((string) ($row['legal_name'] ?? '')).'</td><td>'.e((string) $row['amount'])
            .'</td><td>'.e((string) $row['method']).'</td><td>'.e((string) $row['status']).'</td><td>'.e((string) ($row['payment_intent'] ?? ''))
            .'</td><td>'.e((string) ($row['paid_at'] ?? '')).'</td></tr>';
    }
    if ($rows === []) {
        $body .= '<tr><td colspan="7">No hay pagos registrados en Zentra local. La ficha de SJ Seguridad también muestra movimientos vacíos.</td></tr>';
    }
    $body .= '</table>';
    layout('Pagos', $body, $user);
}

function page_documentos(array $user): void
{
    $corpus = zentra_rows('SELECT type, version, title, effective_from FROM zentra.legal_corpus_versions ORDER BY type, id DESC');
    $trd = zentra_rows('SELECT series, subseries FROM zentra.document_retention_series ORDER BY id');
    $body = '<h2>Normativa</h2><table><tr><th>Tipo</th><th>Versión</th><th>Título</th><th>Vigente desde</th></tr>';
    foreach ($corpus as $row) {
        $body .= '<tr><td>'.e((string) $row['type']).'</td><td>'.e((string) ($row['version'] ?? '')).'</td><td>'.e((string) ($row['title'] ?? ''))
            .'</td><td>'.e((string) ($row['effective_from'] ?? '')).'</td></tr>';
    }
    if ($corpus === []) {
        $body .= '<tr><td colspan="4">Sin corpus legal en Zentra local.</td></tr>';
    }
    $body .= '</table><h2>TRD</h2><table><tr><th>Serie</th><th>Subserie</th></tr>';
    foreach ($trd as $row) {
        $body .= '<tr><td>'.e((string) ($row['series'] ?? '')).'</td><td>'.e((string) ($row['subseries'] ?? '')).'</td></tr>';
    }
    if ($trd === []) {
        $body .= '<tr><td colspan="2">Sin series TRD en Zentra local.</td></tr>';
    }
    $body .= '</table>';
    layout('Documentos', $body, $user);
}

function zentra_contracted_amount(array $company): float
{
    $annual = (($company['billing_cycle'] ?? '') === 'annual');
    $suffix = $annual ? '_annual' : '_monthly';

    return round(
        (float) ($company['package_price'.$suffix] ?? 0)
        + (float) ($company['supervision_package_price'.$suffix] ?? 0)
        + (float) ($company['indexing_price'.$suffix] ?? 0)
        + (float) ($company['observatory_price'.$suffix] ?? 0),
        2
    );
}

function page_empresas(array $user): void
{
    $notice = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $companyId = (int) ($_POST['company_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        if ($companyId > 0 && $action === 'cortar') {
            $result = zentra_internal_call('/wcodex/companies/cut', ['company_id' => $companyId]);
            $notice = !empty($result['ok'])
                ? '<p class="ok">Servicio cortado en Zentra.</p>'
                : '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo cortar el servicio.')).'</p>';
        } elseif ($companyId > 0 && $action === 'reactivar') {
            $result = zentra_internal_call('/wcodex/companies/reactivate', ['company_id' => $companyId]);
            $notice = !empty($result['ok'])
                ? '<p class="ok">Servicio reactivado en Zentra.</p>'
                : '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo reactivar el servicio.')).'</p>';
        } elseif ($action === 'crear') {
            $result = zentra_internal_call('/wcodex/companies', [
                'legal_name' => trim((string) ($_POST['legal_name'] ?? '')),
                'trade_name' => trim((string) ($_POST['trade_name'] ?? '')),
                'tax_id' => trim((string) ($_POST['tax_id'] ?? '')),
                'party_type' => (string) ($_POST['party_type'] ?? 'legal_entity'),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'phone' => trim((string) ($_POST['phone'] ?? '')),
                'billing_cycle' => (string) ($_POST['billing_cycle'] ?? 'monthly'),
                'manual_seats' => (int) ($_POST['manual_seats'] ?? 0),
                'hardware_seats' => (int) ($_POST['hardware_seats'] ?? 0),
                'supervision_seats' => (int) ($_POST['supervision_seats'] ?? 0),
                'indexing_seats' => (int) ($_POST['indexing_seats'] ?? 0),
                'observatory_seats' => (int) ($_POST['observatory_seats'] ?? 0),
                'address' => trim((string) ($_POST['address'] ?? '')),
                'city' => trim((string) ($_POST['city'] ?? '')),
                'department' => trim((string) ($_POST['department'] ?? '')),
            ]);
            $notice = !empty($result['ok'])
                ? '<p class="ok">Empresa creada en Zentra y ficha enviada a WCodex.</p>'
                : '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo crear la empresa.')).'</p>';
        }
    }

    $rows = zentra_rows(
        'SELECT id, legal_name, tax_id, email, city, billing_cycle, subscription_status, is_active, price_locked,
                package_price_monthly, package_price_annual, supervision_package_price_monthly, supervision_package_price_annual,
                indexing_price_monthly, indexing_price_annual, observatory_price_monthly, observatory_price_annual,
                package_ends_at, grace_ends_at
         FROM zentra.security_companies WHERE deleted_at IS NULL ORDER BY legal_name'
    );
    $companiesError = zentra_query_notice();
    $body = $notice.$companiesError.'<p class="note">Empresas de Zentra. El valor es el contratado. El corte y la reactivación se aplican en el producto.</p>';
    $body .= '<table><tr><th>Empresa</th><th>NIT</th><th>Estado</th><th>Valor</th><th>Vence</th><th></th></tr>';
    foreach ($rows as $row) {
        $amount = zentra_contracted_amount($row);
        $actions = '';
        if ((int) $row['is_active'] === 1) {
            $actions = zentra_company_action((int) $row['id'], 'cortar', 'Cortar');
        } else {
            $actions = zentra_company_action((int) $row['id'], 'reactivar', 'Reactivar');
        }
        $body .= '<tr><td>'.e($row['legal_name']).'</td><td>'.e((string) $row['tax_id']).'</td><td>'.e((string) $row['subscription_status'])
            .'</td><td>$'.number_format($amount, 0, ',', '.').'</td><td>'.e((string) ($row['package_ends_at'] ?? '')).'</td><td>'.$actions.'</td></tr>';
    }
    if ($rows === []) {
        $body .= '<tr><td colspan="6">No hay empresas en Zentra local.</td></tr>';
    }
    $body .= '</table>';
    $body .= '<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="action" value="crear"><p class="form-title">Alta de empresa Zentra</p><div class="form-grid">'
        .'<div class="field"><label for="legal_name">Razón social</label><input id="legal_name" name="legal_name" required></div>'
        .'<div class="field"><label for="trade_name">Nombre comercial</label><input id="trade_name" name="trade_name" required></div>'
        .'<div class="field"><label for="tax_id">NIT</label><input id="tax_id" name="tax_id" required></div>'
        .'<div class="field"><label for="party_type">Tipo</label><select id="party_type" name="party_type"><option value="legal_entity">Persona jurídica</option><option value="natural_person">Persona natural</option></select></div>'
        .'<div class="field"><label for="email">Correo</label><input id="email" name="email" type="email" required></div>'
        .'<div class="field"><label for="phone">Teléfono</label><input id="phone" name="phone" required></div>'
        .'<div class="field"><label for="address">Dirección</label><input id="address" name="address" required></div>'
        .'<div class="field"><label for="city">Ciudad</label><input id="city" name="city" required></div>'
        .'<div class="field"><label for="department">Departamento</label><input id="department" name="department" required></div>'
        .'<div class="field"><label for="billing_cycle">Ciclo</label><select id="billing_cycle" name="billing_cycle"><option value="monthly">Mensual</option><option value="annual">Anual</option></select></div>'
        .'<div class="field"><label for="manual_seats">Accesos manuales</label><input id="manual_seats" name="manual_seats" type="number" min="0" value="1"></div>'
        .'<div class="field"><label for="hardware_seats">Accesos hardware</label><input id="hardware_seats" name="hardware_seats" type="number" min="0" value="0"></div>'
        .'<div class="field"><label for="supervision_seats">Supervisión</label><input id="supervision_seats" name="supervision_seats" type="number" min="0" value="0"></div>'
        .'<div class="field"><label for="indexing_seats">Indexación</label><input id="indexing_seats" name="indexing_seats" type="number" min="0" value="0"></div>'
        .'<div class="field"><label for="observatory_seats">Observatorio</label><input id="observatory_seats" name="observatory_seats" type="number" min="0" value="0"></div>'
        .'<p class="form-actions"><button type="submit">Crear empresa</button></p></div></form>';
    layout('Empresas Zentra', $body, $user);
}

function page_comercial(array $user): void
{
    $zentraUrl = rtrim(env_value('ZENTRA_URL') ?: 'http://zentra.test', '/');
    $catalog = zentra_pricing_catalog();
    $body = zentra_query_notice().'<p class="note">Las cotizaciones de Zentra no se guardan en una tabla: se arman en el panel de plataforma y se descargan en PDF o PPTX. El panel original sigue disponible en local para comparar.</p>';
    $body .= '<table><tr><th>Documento</th><th>Qué hace</th><th></th></tr>'
        .'<tr><td>Propuesta comercial</td><td>PDF con los cuatro planes.</td><td><a class="dash-link" href="'.e($zentraUrl.'/admin/comercial/propuesta').'" target="_blank" rel="noopener">Abrir en Zentra</a></td></tr>'
        .'<tr><td>Cotización</td><td>Plan personalizado y total comercial editable.</td><td><a class="dash-link" href="'.e($zentraUrl.'/admin/comercial/cotizacion').'" target="_blank" rel="noopener">Abrir en Zentra</a></td></tr>'
        .'<tr><td>Presentación</td><td>PowerPoint comercial.</td><td><a class="dash-link" href="'.e($zentraUrl.'/admin/comercial/presentacion').'" target="_blank" rel="noopener">Abrir en Zentra</a></td></tr>'
        .'</table>';
    $body .= '<h2>Referencia de catálogo</h2><p class="note">Accesos $'.number_format((float) ($catalog['units']['access'] ?? 0), 0, ',', '.')
        .' /mes por instalación. Combinar productos: −'.number_format($catalog['combo_discount'] * 100, 0).'%.</p>';
    layout('Comercial', $body, $user);
}

function zentra_company_action(int $id, string $action, string $label): string
{
    return '<form method="post" style="display:inline"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="company_id" value="'.$id.'"><input type="hidden" name="action" value="'.e($action).'">'
        .'<button type="submit" class="dash-link">'.e($label).'</button></form>';
}
