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

function layout(string $title, string $body, ?array $user): void
{
    $nav = [
        'dashboard' => 'Inicio',
        'productos' => 'Productos',
        'planes' => 'Planes',
        'clientes' => 'Clientes',
        'licencias' => 'Licencias',
        'subdominios' => 'Subdominios',
        'soporte' => 'Soporte',
        'personal' => 'Personal',
    ];
    if (($user['role'] ?? '') !== 'superadmin') {
        unset($nav['personal'], $nav['soporte']);
    }
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>'.e($title).' · WCodex</title>';
    echo '<style>
      :root{--ink:#1c1915;--paper:#f6f3ee;--line:#e4ddd2;--gold:#8a6232}
      *{box-sizing:border-box} body{margin:0;font:16px/1.45 Georgia,serif;color:var(--ink);background:var(--paper)}
      header{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 28px;background:#241c14;color:#f6f3ee}
      header strong{letter-spacing:.08em;font-weight:700} nav{display:flex;flex-wrap:wrap;gap:14px}
      nav a{color:#f0e2cc;text-decoration:none} nav a.on{color:#fff;border-bottom:2px solid var(--gold)}
      main{max-width:1080px;margin:0 auto;padding:28px}
      table{width:100%;border-collapse:collapse;background:#fff} th,td{text-align:left;padding:10px 12px;border-bottom:1px solid var(--line);vertical-align:top}
      th{font:12px/1.2 sans-serif;letter-spacing:.06em;text-transform:uppercase;color:#6d645b}
      form.card, .note{background:#fff;border:1px solid var(--line);padding:16px;margin:0 0 18px}
      label{display:block;font:13px sans-serif;margin:8px 0 4px} input,select{width:100%;max-width:320px;padding:8px;border:1px solid #cfc6ba;background:#fff}
      button,.btn{background:var(--gold);color:#fff;border:0;padding:8px 14px;cursor:pointer;font:14px sans-serif}
      .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:18px}
      .stat{background:#fff;border:1px solid var(--line);padding:14px} .stat b{display:block;font-size:28px}
      .err{color:#8a2b2b} .ok{color:#2d6a3e}
    </style></head><body>';
    echo '<header><strong>WCODEX</strong>';
    if ($user) {
        echo '<nav>';
        $here = $_GET['p'] ?? 'dashboard';
        foreach ($nav as $key => $label) {
            echo '<a class="'.($here === $key ? 'on' : '').'" href="/index.php?p='.$key.'">'.e($label).'</a>';
        }
        echo '</nav><form method="post" action="/index.php?p=salir"><input type="hidden" name="csrf" value="'.e(csrf_token()).'"><button type="submit">Salir</button></form>';
    }
    echo '</header><main><h1>'.e($title).'</h1>'.$body.'</main></body></html>';
}

function field(string $name, string $label, string $type = 'text', bool $required = true): string
{
    return '<label for="'.$name.'">'.e($label).'</label><input id="'.$name.'" name="'.$name.'" type="'.$type.'"'.($required ? ' required' : '').'>';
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
    $counts = [];
    foreach (['products' => 'Productos', 'plans' => 'Planes', 'customers' => 'Clientes', 'licenses' => 'Licencias', 'subdomains' => 'Subdominios'] as $table => $label) {
        $counts[$label] = (int) db()->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
    }
    $cards = '<div class="grid">';
    foreach ($counts as $label => $count) {
        $cards .= '<div class="stat"><b>'.$count.'</b>'.e($label).'</div>';
    }
    $cards .= '</div>';
    $body = $cards.'<h2>Empresas en las bases de producto</h2><p class="note">Solo lectura. No se copian a clientes del panel. El enlace guarda el identificador en <code>source_links</code>.</p>';
    $reader = read_db();
    if (!$reader) {
        $body .= '<p class="err">La conexión de lectura no está disponible.</p>';
        layout('Inicio', $body, $user);
        return;
    }
    $links = db()->query('SELECT source_database, source_table, source_key FROM source_links')->fetchAll();
    $linked = [];
    foreach ($links as $link) {
        $linked[$link['source_database'].'|'.$link['source_table'].'|'.$link['source_key']] = true;
    }
    $sources = [
        ['zentra', 'security_companies', 'centra', 'SELECT id, legal_name, email, city FROM zentra.security_companies WHERE deleted_at IS NULL ORDER BY legal_name'],
        ['arzen', 'company_settings', 'arzen', 'SELECT id, legal_name, email, city FROM arzen.company_settings ORDER BY id'],
        ['napoles', 'company_settings', 'arzen', 'SELECT id, legal_name, email, city FROM napoles.company_settings ORDER BY id'],
    ];
    foreach ($sources as [$database, $table, $product, $sql]) {
        $body .= '<h3>'.e($database.'.'.$table).'</h3><table><tr><th>Id</th><th>Nombre</th><th>Correo</th><th>Ciudad</th><th>Enlace</th></tr>';
        try {
            $rows = $reader->query($sql)->fetchAll();
        } catch (Throwable) {
            $body .= '<tr><td colspan="5">Base no disponible.</td></tr></table>';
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
                    .'<button type="submit">Enlazar</button></form>';
            }
            $body .= '<tr><td>'.e((string) $row['id']).'</td><td>'.e($row['legal_name']).'</td><td>'.e($row['email']).'</td><td>'.e($row['city']).'</td><td>'.$action.'</td></tr>';
        }
        if ($rows === []) {
            $body .= '<tr><td colspan="5">Sin filas.</td></tr>';
        }
        $body .= '</table>';
    }
    layout('Inicio', $body, $user);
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
        .field('code', 'Código').field('name', 'Nombre').'<p><button type="submit">Agregar producto</button></p></form>';
    $body .= '<table><tr><th>Código</th><th>Nombre</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['code']).'</td><td>'.e($row['name']).'</td></tr>';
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
        redirect('planes');
    }
    $products = db()->query('SELECT id, name FROM products ORDER BY name')->fetchAll();
    $options = '';
    foreach ($products as $product) {
        $options .= '<option value="'.$product['id'].'">'.e($product['name']).'</option>';
    }
    $body = '<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<label>Producto</label><select name="product_id" required>'.$options.'</select>'
        .field('code', 'Código').field('name', 'Nombre').field('plan_type', 'Tipo')
        .field('price', 'Precio COP', 'number')
        .'<label>Duración en días</label><input name="duration_days" type="number" min="1">'
        .'<label>Ciclo</label><select name="billing_cycle"><option value="month">Mes</option><option value="year">Año</option><option value="once">Único</option></select>'
        .'<p><button type="submit">Agregar plan</button></p></form>';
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
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        db()->prepare('INSERT INTO customers (legal_name, trade_name, tax_id, contact_name, contact_email, contact_phone, city, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
            ->execute([
                trim((string) $_POST['legal_name']),
                trim((string) $_POST['trade_name']) ?: null,
                trim((string) $_POST['tax_id']) ?: null,
                trim((string) $_POST['contact_name']),
                mb_strtolower(trim((string) $_POST['contact_email'])),
                trim((string) $_POST['contact_phone']) ?: null,
                trim((string) $_POST['city']) ?: null,
                $_POST['status'],
            ]);
        redirect('clientes');
    }
    $body = '<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .field('legal_name', 'Razón social').field('trade_name', 'Nombre comercial', 'text', false)
        .field('tax_id', 'NIT', 'text', false).field('contact_name', 'Contacto').field('contact_email', 'Correo', 'email')
        .field('contact_phone', 'Teléfono', 'text', false).field('city', 'Ciudad', 'text', false)
        .'<label>Estado</label><select name="status"><option value="prospect">Prospecto</option><option value="active">Activo</option><option value="suspended">Suspendido</option><option value="ended">Terminado</option></select>'
        .'<p><button type="submit">Agregar cliente</button></p></form>';
    $rows = db()->query('SELECT legal_name, contact_name, contact_email, city, status FROM customers ORDER BY legal_name')->fetchAll();
    $body .= '<table><tr><th>Empresa</th><th>Contacto</th><th>Correo</th><th>Ciudad</th><th>Estado</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['legal_name']).'</td><td>'.e($row['contact_name']).'</td><td>'.e($row['contact_email']).'</td><td>'.e($row['city']).'</td><td>'.e($row['status']).'</td></tr>';
    }
    $body .= '</table>';
    layout('Clientes', $body, $user);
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
        .field('slug', 'Subdominio').field('name', 'Nombre del taller').field('tagline', 'Lema', 'text', false)
        .'<label>Plan</label><select name="plan"><option value="standard">Estándar</option><option value="taller">Taller</option></select>'
        .field('license_starts_at', 'Inicio', 'date').'<label>Vencimiento</label><input name="license_ends_at" type="date">'
        .field('admin_name', 'Administrador').field('admin_email', 'Correo del administrador', 'email').field('admin_password', 'Clave inicial', 'password')
        .'<p><button type="submit">Abrir marca blanca</button></p></form>'
        .'<h2>Registro comercial</h2><form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<label>Cliente</label><select name="customer_id" required>'.$customerOptions.'</select>'
        .'<label>Plan</label><select name="plan_id" required>'.$planOptions.'</select>'
        .'<label>Estado</label><select name="status"><option value="trial">Prueba</option><option value="active">Activa</option><option value="past_due">En mora</option><option value="suspended">Suspendida</option><option value="cancelled">Cancelada</option></select>'
        .field('starts_on', 'Inicio', 'date').'<label>Fin</label><input name="ends_on" type="date">'
        .field('price', 'Precio pactado COP', 'number')
        .'<label><input type="checkbox" name="white_label" value="1" style="width:auto"> Compró marca blanca</label>'
        .'<p><button type="submit">Agregar licencia</button></p></form>';
    $rows = db()->query('SELECT customers.legal_name, plans.name AS plan_name, licenses.status, licenses.starts_on, licenses.ends_on, licenses.price_cents, licenses.white_label_purchased FROM licenses JOIN customers ON customers.id = licenses.customer_id JOIN plans ON plans.id = licenses.plan_id ORDER BY licenses.id DESC')->fetchAll();
    $body .= '<table><tr><th>Cliente</th><th>Plan</th><th>Estado</th><th>Vigencia</th><th>Precio</th><th>Marca blanca</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['legal_name']).'</td><td>'.e($row['plan_name']).'</td><td>'.e($row['status']).'</td><td>'.e($row['starts_on']).' — '.e((string) ($row['ends_on'] ?? 'abierta')).'</td><td>'.money((int) $row['price_cents']).'</td><td>'.((int) $row['white_label_purchased'] === 1 ? 'Sí' : 'No').'</td></tr>';
    }
    $body .= '</table>';
    layout('Licencias', $body, $user);
}

function page_subdominios(array $user): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $label = mb_strtolower(trim((string) $_POST['label']));
        $brand = trim((string) $_POST['brand_name']);
        $presentation = $_POST['presentation'] === 'white_label' ? 'white_label' : 'product_name';
        if (preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $label)) {
            $productCode = db()->prepare('SELECT code FROM products WHERE id = ?');
            $productCode->execute([(int) $_POST['product_id']]);
            $host = ($productCode->fetchColumn() === 'forjatech' ? $label.'.forjatech.wcodex.cloud' : $label.'.wcodex.cloud');
            db()->prepare('INSERT INTO subdomains (label, hostname, product_id, customer_id, presentation, brand_name, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW(), NOW())')
                ->execute([$label, $host, (int) $_POST['product_id'], (int) $_POST['customer_id'], $presentation, $presentation === 'white_label' ? $brand : null]);
        }
        redirect('subdominios');
    }
    $products = db()->query('SELECT id, name FROM products ORDER BY name')->fetchAll();
    $customers = db()->query('SELECT id, legal_name FROM customers ORDER BY legal_name')->fetchAll();
    $productOptions = '';
    foreach ($products as $product) {
        $productOptions .= '<option value="'.$product['id'].'">'.e($product['name']).'</option>';
    }
    $customerOptions = '';
    foreach ($customers as $customer) {
        $customerOptions .= '<option value="'.$customer['id'].'">'.e($customer['legal_name']).'</option>';
    }
    $body = '<form class="card" method="post"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .field('label', 'Subdominio').'<label>Producto</label><select name="product_id" required>'.$productOptions.'</select>'
        .'<label>Cliente</label><select name="customer_id" required>'.$customerOptions.'</select>'
        .'<label>Presentación</label><select name="presentation"><option value="product_name">Nombre del producto</option><option value="white_label">Marca blanca</option></select>'
        .field('brand_name', 'Nombre de marca', 'text', false)
        .'<p><button type="submit">Reservar subdominio</button></p></form>';
    $rows = db()->query('SELECT subdomains.label, subdomains.hostname, subdomains.presentation, subdomains.brand_name, products.name AS product_name, customers.legal_name FROM subdomains JOIN products ON products.id = subdomains.product_id JOIN customers ON customers.id = subdomains.customer_id ORDER BY subdomains.label')->fetchAll();
    $body .= '<table><tr><th>Host</th><th>Producto</th><th>Cliente</th><th>Presentación</th><th>Marca</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['hostname']).'</td><td>'.e($row['product_name']).'</td><td>'.e($row['legal_name']).'</td><td>'.e($row['presentation']).'</td><td>'.e($row['brand_name']).'</td></tr>';
    }
    $body .= '</table>';
    layout('Subdominios', $body, $user);
}

function page_personal(array $user): void
{
    if (($user['role'] ?? '') !== 'superadmin') {
        http_response_code(403);
        layout('Personal', '<p class="err">Solo un superadministrador puede gestionar el personal.</p>', $user);
        return;
    }
    $roles = ['support' => 'Soporte', 'sales' => 'Ventas', 'superadmin' => 'Superadministrador'];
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
                $message = '<p class="ok">Usuario creado. Ya puede ingresar con ese correo.</p>';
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
        .field('name', 'Nombre').field('email', 'Correo', 'email').field('password', 'Clave', 'password')
        .'<label for="role">Rol</label><select id="role" name="role" required>'.$options.'</select>'
        .'<p><button type="submit">Crear usuario</button></p></form>';
    $rows = db()->query('SELECT name, email, role, is_active FROM staff_users ORDER BY name')->fetchAll();
    $body .= '<table><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['name']).'</td><td>'.e($row['email']).'</td><td>'.e($roles[$row['role']] ?? $row['role']).'</td><td>'.((int) $row['is_active'] === 1 ? 'Activo' : 'Inactivo').'</td></tr>';
    }
    $body .= '</table>';
    layout('Personal', $body, $user);
}

function page_link(array $user): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('dashboard');
    }
    csrf_check();
    $product = db()->prepare('SELECT id FROM products WHERE code = ?');
    $product->execute([$_POST['product'] ?? '']);
    $productId = $product->fetchColumn();
    if ($productId) {
        db()->prepare('INSERT IGNORE INTO source_links (product_id, source_database, source_table, source_key, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())')
            ->execute([(int) $productId, $_POST['source_database'], $_POST['source_table'], (string) $_POST['source_key']]);
    }
    redirect('dashboard');
}

require __DIR__.'/landing.php';
require __DIR__.'/support.php';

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

$user = require_user();
match ($page) {
    'dashboard' => page_dashboard($user),
    'productos' => page_productos($user),
    'planes' => page_planes($user),
    'clientes' => page_clientes($user),
    'licencias' => page_licencias($user),
    'subdominios' => page_subdominios($user),
    'soporte' => page_soporte($user),
    'personal' => page_personal($user),
    'enlace' => page_link($user),
    default => redirect('dashboard'),
};
