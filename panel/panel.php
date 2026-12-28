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

function panel_customer_status_label(string $status): string
{
    return match (mb_strtolower($status)) {
        'active' => 'Activo',
        'prospect' => 'Prospecto',
        'suspended' => 'Suspendido',
        'ended' => 'Terminado',
        default => $status !== '' ? $status : 'Sin estado',
    };
}

function panel_license_status_label(string $status): string
{
    return match (mb_strtolower($status)) {
        'active' => 'Activa',
        'trial' => 'Prueba',
        'past_due' => 'En mora',
        'suspended' => 'Suspendida',
        'cancelled', 'canceled' => 'Cancelada',
        'pending' => 'Pendiente',
        'completed' => 'Completado',
        'paid' => 'Pagado',
        'failed' => 'Fallido',
        'inactive' => 'Inactiva',
        default => $status !== '' ? $status : 'Sin estado',
    };
}

function panel_sync_direction_label(string $direction): string
{
    return match ($direction) {
        'from_product' => 'Desde el producto',
        'to_product' => 'Hacia el producto',
        default => $direction !== '' ? $direction : 'Sin movimiento',
    };
}

function panel_source_label(string $database): string
{
    return match (mb_strtolower($database)) {
        'zentra', 'centra' => 'Centra',
        'arzen' => 'Arzen',
        'napoles' => 'Nápoles',
        'forjatech', 'forjatech_demo' => 'Forjatech',
        'panel', 'wcodex' => 'Panel',
        default => $database !== '' ? $database : '—',
    };
}

function panel_source_table_label(string $table): string
{
    return match ($table) {
        'security_companies' => 'Empresas de seguridad',
        'company_settings' => 'Ajustes de la empresa',
        'shop_settings' => 'Ajustes del taller',
        default => $table !== '' ? $table : '—',
    };
}

function panel_presentation_label(string $presentation): string
{
    return match ($presentation) {
        'product_name' => 'Nombre del producto',
        'white_label' => 'Marca blanca',
        default => $presentation !== '' ? $presentation : '—',
    };
}

function panel_plan_code_label(string $plan): string
{
    return match (mb_strtolower($plan)) {
        'standard' => 'Estándar',
        'taller' => 'Taller',
        default => $plan !== '' ? $plan : '—',
    };
}

function panel_payment_method_label(string $method): string
{
    return match (mb_strtolower($method)) {
        'transfer', 'bank_transfer', 'wire' => 'Transferencia',
        'cash' => 'Efectivo',
        'card', 'credit_card', 'debit_card' => 'Tarjeta',
        'pse' => 'PSE',
        default => $method,
    };
}

function panel_price_reason_label(string $reason): string
{
    return match (mb_strtolower($reason)) {
        'plan_change', 'change_plan' => 'Cambio de plan',
        'quota_increase', 'seat_increase' => 'Ampliación de cupo',
        'annual_increase' => 'Incremento anual',
        'manual' => 'Ajuste manual',
        default => $reason,
    };
}

function panel_cycle_label(string $cycle): string
{
    return match (mb_strtolower($cycle)) {
        'anual', 'year', 'annual' => 'Anual',
        'mensual', 'month' => 'Mensual',
        'once' => 'Único',
        default => $cycle,
    };
}

function panel_datetime_label(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '—';
    }
    $stamp = strtotime($value);

    return $stamp !== false ? date('d/m/Y H:i', $stamp) : $value;
}

function panel_date_label(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return '—';
    }
    $stamp = strtotime($value);

    return $stamp !== false ? date('d/m/Y', $stamp) : $value;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}

function wants_json(): bool
{
    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    $requestedWith = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

    return str_contains($accept, 'application/json') || strcasecmp($requestedWith, 'XMLHttpRequest') === 0;
}

function remember_intended_url(?string $candidate = null): void
{
    $uri = $candidate ?? (string) ($_SERVER['REQUEST_URI'] ?? '');
    if ($uri === '' || !str_starts_with($uri, '/')) {
        return;
    }
    if (str_contains($uri, 'p=login') || str_contains($uri, 'p=session-ping') || str_contains($uri, 'p=salir')) {
        return;
    }
    $_SESSION['intended_url'] = $uri;
}

function consume_intended_url(): string
{
    $intended = (string) ($_SESSION['intended_url'] ?? '');
    unset($_SESSION['intended_url']);
    if ($intended === '' || !str_starts_with($intended, '/index.php')) {
        return '/index.php?p=dashboard';
    }
    if (str_contains($intended, 'p=login') || str_contains($intended, 'p=salir') || str_contains($intended, 'p=session-ping')) {
        return '/index.php?p=dashboard';
    }

    return $intended;
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $refererPath = parse_url($referer, PHP_URL_PATH);
        $refererQuery = parse_url($referer, PHP_URL_QUERY);
        if (is_string($refererPath) && $refererPath !== '') {
            remember_intended_url($refererPath.(is_string($refererQuery) && $refererQuery !== '' ? '?'.$refererQuery : ''));
        }
        if (wants_json()) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            exit('{"message":"La sesión expiró. Inicia sesión nuevamente."}');
        }
        redirect('login');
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
    staff_users_ensure_schema();
    $statement = db()->prepare('SELECT id, name, email, support_email, role FROM staff_users WHERE id = ? AND is_active = 1');
    $statement->execute([(int) $id]);
    $user = $statement->fetch();

    return $user ?: null;
}

function require_user(): array
{
    $user = current_user();
    if (!$user) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            remember_intended_url();
        }
        if (wants_json()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            exit('{"message":"La sesión expiró. Inicia sesión nuevamente."}');
        }
        redirect('login');
    }

    return $user;
}

function money(int $cents): string
{
    return '$'.number_format($cents / 100, 0, ',', '.');
}

/** @return list<string> */
function plan_billing_units(): array
{
    return ['arma', 'usuario', 'sede'];
}

function plan_billing_unit(?string $unit): ?string
{
    $unit = mb_strtolower(trim((string) $unit));

    return in_array($unit, plan_billing_units(), true) ? $unit : null;
}

function plan_unit_label(?string $unit): string
{
    return match (plan_billing_unit($unit)) {
        'arma' => 'Arma',
        'usuario' => 'Usuario',
        'sede' => 'Sede',
        default => 'Precio fijo',
    };
}

function plan_unit_options(?string $selected = null): string
{
    $html = '<option value="">Precio fijo</option>';
    foreach (plan_billing_units() as $unit) {
        $html .= '<option value="'.$unit.'"'.($selected === $unit ? ' selected' : '').'>'.e(plan_unit_label($unit)).'</option>';
    }

    return $html;
}

function plan_price_per_unit_cents(mixed $value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    return (int) round(((float) $value) * 100);
}

function plan_unit_price_label(array $plan): string
{
    $unit = plan_billing_unit(isset($plan['billing_unit']) ? (string) $plan['billing_unit'] : null);
    $cents = $plan['price_per_unit_cents'] ?? null;
    if ($unit === null || $cents === null || $cents === '') {
        return '—';
    }

    return money((int) $cents).' / '.plan_unit_label($unit);
}

function plan_cycle_label(string $cycle): string
{
    return match ($cycle) {
        'month' => 'Acceso mensual',
        'year' => 'Acceso anual',
        'once' => 'Pago único',
        default => 'Periodicidad no definida',
    };
}

function plan_cycle_suffix(string $cycle): string
{
    return match ($cycle) {
        'month' => 'al mes',
        'year' => 'al año',
        'once' => 'pago único',
        default => '',
    };
}

function plan_type_label(string $type): string
{
    return match (mb_strtolower(trim($type))) {
        'standard' => 'Estándar',
        'seat' => 'Por puesto',
        'module' => 'Módulo',
        'taller' => 'Taller',
        default => $type !== '' ? $type : 'Sin tipo',
    };
}

function plan_type_options(?string $selected = null): string
{
    $html = '';
    foreach (['standard' => 'Estándar', 'seat' => 'Por puesto', 'module' => 'Módulo', 'taller' => 'Taller'] as $value => $label) {
        $html .= '<option value="'.$value.'"'.($selected === $value ? ' selected' : '').'>'.$label.'</option>';
    }

    return $html;
}

function plan_cycle_options(?string $selected = 'month'): string
{
    $html = '';
    foreach (['month' => 'Mensual', 'year' => 'Anual', 'once' => 'Único'] as $value => $label) {
        $html .= '<option value="'.$value.'"'.($selected === $value ? ' selected' : '').'>'.$label.'</option>';
    }

    return $html;
}

function plan_view_cycle(): string
{
    return (($_GET['ciclo'] ?? '') === 'anual') ? 'anual' : 'mensual';
}

function plan_page_url(?string $cycle = null): string
{
    $cycle = $cycle ?? plan_view_cycle();

    return '/index.php?p=planes&ciclo='.rawurlencode($cycle);
}

function plan_visible_in_cycle(array $plan, string $viewCycle): bool
{
    $cycle = (string) ($plan['billing_cycle'] ?? '');
    if ($cycle === 'once') {
        return true;
    }

    return $viewCycle === 'anual' ? $cycle === 'year' : $cycle === 'month';
}

/** @return array<string, array{label: string, min: int, pack: int, employees: int, emp_min: int, posts: int, per_post: int, discount: float}> */
function plan_metal_defs(): array
{
    return [
        'bronce' => ['label' => 'Bronce', 'min' => 1, 'pack' => 5, 'employees' => 1000, 'emp_min' => 1, 'posts' => 2, 'per_post' => 3, 'discount' => 0.05],
        'plata' => ['label' => 'Plata', 'min' => 6, 'pack' => 15, 'employees' => 2000, 'emp_min' => 1001, 'posts' => 5, 'per_post' => 5, 'discount' => 0.08],
        'oro' => ['label' => 'Oro', 'min' => 16, 'pack' => 40, 'employees' => 3000, 'emp_min' => 2001, 'posts' => 7, 'per_post' => 7, 'discount' => 0.10],
        'platino' => ['label' => 'Platino', 'min' => 41, 'pack' => 100, 'employees' => 5000, 'emp_min' => 3001, 'posts' => 10, 'per_post' => 10, 'discount' => 0.12],
    ];
}

function plan_cycle_amount(float $monthly, string $viewCycle): float
{
    return $viewCycle === 'anual' ? round($monthly * 12 * 0.83, 2) : $monthly;
}

function plan_period_suffix(string $viewCycle): string
{
    return $viewCycle === 'anual' ? '/año' : '/mes';
}

function plan_money_amount(float $amount): string
{
    return '$'.number_format($amount, 0, ',', '.');
}

function plan_range_label(int $min, int $pack, string $unit, bool $openEnd): string
{
    if ($openEnd) {
        return $min.' o más '.$unit;
    }

    return $min.'–'.$pack.' '.$unit;
}

/** @return array<string, array{label: string, min: int, pack: int, employees: int, discount: float, deploy_fraction: float}> */
function plan_local_metal_defs(): array
{
    return [
        'bronce' => ['label' => 'Bronce', 'min' => 1, 'pack' => 50, 'employees' => 1000, 'discount' => 0.05, 'deploy_fraction' => 0.10],
        'plata' => ['label' => 'Plata', 'min' => 50, 'pack' => 100, 'employees' => 2000, 'discount' => 0.08, 'deploy_fraction' => 0.20],
        'oro' => ['label' => 'Oro', 'min' => 100, 'pack' => 300, 'employees' => 3500, 'discount' => 0.10, 'deploy_fraction' => 0.60],
        'platino' => ['label' => 'Platino', 'min' => 500, 'pack' => 500, 'employees' => 3500, 'discount' => 0.12, 'deploy_fraction' => 1.00],
    ];
}

function plan_annual_discount(): float
{
    return 0.17;
}

function plan_deploy_amount(float $fullAmount, float $fraction, float $metalDiscount, string $viewCycle): float
{
    $amount = $fullAmount * $fraction * (1 - $metalDiscount);
    if ($viewCycle === 'anual') {
        $amount *= (1 - plan_annual_discount());
    }

    return round($amount, 2);
}

function plan_deploy_code(string $productCode): string
{
    return $productCode === 'forjatech' ? 'forjatech-deploy' : 'arzen-deploy';
}

/**
 * @param list<array<string, mixed>> $rows
 */
function plan_matrix_table_html(string $title, string $hint, string $qtyLabel, array $rows, string $viewCycle, ?string $period = null, bool $employeesAfterRange = false): string
{
    $period ??= plan_period_suffix($viewCycle);
    $cycleLabel = $period === '' ? '' : ' · '.($viewCycle === 'anual' ? 'Anual' : 'Mensual');
    $html = '<section class="plan-sheet"><div class="plan-sheet-head"><h3>'.e($title).$cycleLabel.'</h3>'
        .'<p>'.e($hint).'</p></div><div class="plan-sheet-scroll"><table><thead><tr>'
        .'<th>Plan</th><th>Rango</th>'
        .($employeesAfterRange ? '<th>Empleados</th>' : '')
        .'<th>'.e($qtyLabel).'</th><th>Puestos / instalación</th><th>Empleados / puesto</th>'
        .'<th>Dto.</th><th class="num">Por unidad</th><th class="num">Desde</th><th class="num">Estado</th>'
        .'</tr></thead><tbody>';
    foreach ($rows as $row) {
        $available = !empty($row['available']);
        $html .= '<tr'.($available ? '' : ' class="off"').'>'
            .'<td class="plan-name">'.e((string) $row['label']).'</td>'
            .'<td>'.e((string) $row['range']).'</td>'
            .($employeesAfterRange ? '<td>'.e((string) ($row['employees'] ?? '')).'</td>' : '')
            .'<td>'.e((string) $row['qty']).'</td>'
            .'<td>'.e((string) $row['posts']).'</td>'
            .'<td>'.e((string) $row['per_post']).'</td>'
            .'<td class="dto">'.e((string) $row['discount']).'</td>'
            .'<td class="num"><b>'.e((string) $row['unit_amount']).$period.'</b> <span>/ '.e((string) $row['unit_label']).'</span>'
            .(isset($row['unit_note']) && (string) $row['unit_note'] !== '' ? '<span class="plan-quote">'.e((string) $row['unit_note']).'</span>' : '')
            .'</td>'
            .'<td class="num">'.e((string) $row['from_amount']).$period.' ('.e((string) $row['min']).')'
            .(isset($row['from_note']) && (string) $row['from_note'] !== '' ? '<span class="plan-quote">'.e((string) $row['from_note']).'</span>' : '')
            .'</td>'
            .'<td class="num"><span class="plan-state'.($available ? ' on' : '').'">'.($available ? 'Disponible' : 'No disponible').'</span></td>'
            .'</tr>';
    }

    return $html.'</tbody></table></div></section>';
}

function zentra_plan_tables_html(string $viewCycle): string
{
    $catalog = zentra_pricing_catalog();
    $units = is_array($catalog['units'] ?? null) ? $catalog['units'] : [];
    $discounts = is_array($catalog['discounts'] ?? null) ? $catalog['discounts'] : [];
    $availability = is_array($catalog['availability'] ?? null) ? $catalog['availability'] : [];
    $products = [
        'access' => ['title' => 'Accesos', 'hint' => 'Por instalación. Accesos con hardware: unidad '.plan_money_amount((float) ($units['access_hardware'] ?? 0)).' con el mismo descuento.', 'unit' => 'instalaciones', 'unit_one' => 'instalación', 'employees' => false],
        'supervision' => ['title' => 'Supervisión', 'hint' => 'Por instalación supervisada. Se puede contratar sola.', 'unit' => 'puestos', 'unit_one' => 'puesto', 'employees' => false],
        'indexing' => ['title' => 'Indexación', 'hint' => 'Por empleado. Carpetas y documentos de empleados. El plan sale de los empleados.', 'unit' => 'empleados', 'unit_one' => 'empleado', 'employees' => true],
        'observatory' => ['title' => 'Observatorio', 'hint' => 'Por instalación. Se puede contratar solo.', 'unit' => 'instalaciones', 'unit_one' => 'instalación', 'employees' => false],
    ];
    $html = '';
    foreach ($products as $key => $product) {
        $rows = [];
        foreach (plan_metal_defs() as $metalKey => $metal) {
            $discount = (float) ($discounts[$key][$metalKey] ?? $metal['discount']);
            $shownDiscount = (float) (plan_local_metal_defs()[$metalKey]['discount'] ?? $discount);
            $net = round(((float) ($units[$key] ?? 0)) * (1 - $discount), 2);
            $min = $product['employees'] ? (int) $metal['emp_min'] : (int) $metal['min'];
            $pack = $product['employees'] ? (int) $metal['employees'] : (int) $metal['pack'];
            $openEnd = $metalKey === 'platino';
            $range = $product['employees']
                ? ($openEnd ? number_format($min, 0, ',', '.').' o más empleados' : number_format($min, 0, ',', '.').'–'.number_format($pack, 0, ',', '.').' empleados')
                : plan_range_label($min, $pack, $product['unit'], $openEnd);
            $rows[] = [
                'label' => $metal['label'],
                'range' => $range,
                'qty' => number_format((int) $metal['employees']),
                'posts' => (string) $metal['posts'],
                'per_post' => (string) $metal['per_post'],
                'discount' => '−'.number_format($shownDiscount * 100, 0).'%',
                'unit_amount' => plan_money_amount(plan_cycle_amount($net, $viewCycle)),
                'unit_label' => $product['unit_one'],
                'from_amount' => plan_money_amount(plan_cycle_amount(round($net * $min, 2), $viewCycle)),
                'min' => number_format($min, 0, ',', '.'),
                'available' => ($availability[$metalKey] ?? true) !== false,
            ];
        }
        $html .= plan_matrix_table_html($product['title'], $product['hint'], 'Empleados', $rows, $viewCycle);
    }

    return $html;
}

/**
 * @param list<array<string, mixed>> $plans
 */
function local_plan_unit_price(array $plans, string $viewCycle, string $needle): ?array
{
    $want = $viewCycle === 'anual' ? 'year' : 'month';
    foreach ($plans as $plan) {
        $code = (string) ($plan['code'] ?? '');
        $cycle = (string) ($plan['billing_cycle'] ?? '');
        if ($cycle !== $want) {
            continue;
        }
        if ($needle !== '' && !str_contains($code, $needle) && !str_contains(mb_strtolower((string) ($plan['name'] ?? '')), $needle)) {
            continue;
        }
        $cents = $plan['price_per_unit_cents'] ?? null;
        if ($cents === null || $cents === '') {
            $cents = $plan['price_cents'] ?? 0;
        }

        return $plan + ['unit_pesos' => ((int) $cents) / 100];
    }

    return null;
}

/**
 * @param list<array<string, mixed>> $plans
 */
function local_plan_tables_html(string $productCode, array $plans, string $viewCycle): string
{
    $tables = [];
    $deployPrice = null;
    $deployCode = plan_deploy_code($productCode);
    foreach ($plans as $plan) {
        if ((string) ($plan['code'] ?? '') === $deployCode) {
            $deployPrice = ((int) ($plan['price_cents'] ?? 0)) / 100;
            break;
        }
    }
    $cycleNote = $viewCycle === 'anual' ? ' En anual aplica además el 17% de Zentra.' : '';
    if ($productCode === 'arzen') {
        $source = local_plan_unit_price($plans, $viewCycle, 'arma');
        $unitPrice = (float) ($source['unit_pesos'] ?? 0);
        $periodWord = $viewCycle === 'anual' ? 'anuales' : 'mensuales';
        $hint = 'Nápoles usa este mismo catálogo.';
        if ($deployPrice !== null) {
            $hint = 'Despliegue inicial por rango, con descuento de metal.'.$cycleNote.' Se edita en la cotización y no se cobra en esta vista. Administración: '.plan_money_amount($unitPrice).' '.$periodWord.' por arma. '.$hint;
        }
        $tables[] = ['title' => 'Administración por arma', 'hint' => $hint, 'qty' => 'Armas', 'unit' => 'armas', 'unit_one' => 'arma', 'needle' => 'arma'];
        $html = '';
    } else {
        $html = '';
        $deployHint = $deployPrice !== null
            ? 'Despliegue inicial por rango, con descuento de metal.'.$cycleNote.' Se edita en la cotización y no se cobra en esta vista. '
            : '';
        $tables[] = ['title' => 'Estándar', 'hint' => $deployHint.'Plan Estándar del taller de armería.', 'qty' => 'Talleres', 'unit' => 'talleres', 'unit_one' => 'taller', 'needle' => 'standard'];
        $tables[] = ['title' => 'Taller', 'hint' => $deployHint.'Plan Taller del software de armería.', 'qty' => 'Talleres', 'unit' => 'talleres', 'unit_one' => 'taller', 'needle' => 'taller'];
    }
    foreach ($tables as $table) {
        $source = local_plan_unit_price($plans, $viewCycle, $table['needle']);
        $unitPrice = $source['unit_pesos'] ?? 0.0;
        $available = $source !== null && (int) ($source['is_active'] ?? 1) === 1;
        $rows = [];
        foreach (plan_local_metal_defs() as $metalKey => $metal) {
            $min = (int) $metal['min'];
            $pack = (int) $metal['pack'];
            $discount = (float) $metal['discount'];
            $quota = plan_metal_defs()[$metalKey];
            $row = [
                'label' => $metal['label'],
                'range' => plan_range_label($min, $pack, $table['unit'], $metalKey === 'platino'),
                'employees' => number_format((int) $metal['employees'], 0, ',', '.'),
                'qty' => (string) $pack,
                'posts' => (string) $quota['posts'],
                'per_post' => (string) $quota['per_post'],
                'discount' => '−'.number_format($discount * 100, 0).'%',
                'unit_amount' => plan_money_amount((float) $unitPrice),
                'unit_label' => $table['unit_one'],
                'from_amount' => plan_money_amount((float) $unitPrice * $min),
                'min' => (string) $min,
                'available' => $available,
            ];
            if ($deployPrice !== null) {
                $deployAmount = plan_deploy_amount($deployPrice, (float) $metal['deploy_fraction'], $discount, $viewCycle);
                $row['unit_note'] = 'Despliegue '.plan_money_amount($deployAmount).' en cotización';
                $row['from_note'] = 'Más despliegue '.plan_money_amount($deployAmount);
            }
            $rows[] = $row;
        }
        $html .= plan_matrix_table_html($table['title'], $table['hint'], $table['qty'], $rows, $viewCycle, null, true);
    }

    return $html === '' ? '<p class="note">Este producto todavía no tiene planes.</p>' : $html;
}

function plan_toolbar_html(string $viewCycle): string
{
    $monthlyClass = $viewCycle === 'mensual' ? 'plan-btn on' : 'plan-btn';
    $annualClass = $viewCycle === 'anual' ? 'plan-btn on' : 'plan-btn';

    return '<div class="plan-toolbar">'
        .'<a class="'.$monthlyClass.'" href="'.e(plan_page_url('mensual')).'">Mensual</a>'
        .'<a class="'.$annualClass.'" href="'.e(plan_page_url('anual')).'">Anual (−17%)</a>'
        .'<button type="button" class="plan-btn" onclick="document.getElementById(\'plan-increase\').showModal()">Incremento anual</button>'
        .'<button type="button" class="plan-btn on" onclick="document.getElementById(\'plan-edit\').showModal()">Editar planes</button>'
        .'</div>';
}

function plan_edit_dialog_html(array $plans): string
{
    $rows = '';
    foreach ($plans as $plan) {
        $code = (string) ($plan['product_code'] ?? '');
        if ($code === 'zentra' || $code === 'centra' || in_array((string) ($plan['code'] ?? ''), ['arzen-deploy', 'forjatech-deploy'], true)) {
            continue;
        }
        $id = (int) $plan['id'];
        $days = $plan['duration_days'] ?? '';
        $rows .= '<form class="plan-edit-row" method="post" action="'.e(plan_page_url()).'">'
            .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
            .'<input type="hidden" name="form" value="plan_edit">'
            .'<input type="hidden" name="id" value="'.$id.'">'
            .'<p class="plan-edit-product">'.e(product_public_name($code, (string) ($plan['product_name'] ?? ''))).'</p>'
            .'<div class="field"><label for="edit_name_'.$id.'">Nombre</label><input id="edit_name_'.$id.'" name="name" value="'.e((string) $plan['name']).'" required></div>'
            .'<div class="field"><label for="edit_type_'.$id.'">Tipo</label><select id="edit_type_'.$id.'" name="plan_type">'.plan_type_options((string) $plan['plan_type']).'</select></div>'
            .'<div class="field"><label for="edit_days_'.$id.'">Duración en días</label><input id="edit_days_'.$id.'" name="duration_days" type="number" min="1" value="'.e((string) $days).'"></div>'
            .'<div class="field"><label for="edit_cycle_'.$id.'">Periodicidad</label><select id="edit_cycle_'.$id.'" name="billing_cycle">'.plan_cycle_options((string) $plan['billing_cycle']).'</select></div>'
            .'<p class="form-actions"><button type="submit">Guardar plan</button></p></form>';
    }
    if ($rows === '') {
        $rows = '<p class="note">Todavía no hay planes locales para editar.</p>';
    }

    return '<dialog id="plan-edit" class="plan-dialog">'
        .'<div class="plan-dialog-head"><div><h2>Editar planes</h2><p>Actualice el contenido de cada plan. El catálogo de Zentra / Centra se administra en ese producto.</p></div>'
        .'<button type="button" class="plan-btn" onclick="document.getElementById(\'plan-edit\').close()">Cerrar</button></div>'
        .'<div class="plan-dialog-body">'.$rows.'</div></dialog>';
}

function plan_increase_dialog_html(): string
{
    return '<dialog id="plan-increase" class="plan-dialog">'
        .'<form method="post" action="'.e(plan_page_url()).'">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="form" value="plan_increase">'
        .'<div class="plan-dialog-head"><div><h2>Incremento anual</h2><p>Sube el valor guardado de los planes locales de Arzen y Forjatech. El catálogo de Zentra / Centra no se modifica desde aquí.</p></div>'
        .'<button type="button" class="plan-btn" onclick="document.getElementById(\'plan-increase\').close()">Cerrar</button></div>'
        .'<div class="plan-dialog-body form-grid cols-2">'
        .'<div class="field"><label for="inc_percent">Incremento %</label><input id="inc_percent" name="percent" type="number" step="0.1" min="0.1" max="100" value="5" required></div>'
        .'<div class="field"><label for="inc_date">Desde</label><input id="inc_date" name="effective_on" type="date" value="'.e(date('Y-m-d')).'" required></div>'
        .'<p class="form-actions"><button type="submit">Aplicar incremento</button></p></div></form></dialog>';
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
        .'<div class="panel-side-foot">'
        .'<p class="panel-side-user">'.e((string) ($user['name'] ?? 'WCodex')).'</p>'
        .'<form class="panel-side-exit" method="post" action="/index.php?p=salir">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<button type="submit">Cerrar sesión</button></form></div></aside>';

    return $html;
}

function wcodex_favicon_html(): string
{
    return '<link rel="icon" href="/favicon.ico" sizes="any">'
        .'<link rel="icon" href="/favicon.svg" type="image/svg+xml">';
}

function layout(string $title, string $body, ?array $user, string $subtitle = '', string $stageLead = '', string $headerActions = ''): void
{
    $here = $_GET['p'] ?? 'dashboard';
    $isDashboard = $here === 'resumen-comercial';
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo wcodex_favicon_html();
    if ($user) {
        echo '<meta name="session-login-url" content="/index.php?p=login">';
        echo '<meta name="session-ping-url" content="/index.php?p=session-ping">';
        echo '<script src="/js/session-watch.js"></script>';
    }
    echo '<title>'.e($title).' · WCodex</title>';
    echo '<style>
      :root{--ink:#1c1915;--paper:#f6f3ee;--line:#e4ddd2;--gold:#8a6232}
      *{box-sizing:border-box} body{margin:0;padding-bottom:36px;font:16px/1.45 Georgia,serif;color:var(--ink);background:var(--paper)}
      .panel-foot{position:fixed;z-index:20;left:0;right:0;bottom:0;min-height:36px;display:flex;justify-content:center;align-items:center;padding:8px 24px;background:var(--paper);border-top:1px solid var(--line);white-space:nowrap;font:13px/1.2 sans-serif;letter-spacing:.04em;color:#6d645b}
      header{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:16px 28px;background:#241c14;color:#f6f3ee}
      header strong{letter-spacing:.08em;font-weight:700} nav{display:flex;flex-wrap:wrap;gap:14px}
      nav a{color:#f0e2cc;text-decoration:none} nav a.on{color:#fff;border-bottom:2px solid var(--gold)}
      .panel-shell{display:grid;grid-template-columns:248px minmax(0,1fr);min-height:calc(100vh - 36px)}
      .panel-side{background:#241c14;color:#f6f3ee;padding:18px 14px 16px;display:flex;flex-direction:column;gap:8px;position:sticky;top:0;height:calc(100vh - 36px);max-height:calc(100vh - 36px);overflow:hidden}
      .panel-side-kicker{margin:0;font:11px/1.2 sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#cbb89a}
      .panel-side-title{margin:4px 0 4px;font:18px/1.25 Georgia,serif}
      .panel-side-role{margin:0 0 12px;font:12px/1.2 sans-serif;color:#cbb89a}
      .panel-side-user{margin:0 0 6px;font:12px/1.2 sans-serif;color:#cbb89a}
      .panel-side-nav{display:flex;flex-direction:column;flex-wrap:nowrap;gap:3px;flex:1 1 auto;min-height:0;overflow-x:hidden;overflow-y:auto;scrollbar-width:none;-ms-overflow-style:none}
      .panel-side-nav::-webkit-scrollbar{display:none;width:0;height:0}
      .panel-side-nav a{color:#f0e2cc;text-decoration:none;padding:7px 10px;border-radius:8px;font:14px/1.3 sans-serif}
      .panel-side-nav a.on,.panel-side-nav a:hover{background:#8a6232;color:#fff}
      .panel-side-nav a.sub{padding-left:22px;font-size:13px}
      .panel-side-group{margin:14px 0 4px;font:11px/1.2 sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#cbb89a}
      .panel-side-foot{flex:0 0 auto;margin-top:auto;padding-top:10px;border-top:1px solid #3a2e22}
      .panel-side-exit{margin-top:0}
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
      .support-gaps{background:#fff;border:1px solid var(--line);padding:16px;margin:0 0 14px}
      .support-gaps p{margin:0 0 10px}
      .support-gaps ul{margin:0 0 12px;padding-left:1.2rem}
      .support-gaps li{margin:0 0 6px}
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
      body.page-panel button:not(.wcodex-side-toggle):not(.help-edge),body.page-panel .btn{padding:4px 10px;font:12px/1.2 sans-serif;min-height:28px}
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
      body.page-panel .staff-toolbar{display:flex;justify-content:flex-end;margin:0 0 10px}
      body.page-panel .staff-users-table{width:100%;max-width:100%;table-layout:auto}
      body.page-panel .staff-users-table th,body.page-panel .staff-users-table td{white-space:nowrap;padding:5px 4px}
      body.page-panel .staff-users-table td.staff-name{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:16rem}
      body.page-panel .staff-users-table td.staff-mail{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:16rem}
      body.page-panel .staff-users-table.is-compact td.staff-name,body.page-panel .staff-users-table.is-compact td.staff-mail{max-width:7.5rem}
      body.page-panel .staff-users-table td.staff-doc{white-space:nowrap}
      body.page-panel .staff-status{font:12px/1.2 Georgia,serif}
      body.page-panel .staff-status--activo{color:#2f6b3a}
      body.page-panel .staff-status--desactivado{color:#8a6232}
      body.page-panel .staff-status--archivado{color:#7a7268}
      body.page-panel .staff-status-actions{margin:6px 0 0}
      body.page-panel .staff-users-table td.staff-actions{overflow:visible}
      body.page-panel .staff-actions{display:table-cell;white-space:nowrap;padding:5px 6px;vertical-align:middle}
      body.page-panel .staff-actions__inline{display:inline-flex;flex-wrap:nowrap;align-items:center;gap:8px;white-space:nowrap}
      body.page-panel .staff-actions__menu{display:none;position:relative}
      body.page-panel .staff-users-table.is-compact .staff-actions__inline{display:none}
      body.page-panel .staff-users-table.is-compact .staff-actions__menu{display:inline-block}
      body.page-panel .staff-actions__list{position:absolute;right:0;top:calc(100% + 4px);z-index:6;display:flex;flex-direction:column;align-items:flex-start;gap:4px;min-width:7.5rem;padding:6px 8px;background:#fff;border:1px solid var(--line)}
      body.page-panel .staff-actions__list[hidden]{display:none}
      body.page-panel button.staff-action-btn:not(.wcodex-side-toggle):not(.help-edge){appearance:none;display:inline;background:none;border:0;outline:0;box-shadow:none;padding:0;min-height:0;height:auto;color:var(--gold);font:12px/1.2 Georgia,serif;cursor:pointer;text-decoration:none;white-space:nowrap}
      body.page-panel button.staff-action-btn:not(.wcodex-side-toggle):not(.help-edge):hover,body.page-panel button.staff-action-btn:not(.wcodex-side-toggle):not(.help-edge):focus{background:none;border:0;outline:0;box-shadow:none;color:#5c3e1d}
      body.page-panel .staff-btn-ghost{background:#fff;color:var(--ink);border:1px solid var(--line);padding:3px 8px;min-height:24px;font:12px/1.2 sans-serif}
      body.page-panel .staff-btn-ghost:hover{border-color:var(--gold);color:var(--gold)}
      body.page-panel .staff-modal{position:fixed;inset:0;z-index:55;display:flex;align-items:center;justify-content:center}
      body.page-panel .staff-modal[hidden]{display:none}
      body.page-panel .staff-modal__backdrop{position:absolute;inset:0;background:rgba(28,25,21,.35)}
      body.page-panel .staff-modal__card{position:relative;z-index:1;width:min(26rem,calc(100vw - 32px));max-height:calc(100vh - 48px);overflow:auto;background:#fff;border:1px solid var(--line);padding:14px 16px}
      body.page-panel .staff-modal__card--wide{width:min(42rem,calc(100vw - 32px))}
      body.page-panel .staff-modal__head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 10px}
      body.page-panel .staff-modal__card h2{margin:0 0 6px;font-size:16px}
      body.page-panel .staff-modal__head h2{margin:0}
      body.page-panel .staff-modal .staff-user-form{margin:0;padding:0;border:0;background:transparent}
      body.page-panel .staff-modal .staff-user-form .form-title{display:none}
      body.page-panel .staff-modal .staff-user-form input,body.page-panel .staff-modal .staff-user-form select{max-width:none;width:100%}
      body.page-panel .staff-history-body{max-height:min(28rem,calc(100vh - 140px));overflow:auto}
      body.page-panel .staff-modal__card p{margin:0 0 8px;font:13px/1.35 sans-serif}
      body.page-panel .staff-modal__card textarea{width:100%;max-width:none;min-height:72px;padding:6px 8px;font:13px/1.3 sans-serif}
      body.page-panel .staff-modal__actions{display:flex;gap:6px;margin:10px 0 0}
      body.page-panel .staff-modal__actions button[disabled]{opacity:.45;cursor:not-allowed}
      body.page-panel .staff-dialog{margin:0 0 10px}
      body.page-panel .staff-companies select{min-height:88px}
      body.page-panel .staff-history{position:fixed;inset:0;z-index:50}
      body.page-panel .staff-history[hidden],body.page-panel .staff-dialog[hidden]{display:none}
      body.page-panel .staff-history__backdrop{position:absolute;inset:0;background:rgba(28,25,21,.35)}
      body.page-panel .staff-history__panel{position:absolute;top:0;right:0;bottom:0;width:min(28rem,100vw);display:flex;flex-direction:column;background:var(--paper);border-left:1px solid var(--line);box-shadow:-12px 0 28px rgba(28,25,21,.16)}
      body.page-panel .staff-history__panel header{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 14px;background:#fff;border-bottom:1px solid var(--line)}
      body.page-panel .staff-history__panel h2{margin:0;font-size:16px}
      body.page-panel .staff-history__panel [data-staff-history-body]{flex:1 1 auto;overflow:auto;padding:12px 14px 20px}
      body.page-panel .staff-history__item{background:#fff;border:1px solid var(--line);padding:8px 10px;margin:0 0 8px}
      body.page-panel .staff-history__item p{margin:0 0 4px;font:13px/1.35 sans-serif}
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
      @media (max-width:860px){body.page-dashboard .grid{grid-template-columns:repeat(2,minmax(0,1fr))}body.page-panel .form-grid,body.page-panel .form-grid.cols-2,body.page-panel .detail-grid{grid-template-columns:1fr}.panel-shell{grid-template-columns:1fr}.panel-side{position:static;height:auto;max-height:none;overflow:visible}.panel-side-nav{flex-direction:row;flex-wrap:wrap;overflow:visible}}
      body.page-panel .commercial-products,body.page-panel .commercial-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:0 0 14px}
      body.page-panel .commercial-card{display:block;background:#fff;border:1px solid var(--line);padding:12px;color:inherit;text-decoration:none}
      body.page-panel .commercial-card h2{margin:4px 0 6px;font-size:16px}
      body.page-panel .commercial-card p{margin:0 0 8px;font:13px/1.35 sans-serif;color:#6d645b}
      body.page-panel .commercial-card span{color:var(--gold);font:13px/1.2 Georgia,serif}
      body.page-panel .commercial-kicker{margin:0;font:11px/1.2 sans-serif;letter-spacing:.05em;text-transform:uppercase;color:#6d645b}
      body.page-panel .commercial-sheet{margin:0 0 12px;background:#fff;border:1px solid var(--line);padding:10px}
      body.page-panel .commercial-sheet h3{margin:0 0 4px;font-size:15px}
      body.page-panel .commercial-sheet p{margin:0 0 8px;font:12px/1.35 sans-serif;color:#6d645b}
      body.page-panel .commercial-doc{background:#fff;border:1px solid var(--line);padding:16px}
      body.page-panel .commercial-doc h2{margin:4px 0 8px}
      body.page-panel .commercial-slide{margin:0 0 16px;padding:0 0 12px;border-bottom:1px solid var(--line)}
      body.page-panel .commercial-print{margin:12px 0 0}
      body.page-panel .commercial-form textarea{width:100%;max-width:none;min-height:72px;padding:6px 8px;border:1px solid #cfc6ba;background:#fff;font:13px/1.4 Georgia,serif}
      body.page-panel .commercial-span{grid-column:1/-1}
      body.page-panel .commercial-checks{display:flex;flex-wrap:wrap;gap:10px 16px;margin:4px 0 8px}
      body.page-panel .commercial-check{display:flex;align-items:center;gap:6px;margin:0;font:13px/1.2 sans-serif}
      body.page-panel .commercial-check input{width:auto;max-width:none}
      body.page-panel .commercial-qty{margin:10px 0 0;padding-top:8px;border-top:1px solid var(--line)}
      body.page-panel .commercial-qty[hidden]{display:none}
      body.page-panel .commercial-highlight{margin:0 0 12px;padding:10px 12px;background:#f6f3ee;border-left:3px solid var(--gold)}
      body.page-panel .commercial-image{display:block;width:100%;max-height:220px;object-fit:cover;margin:0 0 10px}
      body.page-panel .commercial-catalog-live p{margin:4px 0;font:13px/1.3 Georgia,serif}
      body.page-panel .commercial-form .form-actions{display:flex;flex-wrap:wrap;gap:10px;align-items:center;padding-bottom:12px}
      body.page-panel .commercial-preview-modal{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:16px}
      body.page-panel .commercial-preview-modal[hidden]{display:none}
      body.page-panel .commercial-preview-modal__backdrop{position:absolute;inset:0;background:rgba(28,25,21,.45)}
      body.page-panel .commercial-preview-modal__card{position:relative;z-index:1;width:min(52rem,calc(100vw - 32px));max-height:calc(100vh - 48px);overflow:auto;background:#fff;border:1px solid var(--line);padding:14px 16px}
      body.page-panel .commercial-preview-modal__head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 10px}
      body.page-panel .commercial-preview-modal__head h2{margin:0;font-size:16px}
      body.page-panel .commercial-preview-modal__close{background:none;border:1px solid var(--line);color:var(--ink);padding:4px 8px;min-height:28px}
      body.page-panel .commercial-preview-modal__body .commercial-doc{border:0;padding:0}
      body.page-panel .commercial-preview-modal__actions{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:12px 0 0}
      body.page-panel .commercial-preview-modal__error{margin:0;color:#8a2b2b}
      body.page-panel .api-module{margin:0 0 14px}
      body.page-panel .api-company{margin:0 0 10px}
      body.page-panel .api-company select{max-width:320px}
      body.page-panel .api-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:10px;margin:0 0 10px}
      body.page-panel .api-lead{margin:4px 0 0;font:13px/1.35 sans-serif;color:#6d645b}
      body.page-panel .api-head-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
      body.page-panel .api-btn{display:inline-flex;align-items:center;gap:6px;background:#fff;color:var(--ink);border:1px solid var(--line);padding:4px 10px;min-height:28px}
      body.page-panel .api-btn svg{width:16px;height:16px;stroke:var(--gold);fill:none}
      body.page-panel .docs-module{display:flex;flex-direction:column;gap:12px}
      body.page-panel .docs-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
      body.page-panel .docs-head h1{margin:0}
      body.page-panel .platform-stage > header .docs-head-actions{display:flex;flex-wrap:nowrap;gap:8px;align-items:center;margin-left:auto}
      body.page-panel .docs-head-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
      body.page-panel .docs-btn{display:inline-flex;align-items:center;background:#fff;color:var(--ink);border:1px solid var(--line);padding:4px 10px;min-height:28px;text-decoration:none;font:12px/1.2 sans-serif}
      body.page-panel .docs-btn:hover{border-color:var(--gold);color:var(--gold)}
      body.page-panel .platform-stage > header .docs-btn{background:transparent;color:#f0e2cc;border-color:#5a4a38}
      body.page-panel .platform-stage > header .docs-btn:hover{border-color:var(--gold);color:#fff}
      body.page-panel .docs-quick h2,body.page-panel .docs-block h2{margin:0 0 8px;font-size:15px}
      body.page-panel .docs-quick-grid{display:flex;flex-wrap:nowrap;gap:8px}
      body.page-panel .docs-quick-card{display:block;flex:1 1 0;min-width:0;background:#fff;border:1px solid var(--line);padding:10px 12px;color:inherit;text-decoration:none}
      body.page-panel .docs-quick-card:hover{border-color:var(--gold)}
      body.page-panel .docs-quick-card strong{display:block;font:14px/1.3 Georgia,serif}
      body.page-panel .docs-quick-card span{display:block;margin-top:4px;font:12px/1.35 sans-serif;color:#6d645b}
      body.page-panel .docs-quick-card i.docs-kicker{font-style:normal}
      body.page-panel .docs-kicker{display:block;margin:0 0 4px;font:11px/1.2 sans-serif;letter-spacing:.05em;text-transform:uppercase;color:#6d645b}
      body.page-panel .docs-kpis{display:flex;flex-wrap:nowrap;gap:8px;margin:0}
      body.page-panel .docs-kpi{flex:1 1 0;min-width:0;background:#fff;border:1px solid var(--line);padding:10px 12px}
      body.page-panel .docs-kpi span{display:block;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      body.page-panel .docs-kpi strong{display:block;margin-top:6px;font:700 22px/1 Georgia,serif}
      body.page-panel .ficha-docs-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
      body.page-panel .ficha-docs-card{margin:0}
      body.page-panel .ficha-muted{margin:0 0 8px;font:12px/1.35 sans-serif;color:#6d645b}
      body.page-panel .ficha-accept-ok{padding:10px 12px;border:1px solid #b7d7c4;background:#eef8f1}
      body.page-panel .ficha-corpus-list{display:flex;flex-direction:column;gap:6px;margin:0 0 8px}
      body.page-panel .ficha-corpus-item{border:1px solid var(--line);padding:6px 8px;background:#fbf9f6}
      body.page-panel .ficha-check{display:flex;align-items:center;gap:6px;margin:0;min-height:28px}
      body.page-panel .ficha-check input{width:auto;max-width:none}
      body.page-panel .docs-card{background:#fff;border:1px solid var(--line);padding:12px;margin:0 0 10px}
      body.page-panel .docs-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
      body.page-panel .docs-card h3{margin:0;font-size:15px}
      body.page-panel .docs-card-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
      body.page-panel .docs-badge{display:inline-flex;align-items:center;padding:2px 8px;background:#f3eadc;color:#8a6232;border:1px solid #e4ddd2;font:10px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase}
      body.page-panel .docs-content{margin-top:10px;max-height:160px;overflow:auto;padding:10px;background:#fbf9f6;border:1px solid var(--line);white-space:pre-line;font:13px/1.45 Georgia,serif}
      body.page-panel .docs-hash,body.page-panel .docs-muted{display:block;margin:6px 0 0;font:11px/1.3 sans-serif;color:#6d645b}
      body.page-panel .docs-history{margin-top:8px;font:12px/1.35 sans-serif;color:#6d645b}
      body.page-panel .docs-warn{margin:0;padding:8px 10px;background:#f3eadc;border:1px solid #e4ddd2;font:12px/1.35 sans-serif}
      body.page-panel .docs-warn-text{color:#8a6232}
      body.page-panel .docs-ok{color:#2d6a3e}
      body.page-panel .docs-edit input,body.page-panel .docs-edit textarea{max-width:none;width:100%}
      body.page-panel .docs-edit textarea{min-height:280px;padding:8px;border:1px solid #cfc6ba;font:13px/1.4 Georgia,serif}
      body.page-panel .api-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0 0 10px}
      body.page-panel .api-kpis .stat{padding:8px 10px}
      body.page-panel .api-kpis .stat span{display:block;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}
      body.page-panel .api-kpis .stat b{display:block;margin-top:4px;font:700 20px/1 sans-serif}
      body.page-panel .api-grid-wrap{overflow-x:auto;margin:0 0 12px}
      body.page-panel .api-grid td b,body.page-panel .api-grid td span{display:block}
      body.page-panel .api-hint,body.page-panel .api-muted{font:12px/1.3 sans-serif;color:#6d645b}
      body.page-panel .api-grid td p{margin:0 0 2px;font:12px/1.3 sans-serif}
      body.page-panel .api-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center;white-space:nowrap}
      body.page-panel .api-actions form{display:inline}
      body.page-panel .api-revoke{color:#8a2b2b}
      body.page-panel .api-modal{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:16px}
      body.page-panel .api-modal[hidden]{display:none}
      body.page-panel .api-modal__backdrop{position:absolute;inset:0;background:rgba(28,25,21,.45)}
      body.page-panel .api-modal__card{position:relative;z-index:1;width:min(32rem,calc(100vw - 32px));max-height:calc(100vh - 48px);overflow:auto;background:#fff;border:1px solid var(--line);padding:14px 16px}
      body.page-panel .api-modal__card--wide{width:min(46rem,calc(100vw - 32px))}
      body.page-panel .api-modal__head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 10px}
      body.page-panel .api-modal__head h2{margin:0;font-size:16px}
      body.page-panel .api-modal__close{background:none;border:1px solid var(--line);color:var(--ink);padding:4px 8px;min-height:28px}
      body.page-panel .api-modal__card input,body.page-panel .api-modal__card select{max-width:none;width:100%}
      body.page-panel .api-modal__actions{display:flex;justify-content:flex-end;gap:8px;margin:12px 0 0}
      body.page-panel .api-label{margin:10px 0 4px;font:12px/1.2 sans-serif}
      body.page-panel .api-modes,body.page-panel .api-check{display:flex;flex-wrap:wrap;gap:8px 14px;align-items:flex-start}
      body.page-panel .api-check{margin:4px 0;font:13px/1.3 sans-serif}
      body.page-panel .api-check input,body.page-panel .api-modes input{width:auto;max-width:none}
      body.page-panel .api-module-box{margin:0 0 8px;padding:8px 10px;border:1px solid var(--line);background:#fbf9f6}
      body.page-panel .api-module-head{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
      body.page-panel .api-module-head select{width:auto;max-width:220px}
      body.page-panel .api-copy-row{display:flex;gap:8px;align-items:center}
      body.page-panel .api-copy-row input{flex:1 1 auto;font:12px/1.3 Consolas,monospace}
      body.page-panel .api-copy{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;padding:0;background:#fff;border:1px solid var(--line);color:var(--gold)}
      body.page-panel .api-copy svg{width:16px;height:16px}
      body.page-panel .api-manual h2{margin:12px 0 6px;font-size:15px}
      body.page-panel .api-manual p,body.page-panel .api-manual li{font:13px/1.4 sans-serif}
      body.page-panel .api-manual pre,body.page-panel .api-curl{overflow:auto;padding:8px;background:#f6f3ee;border:1px solid var(--line);font:12px/1.4 Consolas,monospace}
      body.page-panel .api-manual-lead,body.page-panel .api-manual-meta{margin:0 0 8px}
      @media (max-width:860px){body.page-panel .commercial-products,body.page-panel .commercial-cards{grid-template-columns:1fr}}
      @media print{body.page-panel .panel-side,body.page-panel .panel-foot,body.page-panel .commercial-print,body.page-panel .help-edge,body.page-panel .wcodex-side-toggle,body.page-panel header{display:none!important}body.page-panel .platform-shell{display:block}}
      body.page-planes main{max-width:1280px}
      body.page-planes .plan-lead{margin:0 0 16px;font:14px/1.4 sans-serif;color:#6d645b}
      body.page-planes .plan-toolbar{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
      body.page-planes .plan-btn{display:inline-flex;align-items:center;justify-content:center;min-height:32px;padding:6px 12px;border:1px solid var(--line);background:#fff;color:var(--ink);text-decoration:none;font:13px/1.2 sans-serif;cursor:pointer}
      body.page-planes .plan-btn.on,body.page-planes .plan-btn:hover{background:var(--gold);border-color:var(--gold);color:#fff}
      body.page-planes .plan-groups{display:flex;flex-direction:column;gap:22px;margin:0 0 22px}
      body.page-planes .plan-group h2{margin:0 0 10px;font-size:18px;line-height:1.2}
      body.page-planes .plan-sheet{margin:0 0 14px;background:#fff;border:1px solid var(--line);overflow:hidden}
      body.page-planes .plan-sheet-head{padding:12px 14px;border-bottom:1px solid var(--line);background:#fbf9f6}
      body.page-planes .plan-sheet-head h3{margin:0;font-size:15px;line-height:1.25}
      body.page-planes .plan-sheet-head p{margin:4px 0 0;font:12px/1.35 sans-serif;color:#6d645b}
      body.page-planes .plan-sheet-scroll{overflow-x:auto}
      body.page-planes .plan-sheet table{margin:0;background:#fff}
      body.page-planes .plan-sheet th{padding:8px 12px;font:11px/1.2 sans-serif;letter-spacing:.05em;text-transform:uppercase;color:#6d645b;background:#fbf9f6}
      body.page-planes .plan-sheet td{padding:10px 12px;font:13px/1.3 Georgia,serif;color:#6d645b;vertical-align:middle}
      body.page-planes .plan-sheet td.plan-name{font-weight:700;color:var(--ink)}
      body.page-planes .plan-sheet td.dto{color:#2d6a3e}
      body.page-planes .plan-sheet .num{text-align:right}
      body.page-planes .plan-sheet td.num b{color:var(--ink);font-weight:700}
      body.page-planes .plan-sheet td.num span{font:12px/1.2 sans-serif;color:#6d645b}
      body.page-planes .plan-sheet td.num span.plan-quote{display:block;margin-top:3px;font:11px/1.25 sans-serif;color:#6d645b}
      body.page-planes .plan-sheet tr.off{opacity:.6}
      body.page-planes .plan-state{display:inline-flex;padding:2px 8px;border:1px solid var(--line);font:11px/1.2 sans-serif;color:#6d645b}
      body.page-planes .plan-state.on{border-color:#2d6a3e;color:#2d6a3e}
      body.page-planes .plan-dialog{width:min(52rem,calc(100vw - 32px));border:1px solid var(--line);padding:0;background:var(--paper);color:var(--ink)}
      body.page-planes .plan-dialog::backdrop{background:rgba(28,25,21,.35)}
      body.page-planes .plan-dialog-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:14px 16px;border-bottom:1px solid var(--line);background:#fff}
      body.page-planes .plan-dialog-head h2{margin:0;font-size:18px}
      body.page-planes .plan-dialog-head p{margin:4px 0 0;font:13px/1.35 sans-serif;color:#6d645b}
      body.page-planes .plan-dialog-body{max-height:70vh;overflow:auto;padding:14px 16px 18px}
      body.page-planes .plan-edit-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 12px;margin:0 0 14px;padding:12px;background:#fff;border:1px solid var(--line)}
      body.page-planes .plan-edit-product{grid-column:1/-1;margin:0;font:11px/1.2 sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#6d645b}
      body.page-planes .plan-dialog .form-grid input,body.page-planes .plan-dialog .form-grid select,body.page-planes .plan-edit-row input,body.page-planes .plan-edit-row select{max-width:none;width:100%}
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
      button.wcodex-side-toggle{position:fixed;top:50%;z-index:90;box-sizing:border-box;width:14px;min-width:14px;height:64px;min-height:64px;margin:0;padding:0;border:0;border-radius:0 3px 3px 0;background:#241c14;color:#f0e2cc;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:none;font:0/0 sans-serif;visibility:visible;opacity:1}
      button.wcodex-side-toggle::before{content:"";display:block;width:5px;height:5px;border-top:1.5px solid currentColor;border-right:1.5px solid currentColor;transform:rotate(-135deg);margin-left:2px}
      body.wcodex-side-collapsed button.wcodex-side-toggle{border-radius:0 3px 3px 0}
      body.wcodex-side-collapsed button.wcodex-side-toggle::before{transform:rotate(45deg);margin-left:-2px}
      button.wcodex-side-toggle:hover{color:#fff}
      button.wcodex-side-toggle:focus{outline:none}
      button.wcodex-side-toggle:focus-visible{outline:1px solid #cbb89a;outline-offset:-2px}
      body.wcodex-side-collapsed .panel-side{display:none}
      body.wcodex-side-collapsed .platform-shell{grid-template-columns:minmax(0,1fr)}
      body.page-ficha .ficha-tabs{display:flex;flex-wrap:wrap;align-items:stretch;gap:0;margin:0;padding:0 20px;background:#fff;border-bottom:1px solid var(--line)}
      body.page-ficha .ficha-tab{display:inline-flex;align-items:center;padding:10px 14px;color:#6d645b;text-decoration:none;border-bottom:2px solid transparent;font:13px/1.3 Georgia,serif}
      body.page-ficha .ficha-tab:hover{color:var(--gold)}
      body.page-ficha .ficha-tab.on{color:var(--ink);border-bottom-color:var(--gold)}
      body.page-ficha main{padding-top:16px;padding-bottom:64px}
      body.page-ficha .card,body.page-ficha form.card{background:#fff;border:1px solid var(--line);padding:14px 16px;margin:0 0 14px}
      body.page-ficha table{border:1px solid var(--line);margin:0 0 14px}
      body.page-ficha .ficha-back{margin:4px 0 0}
      body.page-ficha .ficha-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:0 0 14px}
      body.page-ficha .ficha-kpi,body.page-ficha .ficha-plan,body.page-ficha .ficha-quotas,body.page-ficha .ficha-moves{background:#fff;border:1px solid #efe8dc;box-shadow:0 0 0 1px rgba(138,98,50,.08),0 0 18px rgba(138,98,50,.10)}
      body.page-ficha .ficha-kpi{padding:12px 14px;min-width:0}
      body.page-ficha .ficha-kpi span,body.page-ficha .ficha-chip span,body.page-ficha .ficha-plan-total span{display:block;font:11px/1.2 sans-serif;letter-spacing:.06em;text-transform:uppercase;color:#6d645b}
      body.page-ficha .ficha-kpi strong{display:block;margin-top:6px;font:700 22px/1.1 Georgia,serif}
      body.page-ficha .ficha-kpi p,body.page-ficha .ficha-muted,body.page-ficha .ficha-kpi i,body.page-ficha .ficha-chip i,body.page-ficha .ficha-plan-total i,body.page-ficha td i{margin:4px 0 0;font:12px/1.3 sans-serif;color:#6d645b;font-style:normal}
      body.page-ficha .ficha-kpi.is-warn strong{color:#8a6232}
      body.page-ficha .ficha-split{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:12px;margin:0 0 14px}
      body.page-ficha .ficha-plan-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin:0 0 10px}
      body.page-ficha .ficha-metal{display:inline-flex;padding:1px 8px;border:1px solid #e4ddd2;font:11px/1.3 sans-serif;color:#8a6232}
      body.page-ficha .ficha-plan-total{display:flex;justify-content:space-between;align-items:flex-end;margin:10px 0;padding-top:10px;border-top:1px solid #efe8dc}
      body.page-ficha .ficha-plan-total strong{display:block;margin-top:4px;font:700 22px/1.1 Georgia,serif}
      body.page-ficha .ficha-actions{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
      body.page-ficha .ficha-btn-ghost{background:#fff;color:var(--gold);border:1px solid var(--gold)}
      body.page-ficha .ficha-more{position:relative}
      body.page-ficha .ficha-more summary{list-style:none;cursor:pointer;border:1px solid var(--line);padding:4px 10px;font:12px/1.2 sans-serif;background:#fff}
      body.page-ficha .ficha-more a{display:block;padding:6px 8px;color:var(--ink);text-decoration:none;font:13px/1.3 Georgia,serif}
      body.page-ficha .ficha-more[open]{padding-bottom:4px;border:1px solid var(--line);background:#fff}
      body.page-ficha .ficha-cyl{height:10px;margin-top:8px;border-radius:999px;background:#efe8dc;overflow:hidden;box-shadow:inset 0 1px 1px rgba(28,25,21,.08)}
      body.page-ficha .ficha-cyl span{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#c4a46a,#8a6232);box-shadow:0 0 10px rgba(138,98,50,.45)}
      body.page-ficha .ficha-cyl.is-mid span{background:linear-gradient(90deg,#e0b15a,#b5812d)}
      body.page-ficha .ficha-cyl.is-high span{background:linear-gradient(90deg,#d27a6a,#8a2b2b)}
      body.page-ficha .ficha-bar{margin:0 0 10px}
      body.page-ficha .ficha-bar-meta{display:flex;justify-content:space-between;gap:8px;font:12px/1.3 sans-serif}
      body.page-ficha .ficha-bar-meta b{font-weight:700}
      body.page-ficha .ficha-chips{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:12px 0}
      body.page-ficha .ficha-chip{padding:8px;border:1px solid #efe8dc;background:#fbf9f6}
      body.page-ficha .ficha-chip b{display:block;margin-top:4px;font:700 14px/1.2 Georgia,serif}
      body.page-ficha .ficha-move-list{list-style:none;margin:0;padding:0}
      body.page-ficha .ficha-move-list li{display:grid;grid-template-columns:10px 78px minmax(0,1fr) auto;gap:10px;align-items:center;padding:8px 0;border-top:1px solid #efe8dc}
      body.page-ficha .ficha-dot{width:8px;height:8px;border-radius:999px;background:#8a6232;box-shadow:0 0 8px rgba(138,98,50,.55)}
      body.page-ficha .ficha-dot.is-ok{background:#2d6a3e}
      body.page-ficha .ficha-dot.is-warn{background:#b5812d}
      body.page-ficha .ficha-move-list time,body.page-ficha .ficha-move-list i{font:12px/1.3 sans-serif;color:#6d645b;font-style:normal}
      body.page-ficha .ficha-move-list b{display:block;font:13px/1.3 Georgia,serif}
      body.page-ficha .ficha-logo{display:block;width:72px;height:72px;object-fit:contain;background:#fff;border:1px solid var(--line);margin:0 0 8px}
      body.page-ficha .ficha-logo-field,body.page-ficha .ficha-revista{grid-column:1/-1}
      body.page-ficha textarea{width:100%;min-height:120px;padding:8px;border:1px solid #cfc6ba;background:#fff;font:13px/1.4 Georgia,serif}
      body.page-ficha .ficha-check{display:flex;align-items:center;gap:6px;margin-top:8px}
      body.page-ficha .ficha-check input{width:auto;max-width:none}
      body.page-ficha .ficha-plan-change{margin:0 0 14px}
      body.page-ficha .ficha-plan-kicker{margin:0 0 4px;font:11px/1.2 sans-serif;letter-spacing:.12em;text-transform:uppercase;color:#8a6232}
      body.page-ficha .ficha-plan-group{margin:0 0 18px}
      body.page-ficha .ficha-plan-group-title{margin:0 0 8px;font:12px/1.2 sans-serif;letter-spacing:.1em;text-transform:uppercase;color:#6d645b}
      body.page-ficha .ficha-plan-cards{padding-bottom:24px}
      body.page-ficha .ficha-plan-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
      body.page-ficha .ficha-plan-card{--metal:#b5652a;--metal-ink:#e0a26a;position:relative;display:flex;flex-direction:column;gap:6px;padding:14px 14px 12px;border:1px solid color-mix(in srgb,var(--metal) 38%,#efe8dc);background:radial-gradient(120% 70% at 0% 0%,color-mix(in srgb,var(--metal) 14%,transparent) 0%,transparent 58%),#fff;box-shadow:0 0 0 1px color-mix(in srgb,var(--metal) 10%,transparent),0 12px 28px -20px color-mix(in srgb,var(--metal) 70%,transparent);transition:box-shadow .2s ease,transform .2s ease,border-color .2s ease}
      body.page-ficha .ficha-plan-card[data-metal=plata]{--metal:#7d8796;--metal-ink:#b9c1cc}
      body.page-ficha .ficha-plan-card[data-metal=oro]{--metal:#b88a12;--metal-ink:#e5c04c}
      body.page-ficha .ficha-plan-card[data-metal=platino]{--metal:#4f9cc0;--metal-ink:#9ccde3}
      body.page-ficha .ficha-plan-card:hover{transform:translateY(-1px);box-shadow:0 0 0 1px color-mix(in srgb,var(--metal) 32%,transparent),0 16px 34px -16px color-mix(in srgb,var(--metal) 78%,transparent)}
      body.page-ficha .ficha-plan-card.is-on,body.page-ficha .ficha-plan-card.is-glow{border-color:var(--metal);box-shadow:0 0 0 1px var(--metal),0 0 26px -4px color-mix(in srgb,var(--metal) 78%,transparent)}
      body.page-ficha .ficha-plan-card-bar{display:block;height:2px;margin:-14px -14px 10px;background:linear-gradient(90deg,transparent,var(--metal),var(--metal-ink),var(--metal),transparent);box-shadow:0 0 12px color-mix(in srgb,var(--metal) 70%,transparent)}
      body.page-ficha .ficha-plan-card-top{display:flex;align-items:baseline;justify-content:space-between;gap:8px}
      body.page-ficha .ficha-plan-card strong{font:700 22px/1.05 Georgia,serif;background:linear-gradient(100deg,color-mix(in srgb,var(--metal) 72%,#1c1915) 0%,var(--metal) 100%);-webkit-background-clip:text;background-clip:text;color:transparent}
      body.page-ficha .ficha-plan-card-top em{font:11px/1.2 sans-serif;font-style:normal;letter-spacing:.04em;color:var(--metal);border:1px solid color-mix(in srgb,var(--metal) 35%,#efe8dc);padding:2px 7px;border-radius:999px}
      body.page-ficha .ficha-plan-range,body.page-ficha .ficha-plan-gets,body.page-ficha .ficha-plan-unit i,body.page-ficha .ficha-plan-list,body.page-ficha .ficha-plan-row-main i{font:12px/1.3 sans-serif;color:#6d645b;font-style:normal}
      body.page-ficha .ficha-plan-limits{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin-top:4px}
      body.page-ficha .ficha-plan-limits span{display:flex;flex-direction:column;gap:2px;padding:6px 5px;border:1px solid #efe8dc;background:rgba(255,255,255,.72);min-width:0}
      body.page-ficha .ficha-plan-limits i{font:9px/1.15 sans-serif;letter-spacing:.02em;text-transform:uppercase;color:#6d645b;font-style:normal;white-space:nowrap}
      body.page-ficha .ficha-plan-limits b{font:700 13px/1.2 Georgia,serif;color:#1c1915}
      body.page-ficha .ficha-plan-notice{margin:4px 0 0;padding:7px 9px;border:1px solid #b7d7c4;background:#eef8f1;color:#1f6b3a;font:12px/1.3 sans-serif}
      body.page-ficha .ficha-plan-rows{list-style:none;margin:8px 0 0;padding:0;border:1px solid #efe8dc;background:rgba(255,255,255,.78)}
      body.page-ficha .ficha-plan-row{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(160px,.8fr);gap:10px;padding:10px;border-top:1px solid #efe8dc}
      body.page-ficha .ficha-plan-row:first-child{border-top:0}
      body.page-ficha .ficha-plan-row-main{display:flex;align-items:flex-start;gap:8px;margin:0}
      body.page-ficha .ficha-plan-row-main input{width:15px;height:15px;margin:2px 0 0;accent-color:var(--metal)}
      body.page-ficha .ficha-plan-row-main b{display:block;font:600 13px/1.25 Georgia,serif;color:#1c1915}
      body.page-ficha .ficha-plan-row-main i{display:block;margin-top:2px}
      body.page-ficha .ficha-plan-row-side{text-align:right}
      body.page-ficha .ficha-plan-unit{margin:0}
      body.page-ficha .ficha-plan-unit b{font:700 14px/1.2 Georgia,serif;color:#1c1915}
      body.page-ficha .ficha-plan-list{margin:2px 0 0}
      body.page-ficha .ficha-plan-list em{font-style:normal;color:#1f6b3a}
      body.page-ficha .ficha-plan-elsewhere{margin:4px 0 0;font:12px/1.3 sans-serif;color:#9a6b12}
      body.page-ficha .ficha-plan-combo{margin:4px 0 0;font:12px/1.3 sans-serif;color:#1f6b3a}
      body.page-ficha .ficha-plan-stepper{display:flex;align-items:center;justify-content:flex-end;gap:8px;margin-top:6px}
      body.page-ficha .ficha-plan-row-total{font:12px/1.2 sans-serif;color:#1c1915}
      body.page-ficha .ficha-plan-stepbox{display:inline-flex;height:32px;border:1px solid #e4ddd2;background:#fff}
      body.page-ficha .ficha-plan-stepbox input{width:64px;border:0;padding:0 6px;text-align:right;font:13px/1.2 Georgia,serif}
      body.page-ficha .ficha-plan-stepbox span{display:flex;flex-direction:column;width:22px;border-left:1px solid #e4ddd2}
      body.page-ficha .ficha-plan-step{flex:1;border:0;background:transparent;color:#6d645b;cursor:pointer;line-height:1;padding:0}
      body.page-ficha .ficha-plan-card-total{margin:8px 0 0;font:700 16px/1.2 Georgia,serif;color:#1c1915;text-align:right}
      body.page-ficha .ficha-plan-dock{position:relative;z-index:2;display:flex;flex-wrap:wrap;align-items:end;gap:12px;margin:0 0 14px;padding:12px 14px;border:1px solid #efe8dc;background:#fff;box-shadow:0 0 18px rgba(138,98,50,.10)}
      body.page-ficha .ficha-plan-dock-sum{flex:1 1 280px;min-width:0}
      body.page-ficha .ficha-plan-identity{display:inline-flex;padding:3px 9px;border:1px solid #e4ddd2;font:12px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#1c1915}
      body.page-ficha .ficha-plan-identity[data-metal=personalizado]{border-color:#8a6232;color:#8a6232;box-shadow:0 0 12px rgba(138,98,50,.28)}
      body.page-ficha .ficha-plan-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
      body.page-ficha .ficha-plan-chips span{padding:2px 7px;border:1px solid #efe8dc;background:#fbf9f6;font:11px/1.3 sans-serif;color:#1c1915}
      body.page-ficha .ficha-plan-total-live{margin:6px 0 0}
      body.page-ficha .ficha-plan-total-live s{color:#6d645b;margin-right:6px}
      body.page-ficha .ficha-plan-total-live b{font:700 22px/1 Georgia,serif}
      body.page-ficha .ficha-plan-total-live i{font:12px/1.2 sans-serif;color:#6d645b;font-style:normal}
      body.page-ficha .ficha-product-switch{display:flex;flex-wrap:wrap;gap:0;margin:0 0 12px;padding:2px;border:1px solid #efe8dc;background:#fbf9f6;width:max-content;max-width:100%}
      body.page-ficha .ficha-product{display:inline-flex;align-items:center;padding:6px 12px;color:#6d645b;text-decoration:none;font:13px/1.2 Georgia,serif}
      body.page-ficha .ficha-product.on{background:#8a6232;color:#fff;box-shadow:0 0 14px rgba(138,98,50,.42)}
      body.page-ficha .ficha-cycle-switch{display:inline-flex;padding:2px;border:1px solid #efe8dc;background:#fbf9f6;box-shadow:inset 0 0 0 1px rgba(138,98,50,.06)}
      body.page-ficha .ficha-cycle{display:inline-flex;align-items:center;padding:7px 14px;border:0;background:transparent;color:#6d645b;font:13px/1.2 Georgia,serif;cursor:pointer}
      body.page-ficha .ficha-cycle.on{background:#8a6232;color:#fff;box-shadow:0 0 14px rgba(138,98,50,.42)}
      body.page-ficha .ficha-plan-dock label{display:flex;flex-direction:column;gap:4px;margin:0;font:11px/1.2 sans-serif;letter-spacing:.04em;text-transform:uppercase;color:#6d645b}
      body.page-ficha .ficha-plan-dock input,body.page-ficha .ficha-plan-dock select{width:auto;min-width:92px;max-width:180px;padding:6px 8px;border:1px solid #e4ddd2;background:#fff;font:13px/1.3 Georgia,serif}
      body.page-ficha .ficha-plan-apply-btn{margin-left:auto;min-height:34px;padding:8px 16px;border:0;background:linear-gradient(135deg,#c4a46a,#8a6232);color:#fff;font:13px/1.2 sans-serif;letter-spacing:.03em;box-shadow:0 0 16px rgba(138,98,50,.38);cursor:pointer}
      body.page-ficha .ficha-plan-date[hidden],body.page-ficha .ficha-plan-stepper[hidden],body.page-ficha .ficha-plan-elsewhere[hidden],body.page-ficha .ficha-plan-combo[hidden],body.page-ficha .ficha-plan-notice[hidden],body.page-ficha .ficha-plan-card-total[hidden]{display:none}
      body.page-ficha input:not([type=checkbox]):not([type=radio]):not([type=hidden]),body.page-ficha select{box-sizing:border-box;height:36px;min-height:36px;max-width:none;width:100%;padding:0 10px;border:1px solid #cfc6ba;background:#fff;font:13px/1.2 sans-serif}
      body.page-ficha input[type=file]{padding:6px 8px}
      body.page-ficha textarea{box-sizing:border-box;width:100%;min-height:120px;padding:8px 10px}
      body.page-ficha button:not(.wcodex-side-toggle):not(.help-edge),body.page-ficha .btn{box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;min-height:36px;height:36px;padding:0 14px;font:13px/1.2 sans-serif;text-decoration:none}
      body.page-ficha .ficha-plan-step{height:auto;min-height:0;padding:0}
      body.page-ficha .ficha-cycle,body.page-ficha .ficha-product{height:auto;min-height:32px;padding:6px 12px}
      body.page-ficha .ficha-plan-apply-btn{min-height:36px;height:36px;padding:0 16px}
      body.page-ficha .ficha-more summary{box-sizing:border-box;display:inline-flex;align-items:center;min-height:36px;height:36px;padding:0 14px;font:13px/1.2 sans-serif}
      body.page-ficha .ficha-plan-dock input,body.page-ficha .ficha-plan-dock select{width:auto;min-width:120px;max-width:180px;height:36px}
      body.page-ficha .ficha-plan-stepbox input{width:64px;height:32px;min-height:32px;border:0;padding:0 6px;max-width:64px}
      body.page-ficha .form-grid{align-items:end;gap:10px 12px}
      body.page-ficha .form-actions{display:flex;align-items:center;gap:8px;margin:8px 0 0}
      body.page-ficha .ficha-kpis-4{grid-template-columns:repeat(4,minmax(0,1fr))}
      body.page-ficha .ficha-docs-grid,body.page-ficha .ficha-hist-split{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0 0 14px;align-items:stretch}
      body.page-ficha .ficha-docs-card{margin:0;min-width:0}
      body.page-ficha .ficha-docs-card table{margin:8px 0 0}
      body.page-ficha .ficha-docs-card .form-title{margin:0 0 4px}
      body.page-ficha .ficha-docs-foot{margin:12px 0 0}
      body.page-ficha .ficha-corpus{display:flex;flex-direction:column;gap:8px;margin:10px 0 12px}
      body.page-ficha .ficha-corpus-item{display:grid;grid-template-columns:auto minmax(0,1fr);gap:8px;align-items:start;padding:8px 10px;border:1px solid #efe8dc;background:#fbf9f6}
      body.page-ficha .ficha-corpus-item.is-plain{grid-template-columns:minmax(0,1fr)}
      body.page-ficha .ficha-corpus-item details{min-width:0}
      body.page-ficha .ficha-corpus-item summary{cursor:pointer;font:13px/1.3 Georgia,serif}
      body.page-ficha .ficha-corpus-item summary i{font:12px/1.2 sans-serif;color:#6d645b;font-style:normal}
      body.page-ficha .ficha-corpus-body{margin-top:8px;max-height:160px;overflow:auto;white-space:pre-wrap;font:12px/1.4 sans-serif;color:#6d645b}
      body.page-ficha .ficha-check{display:flex;align-items:center;gap:6px;margin:0;min-height:36px}
      body.page-ficha .ficha-accept-ok{padding:10px 12px;border:1px solid #b7d7c4;background:#eef8f1}
      body.page-ficha .ficha-frozen{margin-top:10px}
      body.page-ficha .ficha-time-list{display:flex;flex-direction:column;gap:8px;margin-top:10px;max-height:28rem;overflow:auto}
      body.page-ficha .ficha-time-item{padding:8px 10px;border:1px solid #efe8dc;background:#fbf9f6}
      body.page-ficha .ficha-time-item div{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}
      body.page-ficha .ficha-time-item b{font:13px/1.3 Georgia,serif}
      body.page-ficha .ficha-time-item time,body.page-ficha .ficha-time-item p{margin:4px 0 0;font:12px/1.3 sans-serif;color:#6d645b}
      body.page-ficha .ficha-banner{margin:0 0 12px;padding:10px 12px;border:1px solid #e4ddd2;background:#fff;font:13px/1.35 sans-serif}
      body.page-ficha .ficha-banner span{display:block;margin-top:4px;font:12px/1.3 sans-serif;color:#6d645b}
      body.page-ficha .ficha-banner-warn{border-color:#e0b15a;background:#fff8ea}
      body.page-ficha td.num,body.page-ficha th.num{text-align:right}
      body.page-ficha .ficha-logo-field{grid-column:1/-1}
      body.page-ficha .ficha-logo-drop{box-sizing:border-box;display:flex;align-items:center;justify-content:center;width:240px;min-height:168px;padding:14px;border:2px dashed #cfc6ba;background:#fbf9f6;text-align:center;cursor:pointer;outline:none}
      body.page-ficha .ficha-logo-drop:hover,body.page-ficha .ficha-logo-drop:focus{border-color:#8a6232}
      body.page-ficha .ficha-logo-drop.is-drag{border-color:#8a6232;background:#fff8ea}
      body.page-ficha .ficha-logo-drop p{margin:0;font:13px/1.3 Georgia,serif;color:#1c1915}
      body.page-ficha .ficha-logo-drop span{display:block;margin-top:6px;font:12px/1.3 sans-serif;color:#6d645b}
      body.page-ficha .ficha-logo-drop .ficha-logo{width:88px;height:88px;margin:0 auto 10px}
      body.page-ficha .ficha-logo-actions{display:flex;justify-content:center;gap:8px}
      body.page-ficha .ficha-logo-error{margin:8px 0 0;font:12px/1.3 sans-serif;color:#8a2b2b}
      body.page-ficha .ficha-logo-editor,body.page-ficha .ficha-geo-modal{position:fixed;inset:0;z-index:40;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(28,25,21,.45)}
      body.page-ficha .ficha-logo-editor[hidden],body.page-ficha .ficha-geo-modal[hidden],body.page-ficha [data-logo-empty][hidden],body.page-ficha [data-logo-preview][hidden],body.page-ficha [data-logo-error][hidden],body.page-ficha [data-geo-coords][hidden],body.page-ficha [data-geo-suggestions][hidden],body.page-ficha [data-geo-searching][hidden],body.page-ficha [data-geo-comuna][hidden],body.page-ficha [data-geo-outside][hidden],body.page-ficha [data-geo-missing-key][hidden]{display:none!important}
      body.page-ficha .ficha-logo-editor-card,body.page-ficha .ficha-geo-dialog{position:relative;width:min(420px,100%);background:#fff;border:1px solid #e4ddd2;padding:14px 16px;box-shadow:0 16px 40px rgba(28,25,21,.18)}
      body.page-ficha .ficha-geo-dialog{width:min(640px,100%)}
      body.page-ficha .ficha-logo-stage{margin-top:10px;aspect-ratio:1;overflow:hidden;border:1px solid #e4ddd2;background:#f6f3ee}
      body.page-ficha .ficha-logo-stage canvas{display:block;width:100%;height:100%;cursor:move;touch-action:none}
      body.page-ficha .ficha-logo-editor-actions,body.page-ficha .ficha-geo-foot{display:flex;justify-content:flex-end;gap:8px;margin:12px 0 0}
      body.page-ficha .ficha-geo{grid-column:1/-1}
      body.page-ficha .ficha-geo-row{display:flex;align-items:center;gap:8px}
      body.page-ficha .ficha-geo-row input{flex:1}
      body.page-ficha .ficha-geo-pin{width:36px;min-width:36px;padding:0;font:18px/1 Georgia,serif;color:#8a6232;background:#fff;border:1px solid #cfc6ba}
      body.page-ficha .ficha-geo-city{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px;margin-top:10px}
      body.page-ficha .ficha-geo-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin:0 0 10px}
      body.page-ficha .ficha-geo-search{position:relative;margin:0 0 10px}
      body.page-ficha .ficha-geo-search ul{position:absolute;left:0;right:0;top:100%;z-index:2;margin:4px 0 0;padding:0;list-style:none;max-height:180px;overflow:auto;border:1px solid #e4ddd2;background:#fff}
      body.page-ficha .ficha-geo-search li button{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;width:100%;height:auto;min-height:36px;padding:6px 10px;border:0;background:#fff;text-align:left}
      body.page-ficha .ficha-geo-search li button span{font:13px/1.3 Georgia,serif;color:#1c1915}
      body.page-ficha .ficha-geo-search li button i{font:12px/1.3 sans-serif;color:#6d645b;font-style:normal}
      body.page-ficha .ficha-geo-map{height:288px;border:1px solid #e4ddd2;background:#f6f3ee;z-index:1}
      body.page-ficha .ficha-geo-comuna{margin:4px 0 0;font:12px/1.3 sans-serif;color:#8a6232}
      body.page-ficha .ficha-geo-backdrop{position:absolute;inset:0}
      @media (max-width:860px){body.page-ficha .ficha-kpis,body.page-ficha .ficha-kpis-4,body.page-ficha .ficha-split,body.page-ficha .ficha-docs-grid,body.page-ficha .ficha-hist-split,body.page-ficha .ficha-chips,body.page-ficha .ficha-plan-grid,body.page-ficha .ficha-plan-row,body.page-ficha .ficha-geo-city{grid-template-columns:1fr}body.page-ficha .ficha-logo-drop{width:100%}}
    </style></head><body'.($user ? ' class="page-panel'.($isDashboard ? ' page-dashboard' : '').($here === 'planes' ? ' page-planes' : '').($stageLead !== '' ? ' page-ficha' : '').'"' : '').'>';
    if ($user) {
        echo '<div class="platform-shell">'.platform_shell_sidebar($user, $here).'<div class="platform-stage">';
        echo '<header><strong>'.e($title).'</strong>'.$headerActions.'</header>';
        if ($stageLead !== '') {
            echo $stageLead;
        }
        echo '<main>';
    } else {
        echo '<header><strong>WCODEX</strong></header><main>';
    }
    $hidePageHead = $here === 'documentos' && (string) ($_GET['vista'] ?? '') === '';
    if ($stageLead === '' && !$hidePageHead) {
        echo '<div class="page-head"><div><h1>'.e($title).'</h1>';
        if ($isDashboard && $subtitle !== '') {
            echo '<p class="page-sub">'.e($subtitle).'</p>';
        }
        echo '</div></div>';
    }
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
            redirect_url(consume_intended_url());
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
        $body .= '<section class="dash-table"><h3>'.e($heading).'</h3><table><tr><th>N.º</th><th>Nombre</th><th>Correo</th><th>Ciudad</th><th>Enlace</th></tr>';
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
    $body .= '<table><tr><th>N.º</th><th>Nombre</th><th>Correo</th><th>Ciudad</th></tr>';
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
    $viewCycle = plan_view_cycle();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $form = (string) ($_POST['form'] ?? 'plan_create');
        if ($form === 'plan_edit') {
            $planType = trim((string) ($_POST['plan_type'] ?? 'standard'));
            if (!in_array($planType, ['standard', 'seat', 'module', 'taller'], true)) {
                $planType = 'standard';
            }
            $cycle = (string) ($_POST['billing_cycle'] ?? 'month');
            if (!in_array($cycle, ['month', 'year', 'once'], true)) {
                $cycle = 'month';
            }
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($name !== '') {
                db()->prepare('UPDATE plans SET name = ?, plan_type = ?, duration_days = ?, billing_cycle = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([
                        $name,
                        $planType,
                        ($_POST['duration_days'] ?? '') === '' ? null : (int) $_POST['duration_days'],
                        $cycle,
                        (int) ($_POST['id'] ?? 0),
                    ]);
            }
            redirect_url(plan_page_url($viewCycle));
        }
        if ($form === 'plan_increase') {
            $percent = (float) ($_POST['percent'] ?? 0);
            if ($percent >= 0.1 && $percent <= 100) {
                $factor = 1 + ($percent / 100);
                db()->prepare("UPDATE plans SET price_cents = ROUND(price_cents * ?), price_per_unit_cents = IF(price_per_unit_cents IS NULL, NULL, ROUND(price_per_unit_cents * ?)), updated_at = NOW() WHERE code NOT IN ('arzen-deploy', 'forjatech-deploy')")
                    ->execute([$factor, $factor]);
            }
            redirect_url(plan_page_url($viewCycle));
        }
        $unit = plan_billing_unit((string) ($_POST['billing_unit'] ?? ''));
        $unitPrice = $unit === null ? null : plan_price_per_unit_cents($_POST['price_per_unit'] ?? null);
        if ($unit !== null && ($unitPrice === null || $unitPrice < 1)) {
            redirect_url(plan_page_url($viewCycle));
        }
        $cycle = (string) ($_POST['billing_cycle'] ?? 'month');
        if (!in_array($cycle, ['month', 'year', 'once'], true)) {
            $cycle = 'month';
        }
        $planType = trim((string) ($_POST['plan_type'] ?? 'standard'));
        if (!in_array($planType, ['standard', 'seat', 'module', 'taller'], true)) {
            $planType = 'standard';
        }
        db()->prepare('INSERT INTO plans (product_id, code, name, plan_type, price_cents, currency, duration_days, billing_cycle, billing_unit, price_per_unit_cents, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())')
            ->execute([
                (int) $_POST['product_id'],
                trim((string) $_POST['code']),
                trim((string) $_POST['name']),
                $planType,
                (int) round(((float) $_POST['price']) * 100),
                'COP',
                ($_POST['duration_days'] ?? '') === '' ? null : (int) $_POST['duration_days'],
                $cycle,
                $unit,
                $unitPrice,
            ]);
        redirect_url(plan_page_url($viewCycle));
    }
    $products = db()->query("SELECT id, code, name FROM products ORDER BY FIELD(code, 'zentra', 'centra', 'arzen', 'forjatech'), name")->fetchAll();
    $rows = db()->query("SELECT plans.*, products.code AS product_code, products.name AS product_name FROM plans JOIN products ON products.id = plans.product_id ORDER BY FIELD(products.code, 'zentra', 'centra', 'arzen', 'forjatech'), FIELD(plans.billing_cycle, 'once', 'month', 'year'), plans.name")->fetchAll();
    $byProduct = [];
    foreach ($rows as $row) {
        $byProduct[(int) $row['product_id']][] = $row;
    }
    $body = plan_toolbar_html($viewCycle);
    $body .= '<p class="plan-lead">Zentra: Bronce 1–5 · Plata 6–15 · Oro 16–40 · Platino 41 o más. Arzen y Forjatech: Bronce 1–50 · Plata 50–100 · Oro 100–300 · Platino 500 o más. Use Mensual o Anual para cambiar la vista de todos los productos.</p>';
    $body .= '<div class="plan-groups">';
    foreach ($products as $product) {
        $code = (string) $product['code'];
        $title = $code === 'zentra' || $code === 'centra'
            ? 'Zentra / Centra'
            : product_public_name($code, (string) $product['name']);
        $body .= '<section class="plan-group"><h2>'.e($title).'</h2>';
        if ($code === 'zentra' || $code === 'centra') {
            $body .= zentra_plan_tables_html($viewCycle);
        } else {
            $body .= local_plan_tables_html($code, $byProduct[(int) $product['id']] ?? [], $viewCycle);
        }
        $body .= '</section>';
    }
    $body .= '</div>';
    $body .= plan_edit_dialog_html($rows);
    $body .= plan_increase_dialog_html();
    layout('Planes', $body, $user);
}

function company_ficha_url(int $customerId, string $vista = 'resumen'): string
{
    return '/index.php?p=empresas&ficha='.$customerId.'&vista='.rawurlencode($vista);
}

function customer_row(int $customerId): ?array
{
    $statement = db()->prepare('SELECT * FROM customers WHERE id = ?');
    $statement->execute([$customerId]);
    $row = $statement->fetch();
    if (!$row) {
        return null;
    }
    $user = current_user();
    if ($user && !staff_can_access_customer($user, $customerId)) {
        return null;
    }

    return $row;
}

/** @return list<array<string, mixed>> */
function customer_source_links(int $customerId): array
{
    if (!panel_has_column('source_links', 'customer_id')) {
        return [];
    }
    $statement = db()->prepare('SELECT source_database, source_table, source_key FROM source_links WHERE customer_id = ? ORDER BY id');
    $statement->execute([$customerId]);

    return $statement->fetchAll();
}

function customer_has_centra(int $customerId): bool
{
    foreach (customer_source_links($customerId) as $link) {
        $database = mb_strtolower((string) ($link['source_database'] ?? ''));
        if ($database === 'zentra' || $database === 'centra') {
            return true;
        }
    }
    $statement = db()->prepare(
        "SELECT 1 FROM licenses
         JOIN plans ON plans.id = licenses.plan_id
         JOIN products ON products.id = plans.product_id
         WHERE licenses.customer_id = ? AND products.code IN ('zentra', 'centra')
         LIMIT 1"
    );
    $statement->execute([$customerId]);

    return (bool) $statement->fetchColumn();
}

/** @return list<string> */
function customer_contracted_products(int $customerId): array
{
    $codes = [];
    foreach (customer_source_links($customerId) as $link) {
        $database = mb_strtolower((string) ($link['source_database'] ?? ''));
        if ($database === 'zentra' || $database === 'centra') {
            $codes['zentra'] = true;
        } elseif ($database === 'arzen' || $database === 'napoles') {
            $codes['arzen'] = true;
        } elseif (str_starts_with($database, 'forjatech')) {
            $codes['forjatech'] = true;
        }
    }
    $statement = db()->prepare(
        'SELECT DISTINCT products.code
         FROM licenses
         JOIN plans ON plans.id = licenses.plan_id
         JOIN products ON products.id = plans.product_id
         WHERE licenses.customer_id = ?'
    );
    $statement->execute([$customerId]);
    foreach ($statement->fetchAll() as $row) {
        $code = (string) $row['code'];
        $codes[$code === 'centra' ? 'zentra' : $code] = true;
    }

    return array_keys($codes);
}

function customer_id_for_zentra_company(string $companyId): int
{
    if (!panel_has_column('source_links', 'customer_id')) {
        return 0;
    }
    $statement = db()->prepare(
        "SELECT customer_id FROM source_links
         WHERE source_database IN ('zentra', 'centra') AND source_key = ?
         ORDER BY id LIMIT 1"
    );
    $statement->execute([$companyId]);

    return (int) $statement->fetchColumn();
}

function company_vista_from_zentra_path(string $path): string
{
    if (str_contains($path, '/integrations')) {
        return 'integraciones';
    }
    if (str_contains($path, '/historial')) {
        return 'historial';
    }
    if (str_contains($path, '/expediente')) {
        return 'expediente';
    }
    if (str_contains($path, '/profile')) {
        return 'perfil';
    }

    return 'resumen';
}

function page_company_pagos(array $user): void
{
    $ficha = (int) ($_GET['ficha'] ?? 0);
    $product = (string) ($_GET['producto'] ?? '');
    if ($ficha < 1 || !in_array($product, ['arzen', 'forjatech'], true)) {
        page_platform($user, zentra_console_path_for_page('pagos'));

        return;
    }
    $company = customer_row($ficha);
    $label = company_product_label($product);
    $back = $company ? company_product_url($ficha, $product) : '/index.php?p=empresas';
    $body = '<p class="note">Pagos de '.e($label).' para '.e((string) ($company['trade_name'] ?? $company['legal_name'] ?? 'esta empresa')).'. El expediente de Centra no aplica a este producto.</p>';
    $body .= '<p><a class="dash-link" href="'.e($back).'">Volver al resumen</a></p>';
    $body .= '<table><tr><th>Plan</th><th>Estado</th><th>Inicio</th><th>Fin</th><th>Precio</th></tr>';
    $rows = [];
    if ($company) {
        $statement = db()->prepare(
            'SELECT plans.name, licenses.status, licenses.starts_on, licenses.ends_on, licenses.price_cents
             FROM licenses JOIN plans ON plans.id = licenses.plan_id
             JOIN products ON products.id = plans.product_id
             WHERE licenses.customer_id = ? AND products.code = ?
             ORDER BY licenses.id DESC'
        );
        $statement->execute([$ficha, $product]);
        $rows = $statement->fetchAll();
    }
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e((string) $row['name']).'</td><td>'.e(panel_license_status_label((string) $row['status'])).'</td><td>'.e(panel_date_label((string) $row['starts_on'])).'</td><td>'.e(panel_date_label((string) ($row['ends_on'] ?? ''))).'</td><td>'.e(money((int) $row['price_cents'])).'</td></tr>';
    }
    if ($rows === []) {
        $body .= '<tr><td colspan="5">No hay pagos de '.e($label).' registrados en el panel.</td></tr>';
    }
    $body .= '</table>';
    layout('Pagos · '.$label, $body, $user);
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
        $form = (string) ($_POST['form'] ?? 'perfil');
        $current = $id > 0 ? customer_row($id) : null;
        if ($id > 0 && !$current) {
            redirect_url(platform_url('/admin/companies'));
        }
        if (($form === 'cambiar-plan' || $form === 'ampliar-cupo') && $id > 0) {
            $notice = company_plan_apply($id, $form);
            $fichaId = $id;
            $_GET['vista'] = 'resumen';
            $_GET['producto'] = company_selected_product($id);
            if (str_contains($notice, 'class="ok"')) {
                unset($_GET['accion']);
            } else {
                $_GET['accion'] = $form;
                $_GET['ciclo'] = company_plan_cycle_from_request();
            }
        } elseif ($form === 'ampliar' && $id > 0) {
            $planId = (int) ($_POST['plan_id'] ?? 0);
            $plan = db()->prepare(
                "SELECT plans.id, plans.price_cents, products.code
                 FROM plans JOIN products ON products.id = plans.product_id
                 WHERE plans.id = ? AND plans.is_active = 1 AND plans.code NOT IN ('arzen-deploy', 'forjatech-deploy')"
            );
            $plan->execute([$planId]);
            $planRow = $plan->fetch();
            if (!$planRow) {
                $notice = '<p class="err">Seleccione un plan activo para ampliar.</p>';
            } else {
                db()->prepare('INSERT INTO licenses (customer_id, plan_id, status, starts_on, ends_on, price_cents, currency, white_label_purchased, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
                    ->execute([
                        $id,
                        $planId,
                        'active',
                        date('Y-m-d'),
                        null,
                        (int) $planRow['price_cents'],
                        'COP',
                        0,
                    ]);
                $notice = '<p class="ok">Producto agregado a la empresa.</p>';
            }
            $fichaId = $id;
            $_GET['vista'] = 'resumen';
        } elseif ($form === 'aceptacion' && $id > 0 && $current) {
            $notice = company_acceptance_apply($id);
            $fichaId = $id;
            $_GET['vista'] = 'expediente';
            $_GET['producto'] = company_selected_product($id);
        } elseif ($form === 'ubicacion' && $id > 0 && $current) {
            company_ficha_ensure_schema();
            customer_store($id, [
                'city' => trim((string) ($_POST['city'] ?? '')) ?: null,
                'address' => trim((string) ($_POST['address'] ?? '')) ?: null,
                'department' => trim((string) ($_POST['department'] ?? '')) ?: null,
                'latitude' => company_parse_coord($_POST['latitude'] ?? '', -90, 90),
                'longitude' => company_parse_coord($_POST['longitude'] ?? '', -180, 180),
            ]);
            $pushed = customer_push_linked_products($id);
            $notice = $pushed
                ? '<p class="ok">Ubicación actualizada. Si está enlazada, el producto quedó igual.</p>'
                : '<p class="ok">Ubicación actualizada en el panel. El producto enlazado no recibió el cambio.</p>';
            $fichaId = $id;
            $_GET['vista'] = 'perfil';
        } else {
            $fields = [
                'legal_name' => trim((string) $_POST['legal_name']),
                'trade_name' => trim((string) $_POST['trade_name']) ?: null,
                'tax_id' => trim((string) $_POST['tax_id']) ?: null,
                'contact_name' => trim((string) $_POST['contact_name']),
                'contact_email' => mb_strtolower(trim((string) $_POST['contact_email'])),
                'contact_phone' => trim((string) $_POST['contact_phone']) ?: null,
                'status' => $_POST['status'] ?? ($current['status'] ?? 'prospect'),
            ];
            if ($id > 0) {
                company_ficha_ensure_schema();
                $fields['party_type'] = ($_POST['party_type'] ?? '') === 'natural_person' ? 'natural_person' : 'legal_entity';
                if (company_has_centra_supervisors($id) && isset($_POST['field_sheet_intro'])) {
                    $fields['field_sheet_intro'] = trim((string) $_POST['field_sheet_intro']) ?: null;
                }
                $fields['city'] = trim((string) ($_POST['city'] ?? '')) ?: null;
                $fields['address'] = trim((string) ($_POST['address'] ?? '')) ?: null;
                $fields['department'] = trim((string) ($_POST['department'] ?? '')) ?: null;
                $fields['latitude'] = company_parse_coord($_POST['latitude'] ?? '', -90, 90);
                $fields['longitude'] = company_parse_coord($_POST['longitude'] ?? '', -180, 180);
                customer_store($id, $fields);
                $logoError = company_save_logo($id);
                $pushed = customer_push_linked_products($id);
                company_push_branding($id);
                $notice = $logoError
                    ? '<p class="err">'.e($logoError).'</p>'
                    : ($pushed
                    ? '<p class="ok">Ficha actualizada. Si está enlazada, el producto quedó igual.</p>'
                    : '<p class="ok">Ficha actualizada en el panel. El producto enlazado no recibió el cambio.</p>');
                $fichaId = $id;
                $_GET['vista'] = 'perfil';
            } else {
                $fields['city'] = trim((string) ($_POST['city'] ?? '')) ?: null;
                $fields['address'] = trim((string) ($_POST['address'] ?? '')) ?: null;
                $fields['department'] = trim((string) ($_POST['department'] ?? '')) ?: null;
                customer_store(0, $fields);
                redirect_url(platform_url('/admin/companies'));
            }
        }
    }
    $editId = $fichaId;
    $edit = null;
    if ($editId > 0) {
        $edit = customer_row($editId);
    }
    if (!$edit) {
        if ($editId > 0) {
            staff_require_customer_access($user, $editId);
        }
        redirect_url(platform_url('/admin/companies'));
    }
    $vista = (string) ($_GET['vista'] ?? 'resumen');
    if ($vista === 'ubicacion') {
        $vista = 'perfil';
    }
    if (!in_array($vista, ['resumen', 'perfil', 'expediente', 'historial', 'integraciones'], true)) {
        $vista = 'resumen';
    }
    $value = static fn (string $key): string => e((string) ($edit[$key] ?? ''));
    $id = (int) $edit['id'];
    $product = company_selected_product($id);
    $hasCentra = customer_has_centra($id);
    if ($vista === 'integraciones' && !$hasCentra) {
        $vista = 'resumen';
        $notice .= '<p class="err">Integraciones API solo está disponible si la empresa tiene Centra contratado.</p>';
    }
    $tabs = [
        'resumen' => 'Resumen',
        'perfil' => 'Perfil y ubicación',
        'expediente' => 'Expediente',
        'historial' => 'Historial',
    ];
    if ($hasCentra) {
        $tabs['integraciones'] = 'Integraciones API';
    }
    $nav = '<nav class="ficha-tabs" aria-label="Ficha de empresa">';
    foreach ($tabs as $key => $label) {
        $nav .= '<a class="ficha-tab'.($vista === $key ? ' on' : '').'" href="'.e(company_product_url($id, $product, $key)).'"'.($vista === $key ? ' aria-current="page"' : '').'>'.e($label).'</a>';
    }
    $nav .= '<a class="ficha-tab" href="'.e(company_support_url($id, $product)).'">Soporte</a>';
    $nav .= '</nav>';
    $source = null;
    if (panel_has_column('source_links', 'customer_id')) {
        $link = db()->prepare('SELECT source_database, source_table, source_key FROM source_links WHERE customer_id = ? ORDER BY id LIMIT 1');
        $link->execute([$id]);
        $source = $link->fetch() ?: null;
    }
    if ($vista === 'perfil') {
        company_ficha_ensure_schema();
        $edit = customer_row($id) ?? $edit;
        $body = company_perfil_html($edit, $notice);
    } elseif ($vista === 'expediente') {
        $body = company_expediente_html($id, $notice);
    } elseif ($vista === 'historial') {
        $body = company_historial_html($id, $notice);
    } elseif ($vista === 'integraciones') {
        $apiNotice = $notice;
        if (isset($_SESSION['api_notice'])) {
            $apiNotice .= (string) $_SESSION['api_notice'];
            unset($_SESSION['api_notice']);
        }
        $body = api_integrations_html(
            $user,
            $id,
            $apiNotice,
            company_product_url($id, $product, 'integraciones')
        );
    } else {
        $ampliar = '<div class="ficha-ampliar"><p class="form-title">Ampliar cupo</p>'
            .'<p>Cupo de '.e(company_product_label($product)).'.</p>'
            .'<p class="form-actions"><a class="btn" href="'.e(company_plan_url($id, 'ampliar-cupo', 'mensual', $product)).'">Ampliar cupo</a></p></div>';
        $accion = (string) ($_GET['accion'] ?? '');
        if (in_array($accion, ['cambiar-plan', 'ampliar-cupo'], true)) {
            $body = company_plan_change_html($id, $accion, $notice);
        } else {
            $body = $notice.company_resumen_html($id, $ampliar);
        }
    }
    $body .= '<p class="ficha-back"><a class="dash-link" href="'.e(platform_url('/admin/companies')).'">Volver a Empresas</a></p>';
    layout((string) ($edit['trade_name'] ?: $edit['legal_name']), $body, $user, '', $nav);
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
        if (!staff_can_access_customer($user, (int) $_POST['customer_id'])) {
            $notice = '<p class="err">No tiene acceso a esa empresa.</p>';
        } else {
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
    }
    [$customerSql, $customerParams] = staff_customer_sql($user, 'customers.id');
    $customerStmt = db()->prepare('SELECT id, legal_name FROM customers WHERE 1 = 1'.$customerSql.' ORDER BY legal_name');
    $customerStmt->execute($customerParams);
    $customers = $customerStmt->fetchAll();
    $plans = db()->query("SELECT plans.id, plans.name, products.name AS product_name FROM plans JOIN products ON products.id = plans.product_id WHERE plans.is_active = 1 AND plans.code NOT IN ('arzen-deploy', 'forjatech-deploy') ORDER BY products.name")->fetchAll();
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
        $ends = trim((string) ($workshop['ends'] ?? ''));
        $rowsHtml .= '<tr><td>'.e((string) $workshop['name']).'</td><td>'.e((string) $workshop['host']).'</td><td>'.e(panel_plan_code_label((string) $workshop['plan'])).'</td><td>'.e(panel_license_status_label((string) $workshop['status'])).'</td><td>'.e($ends !== '' ? panel_date_label($ends) : 'abierta').'</td></tr>';
    }
    if ($rowsHtml === '') {
        $rowsHtml = '<tr><td colspan="5">'.e((string) ($workshops['error'] ?? 'Todavía no hay talleres.')).'</td></tr>';
    }
    $body = $notice.'<p class="note">Forjatech se abre en https://forjatech.wcodex.cloud. El subdominio cambia solo cuando el cliente compra marca blanca: queda en {subdominio}.forjatech.wcodex.cloud.</p>'
        .'<table><tr><th>Taller</th><th>Dominio</th><th>Plan</th><th>Estado</th><th>Vence</th></tr>'.$rowsHtml.'</table>'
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
    $licenseStmt = db()->prepare('SELECT customers.legal_name, plans.name AS plan_name, licenses.status, licenses.starts_on, licenses.ends_on, licenses.price_cents, licenses.white_label_purchased FROM licenses JOIN customers ON customers.id = licenses.customer_id JOIN plans ON plans.id = licenses.plan_id WHERE 1 = 1'.$customerSql.' ORDER BY licenses.id DESC');
    $licenseStmt->execute($customerParams);
    $rows = $licenseStmt->fetchAll();
    $body .= '<table><tr><th>Empresa</th><th>Plan</th><th>Estado</th><th>Vigencia</th><th>Precio</th><th>Marca blanca</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['legal_name']).'</td><td>'.e($row['plan_name']).'</td><td>'.e(panel_license_status_label((string) $row['status'])).'</td><td>'.e(panel_date_label((string) $row['starts_on'])).' — '.e(($row['ends_on'] ?? '') !== '' && $row['ends_on'] !== null ? panel_date_label((string) $row['ends_on']) : 'abierta').'</td><td>'.money((int) $row['price_cents']).'</td><td>'.((int) $row['white_label_purchased'] === 1 ? 'Sí' : 'No').'</td></tr>';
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
            if ($code === false || $customerExists->fetchColumn() === false || !staff_can_access_customer($user, $customerId)) {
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
    [$customerSql, $customerParams] = staff_customer_sql($user, 'customers.id');
    $customerStmt = db()->prepare('SELECT id, legal_name FROM customers WHERE 1 = 1'.$customerSql.' ORDER BY legal_name');
    $customerStmt->execute($customerParams);
    $customers = $customerStmt->fetchAll();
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
    $subStmt = db()->prepare('SELECT subdomains.label, subdomains.hostname, subdomains.presentation, subdomains.brand_name, products.code AS product_code, products.name AS product_name, customers.legal_name FROM subdomains JOIN products ON products.id = subdomains.product_id JOIN customers ON customers.id = subdomains.customer_id WHERE 1 = 1'.$customerSql.' ORDER BY subdomains.label');
    $subStmt->execute($customerParams);
    $rows = $subStmt->fetchAll();
    $body .= '<table><tr><th>Dominio</th><th>Producto</th><th>Empresa</th><th>Presentación</th><th>Marca</th></tr>';
    foreach ($rows as $row) {
        $body .= '<tr><td>'.e($row['hostname']).'</td><td>'.e(product_public_name((string) $row['product_code'], (string) $row['product_name'])).'</td><td>'.e($row['legal_name']).'</td><td>'.e(panel_presentation_label((string) $row['presentation'])).'</td><td>'.e($row['brand_name']).'</td></tr>';
    }
    $body .= '</table>';
    layout('Subdominios', $body, $user);
}

require __DIR__.'/landing-carousel.php';
require __DIR__.'/landing.php';
require __DIR__.'/public-plans.php';
require __DIR__.'/help.php';
require __DIR__.'/support.php';
require_once __DIR__.'/installations.php';
require __DIR__.'/sync.php';
require __DIR__.'/staff-users.php';
require __DIR__.'/company-ficha.php';
require __DIR__.'/company-plan.php';
require __DIR__.'/company-docs.php';
require __DIR__.'/apis.php';
require __DIR__.'/documentos.php';
require __DIR__.'/zentra.php';
require __DIR__.'/comercial.php';
require __DIR__.'/zentra-console.php';

$https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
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
if ($page === 'planes-producto') {
    page_public_product_plans((string) ($_GET['producto'] ?? ''));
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
if ($page === 'session-ping') {
    if (!current_user()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        exit('{"message":"La sesión expiró. Inicia sesión nuevamente."}');
    }
    http_response_code(204);
    exit;
}
if ($page === 'sync-ficha') {
    page_sync_ficha();
}
if ($page === 'api-solicitud') {
    page_api_solicitud();
}
if ($page === 'empresa-logo') {
    page_company_logo();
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
    'usuarios' => page_personal($user),
    'licencias' => page_licencias($user),
    'subdominios' => page_subdominios($user),
    'soporte' => page_soporte($user),
    'zentra' => page_platform($user, (string) ($_GET['path'] ?? '/admin/dashboard')),
    'empresas' => ((int) ($_GET['ficha'] ?? 0) > 0 || $_SERVER['REQUEST_METHOD'] === 'POST')
        ? page_clientes($user)
        : page_platform($user, zentra_console_path_for_page('empresas')),
    'catalogos' => page_platform($user, zentra_console_path_for_page('catalogos')),
    'comercial' => page_comercial_wcodex($user),
    'pagos' => page_company_pagos($user),
    'apis' => page_apis($user),
    'documentos' => page_documentos_wcodex($user),
    'ajustes' => page_ajustes($user),
    'personal' => page_personal($user),
    'arzen' => page_producto($user, 'arzen'),
    'napoles' => page_producto($user, 'napoles'),
    'forjatech' => page_producto($user, 'forjatech'),
    'enlace' => page_link($user),
    default => redirect('dashboard'),
};
