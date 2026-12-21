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

function page_apis(array $user): void
{
    if (!panel_has_column('api_requests', 'id')) {
        layout('APIs', '<p class="note">No hay tabla de solicitudes de API en esta base. El panel no crea esa tabla durante el despliegue.</p>', $user);

        return;
    }
    $notice = '';
    $plain = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $id = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $statement = db()->prepare('SELECT * FROM api_requests WHERE id = ?');
        $statement->execute([$id]);
        $request = $statement->fetch();
        if ($request && $action === 'crear') {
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
                $notice = '<p class="ok">API creada en Zentra. El secreto se muestra una sola vez.</p>';
            } else {
                $notice = '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo crear la API.')).'</p>';
            }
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
                db()->prepare('UPDATE api_requests SET status = ?, delivery_channel = ?, updated_at = NOW() WHERE id = ?')
                    ->execute(['visible', 'zentra', $id]);
                $notice = '<p class="ok">El administrador de Zentra ya puede ver la API en Ajustes.</p>';
            } else {
                $notice = '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo habilitar la vista.')).'</p>';
            }
        } elseif ($request && $action === 'rechazar') {
            db()->prepare('UPDATE api_requests SET status = ?, review_note = ?, updated_at = NOW() WHERE id = ?')
                ->execute(['rechazada', trim((string) ($_POST['note'] ?? '')), $id]);
            $notice = '<p class="ok">Solicitud rechazada.</p>';
        }
    }

    $rows = db()->query('SELECT * FROM api_requests ORDER BY id DESC')->fetchAll();
    $keys = zentra_rows(
        'SELECT api_integration_keys.id, security_companies.legal_name, api_integration_keys.name,
                api_integration_keys.token_hint,
                api_integration_keys.expires_at, api_integration_keys.revoked_at, api_integration_keys.last_used_at
         FROM zentra.api_integration_keys
         LEFT JOIN zentra.security_companies ON security_companies.id = api_integration_keys.security_company_id
         ORDER BY api_integration_keys.id DESC'
    );
    $body = $notice.zentra_query_notice();
    if ($plain !== '') {
        $body .= '<p class="note">Secreto de un solo uso: <code>'.e($plain).'</code></p>';
    }
    $body .= '<h2>Keys de plataforma</h2><table><tr><th>Id</th><th>Empresa</th><th>Nombre</th><th>Pista</th><th>Visible</th><th>Estado</th></tr>';
    foreach ($keys as $key) {
        $status = !empty($key['revoked_at']) ? 'Revocada' : 'Activa';
        $body .= '<tr><td>'.e((string) $key['id']).'</td><td>'.e((string) ($key['legal_name'] ?? '')).'</td><td>'.e((string) $key['name'])
            .'</td><td>'.e((string) ($key['token_hint'] ?? '')).'</td><td>—</td><td>'.e($status).'</td></tr>';
    }
    if ($keys === []) {
        $body .= '<tr><td colspan="6">No hay API keys en Zentra local.</td></tr>';
    }
    $body .= '</table><h2>Solicitudes</h2>';
    $body .= '<table><tr><th>Id</th><th>Empresa</th><th>Key</th><th>Solicitó</th><th>Estado</th><th></th></tr>';
    foreach ($rows as $row) {
        $actions = '';
        if ($row['status'] === 'enviada') {
            $actions .= api_action_form((int) $row['id'], 'crear', 'Crear API');
            $actions .= api_action_form((int) $row['id'], 'rechazar', 'Rechazar');
        } elseif ($row['status'] === 'creada') {
            $actions .= api_action_form((int) $row['id'], 'entregar', 'Entregar por canal');
            $actions .= api_action_form((int) $row['id'], 'habilitar', 'Habilitar en Zentra');
        }
        $body .= '<tr><td>'.e((string) $row['id']).'</td><td>'.e($row['company_name']).'</td><td>'.e($row['name'])
            .'</td><td>'.e($row['requested_by_name']).'</td><td>'.e($row['status']).'</td><td>'.$actions.'</td></tr>';
    }
    if ($rows === []) {
        $body .= '<tr><td colspan="6">No hay solicitudes de API.</td></tr>';
    }
    $body .= '</table>';
    layout('APIs', $body, $user);
}

function api_action_form(int $id, string $action, string $label): string
{
    return '<form method="post" style="display:inline"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="action" value="'.e($action).'">'
        .'<button type="submit" class="dash-link">'.e($label).'</button></form> ';
}
