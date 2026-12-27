<?php

declare(strict_types=1);

function installation_safe_name(string $name): string
{
    return preg_match('/^[A-Za-z0-9_]+$/', $name) === 1 ? $name : '';
}

function installation_known_profiles(): array
{
    return [
        'arzen' => [
            'host' => env_value('ARZEN_HOST') ?: 'arzen.test',
            'url' => rtrim(env_value('ARZEN_URL') ?: 'http://arzen.test', '/'),
            'database' => env_value('ARZEN_DATABASE') ?: 'arzen',
        ],
        'napoles' => [
            'host' => env_value('NAPOLES_HOST') ?: 'napoles.test',
            'url' => rtrim(env_value('NAPOLES_URL') ?: 'http://napoles.test', '/'),
            'database' => env_value('NAPOLES_DATABASE') ?: 'napoles',
        ],
        'zentra' => [
            'host' => env_value('ZENTRA_HOST') ?: 'zentra.test',
            'url' => rtrim(env_value('ZENTRA_URL') ?: 'http://zentra.test', '/'),
            'database' => env_value('ZENTRA_DATABASE') ?: 'zentra',
        ],
        'forjatech' => [
            'host' => env_value('FORJATECH_HOST') ?: 'forjatech.test',
            'url' => rtrim(env_value('FORJATECH_URL') ?: 'http://forjatech.test', '/'),
            'database' => env_value('FORJATECH_DATABASE') ?: 'forjatech',
        ],
    ];
}

function installation_kind_for_product(string $productCode): string
{
    return match ($productCode) {
        'arzen' => 'arzen',
        'zentra', 'centra' => 'zentra',
        'forjatech' => 'forjatech',
        default => $productCode,
    };
}

function product_public_code(string $code): string
{
    return $code === 'centra' ? 'zentra' : $code;
}

function product_public_name(string $code, string $name): string
{
    return $code === 'centra' ? 'Zentra' : $name;
}

function installation_from_row(array $row): array
{
    $label = strtolower(trim((string) $row['label']));
    $hostname = strtolower(trim((string) $row['hostname']));
    $productCode = strtolower(trim((string) $row['product_code']));
    $kind = installation_kind_for_product($productCode);
    $profiles = installation_known_profiles();
    $profile = $profiles[$label] ?? null;

    if (is_array($profile)) {
        $url = $profile['url'];
        $host = (string) (parse_url($url, PHP_URL_HOST) ?: $profile['host']);
        $database = installation_safe_name((string) $profile['database']);
    } else {
        $scheme = env_value('APP_ENV') === 'local' ? 'http' : 'https';
        $host = $hostname !== '' ? $hostname : $label;
        $url = $scheme.'://'.$host;
        $database = installation_safe_name($label);
    }

    $brand = trim((string) ($row['brand_name'] ?? ''));
    $customer = trim((string) ($row['customer_name'] ?? ''));
    $title = $brand !== '' ? $brand : ($customer !== '' ? $customer : $label);

    return [
        'id' => (string) $row['id'],
        'label' => $label,
        'hostname' => $hostname,
        'product' => product_public_name($productCode, (string) $row['product_name']),
        'title' => $title,
        'host' => $host,
        'url' => $url,
        'database' => $database,
        'kind' => $kind,
        'sso' => $kind === 'arzen' || $kind === 'forjatech',
        'customer_name' => $customer,
        'customer_id' => (int) ($row['customer_id'] ?? 0),
    ];
}

function installation_rows(): array
{
    return db()->query(
        'SELECT subdomains.id, subdomains.label, subdomains.hostname, subdomains.presentation, subdomains.brand_name, subdomains.is_active,
                subdomains.customer_id, products.code AS product_code, products.name AS product_name,
                customers.legal_name AS customer_name
         FROM subdomains
         INNER JOIN products ON products.id = subdomains.product_id
         INNER JOIN customers ON customers.id = subdomains.customer_id
         ORDER BY subdomains.label, subdomains.id'
    )->fetchAll();
}

function installations_catalog(): array
{
    $installations = [];
    foreach (installation_rows() as $row) {
        $installations[] = installation_from_row($row);
    }

    return $installations;
}

function installation_by_id(string $id): ?array
{
    if (preg_match('/^[1-9][0-9]*$/', $id) !== 1) {
        return null;
    }

    $statement = db()->prepare(
        'SELECT subdomains.id, subdomains.label, subdomains.hostname, subdomains.presentation, subdomains.brand_name, subdomains.is_active,
                subdomains.customer_id, products.code AS product_code, products.name AS product_name,
                customers.legal_name AS customer_name
         FROM subdomains
         INNER JOIN products ON products.id = subdomains.product_id
         INNER JOIN customers ON customers.id = subdomains.customer_id
         WHERE subdomains.id = ?
         LIMIT 1'
    );
    $statement->execute([(int) $id]);
    $row = $statement->fetch();

    return $row ? installation_from_row($row) : null;
}

function installation_brand_names(): array
{
    $names = [];
    foreach (installations_catalog() as $installation) {
        $title = trim((string) $installation['title']);
        if ($title !== '') {
            $names[] = $title;
        }
    }

    return $names;
}

function product_reader(): PDO
{
    $reader = function_exists('read_db') ? read_db() : null;

    return $reader instanceof PDO ? $reader : product_pdo();
}

function product_pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $user = env_value('PRODUCT_DB_USERNAME') ?: env_value('DB_USERNAME');
        $password = env_value('PRODUCT_DB_PASSWORD');
        if ($password === '' && env_value('PRODUCT_DB_USERNAME') === '') {
            $password = env_value('DB_PASSWORD');
        }
        $pdo = new PDO(
            'mysql:host='.env_value('DB_HOST').';port='.(env_value('DB_PORT') ?: '3306').';charset=utf8mb4',
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }

    return $pdo;
}

function database_exists(string $database): bool
{
    $statement = product_reader()->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $statement->execute([$database]);

    return (bool) $statement->fetchColumn();
}

function table_exists(string $database, string $table): bool
{
    $statement = product_reader()->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
    $statement->execute([$database, $table]);

    return (bool) $statement->fetchColumn();
}

function installation_snapshot(array $installation): array
{
    $snapshot = [
        'available' => false,
        'client_name' => '—',
        'client_email' => '—',
        'client_city' => '—',
        'license_status' => '—',
        'license_starts' => '—',
        'license_ends' => '—',
        'white_label' => false,
        'white_label_supported' => $installation['kind'] === 'arzen',
        'company_label' => '',
        'notes' => '',
        'error' => '',
        'license' => null,
    ];

    if ($installation['database'] === '' || ! database_exists($installation['database'])) {
        $snapshot['error'] = 'La base '.($installation['database'] !== '' ? $installation['database'] : 'de la instalación').' no está disponible.';

        return $snapshot;
    }

    try {
        $pdo = product_pdo();
        $db = $installation['database'];

        if ($installation['kind'] === 'arzen') {
            if (table_exists($db, 'company_settings')) {
                $company = $pdo->query('SELECT legal_name, email, city FROM `'.$db.'`.company_settings ORDER BY id LIMIT 1')->fetch();
                if ($company) {
                    $snapshot['client_name'] = (string) ($company['legal_name'] ?: '—');
                    $snapshot['client_email'] = (string) ($company['email'] ?: '—');
                    $snapshot['client_city'] = (string) ($company['city'] ?: '—');
                }
            }
            if (table_exists($db, 'licenses')) {
                $license = $pdo->query('SELECT id, status, trial_ends_at, expires_at, white_label_enabled, company_label, notes FROM `'.$db.'`.licenses ORDER BY id LIMIT 1')->fetch();
                if ($license) {
                    $snapshot['license'] = $license;
                    $snapshot['license_status'] = (string) $license['status'];
                    $snapshot['license_starts'] = (string) ($license['trial_ends_at'] ?: '—');
                    $snapshot['license_ends'] = (string) ($license['expires_at'] ?: 'abierta');
                    $snapshot['white_label'] = (int) $license['white_label_enabled'] === 1;
                    $snapshot['company_label'] = (string) ($license['company_label'] ?? '');
                    $snapshot['notes'] = (string) ($license['notes'] ?? '');
                } else {
                    $snapshot['license_status'] = 'sin registro';
                }
            }
            $snapshot['available'] = true;

            return $snapshot;
        }

        if ($installation['kind'] === 'zentra') {
            if (table_exists($db, 'security_companies')) {
                $company = $pdo->query('SELECT legal_name, email, city FROM `'.$db.'`.security_companies WHERE deleted_at IS NULL ORDER BY id LIMIT 1')->fetch();
                if ($company) {
                    $snapshot['client_name'] = (string) ($company['legal_name'] ?: '—');
                    $snapshot['client_email'] = (string) ($company['email'] ?: '—');
                    $snapshot['client_city'] = (string) ($company['city'] ?: '—');
                } else {
                    $snapshot['client_name'] = 'Sin empresas';
                }
            }
            $snapshot['license_status'] = 'en producto';
            $snapshot['available'] = true;

            return $snapshot;
        }

        if ($installation['kind'] === 'forjatech') {
            if (table_exists($db, 'tenants')) {
                $tenant = $pdo->query('SELECT id, name, plan, status, license_starts_at, license_ends_at FROM `'.$db.'`.tenants ORDER BY name LIMIT 1')->fetch();
                if ($tenant) {
                    $snapshot['license'] = $tenant;
                    $snapshot['client_name'] = (string) $tenant['name'];
                    $snapshot['license_status'] = (string) $tenant['status'].' · '.$tenant['plan'];
                    $snapshot['license_starts'] = (string) ($tenant['license_starts_at'] ?: '—');
                    $snapshot['license_ends'] = (string) ($tenant['license_ends_at'] ?: 'abierta');
                }
            }
            $snapshot['available'] = true;

            return $snapshot;
        }
    } catch (Throwable $exception) {
        $snapshot['error'] = 'No se pudo leer la instalación.';
    }

    return $snapshot;
}
