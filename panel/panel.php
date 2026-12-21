<?php

declare(strict_types=1);

const PANEL_ROOT = __DIR__;

function env_value(string $key): string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        foreach (file(PANEL_ROOT.'/.env', FILE_IGNORE_NEW_LINES) as $line) {
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            $vars[$name] = $value;
        }
    }

    return $vars[$key] ?? '';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host='.env_value('DB_HOST').';dbname=wcodex;charset=utf8mb4',
            env_value('DB_USERNAME'),
            env_value('DB_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }

    return $pdo;
}

function read_db(): ?PDO
{
    static $pdo = null;
    static $failed = false;
    if ($failed) {
        return null;
    }
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host='.env_value('DB_HOST').';charset=utf8mb4',
                env_value('READ_DB_USERNAME'),
                env_value('READ_DB_PASSWORD'),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (Throwable) {
            $failed = true;
            return null;
        }
    }

    return $pdo;
}

function workshop_call(string $action, ?array $payload = null): array
{
    $command = [
        'sudo', '-n', '-u', 'wcodex-forjatech', '/usr/bin/php8.3',
        '/home/wcodex-forjatech/htdocs/forjatech.wcodex.cloud/artisan', 'workshop', $action,
    ];
    $process = proc_open($command, [0 => ['pipe', 'w'], 1 => ['pipe', 'r'], 2 => ['pipe', 'r']], $pipes);
    if (!is_resource($process)) {
        return ['ok' => false, 'error' => 'No se pudo abrir el taller.'];
    }
    fwrite($pipes[0], $payload === null ? '' : (string) json_encode($payload));
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
    $decoded = json_decode((string) $output, true);

    return is_array($decoded) ? $decoded : ['ok' => false, 'error' => trim((string) $error) !== '' ? trim((string) $error) : 'El taller no respondió.'];
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('La sesión del formulario venció.');
    }
}

function redirect(string $page): never
{
    header('Location: /index.php?p='.rawurlencode($page));
    exit;
}

function redirect_url(string $url): never
{
    header('Location: '.$url);
    exit;
}

function current_user(): ?array
{
    $id = $_SESSION['staff_id'] ?? null;
    if (!$id) {
        return null;
    }
    $statement = db()->prepare('SELECT id, name, email, role FROM staff_users WHERE id = ? AND is_active = 1');
    $statement->execute([(int) $id]);
    $user = $statement->fetch();

    return $user ?: null;
}

function require_user(): array
{
    $user = current_user();
    if (!$user) {
        redirect('login');
    }

    return $user;
}

function money(int $cents): string
{
    return '$'.number_format($cents / 100, 0, ',', '.');
}

function platform_css_href(): string
{
    $manifestPath = 'C:/laragon/www/Zentra/public/build/manifest.json';
    $file = 'assets/app-DU7FKLvR.css';
    if (is_file($manifestPath)) {
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (is_array($manifest) && isset($manifest['resources/css/app.css']['file'])) {
            $file = (string) $manifest['resources/css/app.css']['file'];
        }
    }

    return zentra_base_url().'/build/'.$file;
}

function platform_shell_sidebar(array $user, string $here): string
{
    $html = '<aside class="panel-side" id="panel-side"><p class="panel-side-kicker">WCodex</p>'
        .'<p class="panel-side-title">Panel Plataforma</p>'
        .'<p class="panel-side-role">Súper Admin</p>'
        .'<nav class="panel-side-nav">'.platform_unified_nav($user, $here, '').'</nav>'
        .'<p class="panel-side-user">'.e((string) ($user['name'] ?? 'WCodex')).'</p>'
        .'<form class="panel-side-exit" method="post" action="/index.php?p=salir">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<button type="submit">Cerrar sesión</button></form></aside>';

    return $html;
}

function layout(string $title, string $body, ?array $user, string $subtitle = ''): void
{
    $here = $_GET['p'] ?? 'dashboard';
    $isDashboard = $here === 'resumen-comercial';
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>'.e($title).' · WCodex</title>';
    echo '<style>
      :root{--ink:#1c1915;--paper:#f6f3ee;--line:#e4ddd2;--gold:#8a6232}
      *{box-sizing:border-box} body{margin:0;padding-bottom:36px;font:16px/1.45 Georgia,serif;color:var(--ink);background:var(--paper)}
      .panel-foot{position:fixed;z-index:20;left:0;right:0;bottom:0;min-height:36px;display:flex;justify-content:center;align-items:center;padding:8px 24px;background:var(--paper);border-top:1px solid var(--line);white-space:nowrap;font:13px/1.2 sans-serif;letter-spacing:.04em;color:#6d645b}
      header{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 28px;background:#241c14;color:#f6f3ee}
      header strong{letter-spacing:.08em;font-weight:700} nav{display:flex;flex-wrap:wrap;gap:14px}
      nav a{color:#f0e2cc;text-decoration:none} nav a.on{color:#fff;border-bottom:2px solid var(--gold)}
      .panel-shell{display:grid;grid-template-columns:248px minmax(0,1fr);min-height:calc(100vh - 36px)}
      .panel-side{background:#241c14;color:#f6f3ee;padding:18px 14px 16px;display:flex;flex-direction:column;gap:8px}
      .panel-side-kicker{margin:0;font:11px/1.2 sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#cbb89a}
      .panel-side-title{margin:4px 0 4px;font:18px/1.25 Georgia,serif}
      .panel-side-role{margin:0 0 12px;font:12px/1.2 sans-serif;color:#cbb89a}
      .panel-side-user{margin:12px 0 6px;font:12px/1.2 sans-serif;color:#cbb89a}
      .panel-side-nav{display:flex;flex-direction:column;gap:3px;flex:1 1 auto}
      .panel-side-nav a{color:#f0e2cc;text-decoration:none;padding:7px 10px;border-radius:8px;font:14px/1.3 sans-serif}
      .panel-side-nav a.on,.panel-side-nav a:hover{background:#8a6232;color:#fff}
      .panel-side-nav a.sub{padding-left:22px;font-size:13px}
      .panel-side-group{margin:14px 0 4px;font:11px/1.2 sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#cbb89a}
      .panel-side-exit{margin-top:12px}
      .panel-side-exit button{width:100%}
      .panel-stage{min-width:0;display:flex;flex-direction:column}
      .panel-stage > header{background:#241c14;padding:10px 20px}
      .panel-stage > header strong{font:13px/1.2 sans-serif;letter-spacing:.04em;color:#f0e2cc}
      main{max-width:1080px;margin:0 auto;padding:28px}
      table{width:100%;border-collapse:collapse;background:#fff} th,td{text-align:left;padding:10px 12px;border-bottom:1px solid var(--line);vertical-align:top}
      th{font:12px/1.2 sans-serif;letter-spacing:.06em;text-transform:uppercase;color:#6d645b}
      form.card, .note{background:#fff;border:1px solid var(--line);padding:16px;margin:0 0 18px}
      label{display:block;font:13px sans-serif;margin:8px 0 4px} input,select{width:100%;max-width:320px;padding:8px;border:1px solid #cfc6ba;background:#fff}
      button,.btn{background:var(--gold);color:#fff;border:0;padding:8px 14px;cursor:pointer;font:14px sans-serif}
      .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:18px}
      .stat{background:#fff;border:1px solid var(--line);padding:14px} .stat b{display:block;font-size:28px}
      .err{color:#8a2b2b} .ok{color:#2d6a3e}
      body.page-panel header{padding:10px 20px}
      body.page-panel header strong{letter-spacing:.04em}
      body.page-panel main{padding:16px 20px 20px}
      body.page-panel h1{margin:0 0 12px;font-size:22px;line-height:1.15}
      body.page-panel .page-head{margin:0 0 12px}
      body.page-panel .page-head h1{margin:0;font-size:22px;line-height:1.15}
      body.page-panel .page-sub{margin:4px 0 0;font:13px/1.35 sans-serif;color:#6d645b}
      body.page-panel h2{margin:12px 0 6px;font-size:15px;line-height:1.25}
      body.page-panel .note,body.page-panel form.card,body.page-panel .card{margin:0 0 10px;padding:8px 10px;font:13px/1.35 sans-serif}
      body.page-panel .card p{margin:4px 0}
      body.page-panel label{margin:6px 0 3px;font:12px/1.2 sans-serif}
      body.page-panel table{margin:0 0 10px}
      body.page-panel th{padding:5px 10px;font:11px/1.2 sans-serif;letter-spacing:.05em;text-transform:uppercase;color:#6d645b;vertical-align:middle}
      body.page-panel td{padding:5px 10px;font:13px/1.3 Georgia,serif;vertical-align:middle}
      body.page-panel button,body.page-panel .btn{padding:4px 10px;font:12px/1.2 sans-serif;min-height:28px}
      body.page-panel input,body.page-panel select{padding:5px 8px;font:13px/1.2 sans-serif;max-width:280px}
      body.page-panel .form-title{margin:0 0 8px;font:15px/1.25 Georgia,serif}
      body.page-panel .form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px 12px;align-items:end}
      body.page-panel .form-grid.cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}
      body.page-panel .form-section{grid-column:1/-1;margin:2px 0 0;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}
      body.page-panel .field{min-width:0}
      body.page-panel .field label{display:block;margin:0 0 3px}
      body.page-panel .form-grid input,body.page-panel .form-grid select{max-width:none;width:100%}
      body.page-panel .form-actions{grid-column:1/-1;margin:4px 0 0}
      body.page-panel .field-check{display:flex;align-items:flex-end;min-height:28px}
      body.page-panel .field-check label{display:flex;align-items:center;gap:6px;margin:0}
      body.page-panel .detail-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px 12px}
      body.page-panel .detail-item span{display:block;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}
      body.page-panel .detail-item b{display:block;margin-top:2px;font:13px/1.3 Georgia,serif;font-weight:400}
      body.page-panel .detail-grid .err{grid-column:1/-1;margin:0}
      body.page-panel table form{margin:0}
      body.page-panel .dash-link{display:inline-flex;align-items:center;gap:6px;background:none;border:0;padding:0;min-height:0;color:var(--gold);font:13px/1.3 Georgia,serif;cursor:pointer;text-decoration:none}
      body.page-panel .dash-link svg{display:block;flex:0 0 auto;width:16px;height:16px;overflow:visible;stroke:currentColor;fill:none}
      body.page-panel .dash-link:hover{text-decoration:underline}
      body.page-dashboard .grid{grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;margin:0 0 14px}
      body.page-dashboard .stat{padding:8px 10px;min-height:0}
      body.page-dashboard .stat b{font:700 22px/1 sans-serif;margin-bottom:4px}
      body.page-dashboard .stat span{display:block;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}
      body.page-dashboard h2{margin:0 0 6px;font-size:15px;line-height:1.25}
      body.page-dashboard .dash-table{margin:0 0 10px;background:#fff;border:1px solid var(--line)}
      body.page-dashboard .dash-table h3{margin:0;padding:6px 10px;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b;border-bottom:1px solid var(--line);background:#fbf9f6}
      body.page-dashboard .dash-table table{border:0;margin:0}
      body.page-dashboard .dash-table th{padding:5px 10px;font:11px/1.2 sans-serif;letter-spacing:.05em;text-transform:uppercase;color:#6d645b;vertical-align:middle}
      body.page-dashboard .dash-table td{padding:5px 10px;font:13px/1.3 Georgia,serif;vertical-align:middle}
      body.page-panel .page-head--help{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
      body.page-panel .help-trigger{display:inline-flex;align-items:center;gap:6px;background:none;border:1px solid var(--line);padding:4px 8px;min-height:28px;color:var(--gold);font:12px/1.2 sans-serif;cursor:pointer}
      body.page-panel .help-trigger svg{display:block;flex:0 0 auto}
      body.page-panel .help-trigger:hover{border-color:var(--gold)}
      body.page-panel .help-drawer{position:fixed;inset:0;z-index:40}
      body.page-panel .help-drawer[hidden]{display:none}
      body.page-panel .help-drawer__backdrop{position:absolute;inset:0;background:rgba(28,25,21,.35)}
      body.page-panel .help-drawer__panel{position:absolute;top:0;right:0;bottom:0;width:min(28rem,100vw);display:flex;flex-direction:column;background:var(--paper);border-left:1px solid var(--line);box-shadow:-12px 0 28px rgba(28,25,21,.16)}
      body.page-panel .help-drawer__header{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:12px 14px;border-bottom:1px solid var(--line);background:#fff}
      body.page-panel .help-drawer__eyebrow{margin:0 0 2px;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}
      body.page-panel .help-drawer__header h2{margin:0;font-size:16px;line-height:1.25}
      body.page-panel .help-drawer__close{background:none;border:1px solid var(--line);color:var(--ink);padding:4px 8px;min-height:28px}
      body.page-panel .help-drawer__body{flex:1 1 auto;overflow:auto;padding:12px 14px 20px;font:13px/1.4 sans-serif;color:var(--ink)}
      body.page-panel .help-drawer__body h3{margin:12px 0 6px;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}
      body.page-panel .help-drawer__body p,body.page-panel .help-drawer__body li{margin:0 0 6px}
      body.page-panel .help-drawer__body ol{margin:0;padding-left:18px}
      body.help-lock{overflow:hidden}
      @media (max-width:860px){body.page-dashboard .grid{grid-template-columns:repeat(2,minmax(0,1fr))}body.page-panel .form-grid,body.page-panel .form-grid.cols-2,body.page-panel .detail-grid{grid-template-columns:1fr}.panel-shell{grid-template-columns:1fr}.panel-side-nav{flex-direction:row;flex-wrap:wrap}}
      body.page-zentra main{max-width:none;padding:0;flex:1 1 auto}
      body.page-zentra .page-head{display:none}
      .zentra-frame{width:100%;min-height:calc(100vh - 88px);border:0;background:#f6f3ee;display:block}
      body.page-panel .platform-shell{display:grid;grid-template-columns:248px minmax(0,1fr);min-height:calc(100vh - 36px)}
      body.page-panel .platform-stage{min-width:0;display:flex;flex-direction:column;background:var(--paper)}
      body.page-panel .platform-stage > header{background:#241c14;padding:10px 20px}
      body.page-panel .platform-stage > header strong{color:#f6f3ee;font:18px/1.2 Georgia,serif;letter-spacing:.04em}
      body.page-panel .wcodex-nav-link{display:block;color:#f0e2cc;text-decoration:none;padding:7px 10px;border-radius:8px;font:14px/1.3 sans-serif}
      body.page-panel .wcodex-nav-link.on,body.page-panel .wcodex-nav-link:hover{background:#8a6232;color:#fff}
      body.page-panel .wcodex-nested-nav p{margin:12px 0 4px;font:11px/1.2 sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#cbb89a}
      .wcodex-side-toggle{position:fixed;top:50%;z-index:70;width:22px;height:48px;margin:0;padding:0;border:1px solid #e4ddd2;border-left:0;border-radius:0 8px 8px 0;background:#f6f3ee;color:#8a6232;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:2px 0 8px rgba(28,25,21,.12);font:18px/1 Georgia,serif}
      .wcodex-side-toggle:focus{outline:2px solid #8a6232;outline-offset:2px}
      body.wcodex-side-collapsed .panel-side{display:none}
      body.wcodex-side-collapsed .platform-shell{grid-template-columns:minmax(0,1fr)}
    </style></head><body'.($user ? ' class="page-panel'.($isDashboard ? ' page-dashboard' : '').'"' : '').'>';
    if ($user) {
        echo '<div class="platform-shell">'.platform_shell_sidebar($user, $here).'<div class="platform-stage">';
        echo '<header><strong>'.e($title).'</strong></header><main>';
    } else {
        echo '<header><strong>WCODEX</strong></header><main>';
    }
    echo '<div class="page-head"><div><h1>'.e($title).'</h1>';
    if ($isDashboard && $subtitle !== '') {
        echo '<p class="page-sub">'.e($subtitle).'</p>';
    }
    echo '</div></div>';
    echo $body.'</main>';
    if ($user) {
        echo panel_help_chrome($here);
    }
    if ($user) {
        echo '</div></div>';
    }
    if ($user) {
        echo wcodex_sidebar_toggle_html();
    }
    echo '<footer class="panel-foot">WCodex Innovation Software Solution</footer></body></html>';
}

function field(string $name, string $label, string $type = 'text', bool $required = true): string
{
    return '<div class="field"><label for="'.$name.'">'.e($label).'</label><input id="'.$name.'" name="'.$name.'" type="'.$type.'"'.($required ? ' required' : '').'></div>';
}

function select_field(string $name, string $label, string $options, bool $required = false): string
{
    return '<div class="field"><label for="'.$name.'">'.e($label).'</label><select id="'.$name.'" name="'.$name.'"'.($required ? ' required' : '').'>'.$options.'</select></div>';
}

function page_login(): void
{
    if (current_user()) {
        redirect('dashboard');
    }
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $statement = db()->prepare('SELECT id, password_hash, is_active FROM staff_users WHERE email = ?');
        $statement->execute([$email]);
        $row = $statement->fetch();
        if ($row && (int) $row['is_active'] === 1 && password_verify((string) ($_POST['password'] ?? ''), $row['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['staff_id'] = (int) $row['id'];
            redirect('dashboard');
        }
        $error = '<p class="err">Correo o clave incorrectos.</p>';
    }
    $body = '<p><a href="/">Volver al inicio</a></p><form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .$error.field('email', 'Correo', 'email').field('password', 'Clave', 'password')
        .'<p><button type="submit">Ingresar</button></p></form>';
    layout('Ingresar', $body, null);
}

function page_dashboard(array $user): void
{
    page_platform($user, '/admin/dashboard');
}

function page_resumen_comercial(array $user): void
{
    $counts = [];
    foreach (['products' => 'Productos', 'plans' => 'Planes', 'customers' => 'Empresas', 'licenses' => 'Licencias', 'subdomains' => 'Subdominios'] as $table => $label) {
        $counts[$label] = (int) db()->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    }
    $cards = '<div class="grid">';
    foreach ($counts as $label => $count) {
        $cards .= '<div class="stat"><b>'.$count.'</b><span>'.e($label).'</span></div>';
    }
    $cards .= '</div>';
    $body = $cards.'<h2>Empresas en las bases de producto</h2><p class="note">Enlazar une la ficha del producto con el cliente de WCodex. Si el admin cambia el cliente principal en Zentra, la ficha del panel se actualiza.</p>';
    $reader = read_db();
    if (!$reader) {
        $body .= '<p class="err">La conexión de lectura no está disponible.</p>';
        layout('Resumen comercial', $body, $user, 'Resumen comercial del panel y empresas leídas en cada instalación.');
        return;
    }
    $links = db()->query('SELECT source_database, source_table, source_key FROM source_links')->fetchAll();
    $linked = [];
    foreach ($links as $link) {
        $linked[$link['source_database'].'|'.$link['source_table'].'|'.$link['source_key']] = true;
    }
    $sources = [
        ['zentra', 'security_companies', 'zentra', 'Zentra', 'SELECT id, legal_name, email, city FROM zentra.security_companies WHERE deleted_at IS NULL ORDER BY legal_name'],
        ['arzen', 'company_settings', 'arzen', 'Arzen', 'SELECT id, legal_name, email, city FROM arzen.company_settings ORDER BY id'],
        ['napoles', 'company_settings', 'arzen', 'Nápoles', 'SELECT id, legal_name, email, city FROM napoles.company_settings ORDER BY id'],
        ['forjatech_demo', 'shop_settings', 'forjatech', 'Forjatech', 'SELECT id, legal_name, email, city FROM forjatech_demo.shop_settings ORDER BY id'],
    ];
    foreach ($sources as [$database, $table, $product, $heading, $sql]) {
        $body .= '<section class="dash-table"><h3>'.e($heading).'</h3><table><tr><th>Id</th><th>Nombre</th><th>Correo</th><th>Ciudad</th><th>Enlace</th></tr>';
        try {
            $rows = $reader->query($sql)->fetchAll();
        } catch (Throwable) {
            $body .= '<tr><td colspan="5">Base no disponible.</td></tr></table></section>';
            continue;
        }
        foreach ($rows as $row) {
            $key = $database.'|'.$table.'|'.$row['id'];
            if (isset($linked[$key])) {
                $action = 'Enlazado';
            } else {
                $action = '<form method="post" action="/index.php?p=enlace"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
                    .'<input type="hidden" name="source_database" value="'.e($database).'">'
                    .'<input type="hidden" name="source_table" value="'.e($table).'">'
                    .'<input type="hidden" name="source_key" value="'.e((string) $row['id']).'">'
                    .'<input type="hidden" name="product" value="'.e($product).'">'
                    .'<button type="submit" class="dash-link">Enlazar <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></button></form>';
            }
            $body .= '<tr><td>'.e((string) $row['id']).'</td><td>'.e($row['legal_name']).'</td><td>'.e($row['email']).'</td><td>'.e($row['city']).'</td><td>'.$action.'</td></tr>';
        }
        if ($rows === []) {
            $body .= '<tr><td colspan="5">Sin filas.</td></tr>';
        }
        $body .= '</table></section>';
    }
    layout('Resumen comercial', $body, $user, 'Resumen comercial del panel y empresas leídas en cada instalación.');
}

function page_producto(array $user, string $product): void
{
    $catalog = [
        'arzen' => ['label' => 'Arzen', 'sql' => 'SELECT id, legal_name, email, city FROM arzen.company_settings ORDER BY id'],
        'napoles' => ['label' => 'Nápoles', 'sql' => 'SELECT id, legal_name, email, city FROM napoles.company_settings ORDER BY id'],
        'forjatech' => ['label' => 'Forjatech', 'sql' => 'SELECT id, legal_name, email, city FROM forjatech_demo.shop_settings ORDER BY id'],
    ];
    if (!isset($catalog[$product])) {
        redirect('dashboard');
    }
    $label = $catalog[$product]['label'];
    $body = '<p class="note">'.$label.' es un producto de WCodex. La ficha del cliente se administra aquí y el soporte entra por la instalación.</p>';
    $reader = read_db();
    $body .= '<table><tr><th>Id</th><th>Nombre</th><th>Correo</th><th>Ciudad</th></tr>';
    if (!$reader) {
        $body .= '<tr><td colspan="4">La conexión de lectura no está disponible.</td></tr></table>';
        layout($label, $body, $user);
        return;
    }
    try {
        $rows = $reader->query($catalog[$product]['sql'])->fetchAll();
    } catch (Throwable) {
        $body .= '<tr><td colspan="4">Base no disponible.</td></tr></table>';
        layout($label, $body, $user);
        return;
    }
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e((string) $row['id']).'</td><td>'.e((string) $row['legal_name']).'</td><td>'.e((string) $row['email']).'</td><td>'.e((string) $row['city']).'</td></tr>';
    }
    if ($rows === []) {
        $body .= '<tr><td colspan="4">Sin filas.</td></tr>';
    }
    $body .= '</table>';
    if (($user['role'] ?? '') === 'superadmin') {
        $body .= '<p><a class="dash-link" href="/index.php?p=soporte">Abrir soporte de instalaciones</a></p>';
    }
    layout($label, $body, $user);
}

function page_productos(array $user): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $code = mb_strtolower(trim((string) $_POST['code']));
        $name = trim((string) $_POST['name']);
        if (preg_match('/^[a-z0-9-]{2,32}$/', $code) && $name !== '') {
            db()->prepare('INSERT INTO products (code, name, created_at, updated_at) VALUES (?, ?, NOW(), NOW())')->execute([$code, $name]);
        }
        redirect('productos');
    }
    $rows = db()->query('SELECT id, code, name FROM products ORDER BY name')->fetchAll();
    $body = '<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<p class="form-title">Nuevo producto</p><div class="form-grid cols-2">'
        .field('code', 'Código').field('name', 'Nombre')
        .'<p class="form-actions"><button type="submit">Agregar producto</button></p></div></form>';
    $body .= '<table><tr><th>Código</th><th>Nombre</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e(product_public_code((string) $row['code'])).'</td><td>'.e(product_public_name((string) $row['code'], (string) $row['name'])).'</td></tr>';
    }
    $body .= '</table>';
    layout('Productos', $body, $user);
}

function page_planes(array $user): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        db()->prepare('INSERT INTO plans (product_id, code, name, plan_type, price_cents, currency, duration_days, billing_cycle, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())')
            ->execute([
                (int) $_POST['product_id'],
                trim((string) $_POST['code']),
                trim((string) $_POST['name']),
                trim((string) $_POST['plan_type']),
                (int) round(((float) $_POST['price']) * 100),
                'COP',
                $_POST['duration_days'] === '' ? null : (int) $_POST['duration_days'],
                $_POST['billing_cycle'],
            ]);
        redirect_url(platform_url('/admin/pricing'));
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect_url(platform_url('/admin/pricing'));
    }
    $products = db()->query('SELECT id, code, name FROM products ORDER BY name')->fetchAll();
    $options = '';
    foreach ($products as $product) {
        $options .= '<option value="'.$product['id'].'">'.e(product_public_name((string) $product['code'], (string) $product['name'])).'</option>';
    }
    $body = '<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<p class="form-title">Nuevo plan</p><div class="form-grid">'
        .'<p class="form-section">Identificación</p>'
        .select_field('product_id', 'Producto', $options, true)
        .field('code', 'Código').field('name', 'Nombre').field('plan_type', 'Tipo')
        .'<p class="form-section">Cobro</p>'
        .field('price', 'Precio COP', 'number')
        .'<div class="field"><label for="duration_days">Duración en días</label><input id="duration_days" name="duration_days" type="number" min="1"></div>'
        .select_field('billing_cycle', 'Ciclo', '<option value="month">Mes</option><option value="year">Año</option><option value="once">Único</option>')
        .'<p class="form-actions"><button type="submit">Agregar plan</button></p></div></form>';
    $rows = db()->query('SELECT plans.*, products.name AS product_name FROM plans JOIN products ON products.id = plans.product_id ORDER BY products.name, plans.name')->fetchAll();
    $body .= '<table><tr><th>Producto</th><th>Plan</th><th>Tipo</th><th>Precio</th><th>Duración</th><th>Ciclo</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['product_name']).'</td><td>'.e($row['name']).'</td><td>'.e($row['plan_type']).'</td><td>'.money((int) $row['price_cents']).'</td><td>'.e((string) ($row['duration_days'] ?? 'sin vencimiento')).'</td><td>'.e($row['billing_cycle']).'</td></tr>';
    }
    $body .= '</table>';
    layout('Planes', $body, $user);
}

function page_clientes(array $user): void
{
    $notice = '';
    $fichaId = (int) ($_GET['ficha'] ?? $_GET['id'] ?? 0);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $fichaId < 1) {
        redirect_url(platform_url('/admin/companies'));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $id = (int) ($_POST['id'] ?? 0);
        $fields = [
            'legal_name' => trim((string) $_POST['legal_name']),
            'trade_name' => trim((string) $_POST['trade_name']) ?: null,
            'tax_id' => trim((string) $_POST['tax_id']) ?: null,
            'contact_name' => trim((string) $_POST['contact_name']),
            'contact_email' => mb_strtolower(trim((string) $_POST['contact_email'])),
            'contact_phone' => trim((string) $_POST['contact_phone']) ?: null,
            'city' => trim((string) $_POST['city']) ?: null,
            'address' => trim((string) ($_POST['address'] ?? '')) ?: null,
            'department' => trim((string) ($_POST['department'] ?? '')) ?: null,
            'status' => $_POST['status'],
        ];
        if ($id > 0) {
            customer_store($id, $fields);
            $pushed = customer_push_linked_products($id);
            $notice = $pushed
                ? '<p class="ok">Ficha actualizada. Si está enlazada, el producto quedó igual.</p>'
                : '<p class="ok">Ficha actualizada en el panel. El producto enlazado no recibió el cambio.</p>';
            $fichaId = $id;
            $_GET['vista'] = 'perfil';
        } else {
            customer_store(0, $fields);
            redirect_url(platform_url('/admin/companies'));
        }
    }
    $editId = $fichaId;
    $edit = null;
    if ($editId > 0) {
        $statement = db()->prepare('SELECT * FROM customers WHERE id = ?');
        $statement->execute([$editId]);
        $edit = $statement->fetch() ?: null;
    }
    if (!$edit) {
        redirect_url(platform_url('/admin/companies'));
    }
    $vista = (string) ($_GET['vista'] ?? 'resumen');
    if (!in_array($vista, ['resumen', 'perfil', 'expediente', 'historial', 'integraciones'], true)) {
        $vista = 'resumen';
    }
    $value = static fn (string $key): string => e((string) ($edit[$key] ?? ''));
    $id = (int) $edit['id'];
    $tabs = [
        'resumen' => 'Resumen',
        'perfil' => 'Perfil y ubicación',
        'expediente' => 'Expediente',
        'historial' => 'Historial',
        'integraciones' => 'Integraciones API',
    ];
    $nav = '<p class="form-actions">';
    foreach ($tabs as $key => $label) {
        $nav .= '<a class="dash-link" href="/index.php?p=empresas&amp;ficha='.$id.'&amp;vista='.$key.'"'.($vista === $key ? ' aria-current="page"' : '').'>'.e($label).'</a> ';
    }
    $support = db()->prepare('SELECT id FROM subdomains WHERE customer_id = ? ORDER BY id LIMIT 1');
    $support->execute([$id]);
    $supportId = $support->fetchColumn();
    if ($supportId) {
        $nav .= '<a class="dash-link" href="/index.php?p=soporte&amp;tenant='.(int) $supportId.'">Soporte</a>';
    } else {
        $nav .= '<a class="dash-link" href="/index.php?p=soporte">Soporte</a>';
    }
    $nav .= '</p>';
    $source = null;
    if (panel_has_column('source_links', 'customer_id')) {
        $link = db()->prepare('SELECT source_database, source_table, source_key FROM source_links WHERE customer_id = ? ORDER BY id LIMIT 1');
        $link->execute([$id]);
        $source = $link->fetch() ?: null;
    }
    if ($vista === 'perfil') {
        $body = $notice.$nav.'<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
            .'<input type="hidden" name="id" value="'.$id.'">'
            .'<p class="form-title">Perfil y ubicación</p><div class="form-grid">'
            .'<p class="form-section">Empresa</p>'
            .'<div class="field"><label for="legal_name">Razón social</label><input id="legal_name" name="legal_name" value="'.$value('legal_name').'" required></div>'
            .'<div class="field"><label for="trade_name">Nombre comercial</label><input id="trade_name" name="trade_name" value="'.$value('trade_name').'"></div>'
            .'<div class="field"><label for="tax_id">NIT</label><input id="tax_id" name="tax_id" value="'.$value('tax_id').'"></div>'
            .'<p class="form-section">Contacto</p>'
            .'<div class="field"><label for="contact_name">Contacto</label><input id="contact_name" name="contact_name" value="'.$value('contact_name').'" required></div>'
            .'<div class="field"><label for="contact_email">Correo</label><input id="contact_email" name="contact_email" type="email" value="'.$value('contact_email').'" required></div>'
            .'<div class="field"><label for="contact_phone">Teléfono</label><input id="contact_phone" name="contact_phone" value="'.$value('contact_phone').'"></div>'
            .'<div class="field"><label for="city">Ciudad</label><input id="city" name="city" value="'.$value('city').'"></div>'
            .'<div class="field"><label for="address">Dirección</label><input id="address" name="address" value="'.$value('address').'"></div>'
            .'<div class="field"><label for="department">Departamento</label><input id="department" name="department" value="'.$value('department').'"></div>'
            .select_field('status', 'Estado', '<option value="prospect"'.(($edit['status'] ?? '') === 'prospect' ? ' selected' : '').'>Prospecto</option><option value="active"'.(($edit['status'] ?? '') === 'active' ? ' selected' : '').'>Activo</option><option value="suspended"'.(($edit['status'] ?? '') === 'suspended' ? ' selected' : '').'>Suspendido</option><option value="ended"'.(($edit['status'] ?? '') === 'ended' ? ' selected' : '').'>Terminado</option>')
            .'<p class="form-actions"><button type="submit">Guardar ficha</button></p></div></form>';
    } elseif ($vista === 'expediente') {
        $licenses = db()->prepare('SELECT plans.name AS plan_name, licenses.status, licenses.starts_on, licenses.ends_on, licenses.price_cents FROM licenses JOIN plans ON plans.id = licenses.plan_id WHERE licenses.customer_id = ? ORDER BY licenses.id DESC');
        $licenses->execute([$id]);
        $body = $notice.$nav.'<div class="card"><p class="form-title">Expediente</p><div class="detail-grid">'
            .'<div class="detail-item"><span>Razón social</span><b>'.$value('legal_name').'</b></div>'
            .'<div class="detail-item"><span>NIT</span><b>'.$value('tax_id').'</b></div>'
            .'<div class="detail-item"><span>Estado</span><b>'.$value('status').'</b></div>'
            .'<div class="detail-item"><span>Correo</span><b>'.$value('contact_email').'</b></div>'
            .'<div class="detail-item"><span>Teléfono</span><b>'.$value('contact_phone').'</b></div>'
            .'<div class="detail-item"><span>Ciudad</span><b>'.$value('city').'</b></div>'
            .'</div></div><table><tr><th>Plan</th><th>Estado</th><th>Inicio</th><th>Fin</th><th>Precio</th></tr>';
        $licenseRows = $licenses->fetchAll();
        if ($licenseRows === []) {
            $body .= '<tr><td colspan="5">Esta empresa todavía no tiene licencia registrada.</td></tr>';
        }
        foreach ($licenseRows as $license) {
            $body .= '<tr><td>'.e((string) $license['plan_name']).'</td><td>'.e((string) $license['status']).'</td><td>'.e((string) ($license['starts_on'] ?? '')).'</td><td>'.e((string) ($license['ends_on'] ?? '')).'</td><td>'.e(money((int) $license['price_cents'])).'</td></tr>';
        }
        $body .= '</table>';
    } elseif ($vista === 'historial') {
        $logRows = [];
        if (panel_has_column('customer_sync_log', 'customer_id')) {
            $log = db()->prepare('SELECT direction, source_database, created_at FROM customer_sync_log WHERE customer_id = ? ORDER BY id DESC LIMIT 30');
            $log->execute([$id]);
            $logRows = $log->fetchAll();
        }
        $body = $notice.$nav.'<table><tr><th>Fecha</th><th>Movimiento</th><th>Origen</th></tr>';
        if ($logRows === []) {
            $body .= '<tr><td colspan="3">Todavía no hay movimientos de sincronización.</td></tr>';
        }
        foreach ($logRows as $entry) {
            $body .= '<tr><td>'.e((string) $entry['created_at']).'</td><td>'.e((string) $entry['direction']).'</td><td>'.e((string) $entry['source_database']).'</td></tr>';
        }
        $body .= '</table>';
    } elseif ($vista === 'integraciones') {
        $body = $notice.$nav.'<div class="card"><p class="form-title">Integraciones API</p>'
            .'<p>Las keys de plataforma se administran en APIs. Esta ficha muestra el enlace de origen.</p>'
            .'<div class="detail-grid">'
            .'<div class="detail-item"><span>Base</span><b>'.e((string) ($source['source_database'] ?? 'panel')).'</b></div>'
            .'<div class="detail-item"><span>Tabla</span><b>'.e((string) ($source['source_table'] ?? '—')).'</b></div>'
            .'<div class="detail-item"><span>Clave</span><b>'.e((string) ($source['source_key'] ?? '—')).'</b></div>'
            .'</div><p><a class="dash-link" href="/index.php?p=apis">Abrir APIs</a></p></div>';
    } else {
        $body = $notice.$nav.'<div class="card"><p class="form-title">Resumen</p><div class="detail-grid">'
            .'<div class="detail-item"><span>Razón social</span><b>'.$value('legal_name').'</b></div>'
            .'<div class="detail-item"><span>Nombre comercial</span><b>'.$value('trade_name').'</b></div>'
            .'<div class="detail-item"><span>NIT</span><b>'.$value('tax_id').'</b></div>'
            .'<div class="detail-item"><span>Contacto</span><b>'.$value('contact_name').'</b></div>'
            .'<div class="detail-item"><span>Correo</span><b>'.$value('contact_email').'</b></div>'
            .'<div class="detail-item"><span>Teléfono</span><b>'.$value('contact_phone').'</b></div>'
            .'<div class="detail-item"><span>Ciudad</span><b>'.$value('city').'</b></div>'
            .'<div class="detail-item"><span>Dirección</span><b>'.$value('address').'</b></div>'
            .'<div class="detail-item"><span>Departamento</span><b>'.$value('department').'</b></div>'
            .'<div class="detail-item"><span>Estado</span><b>'.$value('status').'</b></div>'
            .'<div class="detail-item"><span>Origen</span><b>'.e((string) ($source['source_database'] ?? 'panel')).'</b></div>'
            .'</div></div>';
    }
    $body .= '<p><a class="dash-link" href="'.e(platform_url('/admin/companies')).'">Volver a Empresas</a></p>';
    layout((string) ($edit['trade_name'] ?: $edit['legal_name']), $body, $user);
}

function page_licencias(array $user): void
{
    $notice = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'marca') {
        csrf_check();
        $result = workshop_call('brand', [
            'slug' => mb_strtolower(trim((string) ($_POST['slug'] ?? ''))),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'tagline' => trim((string) ($_POST['tagline'] ?? '')),
            'plan' => ($_POST['plan'] ?? '') === 'taller' ? 'taller' : 'standard',
            'license_starts_at' => (string) ($_POST['license_starts_at'] ?? ''),
            'license_ends_at' => (string) ($_POST['license_ends_at'] ?? ''),
            'admin_name' => trim((string) ($_POST['admin_name'] ?? '')),
            'admin_email' => mb_strtolower(trim((string) ($_POST['admin_email'] ?? ''))),
            'admin_password' => (string) ($_POST['admin_password'] ?? ''),
        ]);
        $notice = !empty($result['ok'])
            ? '<p class="ok">Marca blanca abierta en https://'.e((string) $result['host']).'</p>'
            : '<p class="err">'.e((string) ($result['error'] ?? 'No se pudo crear la marca.')).'</p>';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        db()->prepare('INSERT INTO licenses (customer_id, plan_id, status, starts_on, ends_on, price_cents, currency, white_label_purchased, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
            ->execute([
                (int) $_POST['customer_id'],
                (int) $_POST['plan_id'],
                $_POST['status'],
                $_POST['starts_on'],
                $_POST['ends_on'] === '' ? null : $_POST['ends_on'],
                (int) round(((float) $_POST['price']) * 100),
                'COP',
                isset($_POST['white_label']) ? 1 : 0,
            ]);
        redirect('licencias');
    }
    $customers = db()->query('SELECT id, legal_name FROM customers ORDER BY legal_name')->fetchAll();
    $plans = db()->query('SELECT plans.id, plans.name, products.name AS product_name FROM plans JOIN products ON products.id = plans.product_id ORDER BY products.name')->fetchAll();
    $customerOptions = '';
    foreach ($customers as $customer) {
        $customerOptions .= '<option value="'.$customer['id'].'">'.e($customer['legal_name']).'</option>';
    }
    $planOptions = '';
    foreach ($plans as $plan) {
        $planOptions .= '<option value="'.$plan['id'].'">'.e($plan['product_name'].' · '.$plan['name']).'</option>';
    }
    $workshops = workshop_call('list');
    $rowsHtml = '';
    foreach ($workshops['workshops'] ?? [] as $workshop) {
        $rowsHtml .= '<tr><td>'.e((string) $workshop['name']).'</td><td>'.e((string) $workshop['host']).'</td><td>'.e((string) $workshop['plan']).'</td><td>'.e((string) $workshop['status']).'</td><td>'.e((string) ($workshop['ends'] ?? 'abierta')).'</td></tr>';
    }
    if ($rowsHtml === '') {
        $rowsHtml = '<tr><td colspan="5">'.e((string) ($workshops['error'] ?? 'Todavía no hay talleres.')).'</td></tr>';
    }
    $body = $notice.'<p class="note">Forjatech se abre en https://forjatech.wcodex.cloud. El subdominio cambia solo cuando el cliente compra marca blanca: queda en {subdominio}.forjatech.wcodex.cloud.</p>'
        .'<table><tr><th>Taller</th><th>Host</th><th>Plan</th><th>Estado</th><th>Vence</th></tr>'.$rowsHtml.'</table>'
        .'<h2>Nueva marca blanca</h2><form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><input type="hidden" name="form" value="marca">'
        .'<div class="form-grid">'
        .'<p class="form-section">Taller</p>'
        .field('slug', 'Subdominio').field('name', 'Nombre del taller').field('tagline', 'Lema', 'text', false)
        .select_field('plan', 'Plan', '<option value="standard">Estándar</option><option value="taller">Taller</option>')
        .'<p class="form-section">Vigencia</p>'
        .field('license_starts_at', 'Inicio', 'date')
        .'<div class="field"><label for="license_ends_at">Vencimiento</label><input id="license_ends_at" name="license_ends_at" type="date"></div>'
        .'<p class="form-section">Administrador</p>'
        .field('admin_name', 'Administrador').field('admin_email', 'Correo del administrador', 'email').field('admin_password', 'Clave inicial', 'password')
        .'<p class="form-actions"><button type="submit">Abrir marca blanca</button></p></div></form>'
        .'<h2>Registro comercial</h2><form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<div class="form-grid">'
        .'<p class="form-section">Asignación</p>'
        .select_field('customer_id', 'Empresa', $customerOptions, true)
        .select_field('plan_id', 'Plan', $planOptions, true)
        .select_field('status', 'Estado', '<option value="trial">Prueba</option><option value="active">Activa</option><option value="past_due">En mora</option><option value="suspended">Suspendida</option><option value="cancelled">Cancelada</option>')
        .'<p class="form-section">Vigencia y precio</p>'
        .field('starts_on', 'Inicio', 'date')
        .'<div class="field"><label for="ends_on">Fin</label><input id="ends_on" name="ends_on" type="date"></div>'
        .field('price', 'Precio pactado COP', 'number')
        .'<div class="field field-check"><label><input type="checkbox" name="white_label" value="1" style="width:auto"> Compró marca blanca</label></div>'
        .'<p class="form-actions"><button type="submit">Agregar licencia</button></p></div></form>';
    $rows = db()->query('SELECT customers.legal_name, plans.name AS plan_name, licenses.status, licenses.starts_on, licenses.ends_on, licenses.price_cents, licenses.white_label_purchased FROM licenses JOIN customers ON customers.id = licenses.customer_id JOIN plans ON plans.id = licenses.plan_id ORDER BY licenses.id DESC')->fetchAll();
    $body .= '<table><tr><th>Empresa</th><th>Plan</th><th>Estado</th><th>Vigencia</th><th>Precio</th><th>Marca blanca</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['legal_name']).'</td><td>'.e($row['plan_name']).'</td><td>'.e($row['status']).'</td><td>'.e($row['starts_on']).' — '.e((string) ($row['ends_on'] ?? 'abierta')).'</td><td>'.money((int) $row['price_cents']).'</td><td>'.((int) $row['white_label_purchased'] === 1 ? 'Sí' : 'No').'</td></tr>';
    }
    $body .= '</table>';
    layout('Licencias', $body, $user);
}

function page_subdominios(array $user): void
{
    $message = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $label = mb_strtolower(trim((string) $_POST['label']));
        $brand = trim((string) $_POST['brand_name']);
        $presentation = $_POST['presentation'] === 'white_label' ? 'white_label' : 'product_name';
        $productId = (int) $_POST['product_id'];
        $customerId = (int) $_POST['customer_id'];
        if (preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $label) !== 1) {
            $message = '<p class="err">El subdominio solo admite minúsculas, números y guiones, sin empezar ni terminar en guion.</p>';
        } else {
            $productCode = db()->prepare('SELECT code FROM products WHERE id = ?');
            $productCode->execute([$productId]);
            $code = $productCode->fetchColumn();
            $customerExists = db()->prepare('SELECT id FROM customers WHERE id = ?');
            $customerExists->execute([$customerId]);
            if ($code === false || $customerExists->fetchColumn() === false) {
                $message = '<p class="err">Seleccione un producto y un cliente válidos.</p>';
            } else {
                $host = ($code === 'forjatech' ? $label.'.forjatech.wcodex.cloud' : $label.'.wcodex.cloud');
                $existing = db()->prepare('SELECT label, hostname FROM subdomains WHERE label = ? OR hostname = ? LIMIT 1');
                $existing->execute([$label, $host]);
                $taken = $existing->fetch();
                if ($taken) {
                    $message = '<p class="err">El subdominio '.e($label).' o el host '.e($host).' ya está reservado.</p>';
                } else {
                    try {
                        db()->prepare('INSERT INTO subdomains (label, hostname, product_id, customer_id, presentation, brand_name, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW(), NOW())')
                            ->execute([$label, $host, $productId, $customerId, $presentation, $presentation === 'white_label' ? $brand : null]);
                        redirect('subdominios');
                    } catch (PDOException) {
                        $message = '<p class="err">El subdominio '.e($label).' o el host '.e($host).' ya está reservado.</p>';
                    }
                }
            }
        }
    }
    $products = db()->query('SELECT id, code, name FROM products ORDER BY name')->fetchAll();
    $customers = db()->query('SELECT id, legal_name FROM customers ORDER BY legal_name')->fetchAll();
    $productOptions = '';
    foreach ($products as $product) {
        $productOptions .= '<option value="'.$product['id'].'">'.e(product_public_name((string) $product['code'], (string) $product['name'])).'</option>';
    }
    $customerOptions = '';
    foreach ($customers as $customer) {
        $customerOptions .= '<option value="'.$customer['id'].'">'.e($customer['legal_name']).'</option>';
    }
    $body = $message.'<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<p class="form-title">Reservar subdominio</p><div class="form-grid">'
        .'<p class="form-section">Asignación</p>'
        .field('label', 'Subdominio')
        .select_field('product_id', 'Producto', $productOptions, true)
        .select_field('customer_id', 'Empresa', $customerOptions, true)
        .'<p class="form-section">Presentación</p>'
        .select_field('presentation', 'Presentación', '<option value="product_name">Nombre del producto</option><option value="white_label">Marca blanca</option>')
        .field('brand_name', 'Nombre de marca', 'text', false)
        .'<p class="form-actions"><button type="submit">Reservar subdominio</button></p></div></form>';
    $rows = db()->query('SELECT subdomains.label, subdomains.hostname, subdomains.presentation, subdomains.brand_name, products.code AS product_code, products.name AS product_name, customers.legal_name FROM subdomains JOIN products ON products.id = subdomains.product_id JOIN customers ON customers.id = subdomains.customer_id ORDER BY subdomains.label')->fetchAll();
    $body .= '<table><tr><th>Host</th><th>Producto</th><th>Empresa</th><th>Presentación</th><th>Marca</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['hostname']).'</td><td>'.e(product_public_name((string) $row['product_code'], (string) $row['product_name'])).'</td><td>'.e($row['legal_name']).'</td><td>'.e($row['presentation']).'</td><td>'.e($row['brand_name']).'</td></tr>';
    }
    $body .= '</table>';
    layout('Subdominios', $body, $user);
}

function page_personal(array $user): void
{
    if (($user['role'] ?? '') !== 'superadmin') {
        http_response_code(403);
        layout('Usuarios', '<p class="err">Solo un superadministrador puede crear cuentas del panel.</p>', $user);
        return;
    }
    $roles = ['support' => 'Soporte', 'sales' => 'Ventas', 'superadmin' => 'Superadministrador'];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect_url(platform_url('/admin/users'));
    }
    $message = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? '');
        if (!isset($roles[$role]) || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
            $message = '<p class="err">Indica nombre, un correo válido, un rol y una clave de al menos 10 caracteres.</p>';
        } else {
            try {
                db()->prepare('INSERT INTO staff_users (name, email, password_hash, role, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, 1, NOW(), NOW())')
                    ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
                redirect_url(platform_url('/admin/users'));
            } catch (PDOException) {
                $message = '<p class="err">Ese correo ya está registrado.</p>';
            }
        }
    }
    $options = '';
    foreach ($roles as $value => $label) {
        $options .= '<option value="'.e($value).'">'.e($label).'</option>';
    }
    $body = $message.'<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<p class="form-title">Nuevo usuario</p><div class="form-grid cols-2">'
        .field('name', 'Nombre').field('email', 'Correo', 'email').field('password', 'Clave', 'password')
        .select_field('role', 'Rol', $options, true)
        .'<p class="form-actions"><button type="submit">Crear usuario</button></p></div></form>';
    $rows = db()->query('SELECT name, email, role, is_active FROM staff_users ORDER BY name')->fetchAll();
    $body .= '<table><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['name']).'</td><td>'.e($row['email']).'</td><td>'.e($roles[$row['role']] ?? $row['role']).'</td><td>'.((int) $row['is_active'] === 1 ? 'Activo' : 'Inactivo').'</td></tr>';
    }
    $body .= '</table>';
    layout('Usuarios', $body, $user);
}

require __DIR__.'/landing.php';
require __DIR__.'/help.php';
require __DIR__.'/support.php';
require_once __DIR__.'/installations.php';
require __DIR__.'/sync.php';
require __DIR__.'/apis.php';
require __DIR__.'/zentra.php';
require __DIR__.'/zentra-console.php';

$https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'httponly' => true,
    'secure' => $https,
    'samesite' => 'Lax',
]);
session_start();

$page = $_GET['p'] ?? '';
if ($page === '' || $page === 'inicio') {
    page_landing();
    exit;
}
if ($page === 'salir') {
    csrf_check();
    $_SESSION = [];
    session_destroy();
    header('Location: /index.php');
    exit;
}
if ($page === 'login') {
    page_login();
    exit;
}
if ($page === 'sync-ficha') {
    page_sync_ficha();
}
if ($page === 'api-solicitud') {
    page_api_solicitud();
}

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (str_starts_with($uriPath, '/livewire')) {
    require_user();
    $_GET['path'] = $uriPath;
    page_zentra_frame();
}

$user = require_user();
if ($page === 'zentra-frame') {
    page_zentra_frame();
}
match ($page) {
    'dashboard' => page_dashboard($user),
    'plataforma' => page_platform($user, (string) ($_GET['path'] ?? '/admin/dashboard')),
    'resumen-comercial' => page_resumen_comercial($user),
    'productos' => page_productos($user),
    'planes' => page_planes($user),
    'clientes' => page_clientes($user),
    'usuarios' => $_SERVER['REQUEST_METHOD'] === 'POST' ? page_personal($user) : redirect_url(platform_url('/admin/users')),
    'licencias' => page_licencias($user),
    'subdominios' => page_subdominios($user),
    'soporte' => page_soporte($user),
    'zentra' => page_platform($user, (string) ($_GET['path'] ?? '/admin/dashboard')),
    'empresas' => ((int) ($_GET['ficha'] ?? 0) > 0 || $_SERVER['REQUEST_METHOD'] === 'POST')
        ? page_clientes($user)
        : page_platform($user, zentra_console_path_for_page('empresas')),
    'catalogos' => page_platform($user, zentra_console_path_for_page('catalogos')),
    'comercial' => page_platform($user, zentra_console_path_for_page('comercial')),
    'pagos' => page_platform($user, zentra_console_path_for_page('pagos')),
    'apis' => page_apis($user),
    'documentos' => page_platform($user, zentra_console_path_for_page('documentos')),
    'personal' => page_personal($user),
    'arzen' => page_producto($user, 'arzen'),
    'napoles' => page_producto($user, 'napoles'),
    'forjatech' => page_producto($user, 'forjatech'),
    'enlace' => page_link($user),
    default => redirect('dashboard'),
};
