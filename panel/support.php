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
    if (!in_array(($user['role'] ?? ''), ['superadmin', 'support'], true)) {
        http_response_code(403);
        layout('Soporte', '<p class="err">Solo superadministrador o soporte pueden entrar a una empresa.</p>', $user);
        exit;
    }
}

function company_support_url(int $customerId, string $product = ''): string
{
    $url = '/index.php?p=soporte&ficha='.$customerId;
    if ($product !== '') {
        $url .= '&producto='.rawurlencode($product);
    }

    return $url;
}

function customer_zentra_company_id(int $customerId): int
{
    foreach (customer_source_links($customerId) as $link) {
        $database = mb_strtolower((string) ($link['source_database'] ?? ''));
        $table = mb_strtolower((string) ($link['source_table'] ?? ''));
        if (($database === 'zentra' || $database === 'centra') && $table === 'security_companies') {
            return (int) ($link['source_key'] ?? 0);
        }
    }

    return 0;
}

function company_support_installation(int $customerId, string $product): ?array
{
    $kind = installation_kind_for_product($product);
    foreach (installations_catalog() as $installation) {
        if ((int) ($installation['customer_id'] ?? 0) !== $customerId) {
            continue;
        }
        if ($product === '' || (string) $installation['kind'] === $kind || (string) $installation['kind'] === $product) {
            return $installation;
        }
    }

    return null;
}

function support_unique_gaps(array $gaps): array
{
    $clean = [];
    foreach ($gaps as $gap) {
        $gap = trim((string) $gap);
        if ($gap !== '' && !in_array($gap, $clean, true)) {
            $clean[] = $gap;
        }
    }

    return $clean;
}

function support_gaps_html(array $gaps): string
{
    $items = '';
    foreach (support_unique_gaps($gaps) as $gap) {
        $items .= '<li>'.e($gap).'</li>';
    }

    return '<div class="card support-gaps">'
        .'<p>No puedes dar soporte porque se está presentando una falla de:</p>'
        .'<ul>'.$items.'</ul>'
        .'<p>Comunícate con el administrador para que solucione estos problemas.</p>'
        .'</div>';
}

function support_show_gaps(array $user, int $customerId, array $gaps): never
{
    $back = $customerId > 0
        ? '<p><a href="'.e(company_ficha_url($customerId)).'">Volver a la ficha</a></p>'
        : '<p><a href="'.e(platform_url('/admin/companies')).'">Volver a Empresas</a></p>';
    layout('Soporte', support_gaps_html($gaps).$back, $user);
    exit;
}

function support_fail(array $user, int $customerId, string $message): never
{
    support_show_gaps($user, $customerId, [$message]);
}

function support_diagnose_zentra(int $zentraCompanyId): array
{
    $gaps = [];
    $access = zentra_base_url();
    if ($access === '') {
        $gaps[] = 'falta el link de acceso';
    } else {
        $probe = support_http_probe($access.'/');
        if (! $probe['reachable']) {
            $gaps[] = 'el acceso de la empresa no responde';
        }
    }

    if (! database_exists('zentra')) {
        $gaps[] = 'la base de la empresa no está disponible';
    } else {
        $rows = zentra_rows('SELECT id FROM zentra.security_companies WHERE id = '.$zentraCompanyId.' AND deleted_at IS NULL LIMIT 1');
        if ($rows === []) {
            $gaps[] = 'la empresa no está definida en Centra';
        }
    }

    if (trim(sync_secret()) === '') {
        $gaps[] = 'faltan las credenciales de acceso de soporte';
    }

    if ($gaps === [] && ! zentra_ensure_platform_session()) {
        $gaps[] = 'no se pudo iniciar la sesión de soporte';
    }

    return support_unique_gaps($gaps);
}

function support_diagnose_installation(int $customerId, string $product): array
{
    $gaps = [];
    $installation = company_support_installation($customerId, $product);
    if ($installation === null) {
        $gaps[] = 'falta el link de acceso';
        $gaps[] = 'la instalación de la empresa no está definida';

        return $gaps;
    }

    $url = trim((string) ($installation['url'] ?? ''));
    $host = trim((string) ($installation['host'] ?? ''));
    if ($url === '' || $host === '') {
        $gaps[] = 'falta el link de acceso';
    }

    $database = trim((string) ($installation['database'] ?? ''));
    if ($database === '' || ! database_exists($database)) {
        $gaps[] = 'la base de la empresa no está disponible';
    }

    if (! ($installation['sso'] ?? false)) {
        $gaps[] = 'el ingreso de soporte no está configurado para esta empresa';
    }

    if (support_secret() === '') {
        $gaps[] = 'faltan las credenciales de soporte';
    }

    if (trim(env_value('WCODEX_PANEL_URL') ?: env_value('APP_URL')) === '') {
        $gaps[] = 'falta la dirección de retorno del panel';
    }

    $productEnv = support_product_env_path($installation);
    if ($productEnv === '') {
        $gaps[] = 'falta la configuración de acceso de la instalación';
    } else {
        $productVars = support_read_env_file($productEnv);
        $productSecret = trim((string) ($productVars['WCODEX_SSO_SECRET'] ?? ''));
        if ($productSecret === '') {
            $gaps[] = 'faltan las credenciales de soporte en la instalación';
        } elseif (support_secret() !== '' && ! hash_equals(support_secret(), $productSecret)) {
            $gaps[] = 'las credenciales de soporte no coinciden';
        }
        if (trim((string) ($productVars['WCODEX_PANEL_URL'] ?? '')) === '') {
            $gaps[] = 'falta la dirección de retorno en la instalación';
        }
    }

    if ($url !== '') {
        $baseProbe = support_http_probe(rtrim($url, '/').'/');
        if (! $baseProbe['reachable']) {
            $gaps[] = 'el acceso de la empresa no responde';
        }
        $routeProbe = support_http_probe(rtrim($url, '/').'/soporte/acceso/wcodex-probe');
        if (! $routeProbe['reachable']) {
            $gaps[] = 'no se pudo comprobar el ingreso de soporte';
        } elseif ($routeProbe['status'] === 404) {
            $gaps[] = 'falta la ruta de ingreso de soporte';
        }
    }

    return support_unique_gaps($gaps);
}

function support_diagnose(int $customerId): array
{
    $product = company_selected_product($customerId);
    $zentraCompanyId = customer_zentra_company_id($customerId);
    $links = customer_source_links($customerId);

    if (in_array($product, ['arzen', 'napoles', 'forjatech'], true)) {
        $gaps = [];
        if ($links === []) {
            $gaps[] = 'falta el enlace de la empresa con el producto';
        }

        return support_unique_gaps(array_merge($gaps, support_diagnose_installation($customerId, $product)));
    }

    if ($zentraCompanyId < 1) {
        $gaps = ['falta el enlace de la empresa con Centra'];
        if ($links === []) {
            $gaps[] = 'la empresa no tiene un producto configurado';
        }
        $installation = company_support_installation($customerId, 'zentra');
        if ($installation === null || trim((string) ($installation['url'] ?? '')) === '') {
            $gaps[] = 'falta el link de acceso';
        } else {
            $probe = support_http_probe(rtrim((string) $installation['url'], '/').'/');
            if (! $probe['reachable']) {
                $gaps[] = 'el acceso de la empresa no responde';
            }
        }

        return support_unique_gaps($gaps);
    }

    return support_diagnose_zentra($zentraCompanyId);
}

function zentra_csrf_token(): string
{
    foreach (['/admin/dashboard', '/company/dashboard'] as $path) {
        $page = zentra_http('GET', zentra_base_url().$path, ['Accept: text/html']);
        if (preg_match('/<meta name="csrf-token" content="([^"]+)"/', (string) $page['body'], $match) === 1) {
            return html_entity_decode($match[1], ENT_QUOTES);
        }
    }

    return '';
}

function zentra_enter_company_support(array $user, int $customerId, int $zentraCompanyId): never
{
    if ($zentraCompanyId < 1 || !zentra_ensure_platform_session()) {
        support_fail($user, $customerId, 'no se pudo iniciar la sesión de soporte');
    }

    $token = zentra_csrf_token();
    if ($token === '') {
        support_fail($user, $customerId, 'no se pudo preparar el ingreso de soporte');
    }

    $response = zentra_http(
        'POST',
        zentra_base_url().'/admin/companies/'.$zentraCompanyId.'/enter',
        [
            'Accept: text/html',
            'Content-Type: application/x-www-form-urlencoded',
            'Referer: '.zentra_base_url().'/admin/companies/'.$zentraCompanyId,
        ],
        http_build_query(['_token' => $token])
    );

    if (!in_array((int) $response['status'], [301, 302, 303, 307, 308], true)) {
        support_fail($user, $customerId, 'la empresa no aceptó el ingreso de soporte');
    }

    $location = zentra_header_value($response['headers'], 'Location');
    $path = (string) (parse_url($location, PHP_URL_PATH) ?: '/company/dashboard');
    if (!str_starts_with($path, '/company')) {
        $path = '/company/dashboard';
    }

    redirect_url(platform_url($path));
}

function page_soporte(array $user): void
{
    try {
        page_soporte_run($user);
    } catch (Throwable) {
        support_show_gaps($user, (int) ($_GET['ficha'] ?? 0), ['ocurrió un problema al preparar el ingreso de soporte']);
    }
}

function page_soporte_run(array $user): void
{
    require_superadmin($user);

    $customerId = (int) ($_GET['ficha'] ?? 0);
    if ($customerId < 1) {
        $tenantId = (string) ($_GET['tenant'] ?? '');
        $installation = $tenantId !== '' ? installation_by_id($tenantId) : null;
        $customerId = (int) ($installation['customer_id'] ?? 0);
    }
    if ($customerId < 1) {
        redirect_url(platform_url('/admin/companies'));
    }

    staff_require_customer_access($user, $customerId);
    $customer = customer_row($customerId);
    if ($customer === null) {
        redirect_url(platform_url('/admin/companies'));
    }

    $gaps = support_diagnose($customerId);
    if ($gaps !== []) {
        support_show_gaps($user, $customerId, $gaps);
    }

    $product = company_selected_product($customerId);
    $zentraCompanyId = customer_zentra_company_id($customerId);
    if ($zentraCompanyId > 0 && !in_array($product, ['arzen', 'napoles', 'forjatech'], true)) {
        zentra_enter_company_support($user, $customerId, $zentraCompanyId);
    }

    $installation = company_support_installation($customerId, $product);
    if ($installation === null) {
        support_show_gaps($user, $customerId, ['falta el link de acceso', 'la instalación de la empresa no está definida']);
    }

    support_enter_installation($installation, $customerId);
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

function support_enter_installation(array $installation, int $customerId = 0): never
{
    if (! $installation['sso'] || support_secret() === '' || support_sso_gaps($installation) !== []) {
        $user = current_user() ?? ['role' => 'superadmin', 'name' => 'WCodex'];
        support_show_gaps($user, $customerId, support_diagnose($customerId) ?: ['la configuración de soporte está incompleta']);
    }

    $user = current_user();
    $now = time();
    $returnUrl = $customerId > 0
        ? support_panel_url().company_ficha_url($customerId)
        : support_panel_url().'/index.php?p=empresas';
    $token = support_issue_token([
        'iss' => 'wcodex',
        'aud' => $installation['kind'] === 'forjatech' ? 'forjatech' : 'arzen',
        'tenant' => $installation['id'],
        'host' => $installation['host'],
        'staff_id' => (int) ($user['id'] ?? 0),
        'staff_email' => (string) ($user['email'] ?? ''),
        'staff_name' => (string) ($user['name'] ?? ''),
        'return_url' => $returnUrl,
        'iat' => $now,
        'exp' => $now + 90,
        'jti' => bin2hex(random_bytes(16)),
    ]);

    header('Location: '.$installation['url'].'/soporte/acceso/'.rawurlencode($token));
    exit;
}
