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

    $body = '<p class="note">Soporte de plataforma. El listado sale de los subdominios reservados. La licencia y la marca blanca se administran aquí. El ingreso a cada instalación usa un token firmado.</p>';
    $installations = installations_catalog();
    if ($installations === []) {
        $body .= '<p class="note">No hay subdominios reservados. Reserve un host en Subdominios para abrirlo desde aquí.</p>';
        layout('Soporte', $body, $user);

        return;
    }

    $body .= '<table><tr><th>Instalación</th><th>Producto</th><th>Host</th><th>Cliente</th><th>Licencia</th><th>Marca blanca</th><th></th></tr>';

    foreach ($installations as $installation) {
        $snapshot = installation_snapshot($installation);
        $status = $snapshot['available'] ? e($snapshot['license_status']) : e($snapshot['error'] ?: 'No disponible');
        $white = $snapshot['white_label_supported'] ? ($snapshot['white_label'] ? 'Sí' : 'No') : 'No aplica';
        $client = $snapshot['client_name'] !== '—' ? $snapshot['client_name'] : ($installation['customer_name'] !== '' ? $installation['customer_name'] : '—');
        $body .= '<tr>'
            .'<td>'.e($installation['title']).'</td>'
            .'<td>'.e($installation['product']).'</td>'
            .'<td>'.e($installation['hostname']).'</td>'
            .'<td>'.e($client).'</td>'
            .'<td>'.$status.'</td>'
            .'<td>'.e($white).'</td>'
            .'<td><a class="dash-link" href="/index.php?p=soporte&amp;tenant='.e($installation['id']).'">Abrir <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7"/><path d="M8 7h9v9"/></svg></a></td>'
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
    $ssoGaps = support_sso_gaps($installation);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'licencia') {
            $notice = support_update_license($installation);
        }
        if ($action === 'ingresar') {
            if ($ssoGaps !== []) {
                $notice = support_sso_gap_notice($ssoGaps);
            } else {
                support_enter_installation($installation);
            }
        }
    }

    $snapshot = installation_snapshot($installation);
    $body = $notice;
    $body .= '<p><a href="/index.php?p=soporte">Volver al listado</a></p>';
    $whiteLabel = $snapshot['white_label_supported'] ? ($snapshot['white_label'] ? 'Sí' : 'No') : 'No aplica';
    $body .= '<div class="card detail-grid">'
        .'<div class="detail-item"><span>Instalación</span><b>'.e($installation['title']).'</b></div>'
        .'<div class="detail-item"><span>Producto</span><b>'.e($installation['product']).'</b></div>'
        .'<div class="detail-item"><span>Host</span><b>'.e($installation['hostname']).'</b></div>'
        .'<div class="detail-item"><span>Acceso</span><b>'.e($installation['url']).'</b></div>'
        .'<div class="detail-item"><span>Cliente</span><b>'.e($snapshot['client_name']).'</b></div>'
        .'<div class="detail-item"><span>Correo</span><b>'.e($snapshot['client_email']).'</b></div>'
        .'<div class="detail-item"><span>Ciudad</span><b>'.e($snapshot['client_city']).'</b></div>'
        .'<div class="detail-item"><span>Licencia</span><b>'.e($snapshot['license_status']).'</b></div>'
        .'<div class="detail-item"><span>Inicio / prueba</span><b>'.e($snapshot['license_starts']).'</b></div>'
        .'<div class="detail-item"><span>Vence</span><b>'.e($snapshot['license_ends']).'</b></div>'
        .'<div class="detail-item"><span>Marca blanca</span><b>'.e($whiteLabel).'</b></div>';
    if ($snapshot['error'] !== '') {
        $body .= '<p class="err">'.e($snapshot['error']).'</p>';
    }
    $body .= '</div>';

    if ($installation['kind'] === 'arzen' && $snapshot['available']) {
        $license = $snapshot['license'] ?? [];
        $status = (string) ($license['status'] ?? 'active');
        $body .= '<h2>Licencia</h2><form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="licencia">'
            .'<div class="form-grid">'
            .select_field('status', 'Estado', support_status_option('trial', 'Prueba', $status).support_status_option('active', 'Activa', $status).support_status_option('suspended', 'Suspendida', $status).support_status_option('expired', 'Expirada', $status))
            .'<div class="field"><label for="trial_ends_at">Fin de prueba</label><input id="trial_ends_at" type="datetime-local" name="trial_ends_at" value="'.e(support_datetime_local($license['trial_ends_at'] ?? null)).'"></div>'
            .'<div class="field"><label for="expires_at">Vence</label><input id="expires_at" type="datetime-local" name="expires_at" value="'.e(support_datetime_local($license['expires_at'] ?? null)).'"></div>'
            .field_value('company_label', 'Etiqueta del cliente', (string) ($license['company_label'] ?? ''))
            .'<div class="field"><label for="notes">Notas internas</label><input id="notes" name="notes" value="'.e((string) ($license['notes'] ?? '')).'"></div>'
            .'<div class="field field-check"><label><input type="checkbox" name="white_label_enabled" value="1" style="width:auto"'.($snapshot['white_label'] ? ' checked' : '').'> Marca blanca habilitada</label></div>'
            .'<p class="form-actions"><button type="submit">Guardar licencia</button></p></div></form>';
    }

    if ($installation['kind'] === 'forjatech' && $snapshot['available'] && is_array($snapshot['license'])) {
        $tenant = $snapshot['license'];
        $body .= '<h2>Licencia</h2><form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="licencia">'
            .'<div class="form-grid cols-2">'
            .select_field('status', 'Estado', support_status_option('active', 'Activa', (string) $tenant['status']).support_status_option('suspended', 'Suspendida', (string) $tenant['status']))
            .'<div class="field"><label for="license_ends_at">Vence</label><input id="license_ends_at" type="date" name="license_ends_at" value="'.e((string) ($tenant['license_ends_at'] ?? '')).'"></div>'
            .'<p class="form-actions"><button type="submit">Guardar licencia</button></p></div></form>';
    }

    if ($ssoGaps !== []) {
        $body .= support_sso_gap_notice($ssoGaps);
    } elseif ($installation['sso'] && $snapshot['available']) {
        $body .= '<form method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="ingresar">'
            .'<p><button type="submit">Ingresar como soporte</button></p></form>';
    } elseif ($installation['sso'] && ! $snapshot['available']) {
        $body .= '<p class="err">No se puede ingresar como soporte: la base de la instalación no está disponible.</p>';
    }

    layout('Soporte · '.$installation['title'], $body, $user);
}

function support_status_option(string $value, string $label, string $current): string
{
    return '<option value="'.e($value).'"'.($current === $value ? ' selected' : '').'>'.e($label).'</option>';
}

function field_value(string $name, string $label, string $value): string
{
    return '<div class="field"><label for="'.$name.'">'.e($label).'</label><input id="'.$name.'" name="'.$name.'" value="'.e($value).'"></div>';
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

function support_sso_gap_notice(array $gaps): string
{
    $items = '';
    foreach ($gaps as $gap) {
        $items .= '<li>'.e($gap).'</li>';
    }

    return '<div class="err"><p>No se puede completar el ingreso de soporte. Falta:</p><ul>'.$items.'</ul></div>';
}

function support_read_env_file(string $path): array
{
    $vars = [];
    if (! is_file($path)) {
        return $vars;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
        if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        $vars[$name] = $value;
    }

    return $vars;
}

function support_product_env_path(array $installation): string
{
    $label = strtolower((string) ($installation['label'] ?? ''));
    $database = strtolower((string) ($installation['database'] ?? ''));
    $roots = [
        'arzen' => ['C:/laragon/www/Arzen/.env'],
        'napoles' => ['C:/laragon/www/Napoles/.env', 'C:/laragon/www/napoles/.env'],
        'forjatech' => ['C:/laragon/www/forjatech/.env', 'C:/laragon/www/Forjatech/.env'],
    ];

    foreach ([$label, $database] as $key) {
        foreach ($roots[$key] ?? [] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
    }

    return '';
}

function support_http_probe(string $url): array
{
    $result = ['reachable' => false, 'status' => 0];
    if (! function_exists('curl_init')) {
        return $result;
    }

    $handle = curl_init($url);
    if ($handle === false) {
        return $result;
    }

    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 4,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => env_value('APP_ENV') !== 'local',
        CURLOPT_SSL_VERIFYHOST => env_value('APP_ENV') !== 'local' ? 2 : 0,
    ]);
    curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $errno = curl_errno($handle);
    curl_close($handle);

    if ($errno === 0 && $status > 0) {
        $result['reachable'] = true;
        $result['status'] = $status;
    }

    return $result;
}

function support_sso_gaps(array $installation): array
{
    $gaps = [];

    if (! ($installation['sso'] ?? false)) {
        $gaps[] = 'El ingreso SSO solo está configurado para Arzen, Nápoles y Forjatech. Esta instalación se consulta desde el panel.';

        return $gaps;
    }

    if (support_secret() === '') {
        $gaps[] = 'Falta SUPPORT_SSO_SECRET en el panel de WCodex.';
    }

    if (trim(env_value('WCODEX_PANEL_URL') ?: env_value('APP_URL')) === '') {
        $gaps[] = 'Falta WCODEX_PANEL_URL en el panel de WCodex.';
    }

    $productEnv = support_product_env_path($installation);
    if ($productEnv !== '') {
        $productVars = support_read_env_file($productEnv);
        $productSecret = (string) ($productVars['WCODEX_SSO_SECRET'] ?? '');
        if ($productSecret === '') {
            $gaps[] = 'Falta WCODEX_SSO_SECRET en la instalación '.$installation['title'].'.';
        } elseif (support_secret() !== '' && ! hash_equals(support_secret(), $productSecret)) {
            $gaps[] = 'WCODEX_SSO_SECRET de '.$installation['title'].' no coincide con SUPPORT_SSO_SECRET del panel.';
        }
        if (trim((string) ($productVars['WCODEX_PANEL_URL'] ?? '')) === '') {
            $gaps[] = 'Falta WCODEX_PANEL_URL en la instalación '.$installation['title'].'.';
        }
    } elseif (env_value('APP_ENV') === 'local') {
        $gaps[] = 'No hay archivo de entorno local con WCODEX_SSO_SECRET para '.$installation['hostname'].'.';
    }

    $baseProbe = support_http_probe(rtrim((string) $installation['url'], '/').'/');
    if (! $baseProbe['reachable']) {
        $gaps[] = 'El host '.$installation['host'].' no responde en '.$installation['url'].'. Revise DNS, hosts o el vhost.';
    }

    $routeProbe = support_http_probe(rtrim((string) $installation['url'], '/').'/soporte/acceso/wcodex-probe');
    if (! $routeProbe['reachable']) {
        $gaps[] = 'No se pudo comprobar la ruta /soporte/acceso en '.$installation['host'].'.';
    } elseif ($routeProbe['status'] === 404) {
        $gaps[] = 'Falta la ruta /soporte/acceso en '.$installation['host'].'.';
    }

    return $gaps;
}

function support_enter_installation(array $installation): never
{
    if (! $installation['sso'] || support_secret() === '' || support_sso_gaps($installation) !== []) {
        redirect('soporte');
    }

    $user = current_user();
    $now = time();
    $token = support_issue_token([
        'iss' => 'wcodex',
        'aud' => $installation['kind'] === 'forjatech' ? 'forjatech' : 'arzen',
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
