<?php

declare(strict_types=1);

function company_ficha_ensure_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $columns = [
        'logo_path' => 'ALTER TABLE customers ADD COLUMN logo_path varchar(255) NULL AFTER department',
        'latitude' => 'ALTER TABLE customers ADD COLUMN latitude decimal(10,7) NULL AFTER department',
        'longitude' => 'ALTER TABLE customers ADD COLUMN longitude decimal(10,7) NULL AFTER latitude',
        'field_sheet_intro' => 'ALTER TABLE customers ADD COLUMN field_sheet_intro text NULL AFTER logo_path',
        'party_type' => 'ALTER TABLE customers ADD COLUMN party_type varchar(20) NULL AFTER field_sheet_intro',
    ];
    $changed = false;
    foreach ($columns as $column => $sql) {
        if (!panel_has_column('customers', $column)) {
            db()->exec($sql);
            $changed = true;
        }
    }
    if ($changed) {
        panel_columns_forget('customers');
    }
    $ready = true;
}

function company_maps_config(): array
{
    $lat = env_value('GOOGLE_MAPS_DEFAULT_LAT');
    $lng = env_value('GOOGLE_MAPS_DEFAULT_LNG');
    $zoom = env_value('GOOGLE_MAPS_DEFAULT_ZOOM');

    return [
        'apiKey' => env_value('GOOGLE_MAPS_API_KEY'),
        'center' => [
            'lat' => $lat !== '' ? (float) $lat : 4.5709,
            'lng' => $lng !== '' ? (float) $lng : -74.2973,
        ],
        'zoom' => $zoom !== '' ? (int) $zoom : 6,
    ];
}

function company_parse_coord(mixed $raw, float $min, float $max): ?string
{
    $value = trim((string) $raw);
    if ($value === '' || !is_numeric($value)) {
        return null;
    }
    $number = (float) $value;
    if ($number < $min || $number > $max) {
        return null;
    }

    return number_format($number, 7, '.', '');
}

function company_location_fields(array $edit): array
{
    $zentra = company_zentra_row((int) ($edit['id'] ?? 0));
    $lat = $edit['latitude'] ?? null;
    $lng = $edit['longitude'] ?? null;
    if (($lat === null || $lat === '') && $zentra) {
        $lat = $zentra['latitude'] ?? null;
        $lng = $zentra['longitude'] ?? null;
    }

    return [
        'city' => (string) ($edit['city'] ?? ''),
        'address' => (string) ($edit['address'] ?? ''),
        'department' => (string) ($edit['department'] ?? ''),
        'latitude' => $lat !== null && $lat !== '' ? (string) $lat : '',
        'longitude' => $lng !== null && $lng !== '' ? (string) $lng : '',
    ];
}

function company_logo_dir(): string
{
    $dir = PANEL_ROOT.'/storage/company-logos';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    return $dir;
}

function company_zentra_key(int $customerId): ?string
{
    foreach (customer_source_links($customerId) as $link) {
        $database = mb_strtolower((string) ($link['source_database'] ?? ''));
        if (($database === 'zentra' || $database === 'centra') && (string) ($link['source_table'] ?? '') === 'security_companies') {
            return (string) $link['source_key'];
        }
    }

    return null;
}

function company_money_pesos(float $amount): string
{
    return '$'.number_format($amount, 0, ',', '.');
}

function company_metal_for_sites(int $seats): string
{
    return match (true) {
        $seats >= 41 => 'Platino',
        $seats >= 16 => 'Oro',
        $seats >= 6 => 'Plata',
        $seats >= 1 => 'Bronce',
        default => 'Sin plan',
    };
}

function company_metal_for_employees(int $seats): string
{
    return match (true) {
        $seats > 3000 => 'Platino',
        $seats > 2000 => 'Oro',
        $seats > 1000 => 'Plata',
        $seats >= 1 => 'Bronce',
        default => 'Sin plan',
    };
}

function company_grid_package_label(int $customerId): string
{
    $zentra = company_zentra_row($customerId);
    if ($zentra !== null) {
        $metals = [];
        $access = (int) ($zentra['max_clients'] ?? 0);
        $supervision = (int) (($zentra['max_supervision_clients'] ?? 0) ?: ($zentra['supervision_package_size'] ?? 0));
        $indexing = (int) ($zentra['indexing_seats'] ?? 0);
        $observatory = (int) ($zentra['observatory_seats'] ?? 0);
        if ($access > 0) {
            $metals[] = company_metal_for_sites($access);
        }
        if ($supervision > 0) {
            $metals[] = company_metal_for_sites($supervision);
        }
        if ($indexing > 0) {
            $metals[] = company_metal_for_employees($indexing);
        }
        if ($observatory > 0) {
            $metals[] = company_metal_for_sites($observatory);
        }
        $unique = array_values(array_unique($metals));
        if ($unique === []) {
            return 'Sin paquete';
        }

        return count($unique) === 1 ? $unique[0] : 'Personalizado';
    }

    $state = company_plan_state($customerId);
    if ($state !== null && (string) ($state['metal'] ?? '') !== '' && (string) $state['metal'] !== 'Sin plan') {
        return (string) $state['metal'];
    }

    return 'Sin paquete';
}

function company_grid_contracted_label(int $customerId): string
{
    $zentra = company_zentra_row($customerId);
    if ($zentra !== null) {
        $annual = ((string) ($zentra['billing_cycle'] ?? '')) === 'annual';
        $amount = zentra_contracted_amount($zentra);

        return ($annual ? 'Anual ' : 'Mensual ').company_money_pesos($amount);
    }

    $state = company_plan_state($customerId);
    if ($state !== null && (int) ($state['price_cents'] ?? 0) > 0) {
        $annual = ((string) ($state['billing_cycle'] ?? '')) === 'anual';

        return ($annual ? 'Anual ' : 'Mensual ').money((int) $state['price_cents']);
    }

    $license = db()->prepare(
        'SELECT licenses.price_cents, plans.billing_cycle
         FROM licenses JOIN plans ON plans.id = licenses.plan_id
         WHERE licenses.customer_id = ?
         ORDER BY licenses.id DESC LIMIT 1'
    );
    $license->execute([$customerId]);
    $row = $license->fetch();
    if ($row && (int) $row['price_cents'] > 0) {
        $annual = ((string) ($row['billing_cycle'] ?? '')) === 'year';

        return ($annual ? 'Anual ' : 'Mensual ').money((int) $row['price_cents']);
    }

    return '—';
}

function company_posts_for_metal(string $metal): int
{
    return match ($metal) {
        'Platino' => 10,
        'Oro' => 7,
        'Plata' => 5,
        'Bronce' => 2,
        default => 0,
    };
}

function company_employee_cap_for_metal(string $metal): int
{
    return match ($metal) {
        'Platino' => 5000,
        'Oro' => 3000,
        'Plata' => 2000,
        'Bronce' => 1000,
        default => 0,
    };
}

/** @return array<string, mixed>|null */
function company_zentra_row(int $customerId): ?array
{
    $key = company_zentra_key($customerId);
    if ($key === null || !ctype_digit($key)) {
        return null;
    }
    try {
        $statement = product_reader()->prepare(
            'SELECT * FROM zentra.security_companies WHERE id = ? AND deleted_at IS NULL LIMIT 1'
        );
        $statement->execute([(int) $key]);
        $row = $statement->fetch();

        return $row ?: null;
    } catch (Throwable) {
        return null;
    }
}

function company_has_centra_supervisors(int $customerId): bool
{
    $row = company_zentra_row($customerId);
    if ($row === null) {
        return false;
    }

    return (int) ($row['supervision_package_size'] ?? 0) > 0
        || (int) ($row['max_supervision_clients'] ?? 0) > 0;
}

function company_pct(int $used, ?int $capacity): int
{
    if ($capacity === null || $capacity < 1) {
        return 0;
    }

    return (int) min(100, round($used / $capacity * 100));
}

function company_bar_html(string $label, int $used, ?int $capacity, string $unit): string
{
    $pct = company_pct($used, $capacity);
    $tone = $pct >= 90 ? ' is-high' : ($pct >= 75 ? ' is-mid' : '');
    $capText = $capacity === null ? 'sin tope' : number_format($capacity, 0, ',', '.');

    return '<div class="ficha-bar">'
        .'<div class="ficha-bar-meta"><span>'.e($label).'</span>'
        .'<b>'.e(number_format($used, 0, ',', '.')).' / '.e($capText).' <i>'.e($unit).'</i></b></div>'
        .'<div class="ficha-cyl'.$tone.'"><span style="width:'.max($pct, $pct > 0 ? 2 : 0).'%"></span></div>'
        .'</div>';
}

function company_product_switch_html(int $customerId, string $selected): string
{
    $html = '<div class="ficha-product-switch" role="group" aria-label="Producto contratado">';
    foreach (customer_contracted_products($customerId) as $code) {
        $on = $code === $selected;
        $html .= '<a class="ficha-product'.($on ? ' on' : '').'" href="'.e(company_product_url($customerId, $code)).'"'
            .($on ? ' aria-current="true"' : '').'>'.e(company_product_label($code)).'</a>';
    }

    return $html.'</div>';
}

/** @param array<string, mixed> $data */
function company_fill_arzen_resumen(int $customerId, array &$data): void
{
    $database = 'arzen';
    foreach (customer_source_links($customerId) as $link) {
        $source = mb_strtolower((string) ($link['source_database'] ?? ''));
        if ($source === 'arzen' || $source === 'napoles') {
            $database = $source;
            break;
        }
    }
    $weapons = 0;
    $clients = 0;
    $white = false;
    $label = '';
    try {
        $reader = product_reader();
        $weapons = (int) $reader->query('SELECT COUNT(*) FROM `'.$database.'`.weapons')->fetchColumn();
        $clients = (int) $reader->query('SELECT COUNT(*) FROM `'.$database.'`.clients')->fetchColumn();
        $license = $reader->query('SELECT status, expires_at, white_label_enabled, company_label FROM `'.$database.'`.licenses ORDER BY id LIMIT 1')->fetch();
        if ($license) {
            $white = (int) ($license['white_label_enabled'] ?? 0) === 1;
            $label = (string) ($license['company_label'] ?? '');
            if (!empty($license['expires_at'])) {
                $data['renewal_date'] = date('d/m/Y', strtotime((string) $license['expires_at']));
                $data['renewal_days'] = (int) floor((strtotime((string) $license['expires_at']) - strtotime(date('Y-m-d'))) / 86400);
                $data['up_to_date'] = strtotime((string) $license['expires_at']) > time();
            }
        }
    } catch (Throwable) {
    }
    $qty = max(1, $weapons);
    $metalKey = company_plan_local_metal($qty) ?? 'bronce';
    $metal = ['bronce' => 'Bronce', 'plata' => 'Plata', 'oro' => 'Oro', 'platino' => 'Platino'][$metalKey] ?? 'Bronce';
    $data['plan'] = $metal;
    $data['kpi_label'] = 'Armas';
    $data['install_used'] = $weapons;
    $data['install_cap'] = $qty;
    $data['clients_active'] = $clients;
    $data['clients_total'] = $clients;
    $data['products'] = [['key' => 'arzen', 'label' => 'Armas', 'metal' => $metal, 'qty' => $qty, 'unit' => 'armas']];
    $data['bars'] = [['label' => 'Armas', 'used' => $weapons, 'capacity' => $qty, 'unit' => 'armas']];
    $data['chips'] = [
        ['label' => 'Cupo', 'value' => (string) $qty, 'hint' => 'armas'],
        ['label' => 'Marca blanca', 'value' => $white ? 'Sí' : 'No', 'hint' => $label !== '' ? $label : 'Arzen'],
    ];
    $license = db()->prepare(
        'SELECT plans.name, licenses.price_cents, licenses.ends_on
         FROM licenses JOIN plans ON plans.id = licenses.plan_id
         JOIN products ON products.id = plans.product_id
         WHERE licenses.customer_id = ? AND products.code = ?
         ORDER BY licenses.id DESC LIMIT 1'
    );
    $license->execute([$customerId, 'arzen']);
    $row = $license->fetch();
    if ($row) {
        $data['cost'] = money((int) $row['price_cents']);
        $data['cycle'] = '/ mes';
        $data['cycle_label'] = 'Mensual';
        if (!empty($row['ends_on'])) {
            $data['renewal_date'] = date('d/m/Y', strtotime((string) $row['ends_on']));
            $data['renewal_days'] = (int) floor((strtotime((string) $row['ends_on']) - strtotime(date('Y-m-d'))) / 86400);
        }
    }
}

/** @param array<string, mixed> $data */
function company_fill_forjatech_resumen(int $customerId, array &$data): void
{
    $data['plan'] = 'Forjatech';
    $data['kpi_label'] = 'Talleres';
    $data['cost'] = '—';
    $data['cycle'] = '';
    $data['cycle_label'] = 'Pendiente';
    $data['products'] = [['key' => 'forjatech_standard', 'label' => 'Talleres', 'metal' => '—', 'qty' => 0, 'unit' => 'talleres']];
    $data['bars'] = [['label' => 'Talleres', 'used' => 0, 'capacity' => 0, 'unit' => 'talleres']];
    $data['chips'] = [
        ['label' => 'Cupo', 'value' => '0', 'hint' => 'talleres'],
        ['label' => 'Facturación', 'value' => 'Pendiente', 'hint' => 'Forjatech'],
    ];
    $license = db()->prepare(
        'SELECT plans.name, licenses.price_cents, licenses.ends_on
         FROM licenses JOIN plans ON plans.id = licenses.plan_id
         JOIN products ON products.id = plans.product_id
         WHERE licenses.customer_id = ? AND products.code = ?
         ORDER BY licenses.id DESC LIMIT 1'
    );
    $license->execute([$customerId, 'forjatech']);
    $row = $license->fetch();
    if ($row && !empty($row['ends_on'])) {
        $data['renewal_date'] = date('d/m/Y', strtotime((string) $row['ends_on']));
        $data['renewal_days'] = (int) floor((strtotime((string) $row['ends_on']) - strtotime(date('Y-m-d'))) / 86400);
    }
}

/** @return array<string, mixed> */
function company_resumen_data(int $customerId, string $product): array
{
    $zentra = company_zentra_row($customerId);
    $data = [
        'plan' => company_product_label($product),
        'kpi_label' => $product === 'arzen' ? 'Armas' : ($product === 'forjatech' ? 'Talleres' : 'Instalaciones'),
        'product' => $product,
        'cost' => '—',
        'cycle' => '',
        'install_used' => 0,
        'install_cap' => 0,
        'clients_active' => 0,
        'clients_total' => 0,
        'renewal_days' => null,
        'renewal_date' => 'Sin fecha de corte',
        'pending_payments' => 0,
        'up_to_date' => true,
        'products' => [],
        'bars' => [],
        'chips' => [],
        'movements' => [],
        'cycle_label' => '—',
        'period' => '',
        'has_centra' => $zentra !== null,
    ];

    if ($product === 'zentra' && $zentra !== null) {
        $annual = ((string) ($zentra['billing_cycle'] ?? '')) === 'annual';
        $suffix = $annual ? '_annual' : '_monthly';
        $cost = (float) ($zentra['package_price'.$suffix] ?? 0)
            + (float) ($zentra['supervision_package_price'.$suffix] ?? 0)
            + (float) ($zentra['indexing_price'.$suffix] ?? 0)
            + (float) ($zentra['observatory_price'.$suffix] ?? 0);
        $access = (int) ($zentra['max_clients'] ?? 0);
        $supervision = (int) (($zentra['max_supervision_clients'] ?? 0) ?: ($zentra['supervision_package_size'] ?? 0));
        $indexing = (int) ($zentra['indexing_seats'] ?? 0);
        $observatory = (int) ($zentra['observatory_seats'] ?? 0);
        $metals = [];
        if ($access > 0) {
            $metals[] = company_metal_for_sites($access);
        }
        if ($supervision > 0) {
            $metals[] = company_metal_for_sites($supervision);
        }
        if ($indexing > 0) {
            $metals[] = company_metal_for_employees($indexing);
        }
        if ($observatory > 0) {
            $metals[] = company_metal_for_sites($observatory);
        }
        $unique = array_values(array_unique($metals));
        $data['plan'] = $unique === [] ? 'Sin plan' : (count($unique) === 1 ? $unique[0] : 'Personalizado');
        $data['cost'] = company_money_pesos($cost);
        $data['cycle'] = $annual ? '/ año' : '/ mes';
        $data['cycle_label'] = $annual ? 'Anual' : 'Mensual';
        $start = (string) ($zentra['package_starts_at'] ?? '');
        $end = (string) ($zentra['package_ends_at'] ?? '');
        $data['period'] = ($start !== '' || $end !== '')
            ? 'vigencia '.($start !== '' ? date('d/m/Y', strtotime($start)) : '—').' → '.($end !== '' ? date('d/m/Y', strtotime($end)) : '—')
            : '';
        $data['install_cap'] = max($access, $supervision, $observatory);
        $companyId = (int) $zentra['id'];
        try {
            $reader = product_reader();
            $used = $reader->prepare(
                'SELECT COUNT(*) FROM zentra.installations i
                 JOIN zentra.clients c ON c.id = i.client_id
                 WHERE c.security_company_id = ? AND c.lifecycle = ? AND c.deleted_at IS NULL AND i.deleted_at IS NULL'
            );
            $used->execute([$companyId, 'active']);
            $data['install_used'] = (int) $used->fetchColumn();
            $clients = $reader->prepare(
                'SELECT SUM(lifecycle = ?) AS active_count, COUNT(*) AS total_count
                 FROM zentra.clients WHERE security_company_id = ? AND deleted_at IS NULL'
            );
            $clients->execute(['active', $companyId]);
            $clientRow = $clients->fetch() ?: [];
            $data['clients_active'] = (int) ($clientRow['active_count'] ?? 0);
            $data['clients_total'] = (int) ($clientRow['total_count'] ?? 0);
            $pending = $reader->prepare(
                "SELECT COUNT(*) FROM zentra.commercial_payments WHERE security_company_id = ? AND status = 'pending'"
            );
            $pending->execute([$companyId]);
            $data['pending_payments'] = (int) $pending->fetchColumn();
            $posts = $reader->prepare(
                'SELECT COUNT(*) FROM zentra.supervisor_posts sp
                 JOIN zentra.clients c ON c.id = sp.client_id
                 WHERE c.security_company_id = ? AND c.lifecycle = ? AND c.has_supervision = 1
                   AND c.deleted_at IS NULL AND sp.deleted_at IS NULL AND sp.is_active = 1'
            );
            $posts->execute([$companyId, 'active']);
            $postsUsed = (int) $posts->fetchColumn();
            $employees = $reader->prepare(
                'SELECT COUNT(*) FROM zentra.employees WHERE security_company_id = ? AND is_active = 1'
            );
            $employees->execute([$companyId]);
            $employeesUsed = (int) $employees->fetchColumn();
            $indexingUsedStmt = $reader->prepare(
                'SELECT COUNT(*) FROM zentra.employees WHERE security_company_id = ? AND is_active = 1 AND indexing_enabled = 1'
            );
            $indexingUsedStmt->execute([$companyId]);
            $indexingUsed = (int) $indexingUsedStmt->fetchColumn();
            $accessUsed = $reader->prepare(
                'SELECT COUNT(*) FROM zentra.installations i
                 JOIN zentra.clients c ON c.id = i.client_id
                 WHERE c.security_company_id = ? AND c.lifecycle = ? AND c.has_access = 1 AND c.deleted_at IS NULL AND i.deleted_at IS NULL'
            );
            $accessUsed->execute([$companyId, 'active']);
            $observatoryUsed = $reader->prepare(
                'SELECT COUNT(*) FROM zentra.installations i
                 JOIN zentra.clients c ON c.id = i.client_id
                 WHERE c.security_company_id = ? AND c.lifecycle = ? AND c.has_observatory = 1 AND c.deleted_at IS NULL AND i.deleted_at IS NULL'
            );
            $observatoryUsed->execute([$companyId, 'active']);
            $hardware = (int) ($zentra['package_hardware_seats'] ?? 0);
            if ($access > 0) {
                $data['products'][] = ['key' => 'access', 'label' => 'Accesos', 'metal' => company_metal_for_sites($access), 'qty' => $access, 'unit' => 'instalaciones'];
                $data['bars'][] = ['label' => 'Accesos', 'used' => (int) $accessUsed->fetchColumn(), 'capacity' => $access, 'unit' => 'instalaciones'];
            }
            if ($hardware > 0) {
                $data['products'][] = ['key' => 'hardware', 'label' => 'Accesos con hardware', 'metal' => company_metal_for_sites($access + $hardware), 'qty' => $hardware, 'unit' => 'instalaciones'];
                $data['bars'][] = ['label' => 'Accesos con hardware', 'used' => 0, 'capacity' => $hardware, 'unit' => 'instalaciones'];
            }
            if ($supervision > 0) {
                $data['products'][] = ['key' => 'supervision', 'label' => 'Supervisión', 'metal' => company_metal_for_sites($supervision), 'qty' => $supervision, 'unit' => 'puestos'];
                $data['bars'][] = ['label' => 'Supervisión', 'used' => $postsUsed, 'capacity' => $supervision, 'unit' => 'puestos'];
            }
            if ($indexing > 0) {
                $data['products'][] = ['key' => 'indexing', 'label' => 'Indexación', 'metal' => company_metal_for_employees($indexing), 'qty' => $indexing, 'unit' => 'empleados'];
                $data['bars'][] = ['label' => 'Indexación', 'used' => $indexingUsed, 'capacity' => $indexing, 'unit' => 'empleados'];
            }
            if ($observatory > 0) {
                $data['products'][] = ['key' => 'observatory', 'label' => 'Observatorio', 'metal' => company_metal_for_sites($observatory), 'qty' => $observatory, 'unit' => 'instalaciones'];
                $data['bars'][] = ['label' => 'Observatorio', 'used' => (int) $observatoryUsed->fetchColumn(), 'capacity' => $observatory, 'unit' => 'instalaciones'];
            }
            $planMetal = $unique[0] ?? 'Bronce';
            $postsPlan = company_posts_for_metal($planMetal);
            $postsNow = $zentra['posts_per_installation'] !== null ? (int) $zentra['posts_per_installation'] : $postsPlan;
            $perPostPlan = $postsPlan > 0 ?  max(3, $postsPlan) : 0;
            if ($planMetal === 'Bronce') {
                $perPostPlan = 3;
            } elseif ($planMetal === 'Plata') {
                $perPostPlan = 5;
            } elseif ($planMetal === 'Oro') {
                $perPostPlan = 7;
            } elseif ($planMetal === 'Platino') {
                $perPostPlan = 10;
            }
            $perPostNow = $zentra['employees_per_post'] !== null ? (int) $zentra['employees_per_post'] : $perPostPlan;
            $planCap = company_employee_cap_for_metal($planMetal);
            $planCap = $planCap > 0 ? max($planCap, $indexing) : 0;
            $employeeCap = $planCap > 0 ? $planCap + (int) ($zentra['extra_employees'] ?? 0) : 0;
            $data['chips'] = [
                ['label' => 'Puestos por instalación', 'value' => (string) $postsNow, 'hint' => 'plan '.$postsPlan],
                ['label' => 'Empleados por puesto', 'value' => (string) $perPostNow, 'hint' => 'plan '.$perPostPlan],
                ['label' => 'Empleados totales', 'value' => $employeesUsed.' / '.$employeeCap, 'hint' => 'plan '.$planCap.(((int) ($zentra['extra_employees'] ?? 0)) > 0 ? ' + '.(int) $zentra['extra_employees'] : '')],
            ];
            $payRows = $reader->prepare(
                'SELECT status, amount, method, paid_at, created_at FROM zentra.commercial_payments
                 WHERE security_company_id = ? ORDER BY created_at DESC LIMIT 6'
            );
            $payRows->execute([$companyId]);
            foreach ($payRows->fetchAll() as $payment) {
                $data['movements'][] = [
                    'date' => (string) ($payment['paid_at'] ?: $payment['created_at']),
                    'title' => 'Pago '.panel_license_status_label((string) $payment['status']),
                    'detail' => panel_payment_method_label((string) ($payment['method'] ?? '')),
                    'amount' => (float) $payment['amount'],
                    'previous' => null,
                    'tone' => ((string) $payment['status'] === 'completed') ? 'ok' : 'warn',
                ];
            }
            $priceRows = $reader->prepare(
                'SELECT reason, previous_plan, new_plan, previous_amount, new_amount, note, effective_at
                 FROM zentra.company_price_changes WHERE security_company_id = ? ORDER BY effective_at DESC, id DESC LIMIT 6'
            );
            $priceRows->execute([$companyId]);
            foreach ($priceRows->fetchAll() as $change) {
                $data['movements'][] = [
                    'date' => (string) $change['effective_at'],
                    'title' => panel_price_reason_label((string) $change['reason']),
                    'detail' => trim((string) ($change['new_plan'] ?? '').(((string) ($change['note'] ?? '')) !== '' ? ' · '.$change['note'] : '')),
                    'amount' => (float) $change['new_amount'],
                    'previous' => (float) $change['previous_amount'],
                    'tone' => 'info',
                ];
            }
            usort($data['movements'], static fn (array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date']));
            $data['movements'] = array_slice($data['movements'], 0, 6);
        } catch (Throwable) {
        }
        if ($end !== '') {
            $data['renewal_date'] = date('d/m/Y', strtotime($end));
            $data['renewal_days'] = (int) floor((strtotime(date('Y-m-d', strtotime($end))) - strtotime(date('Y-m-d'))) / 86400);
            $data['up_to_date'] = strtotime($end) > time();
        } else {
            $data['up_to_date'] = false;
        }

        return company_plan_overlay($customerId, $data, $product);
    }

    if ($product === 'arzen') {
        company_fill_arzen_resumen($customerId, $data);
    } elseif ($product === 'forjatech') {
        company_fill_forjatech_resumen($customerId, $data);
    }

    return company_plan_overlay($customerId, $data, $product);
}

function company_resumen_html(int $customerId, string $ampliar): string
{
    $product = company_selected_product($customerId);
    $data = company_resumen_data($customerId, $product);
    $renewalClass = ($data['renewal_days'] !== null && $data['renewal_days'] < 45) ? ' is-warn' : '';
    $payClass = ((int) $data['pending_payments'] > 0) ? ' is-warn' : '';
    $installPct = company_pct((int) $data['install_used'], (int) $data['install_cap'] ?: null);
    $html = '<div class="ficha-kpis">'
        .'<article class="ficha-kpi ficha-kpi-plan"><span>Plan</span><strong>'.e((string) $data['plan']).'</strong>'
        .'<p>'.e((string) $data['cost']).' <i>'.e((string) $data['cycle']).'</i></p></article>'
        .'<article class="ficha-kpi"><span>'.e((string) ($data['kpi_label'] ?? 'Instalaciones')).'</span><strong>'.e((string) $data['install_used']).' <i>/ '.e((string) $data['install_cap']).'</i></strong>'
        .'<div class="ficha-cyl"><span style="width:'.max($installPct, $installPct > 0 ? 2 : 0).'%"></span></div></article>'
        .'<article class="ficha-kpi"><span>Clientes</span><strong>'.e((string) $data['clients_active']).' <i>activos</i></strong>'
        .'<p>'.e((string) $data['clients_total']).' en total</p></article>'
        .'<article class="ficha-kpi'.$renewalClass.'"><span>Renovación</span><strong>'
        .e($data['renewal_days'] !== null ? $data['renewal_days'].' días' : '—').'</strong>'
        .'<p>'.e((string) $data['renewal_date']).'</p></article>'
        .'<article class="ficha-kpi'.$payClass.'"><span>Pagos pendientes</span><strong>'.e((string) $data['pending_payments']).'</strong>'
        .'<p>'.e(!empty($data['up_to_date']) ? 'Al día' : 'Revisar cobro').'</p></article>'
        .'</div>';

    $productRows = '';
    foreach ($data['products'] as $row) {
        $productRows .= '<tr><td>'.e((string) $row['label']).'</td><td><span class="ficha-metal">'.e((string) $row['metal']).'</span></td>'
            .'<td>'.e(number_format((int) $row['qty'], 0, ',', '.')).' <i>'.e((string) $row['unit']).'</i></td></tr>';
    }
    if ($productRows === '') {
        $productRows = '<tr><td colspan="3">Sin datos de '.e(company_product_label($product)).' en esta ficha.</td></tr>';
    }
    $html .= '<div class="ficha-split">'
        .'<section class="card ficha-plan">'
        .company_product_switch_html($customerId, $product)
        .'<div class="ficha-plan-head"><div><p class="form-title">'.e((string) $data['plan']).'</p>'
        .'<p class="ficha-muted">'.e(company_product_label($product)).' · '.e((string) $data['cycle_label']).($data['period'] !== '' ? ' · '.$data['period'] : '').'</p></div></div>'
        .'<table><tr><th>Producto</th><th>Plan</th><th>Cantidad</th></tr>'.$productRows.'</table>'
        .'<div class="ficha-plan-total"><div><span>Total contratado</span><strong>'.e((string) $data['cost']).' <i>'.e((string) $data['cycle']).'</i></strong></div></div>'
        .'<div class="ficha-actions">'
        .'<a class="btn" href="'.e(company_plan_url($customerId, 'cambiar-plan', 'mensual', $product)).'">Cambiar plan</a>'
        .'<a class="btn ficha-btn-ghost" href="/index.php?p=pagos&amp;ficha='.$customerId.'&amp;producto='.e($product).'">Pagar factura</a>'
        .'<details class="ficha-more"><summary>Más acciones</summary>'
        .'<a href="'.e(company_product_url($customerId, $product, 'expediente')).'">Ver expediente</a>'
        .'<a href="'.e(company_product_url($customerId, $product, 'historial')).'">Ver historial</a>'
        .'<a href="'.e(company_support_url($customerId, $product)).'">Soporte</a></details>'
        .'</div></section>'
        .'<section class="card ficha-quotas"><div class="ficha-plan-head"><div><p class="form-title">Cupos y ampliaciones</p>'
        .'<p class="ficha-muted">Uso frente a lo contratado.</p></div></div>';
    if ($data['bars'] === []) {
        $html .= '<p class="ficha-muted">Sin cupos de '.e(company_product_label($product)).' para esta empresa.</p>';
    }
    foreach ($data['bars'] as $bar) {
        $html .= company_bar_html((string) $bar['label'], (int) $bar['used'], $bar['capacity'] !== null ? (int) $bar['capacity'] : null, (string) $bar['unit']);
    }
    if ($data['chips'] !== []) {
        $html .= '<div class="ficha-chips">';
        foreach ($data['chips'] as $chip) {
            $html .= '<div class="ficha-chip"><span>'.e((string) $chip['label']).'</span><b>'.e((string) $chip['value']).'</b><i>'.e((string) $chip['hint']).'</i></div>';
        }
        $html .= '</div>';
    }
    $html .= $ampliar.'</section></div>';

    $html .= '<section class="card ficha-moves"><div class="ficha-plan-head"><div><p class="form-title">Movimientos</p>'
        .'<p class="ficha-muted">Pagos y cambios de precio recientes</p></div>'
        .'<a class="dash-link" href="'.e(company_product_url($customerId, $product, 'historial')).'">Ver todo</a></div>';
    if ($data['movements'] === []) {
        $html .= '<p class="ficha-muted">Sin movimientos registrados.</p>';
    } else {
        $html .= '<ul class="ficha-move-list">';
        foreach ($data['movements'] as $move) {
            $html .= '<li><span class="ficha-dot is-'.e((string) $move['tone']).'"></span>'
                .'<time>'.e($move['date'] !== '' ? date('d/m/Y', strtotime((string) $move['date'])) : '—').'</time>'
                .'<div><b>'.e((string) $move['title']).'</b>'
                .(((string) $move['detail']) !== '' ? '<i>'.e((string) $move['detail']).'</i>' : '')
                .'</div><strong>';
            if ($move['previous'] !== null) {
                $html .= '<s>'.e(company_money_pesos((float) $move['previous'])).'</s> ';
            }
            $html .= e(company_money_pesos((float) $move['amount'])).'</strong></li>';
        }
        $html .= '</ul>';
    }
    $html .= '</section>';

    return $html;
}

function company_logo_preview_url(int $customerId): string
{
    $row = customer_row($customerId);
    if ($row && !empty($row['logo_path']) && is_file(company_logo_dir().'/'.basename((string) $row['logo_path']))) {
        return '/index.php?p=empresa-logo&id='.$customerId;
    }
    $zentra = company_zentra_row($customerId);
    if ($zentra && !empty($zentra['logo_path'])) {
        return '/index.php?p=empresa-logo&id='.$customerId.'&src=zentra';
    }

    return '';
}

function company_profile_branding(int $customerId): array
{
    company_ficha_ensure_schema();
    $row = customer_row($customerId) ?? [];
    $intro = (string) ($row['field_sheet_intro'] ?? '');
    $party = (string) ($row['party_type'] ?? '');
    $zentra = company_zentra_row($customerId);
    if ($intro === '' && $zentra) {
        $intro = (string) ($zentra['field_sheet_intro'] ?? '');
    }
    if ($party === '' && $zentra) {
        $party = (string) ($zentra['party_type'] ?? 'legal_entity');
    }

    return [
        'logo_url' => company_logo_preview_url($customerId),
        'field_sheet_intro' => $intro,
        'party_type' => $party !== '' ? $party : 'legal_entity',
    ];
}

function company_save_logo(int $customerId): ?string
{
    company_ficha_ensure_schema();
    if ((string) ($_POST['remove_logo'] ?? '') === '1') {
        $row = customer_row($customerId);
        if ($row && !empty($row['logo_path'])) {
            $file = company_logo_dir().'/'.basename((string) $row['logo_path']);
            if (is_file($file)) {
                unlink($file);
            }
        }
        customer_store($customerId, ['logo_path' => null]);

        return null;
    }
    if (empty($_FILES['logo']['tmp_name']) || !is_uploaded_file((string) $_FILES['logo']['tmp_name'])) {
        return null;
    }
    $tmp = (string) $_FILES['logo']['tmp_name'];
    $size = (int) ($_FILES['logo']['size'] ?? 0);
    $info = @getimagesize($tmp);
    $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
    $ext = match ($mime) {
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        default => '',
    };
    if ($ext === '' || $size < 1 || $size > 2_097_152) {
        return 'El logo debe ser PNG, JPG o WebP de máximo 2 MB.';
    }
    $name = $customerId.'.'.$ext;
    $dest = company_logo_dir().'/'.$name;
    foreach (glob(company_logo_dir().'/'.$customerId.'.*') ?: [] as $old) {
        if (is_file($old)) {
            unlink($old);
        }
    }
    if (!move_uploaded_file($tmp, $dest)) {
        return 'No se pudo guardar el logo.';
    }
    customer_store($customerId, ['logo_path' => $name]);

    return null;
}

function company_push_branding(int $customerId): void
{
    $row = customer_row($customerId);
    if (!$row) {
        return;
    }
    $zentraKey = company_zentra_key($customerId);
    if ($zentraKey !== null && ctype_digit($zentraKey)) {
        $logoPath = null;
        if (!empty($row['logo_path'])) {
            $src = company_logo_dir().'/'.basename((string) $row['logo_path']);
            if (is_file($src)) {
                $ext = pathinfo($src, PATHINFO_EXTENSION) ?: 'png';
                $relative = 'companies/'.$zentraKey.'/logo.'.$ext;
                foreach ([
                    'C:/laragon/www/Zentra/storage/app/private/'.$relative,
                    'C:/laragon/www/Zentra/storage/app/'.$relative,
                ] as $dest) {
                    $dir = dirname($dest);
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                    copy($src, $dest);
                    $logoPath = $relative;
                }
            }
        }
        try {
            product_pdo()->prepare(
                'UPDATE zentra.security_companies SET logo_path = ?, field_sheet_intro = ?, party_type = ?, updated_at = NOW() WHERE id = ? AND deleted_at IS NULL'
            )->execute([
                $logoPath,
                ($row['field_sheet_intro'] ?? '') !== '' ? $row['field_sheet_intro'] : null,
                ($row['party_type'] ?? '') !== '' ? $row['party_type'] : 'legal_entity',
                (int) $zentraKey,
            ]);
        } catch (Throwable) {
        }
    }
    foreach (customer_source_links($customerId) as $link) {
        $database = (string) ($link['source_database'] ?? '');
        $table = (string) ($link['source_table'] ?? '');
        if ($table !== 'shop_settings' || !preg_match('/^[a-z0-9_]+$/', $database) || empty($row['logo_path'])) {
            continue;
        }
        $src = company_logo_dir().'/'.basename((string) $row['logo_path']);
        if (!is_file($src)) {
            continue;
        }
        $relative = 'marca/wcodex-'.$customerId.'.'.(pathinfo($src, PATHINFO_EXTENSION) ?: 'png');
        $dest = 'C:/laragon/www/forjatech/storage/app/private/'.$relative;
        $dir = dirname($dest);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        copy($src, $dest);
        try {
            product_pdo()->prepare('UPDATE `'.$database.'`.shop_settings SET logo_path = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$relative, (int) $link['source_key']]);
        } catch (Throwable) {
        }
    }
}

function page_company_logo(): never
{
    require_user();
    company_ficha_ensure_schema();
    $id = (int) ($_GET['id'] ?? 0);
    $row = $id > 0 ? customer_row($id) : null;
    $file = '';
    $mime = 'image/png';
    if ($row && !empty($row['logo_path'])) {
        $candidate = company_logo_dir().'/'.basename((string) $row['logo_path']);
        if (is_file($candidate)) {
            $file = $candidate;
        }
    }
    if ($file === '' && (string) ($_GET['src'] ?? '') === 'zentra') {
        $zentra = company_zentra_row($id);
        $relative = (string) ($zentra['logo_path'] ?? '');
        foreach ([
            'C:/laragon/www/Zentra/storage/app/private/'.$relative,
            'C:/laragon/www/Zentra/storage/app/'.$relative,
        ] as $candidate) {
            if ($relative !== '' && is_file($candidate)) {
                $file = $candidate;
                break;
            }
        }
    }
    if ($file === '') {
        http_response_code(404);
        exit;
    }
    $info = @getimagesize($file);
    if (is_array($info) && !empty($info['mime'])) {
        $mime = (string) $info['mime'];
    }
    header('Content-Type: '.$mime);
    header('Content-Length: '.(string) filesize($file));
    readfile($file);
    exit;
}

function company_perfil_html(array $edit, string $notice, string $navIgnored = ''): string
{
    unset($navIgnored);
    $id = (int) $edit['id'];
    $brand = company_profile_branding($id);
    $location = company_location_fields($edit);
    $hasCentra = customer_has_centra($id);
    $hasSupervisors = company_has_centra_supervisors($id);
    $value = static fn (string $key): string => e((string) ($edit[$key] ?? ''));
    $revistaNote = $hasCentra && $hasSupervisors
        ? 'Este encabezado se copia en cada revista de supervisores de Centra.'
        : 'Solo aplica si la empresa tiene contratado Centra con supervisores.';
    $revistaDisabled = $hasCentra && $hasSupervisors ? '' : ' disabled';
    $logoSrc = $brand['logo_url'];
    $geoConfig = [
        'latitude' => $location['latitude'] !== '' ? $location['latitude'] : null,
        'longitude' => $location['longitude'] !== '' ? $location['longitude'] : null,
        'maps' => company_maps_config(),
    ];

    return $notice.'<form class="card" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="id" value="'.$id.'">'
        .'<input type="hidden" name="form" value="perfil">'
        .'<p class="form-title">Perfil y ubicación</p><div class="form-grid">'
        .'<p class="form-section">Empresa</p>'
        .'<div class="field"><label for="party_type">Tipo de suscriptor</label><select id="party_type" name="party_type">'
        .'<option value="legal_entity"'.($brand['party_type'] === 'legal_entity' ? ' selected' : '').'>Persona jurídica</option>'
        .'<option value="natural_person"'.($brand['party_type'] === 'natural_person' ? ' selected' : '').'>Persona natural</option>'
        .'</select></div>'
        .'<div class="field"><label for="legal_name">Razón social</label><input id="legal_name" name="legal_name" value="'.$value('legal_name').'" required></div>'
        .'<div class="field"><label for="trade_name">Nombre comercial</label><input id="trade_name" name="trade_name" value="'.$value('trade_name').'"></div>'
        .'<div class="field"><label for="tax_id">NIT</label><input id="tax_id" name="tax_id" value="'.$value('tax_id').'"></div>'
        .'<p class="form-section">Contacto</p>'
        .'<div class="field"><label for="contact_name">Contacto</label><input id="contact_name" name="contact_name" value="'.$value('contact_name').'" required></div>'
        .'<div class="field"><label for="contact_email">Correo</label><input id="contact_email" name="contact_email" type="email" value="'.$value('contact_email').'" required></div>'
        .'<div class="field"><label for="contact_phone">Teléfono</label><input id="contact_phone" name="contact_phone" value="'.$value('contact_phone').'"></div>'
        .select_field('status', 'Estado', '<option value="prospect"'.(($edit['status'] ?? '') === 'prospect' ? ' selected' : '').'>Prospecto</option><option value="active"'.(($edit['status'] ?? '') === 'active' ? ' selected' : '').'>Activo</option><option value="suspended"'.(($edit['status'] ?? '') === 'suspended' ? ' selected' : '').'>Suspendido</option><option value="ended"'.(($edit['status'] ?? '') === 'ended' ? ' selected' : '').'>Terminado</option>')
        .'<p class="form-section">Ubicación</p>'
        .'<div class="field ficha-geo" data-company-geo data-geo-config="'.e(json_encode($geoConfig, JSON_UNESCAPED_UNICODE)).'">'
        .'<label for="address">Dirección</label>'
        .'<div class="ficha-geo-row"><input id="address" name="address" data-geo-address value="'.e($location['address']).'" placeholder="Calle, barrio…">'
        .'<button type="button" class="ficha-geo-pin" data-geo-open title="Seleccionar en mapa" aria-label="Seleccionar ubicación en mapa">⌖</button></div>'
        .'<p class="ficha-muted">Puedes editar el texto sin cambiar las coordenadas. Usa el mapa para fijar la ubicación.</p>'
        .'<div class="ficha-geo-city"><div class="field"><label for="city">Ciudad</label><input id="city" name="city" data-geo-city value="'.e($location['city']).'" placeholder="Municipio / ciudad"></div>'
        .'<div class="field"><label for="department">Departamento</label><input id="department" name="department" data-geo-department value="'.e($location['department']).'" placeholder="Departamento"></div></div>'
        .'<input type="hidden" name="latitude" data-geo-lat value="'.e($location['latitude']).'">'
        .'<input type="hidden" name="longitude" data-geo-lng value="'.e($location['longitude']).'">'
        .'<p class="ficha-muted" data-geo-coords hidden></p></div>'
        .'<p class="form-section">Encabezado de revista de supervisores</p>'
        .'<div class="field ficha-revista"><label for="field_sheet_intro">Encabezado de la revista</label>'
        .'<textarea id="field_sheet_intro" name="field_sheet_intro" rows="6"'.$revistaDisabled.'>'.e((string) $brand['field_sheet_intro']).'</textarea>'
        .'<p class="ficha-muted">'.$revistaNote.'</p></div>'
        .'<p class="form-section">Marca</p>'
        .'<div class="field ficha-logo-field" data-company-logo>'
        .'<label>Logo de la empresa</label>'
        .'<input data-logo-picker type="file" accept="image/png,image/jpeg,image/webp" hidden>'
        .'<input data-logo-input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" hidden>'
        .'<input data-logo-remove type="hidden" name="remove_logo" value="0">'
        .'<div class="ficha-logo-drop" data-logo-dropzone tabindex="0" role="button" aria-label="Selecciona, pega o arrastra el logo">'
        .'<div data-logo-empty'.($logoSrc !== '' ? ' hidden' : '').'><p>Selecciona, pega o arrastra el logo</p><span>PNG, JPG o WebP · máximo 2 MB · Ctrl+B para pegar</span></div>'
        .'<div data-logo-preview'.($logoSrc === '' ? ' hidden' : '').'><img data-logo-preview-img class="ficha-logo" src="'.e($logoSrc).'" alt="Logo de la empresa">'
        .'<div class="ficha-logo-actions"><button type="button" data-logo-change>Cambiar</button><button type="button" class="ficha-btn-ghost" data-logo-clear>Quitar</button></div></div>'
        .'</div>'
        .'<p class="ficha-logo-error" data-logo-error hidden></p>'
        .'<div class="ficha-logo-editor" data-logo-editor hidden>'
        .'<div class="ficha-logo-editor-card">'
        .'<p class="form-title">Ajustar logo</p>'
        .'<p class="ficha-muted">Gira y arrastra para encuadrar en cuadrado.</p>'
        .'<div class="ficha-logo-stage"><canvas data-logo-canvas></canvas></div>'
        .'<p class="ficha-logo-editor-actions"><button type="button" class="ficha-btn-ghost" data-logo-rotate>Girar</button>'
        .'<button type="button" class="ficha-btn-ghost" data-logo-cancel>Cancelar</button>'
        .'<button type="button" data-logo-accept>Aceptar</button></p>'
        .'</div></div></div>'
        .'<p class="form-actions"><button type="submit">Guardar ficha</button></p></div></form>'
        .'<div class="ficha-geo-modal" data-geo-modal hidden>'
        .'<div class="ficha-geo-backdrop" data-geo-close></div>'
        .'<div class="ficha-geo-dialog" role="dialog" aria-modal="true" aria-labelledby="ficha-geo-title">'
        .'<div class="ficha-geo-head"><div><p class="form-title" id="ficha-geo-title">Seleccionar ubicación</p>'
        .'<p class="ficha-muted">Busca un lugar o mueve el pin en el mapa.</p></div>'
        .'<button type="button" class="ficha-btn-ghost" data-geo-close>Cerrar</button></div>'
        .'<div class="ficha-geo-body">'
        .'<p class="ficha-banner ficha-banner-warn" data-geo-missing-key hidden>Configura GOOGLE_MAPS_API_KEY para buscar y mostrar el mapa.</p>'
        .'<div class="ficha-geo-search"><input type="text" data-geo-search placeholder="Buscar dirección, empresa o lugar…" autocomplete="off">'
        .'<ul data-geo-suggestions hidden></ul>'
        .'<p class="ficha-muted" data-geo-searching hidden>Buscando…</p></div>'
        .'<div class="ficha-geo-map" data-geo-map></div>'
        .'<p class="ficha-muted" data-geo-label>Sin ubicación seleccionada</p>'
        .'<p class="ficha-geo-comuna" data-geo-comuna hidden></p>'
        .'<p class="ficha-muted" data-geo-outside hidden>Fuera del perímetro urbano de Cali. El área sale de la dirección.</p>'
        .'</div>'
        .'<div class="ficha-geo-foot"><button type="button" class="ficha-btn-ghost" data-geo-close>Cancelar</button>'
        .'<button type="button" data-geo-confirm disabled>Usar esta ubicación</button></div>'
        .'</div></div>'
        .'<script src="/js/company-logo-field.js?v=2"></script>'
        .'<script src="/js/company-geo-address.js?v=5"></script>';
}
