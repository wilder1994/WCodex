<?php

declare(strict_types=1);

function company_zentra_company_id(int $customerId): ?int
{
    $key = company_zentra_key($customerId);
    if ($key === null || !ctype_digit($key)) {
        return null;
    }

    return (int) $key;
}

function company_zentra_fetch(string $sql, array $params = []): array
{
    if (!database_exists('zentra')) {
        return [];
    }
    try {
        $statement = product_reader()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    } catch (Throwable) {
        return [];
    }
}

function company_zentra_fetch_one(string $sql, array $params = []): ?array
{
    $rows = company_zentra_fetch($sql, $params);

    return $rows[0] ?? null;
}

function company_legal_type_label(string $type): string
{
    return match ($type) {
        'contract' => 'Contrato',
        'invoice' => 'Factura',
        'act' => 'Acta',
        'legal_corpus' => 'Normativa',
        'attachment' => 'Adjunto',
        default => $type !== '' ? $type : '—',
    };
}

function company_evidence_label(string $type): string
{
    return match ($type) {
        'subscription_accepted' => 'Aceptación contractual',
        'payment_recorded' => 'Pago registrado',
        'invoice_issued' => 'Factura emitida',
        'membership_cancelled' => 'Cancelación de membresía',
        'membership_reactivated' => 'Reactivación de membresía',
        'package_change_scheduled' => 'Cambio de plan programado',
        'package_change_applied' => 'Cambio de plan aplicado',
        'company_suspended' => 'Suspensión',
        'company_archived' => 'Archivo comercial',
        'client_released' => 'Retiro de conjunto',
        'tenant_purged' => 'Purga operativa',
        default => $type !== '' ? $type : 'Sin evento',
    };
}

function company_payment_method_zentra_label(string $method): string
{
    return match (mb_strtolower($method)) {
        'gateway' => 'Pasarela (sandbox/live)',
        'manual' => 'Registro manual',
        default => $method !== '' ? panel_payment_method_label($method) : '—',
    };
}

function company_contract_key_from_sku(?string $sku): ?string
{
    if ($sku === null || !preg_match('/^pack_(\d{1,5})_(manual|hardware)$/', $sku, $match)) {
        return null;
    }
    $seats = (int) $match[1];
    $metal = match (true) {
        $seats <= 0 => 'bronce',
        $seats <= 5 => 'bronce',
        $seats <= 15 => 'plata',
        $seats <= 40 => 'oro',
        default => 'platino',
    };

    return $metal.'_'.$match[2];
}

function company_current_corpus(?array $zentra): array
{
    $globals = company_zentra_fetch(
        "SELECT type, version, title, package_sku, content, content_hash
         FROM zentra.legal_corpus_versions
         WHERE superseded_at IS NULL AND package_sku IS NULL AND type <> 'contract'
         ORDER BY type"
    );
    $contractKey = company_contract_key_from_sku(isset($zentra['package_sku']) ? (string) $zentra['package_sku'] : null);
    if ($contractKey === null) {
        return $globals;
    }
    $contract = company_zentra_fetch_one(
        "SELECT type, version, title, package_sku, content, content_hash
         FROM zentra.legal_corpus_versions
         WHERE superseded_at IS NULL AND type = 'contract' AND package_sku = ?
         LIMIT 1",
        [$contractKey]
    );
    if ($contract === null) {
        return $globals;
    }

    return array_merge([$contract], $globals);
}

function company_identity_document_options(): array
{
    $rows = company_zentra_fetch(
        'SELECT code, name FROM zentra.identity_document_types WHERE is_active = 1 ORDER BY sort_order, name'
    );
    if ($rows !== []) {
        return $rows;
    }

    return [
        ['code' => 'RC', 'name' => 'Registro civil'],
        ['code' => 'TI', 'name' => 'Tarjeta de identidad'],
        ['code' => 'CC', 'name' => 'Cédula de ciudadanía'],
        ['code' => 'CE', 'name' => 'Cédula de extranjería'],
        ['code' => 'PPT', 'name' => 'Permiso por Protección Temporal'],
        ['code' => 'NIT', 'name' => 'NIT'],
        ['code' => 'PA', 'name' => 'Pasaporte'],
    ];
}

function company_corpus_list_html(array $corpus, bool $withChecks): string
{
    if ($corpus === []) {
        return '<p class="ficha-muted">No hay corpus contractual vigente.</p>';
    }
    $html = '<div class="ficha-corpus">';
    foreach ($corpus as $doc) {
        $type = (string) ($doc['type'] ?? '');
        $title = (string) ($doc['title'] ?? 'Documento');
        $version = (string) ($doc['version'] ?? '?');
        $content = (string) ($doc['content'] ?? '');
        $html .= '<div class="ficha-corpus-item'.($withChecks ? '' : ' is-plain').'">';
        if ($withChecks) {
            $html .= '<label class="ficha-check"><input type="checkbox" name="accept_docs['.e($type).']" value="1" required> Acepto</label>';
        }
        $html .= '<details><summary>'.e($title).' <i>(v'.e($version).')</i></summary>';
        if ($content !== '') {
            $html .= '<div class="ficha-corpus-body">'.e($content).'</div>';
        }
        $html .= '</details></div>';
    }

    return $html.'</div>';
}

function company_expediente_html(int $customerId, string $notice): string
{
    $companyId = company_zentra_company_id($customerId);
    $product = company_selected_product($customerId);
    $historialUrl = company_product_url($customerId, $product, 'historial');
    if ($companyId === null) {
        return $notice
            .'<div class="ficha-docs-grid">'
            .'<section class="card ficha-docs-card"><p class="form-title">Documentos legales</p>'
            .'<p class="ficha-muted">Contratos, normativa y corpus — sin facturas.</p>'
            .'<p class="ficha-muted">Esta empresa no tiene expediente de Centra.</p></section>'
            .'<section class="card ficha-docs-card"><p class="form-title">Aceptación contractual</p>'
            .'<p class="ficha-muted">La aceptación contractual aplica a empresas con Centra.</p></section>'
            .'</div>';
    }

    $documents = company_zentra_fetch(
        "SELECT type, title, reference_number, issued_at, is_demo
         FROM zentra.platform_documents
         WHERE security_company_id = ? AND type <> 'invoice'
         ORDER BY issued_at DESC, id DESC",
        [$companyId]
    );
    $acceptance = company_zentra_fetch_one(
        'SELECT * FROM zentra.subscription_acceptances WHERE security_company_id = ? ORDER BY accepted_at DESC, id DESC LIMIT 1',
        [$companyId]
    );
    $zentra = company_zentra_row($customerId);
    $corpus = company_current_corpus($zentra);

    $docRows = '';
    foreach ($documents as $doc) {
        $demo = ((int) ($doc['is_demo'] ?? 0) === 1) ? ' <i>demo</i>' : '';
        $docRows .= '<tr><td>'.e(company_legal_type_label((string) ($doc['type'] ?? ''))).'</td>'
            .'<td>'.e((string) ($doc['title'] ?? '')).$demo.'</td>'
            .'<td>'.e((string) (($doc['reference_number'] ?? '') !== '' ? $doc['reference_number'] : '—')).'</td>'
            .'<td>'.e(panel_date_label(isset($doc['issued_at']) ? (string) $doc['issued_at'] : null)).'</td></tr>';
    }
    if ($docRows === '') {
        $docRows = '<tr><td colspan="4">Sin documentos legales aún.</td></tr>';
    }

    $left = '<section class="card ficha-docs-card"><p class="form-title">Documentos legales</p>'
        .'<p class="ficha-muted">Contratos, normativa y corpus — sin facturas.</p>'
        .'<table><tr><th>Tipo</th><th>Título</th><th>Referencia</th><th>Emitido</th></tr>'.$docRows.'</table></section>';

    $right = '<section class="card ficha-docs-card"><p class="form-title">Aceptación contractual</p>';
    if ($acceptance !== null) {
        $hash = substr((string) ($acceptance['content_hash'] ?? ''), 0, 16);
        $right .= '<div class="ficha-accept-ok"><p><b>Aceptación registrada</b></p>'
            .'<p>'.e((string) ($acceptance['representative_name'] ?? '')).' · '.e((string) ($acceptance['representative_role'] ?? '')).'</p>'
            .'<p>'.e((string) ($acceptance['representative_document_type'] ?? '')).' '.e((string) ($acceptance['representative_document_number'] ?? '')).'</p>'
            .'<p class="ficha-muted">'.e(panel_datetime_label((string) ($acceptance['accepted_at'] ?? ''))).' · hash '.e($hash).'</p>'
            .'<p class="ficha-muted">Corpus congelado. Los cambios posteriores de normativa no lo modifican.</p></div>';
        $frozen = json_decode((string) ($acceptance['corpus_snapshot'] ?? ''), true);
        if (is_array($frozen) && $frozen !== []) {
            $right .= '<details class="ficha-frozen"><summary>Ver texto aceptado ('.count($frozen).' docs)</summary>'
                .company_corpus_list_html($frozen, false).'</details>';
        }
    } else {
        $options = '<option value="">Seleccione…</option>';
        foreach (company_identity_document_options() as $option) {
            $options .= '<option value="'.e((string) $option['code']).'">'.e((string) $option['name']).'</option>';
        }
        $right .= '<p class="ficha-muted">Representante legal y aceptación de corpus vigente antes del pago.</p>'
            .'<form method="post" action="'.e(company_product_url($customerId, $product, 'expediente')).'">'
            .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
            .'<input type="hidden" name="id" value="'.$customerId.'">'
            .'<input type="hidden" name="form" value="aceptacion">'
            .company_corpus_list_html($corpus, true)
            .'<div class="form-grid cols-2">'
            .'<div class="field"><label for="representative_name">Nombre representante</label>'
            .'<input id="representative_name" name="representative_name" required></div>'
            .'<div class="field"><label for="representative_role">Cargo</label>'
            .'<input id="representative_role" name="representative_role" required></div>'
            .'<div class="field"><label for="representative_document_type">Tipo documento</label>'
            .'<select id="representative_document_type" name="representative_document_type" required>'.$options.'</select></div>'
            .'<div class="field"><label for="representative_document_number">Número</label>'
            .'<input id="representative_document_number" name="representative_document_number" required></div>'
            .'<p class="form-actions"><button type="submit">Registrar aceptación</button></p>'
            .'</div></form>';
    }
    $right .= '<p class="ficha-docs-foot">Pagos y facturas viven en <a class="dash-link" href="'.e($historialUrl).'">Historial</a>.</p></section>';

    return $notice.'<div class="ficha-docs-grid">'.$left.$right.'</div>';
}

function company_historial_banners_html(?array $zentra): string
{
    if ($zentra === null) {
        return '';
    }
    $html = '';
    if ((int) ($zentra['cancel_at_period_end'] ?? 0) === 1 && !empty($zentra['cancelled_at'])) {
        $html .= '<div class="ficha-banner ficha-banner-warn"><b>Cancelación programada</b>';
        if (!empty($zentra['package_ends_at'])) {
            $html .= ' · acceso hasta '.e(panel_date_label((string) $zentra['package_ends_at']));
        }
        if (trim((string) ($zentra['cancellation_reason'] ?? '')) !== '') {
            $html .= '<span>Motivo: '.e((string) $zentra['cancellation_reason']).'</span>';
        }
        $html .= '</div>';
    }
    $hasSchedule = !empty($zentra['scheduled_change_at']) && (
        !empty($zentra['scheduled_package_sku'])
        || !empty($zentra['scheduled_supervision_package_sku'])
        || array_key_exists('scheduled_indexing_seats', $zentra) && $zentra['scheduled_indexing_seats'] !== null
        || array_key_exists('scheduled_observatory_seats', $zentra) && $zentra['scheduled_observatory_seats'] !== null
    );
    if ($hasSchedule) {
        $sku = (string) ($zentra['scheduled_package_sku'] ?? '');
        $cycle = ((string) ($zentra['scheduled_billing_cycle'] ?? '')) === 'annual' ? 'Anual' : 'Mensual';
        $html .= '<div class="ficha-banner"><b>Cambio de plan programado</b> a '
            .e($sku !== '' ? $sku : 'plan actual').' ('.e($cycle).')';
        $html .= ' · aplica el '.e(panel_date_label((string) $zentra['scheduled_change_at'])).'</div>';
    }

    return $html;
}

function company_historial_html(int $customerId, string $notice): string
{
    $companyId = company_zentra_company_id($customerId);
    $zentra = $companyId !== null ? company_zentra_row($customerId) : null;
    $payments = [];
    $invoices = [];
    $timeline = [];
    if ($companyId !== null) {
        $payments = company_zentra_fetch(
            'SELECT id, amount, method, status, reference, paid_at, created_at
             FROM zentra.commercial_payments WHERE security_company_id = ? ORDER BY created_at DESC, id DESC',
            [$companyId]
        );
        $invoices = company_zentra_fetch(
            "SELECT id, title, reference_number, amount, issued_at, is_demo, metadata
             FROM zentra.platform_documents
             WHERE security_company_id = ? AND type = 'invoice'
             ORDER BY issued_at DESC, id DESC",
            [$companyId]
        );
        $timeline = company_zentra_fetch(
            'SELECT event_type, title, occurred_at FROM zentra.lifecycle_evidence_events
             WHERE security_company_id = ? ORDER BY occurred_at DESC, id DESC LIMIT 50',
            [$companyId]
        );
    }

    $completed = 0;
    $pending = 0;
    foreach ($payments as $payment) {
        $status = (string) ($payment['status'] ?? '');
        if ($status === 'completed') {
            $completed++;
        } elseif ($status === 'pending') {
            $pending++;
        }
    }
    $contracted = 0.0;
    if (is_array($zentra)) {
        $annual = ((string) ($zentra['billing_cycle'] ?? '')) === 'annual';
        $suffix = $annual ? '_annual' : '_monthly';
        foreach (['package_price', 'supervision_package_price', 'indexing_price', 'observatory_price'] as $prefix) {
            $contracted += (float) ($zentra[$prefix.$suffix] ?? 0);
        }
    }

    $invoiceByPayment = [];
    foreach ($invoices as $invoice) {
        $meta = json_decode((string) ($invoice['metadata'] ?? ''), true);
        if (is_array($meta) && isset($meta['payment_id'])) {
            $invoiceByPayment[(int) $meta['payment_id']] = (string) ($invoice['reference_number'] ?? '');
        }
    }

    $html = $notice.company_historial_banners_html($zentra);
    if ($companyId === null) {
        $html .= '<p class="ficha-muted">Esta empresa no tiene historial comercial de Centra.</p>';
    }
    $html .= '<div class="ficha-kpis ficha-kpis-4">'
        .'<article class="ficha-kpi"><span>Pagos completados</span><strong>'.$completed.'</strong></article>'
        .'<article class="ficha-kpi'.($pending > 0 ? ' is-warn' : '').'"><span>Pendientes</span><strong>'.$pending.'</strong></article>'
        .'<article class="ficha-kpi"><span>Facturas</span><strong>'.count($invoices).'</strong></article>'
        .'<article class="ficha-kpi"><span>Monto contratado</span><strong>'.e(company_money_pesos($contracted)).'</strong></article>'
        .'</div>';

    $events = '';
    foreach ($timeline as $event) {
        $events .= '<article class="ficha-time-item"><div><b>'.e(company_evidence_label((string) ($event['event_type'] ?? ''))).'</b>'
            .'<time>'.e(panel_datetime_label((string) ($event['occurred_at'] ?? ''))).'</time></div>';
        if (trim((string) ($event['title'] ?? '')) !== '') {
            $events .= '<p>'.e((string) $event['title']).'</p>';
        }
        $events .= '</article>';
    }
    if ($events === '') {
        $events = '<p class="ficha-muted">Sin eventos registrados.</p>';
    }

    $payRows = '';
    foreach ($payments as $payment) {
        $when = (string) (($payment['paid_at'] ?? '') !== '' ? $payment['paid_at'] : ($payment['created_at'] ?? ''));
        $invoiceRef = $invoiceByPayment[(int) ($payment['id'] ?? 0)] ?? '';
        $payRows .= '<tr><td>'.e(panel_datetime_label($when !== '' ? $when : null)).'</td>'
            .'<td class="num">'.e(company_money_pesos((float) ($payment['amount'] ?? 0))).'</td>'
            .'<td>'.e(company_payment_method_zentra_label((string) ($payment['method'] ?? ''))).'</td>'
            .'<td>'.e(panel_license_status_label((string) ($payment['status'] ?? ''))).'</td>'
            .'<td>'.e((string) (($payment['reference'] ?? '') !== '' ? $payment['reference'] : '—')).'</td>'
            .'<td>'.e($invoiceRef !== '' ? $invoiceRef : '—').'</td></tr>';
    }
    if ($payRows === '') {
        $payRows = '<tr><td colspan="6">Sin pagos registrados.</td></tr>';
    }

    $html .= '<div class="ficha-hist-split">'
        .'<section class="card ficha-docs-card"><p class="form-title">Línea de tiempo</p>'
        .'<p class="ficha-muted">Evidencias del ciclo comercial.</p>'
        .'<div class="ficha-time-list">'.$events.'</div></section>'
        .'<section class="card ficha-docs-card"><p class="form-title">Historial de pagos</p>'
        .'<table><tr><th>Fecha</th><th>Monto</th><th>Método</th><th>Estado</th><th>Referencia</th><th>Factura</th></tr>'
        .$payRows.'</table></section></div>';

    $invoiceRows = '';
    foreach ($invoices as $invoice) {
        $demo = ((int) ($invoice['is_demo'] ?? 0) === 1) ? ' <i>demo</i>' : '';
        $amount = $invoice['amount'] !== null && $invoice['amount'] !== ''
            ? company_money_pesos((float) $invoice['amount'])
            : '—';
        $invoiceRows .= '<tr><td>'.e((string) ($invoice['title'] ?? '')).$demo.'</td>'
            .'<td>'.e((string) (($invoice['reference_number'] ?? '') !== '' ? $invoice['reference_number'] : '—')).'</td>'
            .'<td class="num">'.e($amount).'</td>'
            .'<td>'.e(panel_date_label(isset($invoice['issued_at']) ? (string) $invoice['issued_at'] : null)).'</td></tr>';
    }
    if ($invoiceRows === '') {
        $invoiceRows = '<tr><td colspan="4">Sin facturas emitidas.</td></tr>';
    }
    $html .= '<section class="card ficha-docs-card"><p class="form-title">Facturas</p>'
        .'<table><tr><th>Título</th><th>Referencia</th><th>Importe</th><th>Emitido</th></tr>'.$invoiceRows.'</table></section>';

    return $html;
}

function company_acceptance_apply(int $customerId): string
{
    $companyId = company_zentra_company_id($customerId);
    if ($companyId === null) {
        return '<p class="err">Esta empresa no tiene expediente de Centra.</p>';
    }
    $existing = company_zentra_fetch_one(
        'SELECT id FROM zentra.subscription_acceptances WHERE security_company_id = ? LIMIT 1',
        [$companyId]
    );
    if ($existing !== null) {
        return '<p class="err">Este suscriptor ya tiene una aceptación registrada.</p>';
    }

    $name = trim((string) ($_POST['representative_name'] ?? ''));
    $role = trim((string) ($_POST['representative_role'] ?? ''));
    $docType = trim((string) ($_POST['representative_document_type'] ?? ''));
    $docNumber = trim((string) ($_POST['representative_document_number'] ?? ''));
    if ($name === '' || $role === '' || $docType === '' || $docNumber === '') {
        return '<p class="err">Complete representante, cargo, tipo y número de documento.</p>';
    }

    $zentra = company_zentra_row($customerId);
    $corpus = company_current_corpus($zentra);
    $accepted = $_POST['accept_docs'] ?? [];
    if (!is_array($accepted)) {
        $accepted = [];
    }
    foreach ($corpus as $doc) {
        $type = (string) ($doc['type'] ?? '');
        if ($type === '' || empty($accepted[$type])) {
            return '<p class="err">Debe aceptar todos los documentos del corpus vigente.</p>';
        }
    }

    $snapshot = [];
    foreach ($corpus as $doc) {
        $snapshot[] = [
            'type' => (string) ($doc['type'] ?? ''),
            'version' => (string) ($doc['version'] ?? ''),
            'title' => (string) ($doc['title'] ?? ''),
            'package_sku' => $doc['package_sku'] ?? null,
            'content' => (string) ($doc['content'] ?? ''),
            'content_hash' => (string) ($doc['content_hash'] ?? ''),
        ];
    }
    $hash = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR).'|'.$name.'|'.$docNumber);
    $user = company_zentra_fetch_one("SELECT id FROM zentra.users WHERE email = 'admin@control-acceso.test' LIMIT 1");
    $userId = (int) ($user['id'] ?? 0);
    if ($userId < 1) {
        return '<p class="err">No hay un usuario de plataforma en Centra para registrar la aceptación.</p>';
    }

    try {
        $pdo = product_pdo();
        $pdo->beginTransaction();
        $insert = $pdo->prepare(
            'INSERT INTO zentra.subscription_acceptances
             (security_company_id, user_id, representative_name, representative_role, representative_document_type,
              representative_document_number, corpus_snapshot, content_hash, ip_address, user_agent, accepted_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW())'
        );
        $insert->execute([
            $companyId,
            $userId,
            $name,
            $role,
            $docType,
            $docNumber,
            json_encode($snapshot, JSON_THROW_ON_ERROR),
            $hash,
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
        ]);
        $acceptanceId = (int) $pdo->lastInsertId();
        $contractTitle = 'Paquete contractual aceptado';
        foreach ($snapshot as $item) {
            if (($item['type'] ?? '') === 'contract') {
                $contractTitle = (string) $item['title'];
                break;
            }
        }
        $pdo->prepare(
            'INSERT INTO zentra.platform_documents
             (security_company_id, type, title, reference_number, is_demo, metadata, issued_at, retention_until, created_by_user_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, 1, ?, NOW(), DATE_ADD(CURDATE(), INTERVAL 10 YEAR), ?, NOW(), NOW())'
        )->execute([
            $companyId,
            'contract',
            $contractTitle,
            'ACC-'.$acceptanceId,
            json_encode([
                'acceptance_id' => $acceptanceId,
                'package_sku' => $zentra['package_sku'] ?? null,
                'corpus_snapshot' => $snapshot,
                'immutable' => true,
            ], JSON_THROW_ON_ERROR),
            $userId,
        ]);
        $payload = json_encode([
            'acceptance_id' => $acceptanceId,
            'representative_name' => $name,
            'representative_document_number' => $docNumber,
            'package_sku' => $zentra['package_sku'] ?? null,
            'content_hash' => $hash,
        ], JSON_THROW_ON_ERROR);
        $eventTitle = 'Aceptación contractual registrada';
        $eventHash = hash('sha256', 'subscription_accepted|'.$eventTitle.'|'.$payload.'|'.date('c'));
        $pdo->prepare(
            'INSERT INTO zentra.lifecycle_evidence_events
             (security_company_id, event_type, title, payload, content_hash, occurred_at, created_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        )->execute([$companyId, 'subscription_accepted', $eventTitle, $payload, $eventHash]);
        $pdo->commit();
    } catch (Throwable) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return '<p class="err">No se pudo registrar la aceptación contractual.</p>';
    }

    return '<p class="ok">Aceptación contractual registrada con evidencia.</p>';
}
