<?php

declare(strict_types=1);

require_once __DIR__.'/installations.php';

function support_secret(): string
{
    return env_value('SUPPORT_SSO_SECRET');
}

function support_b64url(string $raw): string
{
    return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

function support_issue_token(array $claims): string
{
    $payload = support_b64url((string) json_encode($claims, JSON_UNESCAPED_SLASHES));
    $signature = support_b64url(hash_hmac('sha256', $payload, support_secret(), true));

    return $payload.'.'.$signature;
}

function support_panel_url(): string
{
    $configured = env_value('WCODEX_PANEL_URL') ?: env_value('APP_URL');

    return rtrim($configured !== '' ? $configured : 'http://127.0.0.1:8091', '/');
}

function require_superadmin(array $user): void
{
    if (($user['role'] ?? '') !== 'superadmin') {
        http_response_code(403);
        layout('Soporte', '<p class="err">Solo un superadministrador puede usar el módulo de soporte.</p>', $user);
        exit;
    }
}

function page_soporte(array $user): void
{
    require_superadmin($user);

    $tenantId = (string) ($_GET['tenant'] ?? '');
    if ($tenantId !== '') {
        page_soporte_detalle($user, $tenantId);

        return;
    }

    $body = '<p class="note">Soporte de plataforma. La licencia y la marca blanca se administran aquí. El ingreso a cada instalación usa un token firmado.</p>';
    $body .= '<table><tr><th>Instalación</th><th>Producto</th><th>Host</th><th>Cliente</th><th>Licencia</th><th>Marca blanca</th><th></th></tr>';

    foreach (installations_catalog() as $installation) {
        $snapshot = installation_snapshot($installation);
        $status = $snapshot['available'] ? e($snapshot['license_status']) : e($snapshot['error'] ?: 'No disponible');
        $white = $snapshot['white_label_supported'] ? ($snapshot['white_label'] ? 'Sí' : 'No') : 'No aplica';
        $body .= '<tr>'
            .'<td>'.e($installation['title']).'</td>'
            .'<td>'.e($installation['product']).'</td>'
            .'<td>'.e($installation['host']).'</td>'
            .'<td>'.e($snapshot['client_name']).'</td>'
            .'<td>'.$status.'</td>'
            .'<td>'.e($white).'</td>'
            .'<td><a class="btn" href="/index.php?p=soporte&amp;tenant='.e($installation['id']).'">Abrir</a></td>'
            .'</tr>';
    }

    $body .= '</table>';
    layout('Soporte', $body, $user);
}

function page_soporte_detalle(array $user, string $tenantId): void
{
    $installation = installation_by_id($tenantId);
    if ($installation === null) {
        redirect('soporte');
    }

    $notice = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'licencia') {
            $notice = support_update_license($installation);
        }
        if ($action === 'ingresar') {
            support_enter_installation($installation);
        }
    }

    $snapshot = installation_snapshot($installation);
    $body = $notice;
    $body .= '<p><a href="/index.php?p=soporte">Volver al listado</a></p>';
    $body .= '<div class="card"><p><b>'.e($installation['title']).'</b> · '.e($installation['product']).'</p>'
        .'<p>Host: '.e($installation['host']).'</p>'
        .'<p>Cliente: '.e($snapshot['client_name']).'</p>'
        .'<p>Correo: '.e($snapshot['client_email']).'</p>'
        .'<p>Ciudad: '.e($snapshot['client_city']).'</p>'
        .'<p>Licencia: '.e($snapshot['license_status']).'</p>'
        .'<p>Inicio / prueba: '.e($snapshot['license_starts']).'</p>'
        .'<p>Vence: '.e($snapshot['license_ends']).'</p>'
        .'<p>Marca blanca: '.($snapshot['white_label_supported'] ? ($snapshot['white_label'] ? 'Sí' : 'No') : 'No aplica').'</p>';
    if ($snapshot['error'] !== '') {
        $body .= '<p class="err">'.e($snapshot['error']).'</p>';
    }
    $body .= '</div>';

    if ($installation['kind'] === 'arzen' && $snapshot['available']) {
        $license = $snapshot['license'] ?? [];
        $status = (string) ($license['status'] ?? 'active');
        $body .= '<h2>Licencia</h2><form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="licencia">'
            .'<label>Estado</label><select name="status">'
            .support_status_option('trial', 'Prueba', $status)
            .support_status_option('active', 'Activa', $status)
            .support_status_option('suspended', 'Suspendida', $status)
            .support_status_option('expired', 'Expirada', $status)
            .'</select>'
            .'<label>Fin de prueba</label><input type="datetime-local" name="trial_ends_at" value="'.e(support_datetime_local($license['trial_ends_at'] ?? null)).'">'
            .'<label>Vence</label><input type="datetime-local" name="expires_at" value="'.e(support_datetime_local($license['expires_at'] ?? null)).'">'
            .field_value('company_label', 'Etiqueta del cliente', (string) ($license['company_label'] ?? ''))
            .'<label>Notas internas</label><input name="notes" value="'.e((string) ($license['notes'] ?? '')).'">'
            .'<label><input type="checkbox" name="white_label_enabled" value="1" style="width:auto"'.($snapshot['white_label'] ? ' checked' : '').'> Marca blanca habilitada</label>'
            .'<p><button type="submit">Guardar licencia</button></p></form>';
    }

    if ($installation['kind'] === 'forjatech' && $snapshot['available'] && is_array($snapshot['license'])) {
        $tenant = $snapshot['license'];
        $body .= '<h2>Licencia</h2><form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="licencia">'
            .'<label>Estado</label><select name="status">'
            .support_status_option('active', 'Activa', (string) $tenant['status'])
            .support_status_option('suspended', 'Suspendida', (string) $tenant['status'])
            .'</select>'
            .'<label>Vence</label><input type="date" name="license_ends_at" value="'.e((string) ($tenant['license_ends_at'] ?? '')).'">'
            .'<p><button type="submit">Guardar licencia</button></p></form>';
    }

    if ($installation['sso'] && $snapshot['available']) {
        $body .= '<form method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="ingresar">'
            .'<p><button type="submit">Ingresar como soporte</button></p></form>';
    } elseif (! $installation['sso']) {
        $body .= '<p class="note">El ingreso automático de soporte está habilitado para instalaciones Arzen. Esta instalación se consulta desde aquí.</p>';
    }

    layout('Soporte · '.$installation['title'], $body, $user);
}

function support_status_option(string $value, string $label, string $current): string
{
    return '<option value="'.e($value).'"'.($current === $value ? ' selected' : '').'>'.e($label).'</option>';
}

function field_value(string $name, string $label, string $value): string
{
    return '<label for="'.$name.'">'.e($label).'</label><input id="'.$name.'" name="'.$name.'" value="'.e($value).'">';
}

function support_datetime_local(mixed $value): string
{
    if (! is_string($value) || $value === '') {
        return '';
    }
    $time = strtotime($value);

    return $time ? date('Y-m-d\TH:i', $time) : '';
}

function support_update_license(array $installation): string
{
    if (! database_exists($installation['database'])) {
        return '<p class="err">La base de la instalación no está disponible.</p>';
    }

    $pdo = product_pdo();
    $db = $installation['database'];

    if ($installation['kind'] === 'arzen') {
        $status = (string) ($_POST['status'] ?? '');
        if (! in_array($status, ['trial', 'active', 'suspended', 'expired'], true)) {
            return '<p class="err">Estado de licencia no válido.</p>';
        }
        $trial = trim((string) ($_POST['trial_ends_at'] ?? ''));
        $expires = trim((string) ($_POST['expires_at'] ?? ''));
        $white = isset($_POST['white_label_enabled']) ? 1 : 0;
        $label = trim((string) ($_POST['company_label'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        $existing = $pdo->query('SELECT id FROM `'.$db.'`.licenses ORDER BY id LIMIT 1')->fetch();
        if ($existing) {
            $statement = $pdo->prepare('UPDATE `'.$db.'`.licenses SET status = ?, trial_ends_at = ?, expires_at = ?, white_label_enabled = ?, company_label = ?, notes = ?, updated_at = NOW() WHERE id = ?');
            $statement->execute([
                $status,
                $trial !== '' ? date('Y-m-d H:i:s', strtotime($trial)) : null,
                $expires !== '' ? date('Y-m-d H:i:s', strtotime($expires)) : null,
                $white,
                $label !== '' ? $label : null,
                $notes !== '' ? $notes : null,
                $existing['id'],
            ]);
        } else {
            $statement = $pdo->prepare('INSERT INTO `'.$db.'`.licenses (status, trial_ends_at, expires_at, white_label_enabled, company_label, notes, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())');
            $statement->execute([
                $status,
                $trial !== '' ? date('Y-m-d H:i:s', strtotime($trial)) : null,
                $expires !== '' ? date('Y-m-d H:i:s', strtotime($expires)) : null,
                $white,
                $label !== '' ? $label : null,
                $notes !== '' ? $notes : null,
            ]);
        }

        return '<p class="ok">Licencia actualizada.</p>';
    }

    if ($installation['kind'] === 'forjatech') {
        $status = ($_POST['status'] ?? '') === 'suspended' ? 'suspended' : 'active';
        $ends = trim((string) ($_POST['license_ends_at'] ?? ''));
        $statement = $pdo->prepare('UPDATE `'.$db.'`.tenants SET status = ?, license_ends_at = ? WHERE id = (SELECT id FROM (SELECT id FROM `'.$db.'`.tenants ORDER BY name LIMIT 1) AS t)');
        $statement->execute([$status, $ends !== '' ? $ends : null]);

        return '<p class="ok">Licencia actualizada.</p>';
    }

    return '<p class="err">Esta instalación no admite cambio de licencia desde el panel.</p>';
}

function support_enter_installation(array $installation): never
{
    if (! $installation['sso'] || support_secret() === '') {
        redirect('soporte');
    }

    $user = current_user();
    $now = time();
    $token = support_issue_token([
        'iss' => 'wcodex',
        'aud' => 'arzen',
        'tenant' => $installation['id'],
        'host' => $installation['host'],
        'staff_id' => (int) ($user['id'] ?? 0),
        'staff_email' => (string) ($user['email'] ?? ''),
        'staff_name' => (string) ($user['name'] ?? ''),
        'return_url' => support_panel_url().'/index.php?p=soporte&tenant='.$installation['id'],
        'iat' => $now,
        'exp' => $now + 90,
        'jti' => bin2hex(random_bytes(16)),
    ]);

    header('Location: '.$installation['url'].'/soporte/acceso/'.rawurlencode($token));
    exit;
}
