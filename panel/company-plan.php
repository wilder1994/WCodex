<?php

declare(strict_types=1);

function company_plan_ensure_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    db()->exec(
        'CREATE TABLE IF NOT EXISTS company_plan_state (
          customer_id int unsigned NOT NULL,
          product_code varchar(32) NOT NULL,
          plan_key varchar(64) NOT NULL,
          metal varchar(20) NOT NULL,
          quantity int NOT NULL,
          billing_cycle varchar(16) NOT NULL,
          price_cents int NOT NULL,
          starts_on date NULL,
          ends_on date NULL,
          scheduled_plan_key varchar(64) NULL,
          scheduled_metal varchar(20) NULL,
          scheduled_quantity int NULL,
          scheduled_cycle varchar(16) NULL,
          scheduled_price_cents int NULL,
          scheduled_on date NULL,
          scheduled_when varchar(20) NULL,
          seats_json text NULL,
          scheduled_seats_json text NULL,
          updated_at datetime NOT NULL,
          PRIMARY KEY (customer_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    db()->exec(
        'CREATE TABLE IF NOT EXISTS company_plan_changes (
          id int unsigned NOT NULL AUTO_INCREMENT,
          customer_id int unsigned NOT NULL,
          action varchar(32) NOT NULL,
          product_code varchar(32) NOT NULL,
          plan_key varchar(64) NOT NULL,
          metal varchar(20) NOT NULL,
          quantity int NOT NULL,
          billing_cycle varchar(16) NOT NULL,
          price_cents int NOT NULL,
          apply_when varchar(20) NOT NULL,
          effective_on date NOT NULL,
          applied tinyint(1) NOT NULL,
          seats_json text NULL,
          created_at datetime NOT NULL,
          PRIMARY KEY (id),
          KEY company_plan_changes_customer (customer_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    company_plan_ensure_column('company_plan_state', 'seats_json', 'text NULL');
    company_plan_ensure_column('company_plan_state', 'scheduled_seats_json', 'text NULL');
    company_plan_ensure_column('company_plan_changes', 'seats_json', 'text NULL');
    $ready = true;
}

function company_plan_ensure_column(string $table, string $column, string $definition): void
{
    $statement = db()->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $statement->execute([$table, $column]);
    if ((int) $statement->fetchColumn() === 0) {
        db()->exec('ALTER TABLE '.$table.' ADD COLUMN '.$column.' '.$definition);
    }
}

/** @return list<string> */
function company_product_codes(): array
{
    return ['zentra', 'arzen', 'forjatech'];
}

function company_product_label(string $code): string
{
    return ['zentra' => 'Centra', 'arzen' => 'Arzen', 'forjatech' => 'Forjatech'][$code] ?? $code;
}

/** @return list<string> */
function company_product_seat_keys(string $product): array
{
    return match ($product) {
        'zentra' => ['access', 'hardware', 'supervision', 'indexing', 'observatory'],
        'arzen' => ['arzen'],
        'forjatech' => ['forjatech_standard', 'forjatech_taller'],
        default => [],
    };
}

function company_selected_product(int $customerId): string
{
    $contracted = customer_contracted_products($customerId);
    $requested = (string) ($_GET['producto'] ?? $_POST['producto'] ?? '');
    if (in_array($requested, $contracted, true)) {
        return $requested;
    }

    return $contracted[0] ?? 'zentra';
}

function company_product_url(int $customerId, string $product, string $vista = 'resumen', string $accion = '', string $cycle = ''): string
{
    $url = '/index.php?p=empresas&ficha='.$customerId.'&vista='.rawurlencode($vista).'&producto='.rawurlencode($product);
    if ($accion !== '') {
        $url .= '&accion='.rawurlencode($accion);
    }
    if ($cycle !== '') {
        $url .= '&ciclo='.rawurlencode($cycle);
    }

    return $url;
}

function company_plan_url(int $customerId, string $accion, string $cycle = 'mensual', string $product = ''): string
{
    if ($product === '') {
        $product = company_selected_product($customerId);
    }

    return company_product_url($customerId, $product, 'resumen', $accion, $cycle);
}

function company_plan_cycle_from_request(): string
{
    $cycle = (string) ($_GET['ciclo'] ?? $_POST['ciclo'] ?? 'mensual');

    return $cycle === 'anual' ? 'anual' : 'mensual';
}

/** @return array<string, mixed>|null */
function company_plan_state(int $customerId): ?array
{
    company_plan_ensure_schema();
    $statement = db()->prepare('SELECT * FROM company_plan_state WHERE customer_id = ?');
    $statement->execute([$customerId]);
    $row = $statement->fetch();

    return $row ?: null;
}

function company_plan_period_end(int $customerId, string $product = ''): ?string
{
    $product = $product !== '' ? $product : company_selected_product($customerId);
    $state = company_plan_state($customerId);
    if ($state && (string) ($state['product_code'] ?? '') === $product && !empty($state['ends_on'])) {
        return (string) $state['ends_on'];
    }
    if ($product === 'zentra') {
        $zentra = company_zentra_row($customerId);
        if ($zentra && !empty($zentra['package_ends_at'])) {
            return date('Y-m-d', strtotime((string) $zentra['package_ends_at']));
        }
    }
    $codes = $product === 'zentra' ? ['zentra', 'centra'] : [$product];
    $placeholders = implode(',', array_fill(0, count($codes), '?'));
    $license = db()->prepare(
        'SELECT licenses.ends_on FROM licenses
         JOIN plans ON plans.id = licenses.plan_id
         JOIN products ON products.id = plans.product_id
         WHERE licenses.customer_id = ? AND licenses.ends_on IS NOT NULL
           AND products.code IN ('.$placeholders.')
         ORDER BY licenses.id DESC LIMIT 1'
    );
    $license->execute(array_merge([$customerId], $codes));
    $ends = $license->fetchColumn();

    return is_string($ends) && $ends !== '' ? $ends : null;
}

/** @return list<string> */
function company_plan_seat_keys(): array
{
    return ['access', 'hardware', 'supervision', 'indexing', 'observatory', 'arzen', 'forjatech_standard', 'forjatech_taller'];
}

/** @return array<string, int> */
function company_plan_empty_seats(): array
{
    $seats = [];
    foreach (company_plan_seat_keys() as $key) {
        $seats[$key] = 0;
    }

    return $seats;
}

/** @param array<string, mixed>|null $raw
 *  @return array<string, int>
 */
function company_plan_normalize_seats(?array $raw): array
{
    $seats = company_plan_empty_seats();
    if ($raw === null) {
        return $seats;
    }
    foreach (company_plan_seat_keys() as $key) {
        $max = $key === 'indexing' ? 100000 : 10000;
        $seats[$key] = min($max, max(0, (int) ($raw[$key] ?? 0)));
    }

    return $seats;
}

/** @return array<string, int> */
function company_plan_seats_from_json(?string $json): array
{
    if ($json === null || $json === '') {
        return company_plan_empty_seats();
    }
    $decoded = json_decode($json, true);

    return company_plan_normalize_seats(is_array($decoded) ? $decoded : null);
}

/** @return array<string, int> */
function company_plan_current_seats(int $customerId): array
{
    $state = company_plan_state($customerId);
    if ($state && !empty($state['seats_json'])) {
        return company_plan_seats_from_json((string) $state['seats_json']);
    }
    $seats = company_plan_empty_seats();
    $zentra = company_zentra_row($customerId);
    if ($zentra !== null) {
        $seats['access'] = (int) ($zentra['package_manual_seats'] ?? $zentra['max_clients'] ?? 0);
        $seats['hardware'] = (int) ($zentra['package_hardware_seats'] ?? 0);
        $seats['supervision'] = (int) (($zentra['max_supervision_clients'] ?? 0) ?: ($zentra['supervision_package_size'] ?? 0));
        $seats['indexing'] = (int) ($zentra['indexing_seats'] ?? 0);
        $seats['observatory'] = (int) ($zentra['observatory_seats'] ?? 0);
    }
    $contracted = customer_contracted_products($customerId);
    if (in_array('arzen', $contracted, true)) {
        try {
            $seats['arzen'] = max(1, (int) product_reader()->query('SELECT COUNT(*) FROM arzen.weapons')->fetchColumn());
        } catch (Throwable) {
            $seats['arzen'] = 1;
        }
    }
    if ($state && (string) $state['product_code'] === 'arzen' && (int) $state['quantity'] > 0) {
        $seats['arzen'] = (int) $state['quantity'];
    }
    if ($state && (string) $state['product_code'] === 'forjatech' && (int) $state['quantity'] > 0) {
        $seats['forjatech_standard'] = (int) $state['quantity'];
    }

    return $seats;
}

/** @return array<string, int> */
function company_plan_seats_from_request(): array
{
    $raw = [];
    foreach (company_plan_seat_keys() as $key) {
        $raw[$key] = $_POST['seats'][$key] ?? 0;
    }

    return company_plan_normalize_seats($raw);
}

function company_plan_centra_metal(int $qty, string $product): ?string
{
    if ($qty < 1) {
        return null;
    }
    if ($product === 'indexing') {
        return match (true) {
            $qty <= 1000 => 'bronce',
            $qty <= 2000 => 'plata',
            $qty <= 3000 => 'oro',
            default => 'platino',
        };
    }

    return match (true) {
        $qty <= 5 => 'bronce',
        $qty <= 15 => 'plata',
        $qty <= 40 => 'oro',
        default => 'platino',
    };
}

function company_plan_local_metal(int $qty): ?string
{
    if ($qty < 1) {
        return null;
    }

    return match (true) {
        $qty >= 500 => 'platino',
        $qty >= 100 => 'oro',
        $qty >= 50 => 'plata',
        default => 'bronce',
    };
}

function company_plan_row_metal(array $seats, string $row): ?string
{
    if ($row === 'access' || $row === 'hardware') {
        return company_plan_centra_metal(($seats['access'] ?? 0) + ($seats['hardware'] ?? 0), 'access');
    }
    if (in_array($row, ['supervision', 'indexing', 'observatory'], true)) {
        return company_plan_centra_metal((int) ($seats[$row] ?? 0), $row);
    }

    return company_plan_local_metal((int) ($seats[$row] ?? 0));
}

/** @return array{key: ?string, label: string} */
function company_plan_identity(array $seats): array
{
    $metals = [];
    foreach (company_plan_seat_keys() as $row) {
        if ((int) ($seats[$row] ?? 0) < 1) {
            continue;
        }
        $metal = company_plan_row_metal($seats, $row);
        if ($metal !== null) {
            $metals[$metal] = $metal;
        }
    }
    $unique = array_values($metals);
    if ($unique === []) {
        return ['key' => null, 'label' => 'Sin productos'];
    }
    if (count($unique) > 1) {
        return ['key' => 'personalizado', 'label' => 'Personalizado'];
    }
    $labels = ['bronce' => 'Bronce', 'plata' => 'Plata', 'oro' => 'Oro', 'platino' => 'Platino'];

    return ['key' => $unique[0], 'label' => $labels[$unique[0]] ?? $unique[0]];
}

function company_plan_primary_quantity(array $seats): int
{
    return max(
        ($seats['access'] ?? 0) + ($seats['hardware'] ?? 0),
        $seats['supervision'] ?? 0,
        $seats['observatory'] ?? 0,
        $seats['arzen'] ?? 0,
        $seats['forjatech_standard'] ?? 0,
        $seats['forjatech_taller'] ?? 0,
        $seats['indexing'] ?? 0
    );
}

function company_plan_primary_product(array $seats): string
{
    if ((($seats['access'] ?? 0) + ($seats['hardware'] ?? 0) + ($seats['supervision'] ?? 0) + ($seats['indexing'] ?? 0) + ($seats['observatory'] ?? 0)) > 0) {
        return 'zentra';
    }
    if (($seats['arzen'] ?? 0) > 0) {
        return 'arzen';
    }
    if ((($seats['forjatech_standard'] ?? 0) + ($seats['forjatech_taller'] ?? 0)) > 0) {
        return 'forjatech';
    }

    return 'zentra';
}

/**
 * @return array{amount: float, monthly: float, list: float, lines: list<array<string, mixed>>}
 */
function company_plan_quote(array $seats, string $cycle): array
{
    $catalog = zentra_pricing_catalog();
    $units = is_array($catalog['units'] ?? null) ? $catalog['units'] : [];
    $discounts = is_array($catalog['discounts'] ?? null) ? $catalog['discounts'] : [];
    $comboPct = (float) ($catalog['combo_discount'] ?? 0.30);
    $defs = plan_metal_defs();
    $lines = [];
    $centra = [
        'access' => ($seats['access'] ?? 0) + ($seats['hardware'] ?? 0),
        'supervision' => $seats['supervision'] ?? 0,
        'indexing' => $seats['indexing'] ?? 0,
        'observatory' => $seats['observatory'] ?? 0,
    ];
    foreach ($centra as $product => $qty) {
        if ($qty < 1) {
            continue;
        }
        $metal = company_plan_centra_metal($qty, $product) ?? 'bronce';
        $discount = (float) ($discounts[$product][$metal] ?? $defs[$metal]['discount']);
        $list = $product === 'access'
            ? (($seats['access'] ?? 0) * (float) ($units['access'] ?? 80000) + ($seats['hardware'] ?? 0) * (float) ($units['access_hardware'] ?? 150000))
            : $qty * (float) ($units[$product] ?? 0);
        $plan = round($list * (1 - $discount), 2);
        $lines[] = [
            'key' => $product,
            'qty' => $qty,
            'metal' => $metal,
            'list' => $list,
            'plan' => $plan,
            'combo' => false,
            'monthly' => 0.0,
        ];
    }
    usort($lines, static fn (array $a, array $b): int => $b['plan'] <=> $a['plan']);
    foreach ($lines as $index => $line) {
        $lines[$index]['combo'] = $index > 0 && $comboPct > 0;
        $lines[$index]['monthly'] = $index === 0 ? $line['plan'] : round($line['plan'] * (1 - $comboPct), 2);
    }
    $localDefs = plan_local_metal_defs();
    $localPlans = db()->query(
        "SELECT plans.*, products.code AS product_code
         FROM plans JOIN products ON products.id = plans.product_id
         WHERE plans.is_active = 1 AND products.code IN ('arzen', 'forjatech')"
    )->fetchAll();
    $byProduct = [];
    foreach ($localPlans as $plan) {
        $byProduct[(string) $plan['product_code']][] = $plan;
    }
    foreach (['arzen' => 'arma', 'forjatech_standard' => 'standard', 'forjatech_taller' => 'taller'] as $row => $needle) {
        $qty = (int) ($seats[$row] ?? 0);
        if ($qty < 1) {
            continue;
        }
        $metal = company_plan_local_metal($qty) ?? 'bronce';
        $productCode = $row === 'arzen' ? 'arzen' : 'forjatech';
        $source = local_plan_unit_price($byProduct[$productCode] ?? [], 'mensual', $needle);
        $unit = (float) ($source['unit_pesos'] ?? 0) * (1 - (float) $localDefs[$metal]['discount']);
        $monthly = round($unit * $qty, 2);
        $lines[] = [
            'key' => $row,
            'qty' => $qty,
            'metal' => $metal,
            'list' => $monthly,
            'plan' => $monthly,
            'combo' => false,
            'monthly' => $monthly,
        ];
    }
    $monthly = 0.0;
    $list = 0.0;
    foreach ($lines as $line) {
        $monthly += (float) $line['monthly'];
        $list += (float) $line['list'];
    }
    $amount = $cycle === 'anual' ? round($monthly * 12 * 0.83, 2) : $monthly;

    return ['amount' => $amount, 'monthly' => $monthly, 'list' => $list, 'lines' => $lines];
}

function company_plan_license_id(string $productCode, string $cycle): ?int
{
    $cycleDb = $cycle === 'anual' ? 'year' : 'month';
    $needle = $productCode === 'arzen' ? 'arma' : ($productCode === 'forjatech' ? 'standard' : '');
    if ($needle === '') {
        return null;
    }
    $statement = db()->prepare(
        "SELECT plans.id FROM plans JOIN products ON products.id = plans.product_id
         WHERE products.code = ? AND plans.is_active = 1 AND plans.billing_cycle = ?
           AND plans.code LIKE ? AND plans.code NOT IN ('arzen-deploy', 'forjatech-deploy')
         ORDER BY plans.id LIMIT 1"
    );
    $statement->execute([$productCode, $cycleDb, '%'.$needle.'%']);
    $id = $statement->fetchColumn();

    return $id ? (int) $id : null;
}

function company_plan_apply(int $customerId, string $action): string
{
    company_plan_ensure_schema();
    $cycle = company_plan_cycle_from_request();
    $product = company_selected_product($customerId);
    $posted = company_plan_seats_from_request();
    $seats = company_plan_current_seats($customerId);
    foreach (company_product_seat_keys($product) as $key) {
        $seats[$key] = $posted[$key] ?? 0;
    }
    $scoped = $seats;
    foreach (company_plan_seat_keys() as $key) {
        if (!in_array($key, company_product_seat_keys($product), true)) {
            $scoped[$key] = 0;
        }
    }
    $identity = company_plan_identity($scoped);
    if ($identity['key'] === null) {
        return '<p class="err">Marque al menos un producto y ajuste su cantidad.</p>';
    }
    $when = (string) ($_POST['apply_when'] ?? '');
    if (!in_array($when, ['now', 'on_date', 'period_end'], true)) {
        return '<p class="err">Indique cuándo aplicar el plan.</p>';
    }
    $periodEnd = company_plan_period_end($customerId, company_selected_product($customerId));
    $effective = date('Y-m-d');
    if ($when === 'on_date') {
        $effective = trim((string) ($_POST['effective_on'] ?? ''));
        if ($effective === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effective) || $effective < date('Y-m-d')) {
            return '<p class="err">Elija una fecha de aplicación igual o posterior a hoy.</p>';
        }
    } elseif ($when === 'period_end') {
        if ($periodEnd === null) {
            return '<p class="err">Esta empresa no tiene fecha de corte para aplicar al renovar.</p>';
        }
        $effective = $periodEnd;
    }
    $quote = company_plan_quote($scoped, $cycle);
    $priceCents = (int) round($quote['amount'] * 100);
    $quantity = company_plan_primary_quantity($scoped);
    $planKey = (string) $identity['key'];
    $metalLabel = (string) $identity['label'];
    $seatsJson = json_encode($seats, JSON_UNESCAPED_UNICODE);
    $applied = $when === 'now' || $effective <= date('Y-m-d');
    $endsOn = $cycle === 'anual'
        ? date('Y-m-d', strtotime($effective.' +1 year'))
        : date('Y-m-d', strtotime($effective.' +1 month'));
    $current = company_plan_state($customerId);
    if ($applied) {
        db()->prepare(
            'INSERT INTO company_plan_state
             (customer_id, product_code, plan_key, metal, quantity, billing_cycle, price_cents, starts_on, ends_on, seats_json, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE product_code = VALUES(product_code), plan_key = VALUES(plan_key), metal = VALUES(metal),
               quantity = VALUES(quantity), billing_cycle = VALUES(billing_cycle), price_cents = VALUES(price_cents),
               starts_on = VALUES(starts_on), ends_on = VALUES(ends_on), seats_json = VALUES(seats_json),
               scheduled_plan_key = NULL, scheduled_metal = NULL, scheduled_quantity = NULL, scheduled_cycle = NULL,
               scheduled_price_cents = NULL, scheduled_on = NULL, scheduled_when = NULL, scheduled_seats_json = NULL, updated_at = NOW()'
        )->execute([
            $customerId, $product, $planKey, $metalLabel, $quantity, $cycle, $priceCents, $effective, $endsOn, $seatsJson,
        ]);
        $licensePlanId = company_plan_license_id($product, $cycle);
        if ($licensePlanId !== null) {
            $existing = db()->prepare('SELECT id FROM licenses WHERE customer_id = ? ORDER BY id DESC LIMIT 1');
            $existing->execute([$customerId]);
            $licenseId = $existing->fetchColumn();
            if ($licenseId) {
                db()->prepare('UPDATE licenses SET plan_id = ?, status = ?, starts_on = ?, ends_on = ?, price_cents = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$licensePlanId, 'active', $effective, $endsOn, $priceCents, (int) $licenseId]);
            } else {
                db()->prepare('INSERT INTO licenses (customer_id, plan_id, status, starts_on, ends_on, price_cents, currency, white_label_purchased, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
                    ->execute([$customerId, $licensePlanId, 'active', $effective, $endsOn, $priceCents, 'COP', 0]);
            }
        }
    } else {
        if ($current === null) {
            db()->prepare(
                'INSERT INTO company_plan_state
                 (customer_id, product_code, plan_key, metal, quantity, billing_cycle, price_cents, starts_on, ends_on,
                  scheduled_plan_key, scheduled_metal, scheduled_quantity, scheduled_cycle, scheduled_price_cents, scheduled_on, scheduled_when, scheduled_seats_json, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            )->execute([
                $customerId, $product, '', 'Sin plan', 0, $cycle, 0, date('Y-m-d'), $periodEnd,
                $planKey, $metalLabel, $quantity, $cycle, $priceCents, $effective, $when, $seatsJson,
            ]);
        } else {
            db()->prepare(
                'UPDATE company_plan_state SET scheduled_plan_key = ?, scheduled_metal = ?, scheduled_quantity = ?,
                 scheduled_cycle = ?, scheduled_price_cents = ?, scheduled_on = ?, scheduled_when = ?, scheduled_seats_json = ?, updated_at = NOW()
                 WHERE customer_id = ?'
            )->execute([
                $planKey, $metalLabel, $quantity, $cycle, $priceCents, $effective, $when, $seatsJson, $customerId,
            ]);
        }
    }
    db()->prepare(
        'INSERT INTO company_plan_changes
         (customer_id, action, product_code, plan_key, metal, quantity, billing_cycle, price_cents, apply_when, effective_on, applied, seats_json, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    )->execute([
        $customerId, $action, $product, $planKey, $metalLabel, $quantity, $cycle, $priceCents, $when, $effective, $applied ? 1 : 0, $seatsJson,
    ]);
    $whenLabel = date('d/m/Y', strtotime($effective));
    $verb = $action === 'ampliar-cupo' ? 'Cupo' : 'Plan';

    return $applied
        ? '<p class="ok">'.$verb.' aplicado. '.e($metalLabel).' rige desde el '.$whenLabel.'.</p>'
        : '<p class="ok">'.$verb.' programado. '.e($metalLabel).' aplica el '.$whenLabel.'.</p>';
}

/** @param array<string, mixed> $data */
function company_plan_overlay(int $customerId, array $data, string $product = ''): array
{
    if ($product === '') {
        $product = company_selected_product($customerId);
    }
    $allowed = company_product_seat_keys($product);
    $state = company_plan_state($customerId);
    if ($state === null) {
        return $data;
    }
    if ((string) $state['metal'] === 'Sin plan' && (int) $state['price_cents'] === 0) {
        if (!empty($state['scheduled_on'])) {
            array_unshift($data['movements'], [
                'date' => (string) $state['scheduled_on'],
                'title' => 'Plan programado',
                'detail' => (string) ($state['scheduled_metal'] ?? '').' · '.number_format((int) ($state['scheduled_quantity'] ?? 0), 0, ',', '.'),
                'amount' => ((int) ($state['scheduled_price_cents'] ?? 0)) / 100,
                'previous' => null,
                'tone' => 'warn',
            ]);
        }

        return $data;
    }
    $seats = company_plan_seats_from_json(isset($state['seats_json']) ? (string) $state['seats_json'] : null);
    $products = [];
    $labels = [
        'access' => ['Accesos', 'instalaciones'],
        'hardware' => ['Accesos con hardware', 'instalaciones'],
        'supervision' => ['Supervisión', 'puestos'],
        'indexing' => ['Indexación', 'empleados'],
        'observatory' => ['Observatorio', 'instalaciones'],
        'arzen' => ['Armas', 'armas'],
        'forjatech_standard' => ['Talleres estándar', 'talleres'],
        'forjatech_taller' => ['Talleres', 'talleres'],
    ];
    $touches = (string) $state['product_code'] === $product;
    foreach ($labels as $key => [$label, $unit]) {
        if (!in_array($key, $allowed, true) || ($seats[$key] ?? 0) < 1) {
            continue;
        }
        $touches = true;
        $metal = company_plan_row_metal($seats, $key);
        $metalLabel = ['bronce' => 'Bronce', 'plata' => 'Plata', 'oro' => 'Oro', 'platino' => 'Platino'][$metal ?? ''] ?? (string) $state['metal'];
        $products[] = ['key' => $key, 'label' => $label, 'metal' => $metalLabel, 'qty' => (int) $seats[$key], 'unit' => $unit];
    }
    if ($products === [] && (string) $state['product_code'] === $product) {
        $fallback = $labels[$allowed[0] ?? ''] ?? [company_product_label($product), $product === 'arzen' ? 'armas' : ($product === 'forjatech' ? 'talleres' : 'instalaciones')];
        $products[] = ['key' => $allowed[0] ?? $product, 'label' => $fallback[0], 'metal' => (string) $state['metal'], 'qty' => (int) $state['quantity'], 'unit' => $fallback[1]];
        $touches = true;
    }
    if (!$touches) {
        return $data;
    }
    $annual = (string) $state['billing_cycle'] === 'anual';
    $data['plan'] = (string) $state['metal'];
    $data['cost'] = money((int) $state['price_cents']);
    $data['cycle'] = $annual ? '/ año' : '/ mes';
    $data['cycle_label'] = $annual ? 'Anual' : 'Mensual';
    if (!empty($state['starts_on']) || !empty($state['ends_on'])) {
        $data['period'] = 'vigencia '.(!empty($state['starts_on']) ? date('d/m/Y', strtotime((string) $state['starts_on'])) : '—')
            .' → '.(!empty($state['ends_on']) ? date('d/m/Y', strtotime((string) $state['ends_on'])) : '—');
    }
    if (!empty($state['ends_on'])) {
        $data['renewal_date'] = date('d/m/Y', strtotime((string) $state['ends_on']));
        $data['renewal_days'] = (int) floor((strtotime((string) $state['ends_on']) - strtotime(date('Y-m-d'))) / 86400);
        $data['up_to_date'] = strtotime((string) $state['ends_on']) > time();
    }
    if ($products !== []) {
        $data['products'] = $products;
        $cap = 0;
        foreach ($products as $row) {
            $cap = max($cap, (int) $row['qty']);
        }
        $data['install_cap'] = $cap > 0 ? $cap : (int) $state['quantity'];
    }
    if (!empty($state['scheduled_on'])) {
        array_unshift($data['movements'], [
            'date' => (string) $state['scheduled_on'],
            'title' => 'Plan programado',
            'detail' => (string) ($state['scheduled_metal'] ?? '').' · '.number_format((int) ($state['scheduled_quantity'] ?? 0), 0, ',', '.'),
            'amount' => ((int) ($state['scheduled_price_cents'] ?? 0)) / 100,
            'previous' => ((int) $state['price_cents']) / 100,
            'tone' => 'warn',
        ]);
    }
    $changes = db()->prepare('SELECT * FROM company_plan_changes WHERE customer_id = ? AND product_code = ? ORDER BY id DESC LIMIT 6');
    $changes->execute([$customerId, $product]);
    foreach ($changes->fetchAll() as $change) {
        $data['movements'][] = [
            'date' => (string) $change['created_at'],
            'title' => ((string) $change['action'] === 'ampliar-cupo' ? 'Ampliación de cupo' : 'Cambio de plan').(((int) $change['applied'] === 1) ? '' : ' programado'),
            'detail' => (string) $change['metal'].' · '.number_format((int) $change['quantity'], 0, ',', '.').' · '.panel_cycle_label((string) $change['billing_cycle']),
            'amount' => ((int) $change['price_cents']) / 100,
            'previous' => null,
            'tone' => ((int) $change['applied'] === 1) ? 'ok' : 'warn',
        ];
    }
    usort($data['movements'], static fn (array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date']));
    $data['movements'] = array_slice($data['movements'], 0, 6);

    return $data;
}

/**
 * @return list<array<string, mixed>>
 */
function company_plan_centra_rows(): array
{
    return [
        ['key' => 'access', 'label' => 'Accesos', 'unit' => 'instalación', 'step' => 1, 'modules' => 'Mi empresa, Facturación, Clientes, Instalaciones, Atención de pánicos, Descargas, Empleados, Usuarios, Mis datos, Ajustes'],
        ['key' => 'hardware', 'label' => 'Accesos con hardware', 'unit' => 'instalación', 'step' => 1, 'modules' => 'Sin módulos nuevos: ya los tienes.'],
        ['key' => 'supervision', 'label' => 'Supervisión', 'unit' => 'puesto', 'step' => 1, 'modules' => 'Agrega: Supervisión'],
        ['key' => 'indexing', 'label' => 'Indexación', 'unit' => 'empleado', 'step' => 50, 'modules' => 'Agrega: Documentos'],
        ['key' => 'observatory', 'label' => 'Observatorio', 'unit' => 'instalación', 'step' => 1, 'modules' => 'Agrega: Observatorio'],
    ];
}

function company_plan_change_html(int $customerId, string $accion, string $notice): string
{
    company_plan_ensure_schema();
    $cycle = company_plan_cycle_from_request();
    $product = company_selected_product($customerId);
    $title = ($accion === 'ampliar-cupo' ? 'Ampliar cupo' : 'Cambiar plan').' · '.company_product_label($product);
    $periodEnd = company_plan_period_end($customerId, company_selected_product($customerId));
    $seats = company_plan_current_seats($customerId);
    $scope = company_product_seat_keys($product);
    $catalog = zentra_pricing_catalog();
    $units = is_array($catalog['units'] ?? null) ? $catalog['units'] : [];
    $discounts = is_array($catalog['discounts'] ?? null) ? $catalog['discounts'] : [];
    $localPlans = db()->query(
        "SELECT plans.*, products.code AS product_code
         FROM plans JOIN products ON products.id = plans.product_id
         WHERE plans.is_active = 1 AND products.code IN ('arzen', 'forjatech')"
    )->fetchAll();
    $byProduct = [];
    foreach ($localPlans as $plan) {
        $byProduct[(string) $plan['product_code']][] = $plan;
    }
    $config = [
        'cycle' => $cycle,
        'product' => $product,
        'scope' => $scope,
        'items' => $seats,
        'combo' => (float) ($catalog['combo_discount'] ?? 0.30),
        'units' => [
            'access' => (float) ($units['access'] ?? 80000),
            'hardware' => (float) ($units['access_hardware'] ?? 150000),
            'supervision' => (float) ($units['supervision'] ?? 80000),
            'indexing' => (float) ($units['indexing'] ?? 1000),
            'observatory' => (float) ($units['observatory'] ?? 40000),
            'arzen' => (float) (local_plan_unit_price($byProduct['arzen'] ?? [], 'mensual', 'arma')['unit_pesos'] ?? 0),
            'forjatech_standard' => (float) (local_plan_unit_price($byProduct['forjatech'] ?? [], 'mensual', 'standard')['unit_pesos'] ?? 0),
            'forjatech_taller' => (float) (local_plan_unit_price($byProduct['forjatech'] ?? [], 'mensual', 'taller')['unit_pesos'] ?? 0),
        ],
        'discounts' => $discounts,
        'metals' => plan_metal_defs(),
        'localMetals' => plan_local_metal_defs(),
    ];
    $periodDisabled = $periodEnd === null ? ' disabled' : '';
    $periodLabel = $periodEnd !== null ? 'Aplicar al corte ('.date('d/m/Y', strtotime($periodEnd)).')' : 'Aplicar al corte';
    $html = $notice.'<section class="ficha-plan-change" id="ficha-plan-form">'
        .'<div class="ficha-plan-head"><div><p class="ficha-plan-kicker">Membresía</p><p class="form-title">'.e($title).'</p>'
        .'<p class="ficha-muted">Marque productos y ajuste cantidades. Cada producto salta solo al plan de su cantidad. Si mezcla metales, el plan queda Personalizado.</p></div>'
        .'<a class="dash-link" href="'.e(company_product_url($customerId, $product)).'">Volver al resumen</a></div>'
        .'<form method="post" action="'.e(company_product_url($customerId, $product)).'" id="ficha-plan-apply">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="id" value="'.$customerId.'">'
        .'<input type="hidden" name="form" value="'.e($accion).'">'
        .'<input type="hidden" name="producto" value="'.e($product).'">'
        .'<input type="hidden" name="ciclo" id="ficha-plan-ciclo" value="'.e($cycle).'">';
    foreach (company_plan_seat_keys() as $key) {
        $html .= '<input type="hidden" name="seats['.$key.']" id="seat-'.$key.'" value="'.(int) $seats[$key].'">';
    }
    $dock = '<div class="ficha-plan-dock">'
        .'<div class="ficha-plan-dock-sum">'
        .'<span class="ficha-plan-identity" id="ficha-plan-identity" data-metal="">Sin productos</span>'
        .'<div class="ficha-plan-chips" id="ficha-plan-chips"></div>'
        .'<p class="ficha-plan-total-live"><s id="ficha-plan-list"></s> <b id="ficha-plan-amount">$0</b><i id="ficha-plan-cycle-word">/mes</i></p>'
        .'</div>'
        .'<div class="ficha-cycle-switch" role="group" aria-label="Ciclo de facturación">'
        .'<button type="button" class="ficha-cycle'.($cycle === 'mensual' ? ' on' : '').'" data-cycle="mensual">Mensual</button>'
        .'<button type="button" class="ficha-cycle'.($cycle === 'anual' ? ' on' : '').'" data-cycle="anual">Anual (−17%)</button>'
        .'</div>'
        .'<label>Cuándo aplica <select name="apply_when" id="apply_when" required>'
        .'<option value="now">Aplicar ya</option>'
        .'<option value="on_date">Aplicar el día…</option>'
        .'<option value="period_end"'.$periodDisabled.'>'.$periodLabel.'</option>'
        .'</select></label>'
        .'<label class="ficha-plan-date" id="ficha-plan-date">Fecha <input type="date" name="effective_on" min="'.e(date('Y-m-d')).'"></label>'
        .'<button type="submit" class="ficha-plan-apply-btn">Aplicar plan</button>'
        .'</div>';
    $html .= $dock.'<div class="ficha-plan-cards">';
    if ($product === 'zentra') {
        $html .= company_plan_group_html('Centra', 'zentra', company_plan_centra_rows(), $config);
    } elseif ($product === 'arzen') {
        $html .= company_plan_group_html('Arzen', 'arzen', [
            ['key' => 'arzen', 'label' => 'Armas', 'unit' => 'arma', 'step' => 1, 'modules' => 'Cupo de armas del despliegue Arzen'],
        ], $config);
    } else {
        $html .= company_plan_group_html('Forjatech Estándar', 'forjatech_standard', [
            ['key' => 'forjatech_standard', 'label' => 'Talleres', 'unit' => 'taller', 'step' => 1, 'modules' => 'Cupo de talleres Forjatech Estándar'],
        ], $config);
        $html .= company_plan_group_html('Forjatech Taller', 'forjatech_taller', [
            ['key' => 'forjatech_taller', 'label' => 'Talleres', 'unit' => 'taller', 'step' => 1, 'modules' => 'Cupo de talleres Forjatech Taller'],
        ], $config);
    }
    $html .= '</div></form></section>'
        .'<script type="application/json" id="ficha-plan-config">'.json_encode($config, JSON_UNESCAPED_UNICODE).'</script>'
        .company_plan_change_script();

    return $html;
}

/**
 * @param list<array<string, mixed>> $rows
 * @param array<string, mixed> $config
 */
function company_plan_group_html(string $groupLabel, string $family, array $rows, array $config): string
{
    $metals = $family === 'zentra' ? plan_metal_defs() : plan_local_metal_defs();
    $localFamily = $family !== 'zentra';
    $html = '<div class="ficha-plan-group"><p class="ficha-plan-group-title">'.e($groupLabel).'</p><div class="ficha-plan-grid ficha-plan-grid-wide">';
    foreach ($metals as $metalKey => $metal) {
        $quota = plan_metal_defs()[$metalKey];
        $discount = (float) ($metal['discount'] ?? $quota['discount']);
        if (!$localFamily) {
            $range = plan_range_label((int) $metal['min'], (int) $metal['pack'], 'instalaciones', $metalKey === 'platino').' por producto';
            $indexRange = $metalKey === 'platino'
                ? number_format((int) $metal['emp_min'], 0, ',', '.').' o más empleados'
                : number_format((int) $metal['emp_min'], 0, ',', '.').'–'.number_format((int) $metal['employees'], 0, ',', '.').' empleados';
        } else {
            $unit = $family === 'arzen' ? 'armas' : 'talleres';
            $open = $metalKey === 'platino';
            $min = $metalKey === 'bronce' ? 1 : (int) $metal['min'];
            $max = $metalKey === 'bronce' ? 49 : ($metalKey === 'plata' ? 99 : ($metalKey === 'oro' ? 499 : (int) $metal['pack']));
            $range = $open ? '500 o más '.$unit : $min.'–'.$max.' '.$unit;
            $indexRange = '';
        }
        $html .= '<article class="ficha-plan-card" data-metal="'.e($metalKey).'" data-family="'.e($family).'">'
            .'<span class="ficha-plan-card-bar"></span>'
            .'<div class="ficha-plan-card-top"><strong>'.e((string) $metal['label']).'</strong>'
            .'<em>−'.number_format($discount * 100, 0).'%</em></div>'
            .'<p class="ficha-plan-range">'.e($range).'</p>';
        if ($indexRange !== '') {
            $html .= '<p class="ficha-plan-range">Indexación: '.e($indexRange).'</p>';
        }
        $html .= '<div class="ficha-plan-limits">'
            .'<span><i>Empleados</i><b>'.e(number_format((int) $metal['employees'], 0, ',', '.')).'</b></span>'
            .'<span><i>Puestos</i><b>'.e((string) $quota['posts']).'</b></span>'
            .'<span><i>Puesto</i><b>'.e((string) $quota['per_post']).'</b></span>'
            .'</div>'
            .'<p class="ficha-plan-notice" hidden></p>'
            .'<ul class="ficha-plan-rows">';
        foreach ($rows as $row) {
            $html .= '<li class="ficha-plan-row" data-row="'.e((string) $row['key']).'" data-step="'.(int) $row['step'].'">'
                .'<label class="ficha-plan-row-main">'
                .'<input type="checkbox" class="ficha-plan-toggle">'
                .'<span><b>'.e((string) $row['label']).'</b><i>'.e((string) $row['modules']).'</i></span>'
                .'</label>'
                .'<div class="ficha-plan-row-side">'
                .'<p class="ficha-plan-unit"><b class="ficha-plan-unit-price"></b><i>/ '.e((string) $row['unit']).'</i></p>'
                .'<p class="ficha-plan-list"><s class="ficha-plan-list-price"></s> <em class="ficha-plan-disc"></em></p>'
                .'<p class="ficha-plan-elsewhere" hidden></p>'
                .'<p class="ficha-plan-combo" hidden></p>'
                .'<div class="ficha-plan-stepper" hidden>'
                .'<span class="ficha-plan-row-total"></span>'
                .'<div class="ficha-plan-stepbox">'
                .'<input type="number" min="0" class="ficha-plan-qty-input" aria-label="Cantidad de '.e((string) $row['label']).'">'
                .'<span><button type="button" class="ficha-plan-step" data-dir="1" aria-label="Aumentar">▴</button>'
                .'<button type="button" class="ficha-plan-step" data-dir="-1" aria-label="Disminuir">▾</button></span>'
                .'</div></div></div></li>';
        }
        $html .= '</ul><p class="ficha-plan-gets"></p>'
            .'<p class="ficha-plan-card-total" hidden></p></article>';
    }
    $html .= '</div></div>';

    return $html;
}

function company_plan_change_script(): string
{
    return <<<'JS'
<script>
(function () {
  var cfgEl = document.getElementById("ficha-plan-config");
  if (!cfgEl) return;
  var cfg = JSON.parse(cfgEl.textContent || "{}");
  var items = Object.assign({access:0,hardware:0,supervision:0,indexing:0,observatory:0,arzen:0,forjatech_standard:0,forjatech_taller:0}, cfg.items || {});
  var cycle = cfg.cycle === "anual" ? "anual" : "mensual";
  var labels = {access:"Accesos",hardware:"Accesos con hardware",supervision:"Supervisión",indexing:"Indexación",observatory:"Observatorio",arzen:"Arzen",forjatech_standard:"Forjatech Estándar",forjatech_taller:"Forjatech Taller"};
  var metalLabel = {bronce:"Bronce",plata:"Plata",oro:"Oro",platino:"Platino"};
  var keys = Object.keys(labels);
  var scope = Array.isArray(cfg.scope) && cfg.scope.length ? cfg.scope : keys;
  function inScope(row) { return scope.indexOf(row) !== -1; }
  function money(n) { return "$" + Math.round(Number(n) || 0).toLocaleString("es-CO"); }
  function cycleAmount(monthly) { return cycle === "anual" ? Math.round(monthly * 12 * 0.83) : monthly; }
  function centraMetal(qty, product) {
    if (!qty || qty < 1) return null;
    if (product === "indexing") {
      if (qty <= 1000) return "bronce";
      if (qty <= 2000) return "plata";
      if (qty <= 3000) return "oro";
      return "platino";
    }
    if (qty <= 5) return "bronce";
    if (qty <= 15) return "plata";
    if (qty <= 40) return "oro";
    return "platino";
  }
  function localMetal(qty) {
    if (!qty || qty < 1) return null;
    if (qty >= 500) return "platino";
    if (qty >= 100) return "oro";
    if (qty >= 50) return "plata";
    return "bronce";
  }
  function planCount(row) {
    if (row === "access" || row === "hardware") return (items.access || 0) + (items.hardware || 0);
    return items[row] || 0;
  }
  function metalOf(row) {
    var qty = planCount(row);
    if (row === "access" || row === "hardware" || row === "supervision" || row === "observatory") return centraMetal(qty, row === "hardware" ? "access" : row);
    if (row === "indexing") return centraMetal(qty, "indexing");
    return localMetal(items[row] || 0);
  }
  function rangeMin(metal, row, family) {
    if (family !== "zentra") {
      return metal === "bronce" ? 1 : metal === "plata" ? 50 : metal === "oro" ? 100 : 500;
    }
    var def = cfg.metals[metal] || {};
    return row === "indexing" ? Number(def.emp_min || 1) : Number(def.min || 1);
  }
  function startQty(metal, row, family) {
    var other = planCount(row) - (items[row] || 0);
    return Math.max(1, rangeMin(metal, row, family) - other);
  }
  function unitPrice(row, metal) {
    var list = Number((cfg.units || {})[row] || 0);
    var discount = 0;
    if (row === "arzen" || row.indexOf("forjatech") === 0) {
      discount = Number(((cfg.localMetals || {})[metal] || {}).discount || 0);
    } else {
      var product = row === "hardware" ? "access" : row;
      discount = Number((((cfg.discounts || {})[product] || {})[metal]) || ((cfg.metals || {})[metal] || {}).discount || 0);
    }
    return list * (1 - discount);
  }
  function quote() {
    var lines = [];
    [["access",(items.access||0)+(items.hardware||0)],["supervision",items.supervision||0],["indexing",items.indexing||0],["observatory",items.observatory||0]].forEach(function (pair) {
      var key = pair[0], qty = pair[1];
      if (key === "access" && !inScope("access") && !inScope("hardware")) return;
      if (key !== "access" && !inScope(key)) return;
      if (qty < 1) return;
      var metal = centraMetal(qty, key);
      var list = key === "access" ? (items.access||0) * Number(cfg.units.access||0) + (items.hardware||0) * Number(cfg.units.hardware||0) : qty * Number(cfg.units[key]||0);
      var discount = Number((((cfg.discounts||{})[key]||{})[metal]) || 0);
      lines.push({key:key, qty:qty, metal:metal, list:list, plan:list * (1 - discount)});
    });
    lines.sort(function (a,b) { return b.plan - a.plan; });
    lines.forEach(function (line, i) {
      line.combo = i > 0 && Number(cfg.combo||0) > 0;
      line.monthly = i === 0 ? line.plan : line.plan * (1 - Number(cfg.combo||0));
    });
    ["arzen","forjatech_standard","forjatech_taller"].forEach(function (row) {
      var qty = items[row] || 0;
      if (!inScope(row) || qty < 1) return;
      var metal = localMetal(qty);
      var monthly = unitPrice(row, metal) * qty;
      lines.push({key:row, qty:qty, metal:metal, list:monthly, plan:monthly, combo:false, monthly:monthly});
    });
    var monthly = 0, list = 0;
    lines.forEach(function (line) { monthly += line.monthly; list += line.list; });
    return {lines:lines, monthly:monthly, list:list, amount:cycleAmount(monthly)};
  }
  function identity() {
    var metals = {};
    keys.forEach(function (row) {
      if (!inScope(row) || (items[row] || 0) < 1) return;
      var metal = metalOf(row);
      if (metal) metals[metal] = true;
    });
    var unique = Object.keys(metals);
    if (!unique.length) return {key:"", label:"Sin productos"};
    if (unique.length > 1) return {key:"personalizado", label:"Personalizado"};
    return {key:unique[0], label:metalLabel[unique[0]]};
  }
  function flash(card, message) {
    var notice = card.querySelector(".ficha-plan-notice");
    if (!notice) return;
    notice.hidden = false;
    notice.textContent = message;
    card.classList.add("is-glow");
    setTimeout(function () { notice.hidden = true; card.classList.remove("is-glow"); }, 1800);
    card.scrollIntoView({behavior:"smooth", block:"center"});
  }
  function setQty(row, value, fromMetal) {
    var n = Math.max(0, Math.floor(Number(value) || 0));
    var max = row === "indexing" ? 100000 : 10000;
    n = Math.min(max, n);
    var before = metalOf(row);
    items[row] = n;
    var after = metalOf(row);
    syncHidden();
    render();
    if (after && before && after !== before) {
      var family = row === "arzen" || row.indexOf("forjatech") === 0 ? row : "zentra";
      var card = document.querySelector('.ficha-plan-card[data-metal="' + after + '"][data-family="' + family + '"]');
      if (card) flash(card, labels[row] + " pasó a " + metalLabel[after] + ".");
    } else if (after && fromMetal && after !== fromMetal) {
      var dest = document.querySelector('.ficha-plan-card[data-metal="' + after + '"]');
      if (dest) flash(dest, labels[row] + " pasó a " + metalLabel[after] + ".");
    }
  }
  function syncHidden() {
    keys.forEach(function (row) {
      var input = document.getElementById("seat-" + row);
      if (input) input.value = String(items[row] || 0);
    });
    var ciclo = document.getElementById("ficha-plan-ciclo");
    if (ciclo) ciclo.value = cycle;
  }
  function render() {
    var q = quote();
    var id = identity();
    document.querySelectorAll(".ficha-plan-card").forEach(function (card) {
      var metal = card.getAttribute("data-metal");
      var family = card.getAttribute("data-family");
      var selected = 0, monthly = 0, combined = 0;
      card.querySelectorAll(".ficha-plan-row").forEach(function (rowEl) {
        var row = rowEl.getAttribute("data-row");
        var on = (items[row] || 0) > 0 && metalOf(row) === metal;
        var elsewhere = (items[row] || 0) > 0 && !on ? metalLabel[metalOf(row)] : "";
        var toggle = rowEl.querySelector(".ficha-plan-toggle");
        var stepper = rowEl.querySelector(".ficha-plan-stepper");
        var qtyInput = rowEl.querySelector(".ficha-plan-qty-input");
        var unit = unitPrice(row, metal);
        var list = Number((cfg.units || {})[row] || 0);
        var discount = list > 0 ? Math.round((1 - unit / list) * 100) : 0;
        rowEl.querySelector(".ficha-plan-unit-price").textContent = money(cycleAmount(unit)) + (cycle === "anual" ? "/año" : "/mes");
        rowEl.querySelector(".ficha-plan-list-price").textContent = money(list);
        rowEl.querySelector(".ficha-plan-disc").textContent = "−" + discount + "%";
        var elseEl = rowEl.querySelector(".ficha-plan-elsewhere");
        elseEl.hidden = !elsewhere;
        elseEl.textContent = elsewhere ? "Ya está en tu plan como " + elsewhere : "";
        var comboEl = rowEl.querySelector(".ficha-plan-combo");
        comboEl.hidden = true;
        toggle.checked = on;
        stepper.hidden = !on;
        if (on) {
          qtyInput.value = String(items[row] || 0);
          var line = q.lines.find(function (l) { return l.key === (row === "hardware" ? "access" : row); }) || q.lines.find(function (l) { return l.key === row; });
          var rowMonthly = unit * (items[row] || 0);
          if (line && line.combo && row !== "hardware") rowMonthly = rowMonthly * (1 - Number(cfg.combo||0));
          rowEl.querySelector(".ficha-plan-row-total").textContent = money(cycleAmount(rowMonthly)) + (cycle === "anual" ? "/año" : "/mes");
          if (line && family === "zentra") {
            comboEl.hidden = false;
            comboEl.textContent = line.combo ? "Combinado −" + Math.round(Number(cfg.combo||0)*100) + "%" : "Precio completo · los demás −" + Math.round(Number(cfg.combo||0)*100) + "%";
          }
          selected += 1;
          monthly += unit * (items[row] || 0);
          combined += rowMonthly;
        }
      });
      var gets = card.querySelector(".ficha-plan-gets");
      var total = card.querySelector(".ficha-plan-card-total");
      gets.textContent = selected ? ("En " + metalLabel[metal] + " · " + selected + " producto" + (selected === 1 ? "" : "s")) : "Marque un producto para sumarlo a este plan.";
      total.hidden = selected === 0;
      total.textContent = selected ? (money(cycleAmount(combined)) + (cycle === "anual" ? "/año" : "/mes")) : "";
      card.classList.toggle("is-on", selected > 0);
    });
    var identityEl = document.getElementById("ficha-plan-identity");
    identityEl.textContent = id.label;
    identityEl.setAttribute("data-metal", id.key);
    var chips = document.getElementById("ficha-plan-chips");
    chips.innerHTML = "";
    keys.forEach(function (row) {
      if (!inScope(row) || (items[row] || 0) < 1) return;
      var chip = document.createElement("span");
      chip.textContent = labels[row] + " " + metalLabel[metalOf(row)] + " " + Number(items[row]).toLocaleString("es-CO");
      chips.appendChild(chip);
    });
    document.getElementById("ficha-plan-amount").textContent = money(q.amount);
    document.getElementById("ficha-plan-cycle-word").textContent = cycle === "anual" ? "/año" : "/mes";
    var listEl = document.getElementById("ficha-plan-list");
    var listAmount = cycle === "anual" ? q.list * 12 : q.list;
    listEl.textContent = q.amount + 0.5 < listAmount ? money(listAmount) : "";
    document.querySelectorAll(".ficha-cycle").forEach(function (btn) {
      btn.classList.toggle("on", btn.getAttribute("data-cycle") === cycle);
    });
    syncHidden();
  }
  document.querySelectorAll(".ficha-plan-card").forEach(function (card) {
    var metal = card.getAttribute("data-metal");
    var family = card.getAttribute("data-family");
    card.querySelectorAll(".ficha-plan-row").forEach(function (rowEl) {
      var row = rowEl.getAttribute("data-row");
      var step = Number(rowEl.getAttribute("data-step") || 1);
      rowEl.querySelector(".ficha-plan-toggle").addEventListener("change", function (ev) {
        setQty(row, ev.target.checked ? startQty(metal, row, family) : 0, metal);
      });
      rowEl.querySelector(".ficha-plan-qty-input").addEventListener("change", function (ev) {
        setQty(row, ev.target.value, metal);
      });
      rowEl.querySelectorAll(".ficha-plan-step").forEach(function (btn) {
        btn.addEventListener("click", function () {
          var current = (items[row] || 0) > 0 && metalOf(row) === metal ? items[row] : startQty(metal, row, family);
          setQty(row, current + Number(btn.getAttribute("data-dir")) * step, metal);
        });
      });
    });
  });
  document.querySelectorAll(".ficha-cycle").forEach(function (btn) {
    btn.addEventListener("click", function () {
      cycle = btn.getAttribute("data-cycle") === "anual" ? "anual" : "mensual";
      render();
    });
  });
  var when = document.getElementById("apply_when");
  var date = document.getElementById("ficha-plan-date");
  if (when && date) {
    function syncDate() { date.hidden = when.value !== "on_date"; }
    when.addEventListener("change", syncDate);
    syncDate();
  }
  render();
})();
</script>
JS;
}
