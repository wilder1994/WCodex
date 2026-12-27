<?php

declare(strict_types=1);

function documentos_url(string $vista = '', array $query = []): string
{
    $url = '/index.php?p=documentos';
    if ($vista !== '') {
        $url .= '&vista='.rawurlencode($vista);
    }
    foreach ($query as $key => $value) {
        $url .= '&'.rawurlencode((string) $key).'='.rawurlencode((string) $value);
    }

    return $url;
}

function documentos_from_platform_path(string $path): array
{
    $path = '/'.ltrim($path, '/');
    if ($path === '/admin/documents' || $path === '/admin/documents/') {
        return ['vista' => ''];
    }
    if ($path === '/admin/documents/normativa') {
        return ['vista' => 'normoteca'];
    }
    if (preg_match('#^/admin/documents/normativa/(\d+)/edit$#', $path, $match) === 1) {
        return ['vista' => 'normoteca', 'editar' => $match[1]];
    }
    if (preg_match('#^/admin/documents/normativa/(\d+)$#', $path, $match) === 1) {
        return ['vista' => 'normoteca', 'editar' => $match[1]];
    }
    if ($path === '/admin/documents/trd') {
        return ['vista' => 'trd'];
    }
    if ($path === '/admin/documents/expedientes') {
        return ['vista' => 'expedientes'];
    }
    if (preg_match('#^/admin/documents/expedientes/(\d+)$#', $path, $match) === 1) {
        return ['vista' => 'expediente', 'empresa' => $match[1]];
    }

    return [];
}

function documentos_type_label(string $type): string
{
    return match ($type) {
        'contract' => 'Contrato de licencia SaaS',
        'terms' => 'Términos y condiciones',
        'privacy_policy' => 'Política de tratamiento de datos',
        'procedure_lifecycle' => 'Procedimiento suspensión y archivo',
        'minors_data_policy' => 'Protección de datos de menores',
        default => $type !== '' ? $type : 'Documento',
    };
}

function documentos_plan_label(?string $sku): string
{
    if ($sku === null || $sku === '') {
        return 'Documento global';
    }
    $parts = explode('_', $sku, 2);
    $metal = match ($parts[0] ?? '') {
        'bronce' => 'Bronce',
        'plata' => 'Plata',
        'oro' => 'Oro',
        'platino' => 'Platino',
        default => $sku,
    };
    $modality = match ($parts[1] ?? '') {
        'manual' => 'Sin hardware',
        'hardware' => 'Con hardware',
        default => '',
    };

    return $modality !== '' ? 'Plan '.$metal.' · '.$modality : $sku;
}

function documentos_party_label(?string $party): string
{
    return match ((string) $party) {
        'natural_person' => 'Persona natural',
        'legal_entity' => 'Persona jurídica',
        default => 'Persona jurídica',
    };
}

function documentos_next_version(string $current): string
{
    if (preg_match('/^(\d+)\.(\d+)$/', $current, $matches) === 1) {
        return $matches[1].'.'.(((int) $matches[2]) + 1);
    }

    return $current.'.1';
}

function documentos_kpis(): array
{
    $empty = [
        'expedientes_total' => 0,
        'acceptances_pending' => 0,
        'demo_invoices_month' => 0,
        'evidence_events_30d' => 0,
    ];
    if (!database_exists('zentra')) {
        return $empty;
    }
    $monthStart = date('Y-m-01 00:00:00');
    $since = date('Y-m-d H:i:s', strtotime('-30 days'));

    return [
        'expedientes_total' => (int) (company_zentra_fetch_one(
            'SELECT COUNT(*) AS total FROM zentra.security_companies WHERE deleted_at IS NULL'
        )['total'] ?? 0),
        'acceptances_pending' => (int) (company_zentra_fetch_one(
            'SELECT COUNT(*) AS total FROM zentra.security_companies sc
             WHERE sc.deleted_at IS NULL
               AND NOT EXISTS (
                    SELECT 1 FROM zentra.subscription_acceptances sa WHERE sa.security_company_id = sc.id
               )'
        )['total'] ?? 0),
        'demo_invoices_month' => (int) (company_zentra_fetch_one(
            'SELECT COUNT(*) AS total FROM zentra.platform_documents WHERE is_demo = 1 AND issued_at >= ?',
            [$monthStart]
        )['total'] ?? 0),
        'evidence_events_30d' => (int) (company_zentra_fetch_one(
            'SELECT COUNT(*) AS total FROM zentra.lifecycle_evidence_events WHERE occurred_at >= ?',
            [$since]
        )['total'] ?? 0),
    ];
}

function documentos_kpis_html(): string
{
    $kpis = documentos_kpis();

    return '<div class="docs-kpis">'
        .'<article class="docs-kpi"><span>Expedientes</span><strong>'.e((string) $kpis['expedientes_total']).'</strong></article>'
        .'<article class="docs-kpi"><span>Sin aceptación</span><strong>'.e((string) $kpis['acceptances_pending']).'</strong></article>'
        .'<article class="docs-kpi"><span>Facturas demo (mes)</span><strong>'.e((string) $kpis['demo_invoices_month']).'</strong></article>'
        .'<article class="docs-kpi"><span>Evidencias (30 d)</span><strong>'.e((string) $kpis['evidence_events_30d']).'</strong></article>'
        .'</div>';
}

function documentos_head_html(string $title, string $lead, string $backHref = '', string $backLabel = ''): string
{
    $back = $backHref !== ''
        ? '<a class="docs-btn" href="'.e($backHref).'">'.e($backLabel).'</a>'
        : '';

    return '<div class="docs-head"><div><p class="page-sub">'.e($lead).'</p></div>'
        .'<div class="docs-head-actions">'.$back.'</div></div>';
}

function documentos_hub_actions_html(): string
{
    return '<div class="docs-head-actions">'
        .'<a class="docs-btn" href="'.e(documentos_url('normoteca')).'">Normativa</a>'
        .'<a class="docs-btn" href="'.e(documentos_url('trd')).'">TRD</a>'
        .'<a class="docs-btn" href="'.e(documentos_url('expedientes')).'">Expedientes</a>'
        .'</div>';
}

function documentos_hub_html(): string
{
    $html = '<div class="docs-module">';
    $html .= documentos_kpis_html();
    $html .= '<section class="docs-quick"><h2>Accesos rápidos</h2><div class="docs-quick-grid">';
    $html .= '<a class="docs-quick-card" href="'.e(documentos_url('normoteca')).'"><i class="docs-kicker">Centra</i><strong>Normativa</strong><span>Contrato, T&C, políticas y procedimiento de ciclo de vida.</span></a>';
    $html .= '<a class="docs-quick-card" href="'.e(documentos_url('trd')).'"><i class="docs-kicker">Centra</i><strong>TRD</strong><span>Series, subseries, retención y disposición final.</span></a>';
    $html .= '<a class="docs-quick-card" href="'.e(documentos_url('expedientes')).'"><i class="docs-kicker">Centra</i><strong>Expedientes comerciales</strong><span>Aceptación clickwrap, pagos y facturas por suscriptor.</span></a>';
    $html .= '<a class="docs-quick-card" href="'.e(documentos_url('arzen')).'"><i class="docs-kicker">Arzen</i><strong>Documentos de armas</strong><span>Revalidaciones, permisos y soportes de cada arma.</span></a>';
    $html .= '<a class="docs-quick-card" href="'.e(documentos_url('forjatech')).'"><i class="docs-kicker">Forjatech</i><strong>Documentos de órdenes</strong><span>Archivos adjuntos de las órdenes del taller.</span></a>';
    $html .= '</div></section>';
    $html .= '</div>';

    return $html;
}

function documentos_corpus_rows(): array
{
    return company_zentra_fetch(
        'SELECT id, type, package_sku, version, title, content, effective_from, superseded_at, content_hash
         FROM zentra.legal_corpus_versions
         ORDER BY effective_from DESC, id DESC'
    );
}

function documentos_normoteca_html(): string
{
    $rows = documentos_corpus_rows();
    $globals = [];
    $contracts = [];
    foreach ($rows as $row) {
        $type = (string) ($row['type'] ?? '');
        $sku = $row['package_sku'] ?? null;
        if ($sku === null || $sku === '') {
            if ($type !== 'contract') {
                $globals[$type][] = $row;
            }
            continue;
        }
        if ($type === 'contract') {
            $contracts[(string) $sku][] = $row;
        }
    }

    $html = '<div class="docs-module">';
    $html .= documentos_head_html(
        'Normoteca',
        'Documentos · Normoteca. Globales + contrato por plan (SKU). Publicar nueva versión no altera expedientes ya aceptados.',
        documentos_url(),
        '← Documentos'
    );

    $html .= '<section class="docs-block"><h2>Documentos globales</h2>';
    if ($globals === []) {
        $html .= '<p class="note">Sin documentos globales.</p>';
    }
    foreach ($globals as $versions) {
        $html .= documentos_corpus_card_html($versions, false);
    }
    $html .= '</section>';

    $html .= '<section class="docs-block"><h2>Contratos por plan</h2>';
    $visibleContracts = [];
    foreach ($contracts as $sku => $versions) {
        $hasCurrent = false;
        foreach ($versions as $version) {
            if (($version['superseded_at'] ?? null) === null) {
                $hasCurrent = true;
                break;
            }
        }
        if ($hasCurrent) {
            $visibleContracts[$sku] = $versions;
        }
    }
    if ($visibleContracts === []) {
        $html .= '<p class="note">Sin contratos por SKU.</p>';
    }
    foreach ($visibleContracts as $versions) {
        $html .= documentos_corpus_card_html($versions, true);
    }
    $html .= '</section></div>';

    return $html;
}

function documentos_corpus_card_html(array $versions, bool $isContract): string
{
    $current = $versions[0];
    foreach ($versions as $version) {
        if (($version['superseded_at'] ?? null) === null) {
            $current = $version;
            break;
        }
    }
    $title = $isContract
        ? (string) ($current['title'] ?? '')
        : documentos_type_label((string) ($current['type'] ?? ''));
    $meta = $isContract
        ? documentos_plan_label(isset($current['package_sku']) ? (string) $current['package_sku'] : null)
            .' · v'.(string) ($current['version'] ?? '')
            .' · desde '.panel_date_label(isset($current['effective_from']) ? (string) $current['effective_from'] : null)
        : 'Versión '.(string) ($current['version'] ?? '')
            .' · vigente desde '.panel_date_label(isset($current['effective_from']) ? (string) $current['effective_from'] : null);

    $html = '<article class="docs-card"><div class="docs-card-head"><div>'
        .'<h3>'.e($title).'</h3><p class="docs-muted">'.e($meta).'</p></div>'
        .'<div class="docs-card-actions"><span class="docs-badge">Vigente</span>'
        .'<a class="docs-btn" href="'.e(documentos_url('normoteca', ['editar' => (string) $current['id']])).'">Editar / versionar</a>'
        .'</div></div>'
        .'<div class="docs-content">'.e((string) ($current['content'] ?? '')).'</div>'
        .'<p class="docs-hash">SHA-256: '.e((string) ($current['content_hash'] ?? '')).'</p>';

    if (!$isContract && count($versions) > 1) {
        $html .= '<details class="docs-history"><summary>Historial ('.count($versions).' versiones)</summary><ul>';
        foreach ($versions as $version) {
            $state = ($version['superseded_at'] ?? null) === null
                ? 'vigente'
                : 'sustituida '.panel_date_label((string) $version['superseded_at']);
            $html .= '<li>v'.e((string) ($version['version'] ?? '')).' — '.e($state).'</li>';
        }
        $html .= '</ul></details>';
    }

    return $html.'</article>';
}

function documentos_normoteca_edit_html(int $corpusId, string $notice): string
{
    $document = company_zentra_fetch_one(
        'SELECT id, type, package_sku, version, title, content, effective_from, superseded_at
         FROM zentra.legal_corpus_versions WHERE id = ? LIMIT 1',
        [$corpusId]
    );
    if ($document === null || ($document['superseded_at'] ?? null) !== null) {
        return '<p class="err">Ese documento no está vigente.</p>'
            .'<p><a class="dash-link" href="'.e(documentos_url('normoteca')).'">← Normoteca</a></p>';
    }
    $scope = (($document['package_sku'] ?? null) === null || $document['package_sku'] === '')
        ? 'documento global'
        : documentos_plan_label((string) $document['package_sku']);

    $html = '<div class="docs-module">';
    $html .= documentos_head_html(
        (string) ($document['title'] ?? 'Editar normativa'),
        'Documentos · Normoteca · Versionar. Versión actual '.(string) ($document['version'] ?? '').' · '.$scope,
        documentos_url('normoteca'),
        '← Normoteca'
    );
    $html .= $notice;
    $html .= '<p class="docs-warn">Al guardar se publica una nueva versión y se archiva la vigente. Los expedientes con aceptación previa conservan el texto congelado.</p>';
    $html .= '<form class="card docs-edit" method="post" action="'.e(documentos_url('normoteca', ['editar' => (string) $corpusId])).'">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="action" value="publicar">'
        .'<input type="hidden" name="corpus_id" value="'.$corpusId.'">'
        .'<label for="title">Título</label>'
        .'<input id="title" name="title" value="'.e((string) ($document['title'] ?? '')).'" required>'
        .'<label for="effective_from">Vigente desde</label>'
        .'<input id="effective_from" name="effective_from" type="date" value="'.e(date('Y-m-d')).'">'
        .'<label for="content">Contenido</label>'
        .'<textarea id="content" name="content" rows="18" required>'.e((string) ($document['content'] ?? '')).'</textarea>'
        .'<p class="form-actions"><button type="submit">Publicar nueva versión</button></p>'
        .'</form></div>';

    return $html;
}

function documentos_publish(int $corpusId): string
{
    $title = trim((string) ($_POST['title'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? ''));
    $effective = trim((string) ($_POST['effective_from'] ?? ''));
    if ($title === '' || mb_strlen($content) < 20) {
        return '<p class="err">Complete el título y un contenido de al menos 20 caracteres.</p>';
    }
    if ($effective !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $effective) !== 1) {
        return '<p class="err">La fecha de vigencia no es válida.</p>';
    }
    $current = company_zentra_fetch_one(
        'SELECT id, type, package_sku, version, superseded_at FROM zentra.legal_corpus_versions WHERE id = ? LIMIT 1',
        [$corpusId]
    );
    if ($current === null || ($current['superseded_at'] ?? null) !== null) {
        return '<p class="err">Solo se puede versionar un documento vigente.</p>';
    }

    $pdo = product_pdo();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE zentra.legal_corpus_versions SET superseded_at = NOW(), updated_at = NOW() WHERE id = ?')
            ->execute([$corpusId]);
        $insert = $pdo->prepare(
            'INSERT INTO zentra.legal_corpus_versions
             (type, package_sku, version, title, content, effective_from, superseded_at, content_hash, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, NULL, ?, NOW(), NOW())'
        );
        $insert->execute([
            (string) $current['type'],
            $current['package_sku'],
            documentos_next_version((string) $current['version']),
            $title,
            $content,
            $effective !== '' ? $effective : date('Y-m-d'),
            hash('sha256', $content),
        ]);
        $newId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable) {
        $pdo->rollBack();

        return '<p class="err">No se pudo publicar la nueva versión.</p>';
    }

    redirect_url(documentos_url('normoteca', ['editar' => (string) $newId, 'ok' => '1']));
}

function documentos_trd_html(): string
{
    $rows = company_zentra_fetch(
        'SELECT series, subseries, retention_label, retention_days, disposition, legal_basis
         FROM zentra.document_retention_series
         ORDER BY sort_order, series, id'
    );
    $html = '<div class="docs-module">';
    $html .= documentos_head_html(
        'TRD',
        'Documentos · Tabla de retención documental. Series comerciales y operativas con plazos y disposición final.',
        documentos_url(),
        '← Documentos'
    );
    $html .= '<table><tr><th>Serie</th><th>Subserie</th><th>Retención</th><th>Días</th><th>Disposición</th><th>Base legal</th></tr>';
    foreach ($rows as $row) {
        $days = $row['retention_days'] ?? null;
        $html .= '<tr><td>'.e((string) ($row['series'] ?? '')).'</td>'
            .'<td>'.e((string) ($row['subseries'] ?? '')).'</td>'
            .'<td>'.e((string) ($row['retention_label'] ?? '')).'</td>'
            .'<td>'.e($days === null || $days === '' ? '—' : (string) $days).'</td>'
            .'<td>'.e((string) ($row['disposition'] ?? '')).'</td>'
            .'<td>'.e((string) ($row['legal_basis'] ?? '')).'</td></tr>';
    }
    if ($rows === []) {
        $html .= '<tr><td colspan="6">Sin series TRD.</td></tr>';
    }
    $html .= '</table></div>';

    return $html;
}

function documentos_expedientes_html(): string
{
    $rows = company_zentra_fetch(
        'SELECT sc.id, sc.legal_name, sc.trade_name, sc.tax_id, sc.party_type,
                (SELECT COUNT(*) FROM zentra.subscription_acceptances sa WHERE sa.security_company_id = sc.id) AS acceptances_count,
                (SELECT COUNT(*) FROM zentra.platform_documents pd WHERE pd.security_company_id = sc.id) AS documents_count,
                (SELECT COUNT(*) FROM zentra.lifecycle_evidence_events ev WHERE ev.security_company_id = sc.id) AS evidence_count
         FROM zentra.security_companies sc
         WHERE sc.deleted_at IS NULL
         ORDER BY sc.legal_name, sc.id'
    );
    $html = '<div class="docs-module">';
    $html .= documentos_head_html(
        'Expedientes',
        'Documentos · Expedientes comerciales. Un expediente por empresa suscriptora: aceptación, pagos y evidencias.',
        documentos_url(),
        '← Documentos'
    );
    $html .= '<table><tr><th>Suscriptor</th><th>Tipo</th><th>Aceptaciones</th><th>Documentos</th><th>Evidencias</th><th></th></tr>';
    foreach ($rows as $row) {
        $name = trim((string) ($row['trade_name'] ?? '')) !== ''
            ? (string) $row['trade_name']
            : (string) ($row['legal_name'] ?? '');
        $acceptances = (int) ($row['acceptances_count'] ?? 0);
        $acceptLabel = $acceptances > 0
            ? '<span class="docs-ok">'.$acceptances.'</span>'
            : '<span class="docs-warn-text">Pendiente</span>';
        $html .= '<tr><td><b>'.e($name).'</b><span class="docs-muted">'.e((string) ($row['tax_id'] ?? '')).'</span></td>'
            .'<td>'.e(documentos_party_label(isset($row['party_type']) ? (string) $row['party_type'] : null)).'</td>'
            .'<td>'.$acceptLabel.'</td>'
            .'<td>'.e((string) ((int) ($row['documents_count'] ?? 0))).'</td>'
            .'<td>'.e((string) ((int) ($row['evidence_count'] ?? 0))).'</td>'
            .'<td><a class="dash-link" href="'.e(documentos_url('expediente', ['empresa' => (string) $row['id']])).'">Ver expediente</a></td></tr>';
    }
    if ($rows === []) {
        $html .= '<tr><td colspan="6">No hay empresas registradas.</td></tr>';
    }
    $html .= '</table></div>';

    return $html;
}

function documentos_expediente_html(int $companyId, string $notice): string
{
    $company = company_zentra_fetch_one(
        'SELECT id, legal_name, trade_name FROM zentra.security_companies WHERE id = ? AND deleted_at IS NULL LIMIT 1',
        [$companyId]
    );
    if ($company === null) {
        return '<p class="err">No se encontró ese expediente.</p>'
            .'<p><a class="dash-link" href="'.e(documentos_url('expedientes')).'">← Expedientes</a></p>';
    }
    $name = trim((string) ($company['trade_name'] ?? '')) !== ''
        ? (string) $company['trade_name']
        : (string) ($company['legal_name'] ?? 'Empresa');
    $customerId = customer_id_for_zentra_company((string) $companyId);
    $html = '<div class="docs-module">';
    $html .= documentos_head_html(
        $name,
        'Documentos · Expediente comercial.',
        documentos_url('expedientes'),
        '← Expedientes'
    );
    if ($customerId > 0) {
        $html .= company_expediente_html($customerId, $notice);
    } else {
        $html .= $notice.'<p class="note">Esta empresa no está enlazada en WCodex.</p>';
    }
    $html .= '</div>';

    return $html;
}

function documentos_arzen_html(): string
{
    $rows = [];
    if (database_exists('arzen')) {
        $rows = company_zentra_fetch(
            'SELECT wd.document_name, wd.document_number, wd.permit_kind, wd.valid_until, wd.status, wd.is_permit, w.serial_number
             FROM arzen.weapon_documents wd
             LEFT JOIN arzen.weapons w ON w.id = wd.weapon_id
             ORDER BY wd.valid_until IS NULL, wd.valid_until, wd.id'
        );
    }
    $html = '<div class="docs-module">';
    $html .= documentos_head_html(
        'Documentos de armas',
        'Arzen · Revalidaciones, permisos y soportes de cada arma.',
        documentos_url(),
        '← Documentos'
    );
    $html .= '<table><tr><th>Arma</th><th>Documento</th><th>Número</th><th>Tipo</th><th>Vence</th><th>Estado</th></tr>';
    foreach ($rows as $row) {
        $kind = ((int) ($row['is_permit'] ?? 0) === 1)
            ? (string) (($row['permit_kind'] ?? '') !== '' ? $row['permit_kind'] : 'Permiso')
            : (string) (($row['document_name'] ?? '') !== '' ? $row['document_name'] : 'Documento');
        $html .= '<tr><td>'.e((string) (($row['serial_number'] ?? '') !== '' ? $row['serial_number'] : '—')).'</td>'
            .'<td>'.e((string) ($row['document_name'] ?? '—')).'</td>'
            .'<td>'.e((string) (($row['document_number'] ?? '') !== '' ? $row['document_number'] : '—')).'</td>'
            .'<td>'.e($kind).'</td>'
            .'<td>'.e(panel_date_label(isset($row['valid_until']) ? (string) $row['valid_until'] : null)).'</td>'
            .'<td>'.e((string) (($row['status'] ?? '') !== '' ? $row['status'] : '—')).'</td></tr>';
    }
    if ($rows === []) {
        $html .= '<tr><td colspan="6">Sin documentos de armas en Arzen.</td></tr>';
    }
    $html .= '</table></div>';

    return $html;
}

function documentos_forjatech_html(): string
{
    $rows = [];
    if (database_exists('forjatech_demo')) {
        $rows = company_zentra_fetch(
            'SELECT od.kind, od.original_name, od.size, od.created_at, od.order_id
             FROM forjatech_demo.order_documents od
             ORDER BY od.created_at DESC, od.id DESC'
        );
    }
    $html = '<div class="docs-module">';
    $html .= documentos_head_html(
        'Documentos de órdenes',
        'Forjatech · Archivos adjuntos de las órdenes del taller.',
        documentos_url(),
        '← Documentos'
    );
    $html .= '<table><tr><th>Orden</th><th>Tipo</th><th>Archivo</th><th>Tamaño</th><th>Fecha</th></tr>';
    foreach ($rows as $row) {
        $size = (int) ($row['size'] ?? 0);
        $html .= '<tr><td>'.e((string) ($row['order_id'] ?? '—')).'</td>'
            .'<td>'.e((string) ($row['kind'] ?? '—')).'</td>'
            .'<td>'.e((string) ($row['original_name'] ?? '—')).'</td>'
            .'<td>'.e($size > 0 ? (string) $size.' B' : '—').'</td>'
            .'<td>'.e(panel_date_label(isset($row['created_at']) ? (string) $row['created_at'] : null)).'</td></tr>';
    }
    if ($rows === []) {
        $html .= '<tr><td colspan="5">Sin documentos de órdenes en Forjatech.</td></tr>';
    }
    $html .= '</table></div>';

    return $html;
}

function page_documentos_wcodex(array $user): void
{
    $vista = (string) ($_GET['vista'] ?? '');
    $notice = '';
    if ((string) ($_GET['ok'] ?? '') === '1') {
        $notice = '<p class="ok">Nueva versión publicada. Expedientes ya aceptados no se modifican.</p>';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'publicar') {
            $notice = documentos_publish((int) ($_POST['corpus_id'] ?? 0));
            $vista = 'normoteca';
            $_GET['editar'] = (string) ((int) ($_POST['corpus_id'] ?? 0));
        } elseif ($action === 'aceptacion' || (string) ($_POST['form'] ?? '') === 'aceptacion') {
            $companyId = (int) ($_GET['empresa'] ?? $_POST['empresa'] ?? 0);
            $customerId = $companyId > 0 ? customer_id_for_zentra_company((string) $companyId) : 0;
            $notice = $customerId > 0 ? company_acceptance_apply($customerId) : '<p class="err">Esta empresa no tiene expediente de Centra.</p>';
            $vista = 'expediente';
            $_GET['empresa'] = (string) $companyId;
        }
    }

    $body = match ($vista) {
        'normoteca' => ((int) ($_GET['editar'] ?? 0) > 0)
            ? documentos_normoteca_edit_html((int) $_GET['editar'], $notice)
            : documentos_normoteca_html(),
        'trd' => documentos_trd_html(),
        'expedientes' => documentos_expedientes_html(),
        'expediente' => documentos_expediente_html((int) ($_GET['empresa'] ?? 0), $notice),
        'arzen' => documentos_arzen_html(),
        'forjatech' => documentos_forjatech_html(),
        default => documentos_hub_html(),
    };

    $title = match ($vista) {
        'normoteca' => ((int) ($_GET['editar'] ?? 0) > 0) ? 'Editar normativa' : 'Normoteca',
        'trd' => 'TRD',
        'expedientes' => 'Expedientes',
        'expediente' => 'Expediente',
        'arzen' => 'Documentos de armas',
        'forjatech' => 'Documentos de órdenes',
        default => 'Documentos',
    };

    $headerActions = $vista === '' ? documentos_hub_actions_html() : '';
    layout($title, $body, $user, '', '', $headerActions);
}
