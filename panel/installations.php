<?php

declare(strict_types=1);

function installations_catalog(): array
{
    return [
        [
            'id' => 'arzen',
            'product' => 'Arzen',
            'title' => 'Arzen',
            'host' => env_value('ARZEN_HOST') ?: 'arzen.test',
            'url' => rtrim(env_value('ARZEN_URL') ?: 'http://arzen.test', '/'),
            'database' => env_value('ARZEN_DATABASE') ?: 'arzen',
            'kind' => 'arzen',
            'sso' => true,
        ],
        [
            'id' => 'napoles',
            'product' => 'Arzen',
            'title' => 'Nápoles',
            'host' => env_value('NAPOLES_HOST') ?: 'napoles.wcodex.cloud',
            'url' => rtrim(env_value('NAPOLES_URL') ?: 'https://napoles.wcodex.cloud', '/'),
            'database' => env_value('NAPOLES_DATABASE') ?: 'napoles',
            'kind' => 'arzen',
            'sso' => true,
        ],
        [
            'id' => 'centra',
            'product' => 'Centra',
            'title' => 'Zentra',
            'host' => env_value('ZENTRA_HOST') ?: 'zentra.test',
            'url' => rtrim(env_value('ZENTRA_URL') ?: 'http://zentra.test', '/'),
            'database' => env_value('ZENTRA_DATABASE') ?: 'zentra',
            'kind' => 'zentra',
            'sso' => false,
        ],
        [
            'id' => 'forjatech',
            'product' => 'Forjatech',
            'title' => 'Forjatech',
            'host' => env_value('FORJATECH_HOST') ?: 'forjatech.test',
            'url' => rtrim(env_value('FORJATECH_URL') ?: 'http://forjatech.test', '/'),
            'database' => env_value('FORJATECH_DATABASE') ?: 'forjatech',
            'kind' => 'forjatech',
            'sso' => false,
        ],
    ];
}

function installation_by_id(string $id): ?array
{
    foreach (installations_catalog() as $installation) {
        if ($installation['id'] === $id) {
            return $installation;
        }
    }

    return null;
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
    $statement = product_pdo()->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $statement->execute([$database]);

    return (bool) $statement->fetchColumn();
}

function table_exists(string $database, string $table): bool
{
    $statement = product_pdo()->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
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

    if (! database_exists($installation['database'])) {
        $snapshot['error'] = 'La base '.$installation['database'].' no está disponible.';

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
