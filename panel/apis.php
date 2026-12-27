<?php

declare(strict_types=1);

function page_api_solicitud(): never
{
    if (!panel_has_column('api_requests', 'id')) {
        http_response_code(503);
        exit('Solicitudes de API no disponibles.');
    }
    $payload = sync_verify_request();
    $companyId = (string) ($payload['company_id'] ?? '');
    $name = trim((string) ($payload['name'] ?? ''));
    $abilities = $payload['abilities'] ?? [];
    if ($companyId === '' || $name === '' || !is_array($abilities) || $abilities === []) {
        http_response_code(422);
        exit('Solicitud incompleta.');
    }
    $link = customer_link('zentra', 'security_companies', $companyId);
    db()->prepare(
        'INSERT INTO api_requests (
            customer_id, source_database, source_company_id, company_name, requested_by_name, requested_by_email,
            name, user_mode, user_id, new_user_name, new_user_email, client_ids_json, abilities_json, expires_at,
            status, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
    )->execute([
        $link['customer_id'] ?? null,
        'zentra',
        $companyId,
        trim((string) ($payload['company_name'] ?? 'Zentra')),
        trim((string) ($payload['requested_by_name'] ?? '')),
        trim((string) ($payload['requested_by_email'] ?? '')),
        $name,
        (string) ($payload['user_mode'] ?? 'new'),
        isset($payload['user_id']) ? (int) $payload['user_id'] : null,
        $payload['new_user_name'] ?? null,
        $payload['new_user_email'] ?? null,
        json_encode($payload['client_ids'] ?? [], JSON_UNESCAPED_UNICODE),
        json_encode(array_values($abilities), JSON_UNESCAPED_UNICODE),
        $payload['expires_at'] ?? null,
        'enviada',
    ]);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'id' => (int) db()->lastInsertId()]);
    exit;
}

function zentra_internal_call(string $path, array $payload): array
{
    $secret = sync_secret();
    $url = rtrim(env_value('ZENTRA_URL') ?: 'http://zentra.test', '/').$path;
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $timestamp = (string) time();
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", [
                'Content-Type: application/json',
                'X-Wcodex-Timestamp: '.$timestamp,
                'X-Wcodex-Signature: '.sync_sign($timestamp, (string) $body),
            ]),
            'content' => $body,
            'timeout' => 12,
            'ignore_errors' => true,
        ],
    ]);
    $raw = @file_get_contents($url, false, $context);
    $decoded = json_decode((string) $raw, true);

    return is_array($decoded) ? $decoded : ['ok' => false, 'error' => 'Zentra no respondió.'];
}

/** @return array<string, array{label: string, hint: string, endpoints: array<string, array{label: string, write: bool, routes: list<string>}>}> */
function api_modules(): array
{
    return [
        'observatory' => [
            'label' => 'Observatorio',
            'hint' => 'Eventos, tablero, colegios y nuevos reportes (Secretaría u otro sistema).',
            'endpoints' => [
                'observatory.events.read' => [
                    'label' => 'Eventos: listar, ver y exportar',
                    'write' => false,
                    'routes' => ['GET /api/observatory/events', 'GET /api/observatory/events/{id}', 'GET /api/observatory/events/export'],
                ],
                'observatory.board.read' => [
                    'label' => 'Tablero (cifras)',
                    'write' => false,
                    'routes' => ['GET /api/observatory/board'],
                ],
                'observatory.sites.read' => [
                    'label' => 'Colegios e instalaciones',
                    'write' => false,
                    'routes' => ['GET /api/observatory/sites'],
                ],
                'observatory.risks.read' => [
                    'label' => 'Riesgos y alertas',
                    'write' => false,
                    'routes' => ['GET /api/observatory/risks'],
                ],
                'observatory.reports.write' => [
                    'label' => 'Crear reportes',
                    'write' => true,
                    'routes' => ['POST /api/observatory/reports'],
                ],
                'observatory.events.write' => [
                    'label' => 'Eventos: abrir y actualizar',
                    'write' => true,
                    'routes' => ['POST /api/observatory/events', 'PATCH /api/observatory/events/{id}'],
                ],
            ],
        ],
        'access' => [
            'label' => 'Portería',
            'hint' => 'Preautorizaciones, correspondencia y visitantes del usuario (residente o anfitrión).',
            'endpoints' => [
                'access.pre_authorizations.read' => [
                    'label' => 'Preautorizaciones: listar y ver',
                    'write' => false,
                    'routes' => ['GET /api/pre-authorizations', 'GET /api/pre-authorizations/{id}'],
                ],
                'access.pre_authorizations.write' => [
                    'label' => 'Preautorizaciones: crear y anular',
                    'write' => true,
                    'routes' => ['POST /api/pre-authorizations', 'DELETE /api/pre-authorizations/{id}'],
                ],
                'access.correspondence.read' => [
                    'label' => 'Correspondencia',
                    'write' => false,
                    'routes' => ['GET /api/correspondence', 'GET /api/correspondence/{id}'],
                ],
                'access.visitors.read' => [
                    'label' => 'Buscar visitantes',
                    'write' => false,
                    'routes' => ['GET /api/visitors/search'],
                ],
            ],
        ],
    ];
}

/** @return list<string> */
function api_all_abilities(): array
{
    $keys = [];
    foreach (api_modules() as $module) {
        $keys = array_merge($keys, array_keys($module['endpoints']));
    }

    return $keys;
}

/**
 * @param  array<string, string>  $levels
 * @param  list<string>  $custom
 * @return list<string>
 */
function api_resolve_abilities(array $levels, array $custom): array
{
    $abilities = [];
    foreach (api_modules() as $key => $module) {
        $level = $levels[$key] ?? 'none';
        foreach ($module['endpoints'] as $ability => $endpoint) {
            $granted = match ($level) {
                'read' => !$endpoint['write'],
                'write' => true,
                'custom' => in_array($ability, $custom, true),
                default => false,
            };
            if ($granted) {
                $abilities[] = $ability;
            }
        }
    }

    return $abilities;
}

/** @param  list<string>  $abilities */
function api_level_for(string $module, array $abilities): string
{
    $endpoints = api_modules()[$module]['endpoints'] ?? [];
    $granted = array_values(array_intersect(array_keys($endpoints), $abilities));
    if ($granted === []) {
        return 'none';
    }
    if (count($granted) === count($endpoints)) {
        return 'write';
    }
    $reads = array_keys(array_filter($endpoints, static fn (array $endpoint): bool => !$endpoint['write']));
    sort($reads);
    $sorted = $granted;
    sort($sorted);

    return $sorted === $reads ? 'read' : 'custom';
}

function api_level_label(string $level): string
{
    return match ($level) {
        'read' => 'Lectura',
        'write' => 'Lectura y escritura',
        'custom' => 'Personalizado',
        default => 'Sin acceso',
    };
}

function api_vault_ensure(): void
{
    db()->exec(
        'CREATE TABLE IF NOT EXISTS api_key_vault (
            id int unsigned NOT NULL AUTO_INCREMENT,
            zentra_key_id int unsigned NOT NULL,
            customer_id int unsigned NULL,
            token_encrypted text NOT NULL,
            token_hint varchar(12) NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY api_key_vault_zentra_key (zentra_key_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function api_vault_key(): string
{
    return hash('sha256', sync_secret().'|wcodex-api-vault', true);
}

function api_vault_encrypt(string $plain): string
{
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plain, 'AES-256-CBC', api_vault_key(), OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) {
        throw new RuntimeException('No se pudo guardar la API.');
    }

    return base64_encode($iv.$cipher);
}

function api_vault_decrypt(string $payload): string
{
    $raw = base64_decode($payload, true);
    if ($raw === false || strlen($raw) < 17) {
        return '';
    }
    $plain = openssl_decrypt(substr($raw, 16), 'AES-256-CBC', api_vault_key(), OPENSSL_RAW_DATA, substr($raw, 0, 16));

    return is_string($plain) ? $plain : '';
}

function api_vault_store(int $zentraKeyId, int $customerId, string $plain, string $hint): void
{
    if ($zentraKeyId < 1 || $plain === '') {
        return;
    }
    api_vault_ensure();
    db()->prepare(
        'INSERT INTO api_key_vault (zentra_key_id, customer_id, token_encrypted, token_hint, created_at, updated_at)
         VALUES (?, ?, ?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE customer_id = VALUES(customer_id), token_encrypted = VALUES(token_encrypted),
            token_hint = VALUES(token_hint), updated_at = NOW()'
    )->execute([$zentraKeyId, $customerId > 0 ? $customerId : null, api_vault_encrypt($plain), $hint]);
}

function api_vault_forget(int $zentraKeyId): void
{
    api_vault_ensure();
    db()->prepare('DELETE FROM api_key_vault WHERE zentra_key_id = ?')->execute([$zentraKeyId]);
}

function api_vault_plain(int $zentraKeyId): string
{
    api_vault_ensure();
    $statement = db()->prepare('SELECT token_encrypted FROM api_key_vault WHERE zentra_key_id = ?');
    $statement->execute([$zentraKeyId]);
    $encrypted = $statement->fetchColumn();

    return is_string($encrypted) ? api_vault_decrypt($encrypted) : '';
}

function api_customer_zentra_id(int $customerId): int
{
    foreach (customer_source_links($customerId) as $link) {
        $database = mb_strtolower((string) ($link['source_database'] ?? ''));
        if (in_array($database, ['zentra', 'centra'], true) && (string) ($link['source_table'] ?? '') === 'security_companies') {
            return (int) ($link['source_key'] ?? 0);
        }
    }

    return 0;
}

/** @return list<array{id: int, legal_name: string, zentra_id: int}> */
function api_centra_customers(array $user): array
{
    [$sql, $params] = staff_customer_sql($user, 'customers.id');
    $statement = db()->prepare(
        'SELECT customers.id, customers.legal_name, source_links.source_key
         FROM customers
         JOIN source_links ON source_links.customer_id = customers.id
         WHERE source_links.source_database IN (\'zentra\', \'centra\')
           AND source_links.source_table = \'security_companies\''.$sql.'
         ORDER BY customers.legal_name'
    );
    $statement->execute($params);
    $rows = [];
    foreach ($statement->fetchAll() as $row) {
        $rows[] = [
            'id' => (int) $row['id'],
            'legal_name' => (string) $row['legal_name'],
            'zentra_id' => (int) $row['source_key'],
        ];
    }

    return $rows;
}

function api_safe_return(string $return, int $customerId): string
{
    if (str_starts_with($return, '/index.php?')) {
        return $return;
    }

    return '/index.php?p=apis'.($customerId > 0 ? '&empresa='.$customerId : '');
}

function api_redirect(string $url): never
{
    header('Location: '.$url);
    exit;
}

/** @param  array<string, mixed>  $key */
function api_key_status(array $key): string
{
    if (!empty($key['revoked_at']) || empty($key['personal_access_token_id'])) {
        return 'revoked';
    }
    if (!empty($key['expires_at']) && strtotime((string) $key['expires_at']) < time()) {
        return 'expired';
    }
    if (isset($key['user_active']) && !(int) $key['user_active']) {
        return 'user_inactive';
    }

    return 'active';
}

function api_key_status_label(string $status): string
{
    return match ($status) {
        'expired' => 'Vencida',
        'user_inactive' => 'Usuario inactivo',
        'revoked' => 'Revocada',
        default => 'Activa',
    };
}

/** @return list<string> */
function api_decode_abilities(mixed $raw): array
{
    if (is_array($raw)) {
        return array_values(array_map('strval', $raw));
    }
    $decoded = json_decode((string) $raw, true);

    return is_array($decoded) ? array_values(array_map('strval', $decoded)) : [];
}

function api_format_date(?string $value, string $empty = '—'): string
{
    if ($value === null || $value === '') {
        return $empty;
    }
    $time = strtotime($value);

    return $time ? date('d/m/Y', $time) : $empty;
}

function api_copy_icon(): string
{
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="1.5"/><path d="M5 15V5.5A1.5 1.5 0 0 1 6.5 4H15"/></svg>';
}

function api_manual_icon(): string
{
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2V5z"/><path d="M8 7h6M8 11h6"/></svg>';
}

function api_manual_html(string $type, string $companyName, string $baseUrl): string
{
    $docsUrl = rtrim($baseUrl, '/').'/docs/observatory';
    $specUrl = rtrim($baseUrl, '/').'/api/observatory/openapi.json';
    $html = '<p class="api-manual-lead"><strong>Para quién es:</strong> para el administrador de la empresa y para soporte de WCodex, que crean y entregan las API keys, y para el técnico externo que las recibe y hace la integración.</p>'
        .'<p class="api-manual-meta">Empresa: '.e($companyName).' · Servidor: <code>'.e($baseUrl).'</code></p>'
        .'<h2>1. Qué es una API key</h2>'
        .'<p>Una <strong>API key</strong> es una clave larga que permite a otro sistema leer o enviar datos a Centra <strong>sin usar la contraseña de una persona</strong>.</p>'
        .'<p>Se crea en WCodex, en <strong>APIs</strong> o en la ficha de la empresa, pestaña <strong>Integraciones API</strong>.</p>'
        .'<h2>2. Cómo se crea</h2><ol>'
        .'<li>Pulse <strong>+ Nueva API</strong>.</li>'
        .'<li>Escriba un <strong>nombre</strong> que diga para quién es.</li>'
        .'<li>Elija el <strong>usuario</strong> de la key: uno existente o un usuario externo nuevo.</li>'
        .'<li>Marque los <strong>permisos por módulo</strong>.</li>'
        .'<li>Si quiere, ponga una fecha de <strong>vencimiento</strong>.</li>'
        .'<li>Pulse <strong>Crear key</strong>. Luego puede volver a verla con <strong>Ver API</strong> y copiarla.</li>'
        .'</ol>'
        .'<h2>3. Cómo funcionan los permisos</h2>'
        .'<p>Cada key tiene un doble filtro: los endpoints permitidos y los datos del usuario. Nunca ve datos de otros clientes.</p>'
        .'<h2>4. Vencimiento (opcional)</h2>'
        .'<ul><li><strong>Sin fecha</strong>: la key no caduca hasta que se revoque o se regenere.</li>'
        .'<li><strong>Con fecha</strong>: funciona hasta ese día. Después aparece como Vencida.</li></ul>'
        .'<h2>5. Ver, regenerar y revocar</h2><ul>'
        .'<li><strong>Ver API</strong>: muestra la key completa y permite copiarla cuando se necesite.</li>'
        .'<li><strong>Regenerar</strong>: entrega una key nueva con los mismos permisos. La anterior deja de servir al instante.</li>'
        .'<li><strong>Revocar</strong>: apaga la key de inmediato y no se puede reactivar.</li>'
        .'</ul>'
        .'<h2>6. Qué muestra la tabla</h2>'
        .'<p>Key, usuario, permisos, estado, último uso, fechas y acciones.</p>'
        .'<h2>7. Uso básico con curl</h2>'
        .'<pre>curl '.e($baseUrl).'/api/auth/me \\
  -H "Authorization: Bearer TU_API_KEY" \\
  -H "Accept: application/json"</pre>'
        .'<p><code>401</code> = key inválida, revocada o vencida. <code>403</code> = la key no tiene ese permiso o el dato está fuera de su alcance.</p>';
    if ($type === 'integracion') {
        $html .= '<h2>8. La documentación (Swagger)</h2>'
            .'<p>Página: <code>'.e($docsUrl).'</code></p>'
            .'<p>Contrato para el técnico: <code>'.e($specUrl).'</code></p>'
            .'<h2>9. Autorizar con la key</h2>'
            .'<ol><li>Abra la documentación y pulse Autorizar.</li>'
            .'<li>Pegue la key sin la palabra Bearer.</li>'
            .'<li>Al terminar, quite la key para que el navegador no la guarde.</li></ol>'
            .'<h2>10. Probar los endpoints</h2>'
            .'<p>Abra un endpoint, complete los filtros opcionales y pulse Ejecutar. Las pruebas de escritura registran datos reales; para explorar use una key de solo lectura.</p>'
            .'<h2>11. Las respuestas son datos (JSON)</h2>'
            .'<p>La API devuelve datos en formato JSON para que el otro sistema los guarde o los muestre.</p>'
            .'<h2>12. Respuestas posibles</h2>'
            .'<p><code>200</code> correcto. <code>201</code> creado. <code>401</code> key inválida. <code>403</code> sin permiso. <code>422</code> datos incompletos.</p>';
    }

    return $html;
}

function api_integrations_html(array $user, int $customerId, string $notice, string $returnUrl): string
{
    $companies = api_centra_customers($user);
    $selected = null;
    foreach ($companies as $company) {
        if ($company['id'] === $customerId) {
            $selected = $company;
            break;
        }
    }
    if ($selected === null && $companies !== []) {
        $selected = $companies[0];
        $customerId = $selected['id'];
    }
    if ($selected === null) {
        return $notice.'<p class="note">No hay empresas con Centra para administrar APIs.</p>';
    }
    if (!staff_can_access_customer($user, $customerId)) {
        return '<p class="err">No tiene acceso a esa empresa.</p>';
    }

    $zentraId = $selected['zentra_id'];
    $companyName = $selected['legal_name'];
    $baseUrl = rtrim(env_value('ZENTRA_URL') ?: 'http://zentra.test', '/');
    $keys = zentra_rows(
        'SELECT api_integration_keys.id, api_integration_keys.name, api_integration_keys.token_hint,
                api_integration_keys.abilities, api_integration_keys.expires_at, api_integration_keys.last_used_at,
                api_integration_keys.revoked_at, api_integration_keys.regenerated_at, api_integration_keys.created_at,
                api_integration_keys.personal_access_token_id, users.name AS user_name, users.email AS user_email,
                users.is_active AS user_active
         FROM zentra.api_integration_keys
         LEFT JOIN zentra.users ON users.id = api_integration_keys.user_id
         WHERE api_integration_keys.security_company_id = '.(int) $zentraId.'
         ORDER BY api_integration_keys.id DESC'
    );
    $users = zentra_rows(
        'SELECT id, name, email FROM zentra.users
         WHERE security_company_id = '.(int) $zentraId.' AND is_active = 1
         ORDER BY name'
    );
    $clients = zentra_rows(
        'SELECT id, name FROM zentra.clients WHERE security_company_id = '.(int) $zentraId.' ORDER BY name'
    );

    $active = 0;
    $lastUsed = '';
    foreach ($keys as $key) {
        if (api_key_status($key) === 'active') {
            $active++;
        }
        $used = (string) ($key['last_used_at'] ?? '');
        if ($used !== '' && ($lastUsed === '' || strtotime($used) > strtotime($lastUsed))) {
            $lastUsed = $used;
        }
    }

    $plain = $_SESSION['api_key_plain'] ?? null;
    unset($_SESSION['api_key_plain']);
    $csrf = e(csrf_token());
    $return = e($returnUrl);

    $html = $notice.zentra_query_notice();
    $html .= '<div class="api-module" data-api-module data-csrf="'.$csrf.'" data-customer="'.$customerId.'">';
    if (($_GET['p'] ?? '') === 'apis' && count($companies) > 1) {
        $html .= '<form class="api-company" method="get"><input type="hidden" name="p" value="apis"><label>Empresa <select name="empresa" onchange="this.form.submit()">';
        foreach ($companies as $company) {
            $html .= '<option value="'.$company['id'].'"'.($company['id'] === $customerId ? ' selected' : '').'>'.e($company['legal_name']).'</option>';
        }
        $html .= '</select></label></form>';
    }

    $html .= '<div class="api-head"><div><p class="form-title">API keys de la empresa</p>'
        .'<p class="api-lead">Cada key es de un usuario de '.e($companyName).' y solo abre los módulos que le marques.</p></div>'
        .'<div class="api-head-actions">'
        .'<button type="button" class="api-btn" data-api-open="manual-api-key">'.api_manual_icon().' Manual de API Key</button>'
        .'<button type="button" class="api-btn" data-api-open="manual-integracion">'.api_manual_icon().' Manual de Integración</button>'
        .'<button type="button" class="btn" data-api-open="create">+ Nueva API</button>'
        .'</div></div>';

    $html .= '<div class="api-kpis">'
        .'<div class="stat"><span>Keys activas</span><b>'.$active.'</b></div>'
        .'<div class="stat"><span>Revocadas o vencidas</span><b>'.(count($keys) - $active).'</b></div>'
        .'<div class="stat"><span>Último uso</span><b>'.e($lastUsed !== '' ? api_format_date($lastUsed) : 'Nunca').'</b></div>'
        .'</div>';

    $html .= '<div class="api-grid-wrap"><table class="api-grid"><tr>'
        .'<th>Key</th><th>Usuario</th><th>Permisos</th><th>Estado</th><th>Último uso</th><th>Fechas</th><th>Acciones</th></tr>';
    foreach ($keys as $key) {
        $status = api_key_status($key);
        $abilities = api_decode_abilities($key['abilities'] ?? []);
        $perms = '';
        foreach (api_modules() as $moduleKey => $module) {
            $level = api_level_for($moduleKey, $abilities);
            if ($level === 'none') {
                continue;
            }
            $perms .= '<p><span>'.e($module['label']).':</span> '.e(api_level_label($level)).'</p>';
            if ($level === 'custom') {
                $labels = [];
                foreach ($module['endpoints'] as $ability => $endpoint) {
                    if (in_array($ability, $abilities, true)) {
                        $labels[] = $endpoint['label'];
                    }
                }
                $perms .= '<p class="api-muted">'.e(implode(' · ', $labels)).'</p>';
            }
        }
        $actions = '<div class="api-actions">';
        $actions .= '<button type="button" class="dash-link" data-api-view="'.(int) $key['id'].'">Ver API</button>';
        if ($status !== 'revoked') {
            if ($status !== 'expired') {
                $actions .= '<form method="post" action="/index.php?p=apis" onsubmit="return confirm(\'¿Regenerar esta API? La key actual deja de funcionar.\')">'
                    .'<input type="hidden" name="csrf" value="'.$csrf.'">'
                    .'<input type="hidden" name="action" value="regenerar">'
                    .'<input type="hidden" name="customer_id" value="'.$customerId.'">'
                    .'<input type="hidden" name="key_id" value="'.(int) $key['id'].'">'
                    .'<input type="hidden" name="return" value="'.$return.'">'
                    .'<button type="submit" class="dash-link">Regenerar</button></form>';
            }
            $actions .= '<form method="post" action="/index.php?p=apis" onsubmit="return confirm(\'¿Revocar esta API? Deja de funcionar de inmediato y no se puede reactivar.\')">'
                .'<input type="hidden" name="csrf" value="'.$csrf.'">'
                .'<input type="hidden" name="action" value="revocar">'
                .'<input type="hidden" name="customer_id" value="'.$customerId.'">'
                .'<input type="hidden" name="key_id" value="'.(int) $key['id'].'">'
                .'<input type="hidden" name="return" value="'.$return.'">'
                .'<button type="submit" class="dash-link api-revoke">Revocar</button></form>';
        }
        $actions .= '</div>';
        $html .= '<tr><td><b>'.e((string) $key['name']).'</b><span class="api-hint">'.e($key['token_hint'] ? '••••'.$key['token_hint'] : '—').'</span></td>'
            .'<td>'.e((string) ($key['user_name'] ?? '—')).'<span class="api-muted">'.e((string) ($key['user_email'] ?? '')).'</span></td>'
            .'<td>'.$perms.'</td>'
            .'<td>'.e(api_key_status_label($status)).'</td>'
            .'<td>'.e(!empty($key['last_used_at']) ? api_format_date((string) $key['last_used_at']) : 'Nunca').'</td>'
            .'<td>Creada '.e(api_format_date((string) ($key['created_at'] ?? ''))).'<span class="api-muted">'
            .(!empty($key['regenerated_at']) ? 'Regenerada '.e(api_format_date((string) $key['regenerated_at'])).' · ' : '')
            .e(!empty($key['expires_at']) ? 'Vence '.api_format_date((string) $key['expires_at']) : 'Sin vencimiento').'</span></td>'
            .'<td>'.$actions.'</td></tr>';
    }
    if ($keys === []) {
        $html .= '<tr><td colspan="7">Esta empresa aún no tiene API keys.</td></tr>';
    }
    $html .= '</table></div>';

    $html .= api_create_modal_html($customerId, $users, $clients, $csrf, $returnUrl);
    $html .= api_modal_shell('manual-api-key', 'Manual de API Key', api_manual_html('api-key', $companyName, $baseUrl));
    $html .= api_modal_shell('manual-integracion', 'Manual de Integración', api_manual_html('integracion', $companyName, $baseUrl));
    $html .= api_view_modal_html();
    if (is_array($plain) && ($plain['token'] ?? '') !== '') {
        $html .= api_plain_modal_html((string) $plain['name'], (string) $plain['token'], $baseUrl);
    }
    $html .= api_module_script();
    $html .= '</div>';

    return $html;
}

function api_modal_shell(string $id, string $title, string $body): string
{
    return '<div class="api-modal" id="api-modal-'.e($id).'" hidden>'
        .'<div class="api-modal__backdrop" data-api-close></div>'
        .'<div class="api-modal__card api-modal__card--wide" role="dialog" aria-modal="true">'
        .'<div class="api-modal__head"><h2>'.e($title).'</h2>'
        .'<button type="button" class="api-modal__close" data-api-close>Cerrar</button></div>'
        .'<div class="api-modal__body api-manual">'.$body.'</div></div></div>';
}

/** @param  list<array<string, mixed>>  $users
 *  @param  list<array<string, mixed>>  $clients
 */
function api_create_modal_html(int $customerId, array $users, array $clients, string $csrf, string $returnUrl): string
{
    $html = '<div class="api-modal" id="api-modal-create" hidden>'
        .'<div class="api-modal__backdrop" data-api-close></div>'
        .'<form class="api-modal__card api-modal__card--wide" method="post" action="/index.php?p=apis" data-api-create>'
        .'<input type="hidden" name="csrf" value="'.$csrf.'">'
        .'<input type="hidden" name="action" value="crear">'
        .'<input type="hidden" name="customer_id" value="'.$customerId.'">'
        .'<input type="hidden" name="return" value="'.e($returnUrl).'">'
        .'<div class="api-modal__head"><h2>Nueva API</h2><button type="button" class="api-modal__close" data-api-close>Cerrar</button></div>'
        .'<div class="api-modal__body">'
        .'<p class="api-lead">La key actúa como el usuario elegido y solo entra a los endpoints que marques.</p>'
        .'<label>Nombre de la key<input type="text" name="name" required maxlength="120" placeholder="Secretaría de Educación — Observatorio"></label>'
        .'<p class="api-label">Usuario de la key</p>'
        .'<div class="api-modes">'
        .'<label><input type="radio" name="user_mode" value="existing" checked data-api-mode> Usuario existente</label>'
        .'<label><input type="radio" name="user_mode" value="new" data-api-mode> Usuario externo nuevo</label>'
        .'</div>'
        .'<div data-api-existing><label>Usuario<select name="user_id" required><option value="">Elija un usuario</option>';
    foreach ($users as $row) {
        $html .= '<option value="'.(int) $row['id'].'">'.e((string) $row['name']).' · '.e((string) $row['email']).'</option>';
    }
    $html .= '</select></label><p class="api-muted">Ve solo lo que ese usuario ve en el panel.</p></div>'
        .'<div data-api-new hidden>'
        .'<label>Nombre<input type="text" name="new_user_name" maxlength="120" placeholder="Integración Secretaría"></label>'
        .'<label>Correo de contacto (opcional)<input type="email" name="new_user_email" maxlength="190"></label>'
        .'<p class="api-label">Clientes que puede ver (ninguno marcado = todos)</p>';
    foreach ($clients as $client) {
        $html .= '<label class="api-check"><input type="checkbox" name="client_ids[]" value="'.(int) $client['id'].'"> '.e((string) $client['name']).'</label>';
    }
    $html .= '<p class="api-muted">Se crea como colaborador con Observatorio en Ver. No entra al panel; solo usa la API.</p></div>'
        .'<p class="api-label">Permisos por módulo</p>';
    foreach (api_modules() as $moduleKey => $module) {
        $default = $moduleKey === 'observatory' ? 'read' : 'none';
        $html .= '<div class="api-module-box" data-api-module-box="'.e($moduleKey).'">'
            .'<div class="api-module-head"><div><b>'.e($module['label']).'</b><span class="api-muted">'.e($module['hint']).'</span></div>'
            .'<select name="levels['.e($moduleKey).']" data-api-level>';
        foreach (['none' => 'Sin acceso', 'read' => 'Lectura', 'write' => 'Lectura y escritura', 'custom' => 'Personalizado'] as $value => $label) {
            $html .= '<option value="'.$value.'"'.($value === $default ? ' selected' : '').'>'.$label.'</option>';
        }
        $html .= '</select></div><div class="api-endpoints" data-api-endpoints>';
        foreach ($module['endpoints'] as $ability => $endpoint) {
            $html .= '<label class="api-check" data-api-endpoint data-write="'.($endpoint['write'] ? '1' : '0').'">'
                .'<input type="checkbox" name="custom[]" value="'.e($ability).'" disabled>'
                .'<span>'.e($endpoint['label']).'<span class="api-muted">'.e(implode(' · ', $endpoint['routes'])).'</span></span></label>';
        }
        $html .= '</div></div>';
    }
    $html .= '<label>Vence (opcional)<input type="date" name="expires_at" min="'.e(date('Y-m-d', strtotime('+1 day'))).'"></label>'
        .'</div><div class="api-modal__actions"><button type="button" data-api-close>Cancelar</button>'
        .'<button type="submit" class="btn">Crear key</button></div></form></div>';

    return $html;
}

function api_view_modal_html(): string
{
    return '<div class="api-modal" id="api-modal-view" hidden>'
        .'<div class="api-modal__backdrop" data-api-close></div>'
        .'<div class="api-modal__card" role="dialog" aria-modal="true">'
        .'<div class="api-modal__head"><h2>Ver API</h2><button type="button" class="api-modal__close" data-api-close>Cerrar</button></div>'
        .'<div class="api-modal__body">'
        .'<p class="api-view-error err" data-api-view-error hidden></p>'
        .'<p class="api-label" data-api-view-name></p>'
        .'<div class="api-copy-row">'
        .'<input type="text" readonly data-api-view-token>'
        .'<button type="button" class="api-copy" data-api-copy title="Copiar API" aria-label="Copiar API">'.api_copy_icon().'</button>'
        .'</div>'
        .'<p class="api-muted" data-api-copy-status></p>'
        .'</div></div></div>';
}

function api_plain_modal_html(string $name, string $token, string $baseUrl): string
{
    return '<div class="api-modal" id="api-modal-plain">'
        .'<div class="api-modal__backdrop" data-api-close></div>'
        .'<div class="api-modal__card" role="dialog" aria-modal="true">'
        .'<div class="api-modal__head"><h2>Key de «'.e($name).'»</h2><button type="button" class="api-modal__close" data-api-close>Cerrar</button></div>'
        .'<div class="api-modal__body">'
        .'<p>Cópiala y guárdala. Puede volver a verla con Ver API.</p>'
        .'<div class="api-copy-row"><input type="text" readonly value="'.e($token).'" data-api-plain-token>'
        .'<button type="button" class="api-copy" data-api-copy="plain" title="Copiar API" aria-label="Copiar API">'.api_copy_icon().'</button></div>'
        .'<pre class="api-curl">curl '.e($baseUrl).'/api/auth/me \\
  -H "Authorization: Bearer '.e($token).'" \\
  -H "Accept: application/json"</pre>'
        .'</div></div></div>';
}

function api_module_script(): string
{
    return <<<'HTML'
<script>
(function () {
  var root = document.querySelector('[data-api-module]');
  if (!root) return;
  function modal(id) { return document.getElementById('api-modal-' + id); }
  function openModal(id) {
    var node = modal(id);
    if (node) node.hidden = false;
  }
  function closeModals() {
    root.querySelectorAll('.api-modal').forEach(function (node) { node.hidden = true; });
  }
  root.querySelectorAll('[data-api-open]').forEach(function (button) {
    button.addEventListener('click', function () { openModal(button.getAttribute('data-api-open')); });
  });
  root.querySelectorAll('[data-api-close]').forEach(function (button) {
    button.addEventListener('click', closeModals);
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeModals();
  });
  var create = root.querySelector('[data-api-create]');
  if (create) {
    function syncMode() {
      var mode = (create.querySelector('[data-api-mode]:checked') || {}).value || 'existing';
      create.querySelector('[data-api-existing]').hidden = mode !== 'existing';
      create.querySelector('[data-api-new]').hidden = mode !== 'new';
    }
    create.querySelectorAll('[data-api-mode]').forEach(function (input) {
      input.addEventListener('change', syncMode);
    });
    syncMode();
    create.querySelectorAll('[data-api-module-box]').forEach(function (box) {
      var select = box.querySelector('[data-api-level]');
      function syncLevel() {
        var level = select.value;
        box.querySelector('[data-api-endpoints]').hidden = level === 'none';
        box.querySelectorAll('[data-api-endpoint]').forEach(function (row) {
          var input = row.querySelector('input');
          var write = row.getAttribute('data-write') === '1';
          input.disabled = level !== 'custom';
          if (level === 'read') input.checked = !write;
          if (level === 'write') input.checked = true;
          if (level === 'none') input.checked = false;
        });
      }
      select.addEventListener('change', syncLevel);
      syncLevel();
    });
  }
  function copyText(input, statusNode) {
    if (!input || !input.value) return;
    var text = String(input.value);
    function mark(ok) {
      if (statusNode) statusNode.textContent = ok ? 'API copiada.' : 'Seleccione la API y cópiela.';
    }
    function selectField(field) {
      field.focus();
      field.select();
      if (typeof field.setSelectionRange === 'function') {
        field.setSelectionRange(0, field.value.length);
      }
    }
    function copyBySelection() {
      var copied = false;
      var previous = document.activeElement;
      try {
        selectField(input);
        copied = document.execCommand('copy');
      } catch (error) {
        copied = false;
      }
      if (!copied) {
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', 'readonly');
        area.setAttribute('aria-hidden', 'true');
        area.style.position = 'fixed';
        area.style.top = '0';
        area.style.left = '0';
        area.style.width = '2em';
        area.style.height = '2em';
        area.style.padding = '0';
        area.style.border = 'none';
        area.style.outline = 'none';
        area.style.boxShadow = 'none';
        area.style.background = 'transparent';
        area.style.opacity = '0.01';
        document.body.appendChild(area);
        selectField(area);
        try { copied = document.execCommand('copy'); } catch (error) { copied = false; }
        document.body.removeChild(area);
      }
      if (!copied) {
        var onCopy = function (event) {
          if (!event.clipboardData) return;
          event.clipboardData.setData('text/plain', text);
          event.preventDefault();
          copied = true;
        };
        document.addEventListener('copy', onCopy);
        try { document.execCommand('copy'); } catch (error) {}
        document.removeEventListener('copy', onCopy);
      }
      if (previous && typeof previous.focus === 'function') previous.focus();
      return copied;
    }
    if (window.isSecureContext && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      navigator.clipboard.writeText(text).then(function () {
        mark(true);
      }).catch(function () {
        mark(copyBySelection());
      });
      return;
    }
    mark(copyBySelection());
  }
  root.querySelectorAll('[data-api-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
      var plain = button.getAttribute('data-api-copy') === 'plain';
      var input = root.querySelector(plain ? '[data-api-plain-token]' : '[data-api-view-token]');
      copyText(input, plain ? null : root.querySelector('[data-api-copy-status]'));
    });
  });
  root.querySelectorAll('[data-api-view]').forEach(function (button) {
    button.addEventListener('click', function () {
      var error = root.querySelector('[data-api-view-error]');
      var name = root.querySelector('[data-api-view-name]');
      var token = root.querySelector('[data-api-view-token]');
      var status = root.querySelector('[data-api-copy-status]');
      error.hidden = true;
      error.textContent = '';
      name.textContent = '';
      token.value = '';
      status.textContent = '';
      openModal('view');
      var body = new FormData();
      body.append('csrf', root.getAttribute('data-csrf'));
      body.append('ajax', '1');
      body.append('action', 'ver');
      body.append('customer_id', root.getAttribute('data-customer'));
      body.append('key_id', button.getAttribute('data-api-view'));
      fetch('/index.php?p=apis', { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (response) { return response.json(); })
        .then(function (data) {
          if (!data || !data.ok) {
            error.hidden = false;
            error.textContent = (data && data.error) ? data.error : 'No se pudo mostrar la API.';
            return;
          }
          name.textContent = data.name || '';
          token.value = data.token || '';
        })
        .catch(function () {
          error.hidden = false;
          error.textContent = 'No se pudo mostrar la API.';
        });
    });
  });
})();
</script>
HTML;
}

function api_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function page_apis(array $user): void
{
    api_vault_ensure();
    $ajax = (string) ($_POST['ajax'] ?? '') === '1';
    $notice = '';
    $customerId = (int) ($_POST['customer_id'] ?? $_GET['empresa'] ?? 0);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($ajax) {
            $sent = $_POST['csrf'] ?? '';
            if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
                api_json(['ok' => false, 'error' => 'La sesión del formulario venció.'], 419);
            }
        } else {
            csrf_check();
        }
        $action = (string) ($_POST['action'] ?? '');
        $returnUrl = api_safe_return((string) ($_POST['return'] ?? ''), $customerId);

        if ($action === 'ver') {
            $keyId = (int) ($_POST['key_id'] ?? 0);
            if ($customerId < 1 || !staff_can_access_customer($user, $customerId) || !customer_has_centra($customerId)) {
                api_json(['ok' => false, 'error' => 'No tiene acceso a esa empresa.'], 403);
            }
            $zentraId = api_customer_zentra_id($customerId);
            $plain = api_vault_plain($keyId);
            $name = '';
            if ($plain === '') {
                $result = zentra_internal_call('/wcodex/api-keys/view', [
                    'company_id' => $zentraId,
                    'key_id' => $keyId,
                ]);
                if (empty($result['ok'])) {
                    api_json(['ok' => false, 'error' => (string) ($result['error'] ?? 'No se pudo mostrar la API.')], 422);
                }
                $plain = (string) ($result['token'] ?? '');
                $name = (string) ($result['name'] ?? '');
                if ($plain !== '') {
                    api_vault_store($keyId, $customerId, $plain, (string) ($result['hint'] ?? ''));
                }
            } else {
                $rows = zentra_rows('SELECT name FROM zentra.api_integration_keys WHERE id = '.(int) $keyId.' AND security_company_id = '.(int) $zentraId.' LIMIT 1');
                $name = (string) ($rows[0]['name'] ?? '');
            }
            if ($plain === '') {
                api_json(['ok' => false, 'error' => 'La key completa no quedó guardada. Regenérela para copiarla de nuevo.'], 422);
            }
            api_json(['ok' => true, 'name' => $name, 'token' => $plain]);
        }

        if (in_array($action, ['crear', 'regenerar', 'revocar'], true)) {
            if ($customerId < 1 || !staff_can_access_customer($user, $customerId) || !customer_has_centra($customerId)) {
                $notice = '<p class="err">No tiene acceso a esa empresa.</p>';
            } else {
                $zentraId = api_customer_zentra_id($customerId);
                if ($action === 'crear') {
                    $levels = [];
                    foreach (array_keys(api_modules()) as $moduleKey) {
                        $levels[$moduleKey] = (string) (($_POST['levels'][$moduleKey] ?? 'none'));
                    }
                    $custom = array_values(array_map('strval', (array) ($_POST['custom'] ?? [])));
                    $abilities = api_resolve_abilities($levels, $custom);
                    $expires = trim((string) ($_POST['expires_at'] ?? ''));
                    $keyName = trim((string) ($_POST['name'] ?? ''));
                    $userMode = (string) ($_POST['user_mode'] ?? 'existing');
                    if ($keyName === '' || ($userMode === 'existing' && (int) ($_POST['user_id'] ?? 0) < 1)) {
                        $notice = '<p class="err">Complete el nombre y el usuario de la API.</p>';
                    } else {
                    $result = zentra_internal_call('/wcodex/api-keys', [
                        'company_id' => $zentraId,
                        'name' => trim((string) ($_POST['name'] ?? '')),
                        'user_mode' => (string) ($_POST['user_mode'] ?? 'existing'),
                        'user_id' => (int) ($_POST['user_id'] ?? 0) ?: null,
                        'new_user_name' => trim((string) ($_POST['new_user_name'] ?? '')),
                        'new_user_email' => trim((string) ($_POST['new_user_email'] ?? '')),
                        'client_ids' => array_map('intval', (array) ($_POST['client_ids'] ?? [])),
                        'abilities' => $abilities,
                        'expires_at' => $expires !== '' ? $expires : null,
                    ]);
                    if (!empty($result['ok'])) {
                        $plain = (string) ($result['token'] ?? '');
                        api_vault_store((int) $result['key_id'], $customerId, $plain, (string) ($result['hint'] ?? ''));
                        $_SESSION['api_key_plain'] = ['name' => trim((string) ($_POST['name'] ?? '')), 'token' => $plain];
                        $_SESSION['api_notice'] = '<p class="ok">API creada.</p>';
                        api_redirect($returnUrl);
                    }
                    $notice = '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo crear la API.')).'</p>';
                    }
                } elseif ($action === 'regenerar') {
                    $keyId = (int) ($_POST['key_id'] ?? 0);
                    $result = zentra_internal_call('/wcodex/api-keys/regenerate', [
                        'company_id' => $zentraId,
                        'key_id' => $keyId,
                    ]);
                    if (!empty($result['ok'])) {
                        $plain = (string) ($result['token'] ?? '');
                        api_vault_store($keyId, $customerId, $plain, (string) ($result['hint'] ?? ''));
                        $_SESSION['api_key_plain'] = ['name' => (string) ($result['name'] ?? 'API'), 'token' => $plain];
                        $_SESSION['api_notice'] = '<p class="ok">API regenerada. La anterior dejó de funcionar.</p>';
                        api_redirect($returnUrl);
                    }
                    $notice = '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo regenerar la API.')).'</p>';
                } elseif ($action === 'revocar') {
                    $keyId = (int) ($_POST['key_id'] ?? 0);
                    $result = zentra_internal_call('/wcodex/api-keys/revoke', [
                        'company_id' => $zentraId,
                        'key_id' => $keyId,
                    ]);
                    if (!empty($result['ok'])) {
                        api_vault_forget($keyId);
                        $_SESSION['api_notice'] = '<p class="ok">API revocada. Deja de funcionar de inmediato.</p>';
                        api_redirect($returnUrl);
                    }
                    $notice = '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo revocar la API.')).'</p>';
                }
            }
        } elseif (panel_has_column('api_requests', 'id') && in_array($action, ['crear-solicitud', 'entregar', 'habilitar', 'rechazar'], true)) {
            $id = (int) ($_POST['id'] ?? 0);
            $statement = db()->prepare('SELECT * FROM api_requests WHERE id = ?');
            $statement->execute([$id]);
            $request = $statement->fetch();
            if ($request && !staff_can_access_customer($user, (int) ($request['customer_id'] ?? 0))) {
                $notice = '<p class="err">No tiene acceso a esa empresa.</p>';
                $request = false;
            }
            if ($request && $action === 'crear-solicitud') {
                $result = zentra_internal_call('/wcodex/api-keys', [
                    'company_id' => (int) $request['source_company_id'],
                    'name' => $request['name'],
                    'user_mode' => $request['user_mode'],
                    'user_id' => $request['user_id'] !== null ? (int) $request['user_id'] : null,
                    'new_user_name' => $request['new_user_name'],
                    'new_user_email' => $request['new_user_email'],
                    'client_ids' => json_decode((string) $request['client_ids_json'], true) ?: [],
                    'abilities' => json_decode((string) $request['abilities_json'], true) ?: [],
                    'expires_at' => $request['expires_at'],
                    'request_id' => (int) $request['id'],
                ]);
                if (!empty($result['ok'])) {
                    db()->prepare(
                        'UPDATE api_requests SET status = ?, zentra_key_id = ?, token_hint = ?, updated_at = NOW() WHERE id = ?'
                    )->execute(['creada', (int) $result['key_id'], (string) ($result['hint'] ?? ''), $id]);
                    $plain = (string) ($result['token'] ?? '');
                    api_vault_store((int) $result['key_id'], (int) ($request['customer_id'] ?? 0), $plain, (string) ($result['hint'] ?? ''));
                    $_SESSION['api_key_plain'] = ['name' => (string) $request['name'], 'token' => $plain];
                    $_SESSION['api_notice'] = '<p class="ok">API creada.</p>';
                    api_redirect(api_safe_return('', (int) ($request['customer_id'] ?? 0)));
                }
                $notice = '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo crear la API.')).'</p>';
            } elseif ($request && $action === 'entregar') {
                db()->prepare('UPDATE api_requests SET status = ?, delivery_channel = ?, updated_at = NOW() WHERE id = ?')
                    ->execute(['entregada', 'canal', $id]);
                $notice = '<p class="ok">Entrega registrada por el mismo canal de la solicitud.</p>';
            } elseif ($request && $action === 'habilitar') {
                $result = zentra_internal_call('/wcodex/api-keys/reveal', [
                    'company_id' => (int) $request['source_company_id'],
                    'key_id' => (int) $request['zentra_key_id'],
                    'request_id' => (int) $request['id'],
                ]);
                if (!empty($result['ok'])) {
                    db()->prepare('UPDATE api_requests SET status = ?, delivery_channel = ?, token_hint = ?, updated_at = NOW() WHERE id = ?')
                        ->execute(['visible', 'zentra', (string) ($result['hint'] ?? $request['token_hint']), $id]);
                    $plain = (string) ($result['token'] ?? '');
                    if ($plain !== '') {
                        api_vault_store((int) $request['zentra_key_id'], (int) ($request['customer_id'] ?? 0), $plain, (string) ($result['hint'] ?? ''));
                    }
                    $notice = '<p class="ok">El administrador de Centra ya puede ver la API en Ajustes.</p>';
                } else {
                    $notice = '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo habilitar la vista.')).'</p>';
                }
            } elseif ($request && $action === 'rechazar') {
                db()->prepare('UPDATE api_requests SET status = ?, review_note = ?, updated_at = NOW() WHERE id = ?')
                    ->execute(['rechazada', trim((string) ($_POST['note'] ?? '')), $id]);
                $notice = '<p class="ok">Solicitud rechazada.</p>';
            }
        }
    }

    if ($notice === '' && isset($_SESSION['api_notice'])) {
        $notice = (string) $_SESSION['api_notice'];
        unset($_SESSION['api_notice']);
    }

    $companies = api_centra_customers($user);
    if ($customerId < 1 && $companies !== []) {
        $customerId = $companies[0]['id'];
    }
    $returnUrl = '/index.php?p=apis'.($customerId > 0 ? '&empresa='.$customerId : '');
    $body = api_integrations_html($user, $customerId, $notice, $returnUrl);
    $body .= api_requests_html($user);
    layout('APIs', $body, $user);
}

function api_requests_html(array $user): string
{
    if (!panel_has_column('api_requests', 'id')) {
        return '';
    }
    [$customerSql, $customerParams] = staff_customer_sql($user, 'customer_id');
    $apiStmt = db()->prepare('SELECT * FROM api_requests WHERE 1 = 1'.$customerSql.' ORDER BY id DESC');
    $apiStmt->execute($customerParams);
    $rows = $apiStmt->fetchAll();
    $html = '<h2>Solicitudes</h2><table><tr><th>Id</th><th>Empresa</th><th>Key</th><th>Solicitó</th><th>Estado</th><th></th></tr>';
    foreach ($rows as $row) {
        $actions = '';
        if ($row['status'] === 'enviada') {
            $actions .= api_action_form((int) $row['id'], 'crear-solicitud', 'Crear API');
            $actions .= api_action_form((int) $row['id'], 'rechazar', 'Rechazar');
        } elseif ($row['status'] === 'creada') {
            $actions .= api_action_form((int) $row['id'], 'entregar', 'Entregar por canal');
            $actions .= api_action_form((int) $row['id'], 'habilitar', 'Habilitar en Centra');
        }
        $html .= '<tr><td>'.e((string) $row['id']).'</td><td>'.e($row['company_name']).'</td><td>'.e($row['name'])
            .'</td><td>'.e($row['requested_by_name']).'</td><td>'.e($row['status']).'</td><td>'.$actions.'</td></tr>';
    }
    if ($rows === []) {
        $html .= '<tr><td colspan="6">No hay solicitudes de API.</td></tr>';
    }

    return $html.'</table>';
}

function api_action_form(int $id, string $action, string $label): string
{
    return '<form method="post" style="display:inline"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="action" value="'.e($action).'">'
        .'<button type="submit" class="dash-link">'.e($label).'</button></form> ';
}
