<?php

declare(strict_types=1);

function sync_secret(): string
{
    return env_value('CLIENT_SYNC_SECRET');
}

function sync_sign(string $timestamp, string $body): string
{
    return hash_hmac('sha256', $timestamp.'.'.$body, sync_secret());
}

function sync_verify_request(): array
{
    $secret = sync_secret();
    if ($secret === '') {
        http_response_code(503);
        exit('Sincronización no configurada.');
    }
    $timestamp = (string) ($_SERVER['HTTP_X_WCODEX_TIMESTAMP'] ?? '');
    $signature = (string) ($_SERVER['HTTP_X_WCODEX_SIGNATURE'] ?? '');
    $body = (string) file_get_contents('php://input');
    if ($timestamp === '' || abs(time() - (int) $timestamp) > 120) {
        http_response_code(401);
        exit('Firma vencida.');
    }
    if (!hash_equals(sync_sign($timestamp, $body), $signature)) {
        http_response_code(401);
        exit('Firma inválida.');
    }
    $payload = json_decode($body, true);

    return is_array($payload) ? $payload : [];
}

function customer_canonical_from_zentra(array $company): array
{
    return customer_canonical_fields($company, 'tax_id');
}

function customer_canonical_from_arzen(array $company): array
{
    $fields = customer_canonical_fields($company, 'nit');
    if ($fields['trade_name'] === null) {
        $fields['trade_name'] = $fields['legal_name'] !== '' ? $fields['legal_name'] : null;
    }

    return $fields;
}

function customer_canonical_from_forjatech(array $company): array
{
    $fields = customer_canonical_fields($company, 'nit');
    $fields['department'] = null;

    return $fields;
}

function customer_canonical_fields(array $company, string $taxKey): array
{
    return [
        'legal_name' => trim((string) ($company['legal_name'] ?? '')),
        'trade_name' => trim((string) ($company['trade_name'] ?? '')) ?: null,
        'tax_id' => trim((string) ($company[$taxKey] ?? '')) ?: null,
        'contact_email' => mb_strtolower(trim((string) ($company['email'] ?? ''))),
        'contact_phone' => trim((string) ($company['phone'] ?? '')) ?: null,
        'city' => trim((string) ($company['city'] ?? '')) ?: null,
        'address' => trim((string) ($company['address'] ?? '')) ?: null,
        'department' => trim((string) ($company['department'] ?? '')) ?: null,
        'latitude' => isset($company['latitude']) && $company['latitude'] !== '' && $company['latitude'] !== null
            ? (string) $company['latitude']
            : null,
        'longitude' => isset($company['longitude']) && $company['longitude'] !== '' && $company['longitude'] !== null
            ? (string) $company['longitude']
            : null,
    ];
}

function zentra_company_row(string $companyId): ?array
{
    if (!database_exists('zentra')) {
        return null;
    }
    $statement = product_pdo()->prepare(
        'SELECT id, legal_name, trade_name, tax_id, email, phone, city, address, department, latitude, longitude
         FROM zentra.security_companies WHERE id = ? AND deleted_at IS NULL LIMIT 1'
    );
    $statement->execute([(int) $companyId]);
    $row = $statement->fetch();

    return $row ?: null;
}

function customer_link(string $database, string $table, string $key): ?array
{
    $statement = db()->prepare(
        'SELECT * FROM source_links WHERE source_database = ? AND source_table = ? AND source_key = ? LIMIT 1'
    );
    $statement->execute([$database, $table, $key]);
    $row = $statement->fetch();

    return $row ?: null;
}

function panel_columns(string $table, bool $forget = false): array
{
    static $cache = [];
    if (!preg_match('/^[a-z_]+$/', $table)) {
        return [];
    }
    if ($forget) {
        unset($cache[$table]);

        return [];
    }
    if (!isset($cache[$table])) {
        try {
            $cache[$table] = [];
            foreach (db()->query('SHOW COLUMNS FROM `'.$table.'`') as $column) {
                $cache[$table][(string) $column['Field']] = true;
            }
        } catch (Throwable) {
            $cache[$table] = [];
        }
    }

    return $cache[$table];
}

function panel_has_column(string $table, string $column): bool
{
    return isset(panel_columns($table)[$column]);
}

function panel_columns_forget(string $table): void
{
    panel_columns($table, true);
}

function customer_store(int $id, array $values): int
{
    $allowed = panel_columns('customers');
    $data = [];
    foreach ($values as $column => $value) {
        if (isset($allowed[$column])) {
            $data[$column] = $value;
        }
    }
    if ($id > 0) {
        $sets = ['updated_at = NOW()'];
        $params = [];
        foreach ($data as $column => $value) {
            $sets[] = '`'.$column.'` = ?';
            $params[] = $value;
        }
        $params[] = $id;
        db()->prepare('UPDATE customers SET '.implode(', ', $sets).' WHERE id = ?')->execute($params);

        return $id;
    }
    $names = array_keys($data);
    $names[] = 'created_at';
    $names[] = 'updated_at';
    $params = array_values($data);
    $params[] = date('Y-m-d H:i:s');
    $params[] = date('Y-m-d H:i:s');
    db()->prepare(
        'INSERT INTO customers (`'.implode('`, `', $names).'`) VALUES ('.implode(', ', array_fill(0, count($names), '?')).')'
    )->execute($params);

    return (int) db()->lastInsertId();
}

function customer_panel_row(int $customerId): ?array
{
    $wanted = ['legal_name', 'trade_name', 'tax_id', 'contact_email', 'contact_phone', 'city', 'address', 'department', 'latitude', 'longitude'];
    $have = array_values(array_filter($wanted, static fn (string $column): bool => panel_has_column('customers', $column)));
    if ($have === []) {
        return null;
    }
    $statement = db()->prepare('SELECT `'.implode('`, `', $have).'` FROM customers WHERE id = ?');
    $statement->execute([$customerId]);
    $row = $statement->fetch();
    if (!$row) {
        return null;
    }
    foreach ($wanted as $column) {
        $row[$column] = $row[$column] ?? null;
    }

    return $row;
}

function product_id_by_code(string $code): int
{
    $codes = $code === 'zentra' ? ['zentra', 'centra'] : [$code];
    $statement = db()->prepare('SELECT id FROM products WHERE code = ? LIMIT 1');
    foreach ($codes as $candidate) {
        $statement->execute([$candidate]);
        $id = $statement->fetchColumn();
        if ($id) {
            return (int) $id;
        }
    }

    return 0;
}

function customer_log_sync(int $customerId, string $database, string $table, string $key, string $direction, array $fields): void
{
    if (!panel_has_column('customer_sync_log', 'customer_id')) {
        return;
    }
    db()->prepare(
        'INSERT INTO customer_sync_log (customer_id, source_database, source_table, source_key, direction, fields_json, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())'
    )->execute([$customerId, $database, $table, $key, $direction, json_encode($fields, JSON_UNESCAPED_UNICODE)]);
}

function customer_apply_canonical(int $customerId, array $fields): void
{
    $email = $fields['contact_email'] !== '' ? $fields['contact_email'] : 'sin-correo@wcodex.local';
    customer_store($customerId, [
        'legal_name' => $fields['legal_name'],
        'trade_name' => $fields['trade_name'],
        'tax_id' => $fields['tax_id'],
        'contact_email' => $email,
        'contact_phone' => $fields['contact_phone'],
        'city' => $fields['city'],
        'address' => $fields['address'],
        'department' => $fields['department'],
        'latitude' => $fields['latitude'] ?? null,
        'longitude' => $fields['longitude'] ?? null,
    ]);
}

function customer_product_code(string $database, string $table): string
{
    return match (true) {
        $database === 'zentra' && $table === 'security_companies' => 'zentra',
        $database === 'arzen' || $database === 'napoles' => 'arzen',
        str_starts_with($database, 'forjatech') && $table === 'shop_settings' => 'forjatech',
        default => '',
    };
}

function customer_source_row(string $database, string $table, string $key): ?array
{
    if (!preg_match('/^[a-z0-9_]+$/', $database) || !database_exists($database)) {
        return null;
    }
    $sql = match ($table) {
        'security_companies' => 'SELECT id, legal_name, trade_name, tax_id, email, phone, city, address, department, latitude, longitude FROM `'.$database.'`.security_companies WHERE id = ? AND deleted_at IS NULL LIMIT 1',
        'company_settings' => 'SELECT id, legal_name, nit, email, phone, city, address, department, latitude, longitude FROM `'.$database.'`.company_settings WHERE id = ? LIMIT 1',
        'shop_settings' => 'SELECT id, legal_name, trade_name, nit, email, phone, city, address FROM `'.$database.'`.shop_settings WHERE id = ? LIMIT 1',
        default => '',
    };
    if ($sql === '') {
        return null;
    }
    $statement = product_reader()->prepare($sql);
    $statement->execute([(int) $key]);
    $row = $statement->fetch();

    return $row ?: null;
}

function customer_canonical_from_source(string $database, string $table, array $row): array
{
    return match ($table) {
        'security_companies' => customer_canonical_from_zentra($row),
        'company_settings' => customer_canonical_from_arzen($row),
        'shop_settings' => customer_canonical_from_forjatech($row),
        default => customer_canonical_fields($row, 'tax_id'),
    };
}

function customer_ensure_link(string $database, string $table, string $key, int $customerId): void
{
    $link = customer_link($database, $table, $key);
    if ($link) {
        if (panel_has_column('source_links', 'customer_id')) {
            db()->prepare('UPDATE source_links SET customer_id = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$customerId, (int) $link['id']]);
        }

        return;
    }
    $code = customer_product_code($database, $table);
    $productId = $code === '' ? 0 : product_id_by_code($code);
    if ($productId < 1) {
        return;
    }
    if (panel_has_column('source_links', 'customer_id')) {
        db()->prepare(
            'INSERT INTO source_links (product_id, customer_id, source_database, source_table, source_key, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        )->execute([$productId, $customerId, $database, $table, $key]);

        return;
    }
    db()->prepare(
        'INSERT INTO source_links (product_id, source_database, source_table, source_key, created_at, updated_at)
         VALUES (?, ?, ?, ?, NOW(), NOW())'
    )->execute([$productId, $database, $table, $key]);
}

function customer_pull_from_source(string $database, string $table, string $key, ?int $customerId = null): int
{
    $row = customer_source_row($database, $table, $key);
    if ($row === null) {
        throw new RuntimeException('La ficha del producto no está disponible.');
    }
    $fields = customer_canonical_from_source($database, $table, $row);
    $link = customer_link($database, $table, $key);
    if ($customerId === null && $link && panel_has_column('source_links', 'customer_id') && !empty($link['customer_id'])) {
        $customerId = (int) $link['customer_id'];
    }
    if ($customerId === null) {
        $customerId = customer_store(0, [
            'legal_name' => $fields['legal_name'],
            'trade_name' => $fields['trade_name'],
            'tax_id' => $fields['tax_id'],
            'contact_name' => $fields['legal_name'],
            'contact_email' => $fields['contact_email'] !== '' ? $fields['contact_email'] : 'sin-correo@wcodex.local',
            'contact_phone' => $fields['contact_phone'],
            'city' => $fields['city'],
            'address' => $fields['address'],
            'department' => $fields['department'],
            'latitude' => $fields['latitude'] ?? null,
            'longitude' => $fields['longitude'] ?? null,
            'status' => 'active',
        ]);
    } else {
        customer_apply_canonical($customerId, $fields);
    }
    customer_ensure_link($database, $table, $key, $customerId);
    customer_log_sync($customerId, $database, $table, $key, 'from_product', $fields);

    return $customerId;
}

function customer_push_to_source(int $customerId, string $database, string $table, string $key): bool
{
    $customer = customer_panel_row($customerId);
    if (!$customer || !preg_match('/^[a-z0-9_]+$/', $database)) {
        return false;
    }
    try {
    if ($table === 'security_companies') {
        return customer_push_to_zentra($customerId, $key);
    }
    if ($table === 'company_settings') {
        product_pdo()->prepare(
            'UPDATE `'.$database.'`.company_settings
             SET legal_name = ?, nit = ?, email = ?, phone = ?, city = ?, address = ?, department = ?, latitude = ?, longitude = ?, updated_at = NOW()
             WHERE id = ?'
        )->execute([
            $customer['legal_name'],
            $customer['tax_id'],
            $customer['contact_email'],
            $customer['contact_phone'],
            $customer['city'],
            $customer['address'],
            $customer['department'],
            $customer['latitude'] ?? null,
            $customer['longitude'] ?? null,
            (int) $key,
        ]);
        product_pdo()->prepare(
            'UPDATE `'.$database.'`.clients
             SET name = ?, legal_name = ?, nit = ?, email = ?, phone = ?, city = ?, address = ?, department = ?, updated_at = NOW()
             WHERE is_own_company = 1'
        )->execute([
            $customer['legal_name'],
            $customer['legal_name'],
            $customer['tax_id'] ?: '-',
            $customer['contact_email'],
            $customer['contact_phone'],
            $customer['city'],
            $customer['address'],
            $customer['department'],
        ]);
    } elseif ($table === 'shop_settings') {
        product_pdo()->prepare(
            'UPDATE `'.$database.'`.shop_settings
             SET legal_name = ?, trade_name = ?, nit = ?, email = ?, phone = ?, city = ?, address = ?, updated_at = NOW()
             WHERE id = ?'
        )->execute([
            $customer['legal_name'],
            $customer['trade_name'] ?: $customer['legal_name'],
            $customer['tax_id'],
            $customer['contact_email'],
            $customer['contact_phone'],
            $customer['city'],
            $customer['address'],
            (int) $key,
        ]);
    } else {
        return false;
    }
    customer_log_sync($customerId, $database, $table, $key, 'to_product', $customer);

    return true;
    } catch (Throwable) {
        return false;
    }
}

function customer_push_linked_products(int $customerId): bool
{
    if (!panel_has_column('source_links', 'customer_id')) {
        return false;
    }
    $statement = db()->prepare('SELECT source_database, source_table, source_key FROM source_links WHERE customer_id = ?');
    $statement->execute([$customerId]);
    $links = $statement->fetchAll();
    if ($links === []) {
        return true;
    }
    $ok = true;
    foreach ($links as $link) {
        $ok = customer_push_to_source(
            $customerId,
            (string) $link['source_database'],
            (string) $link['source_table'],
            (string) $link['source_key']
        ) && $ok;
    }

    return $ok;
}

function customer_push_to_zentra(int $customerId, string $companyId): bool
{
    $customer = customer_panel_row($customerId);
    if (!$customer) {
        return false;
    }
    try {
    product_pdo()->prepare(
        'UPDATE zentra.security_companies
         SET legal_name = ?, trade_name = ?, tax_id = ?, email = ?, phone = ?, city = ?, address = ?, department = ?, latitude = ?, longitude = ?, updated_at = NOW()
         WHERE id = ? AND deleted_at IS NULL'
    )->execute([
        $customer['legal_name'],
        $customer['trade_name'] ?: $customer['legal_name'],
        $customer['tax_id'],
        $customer['contact_email'],
        $customer['contact_phone'],
        $customer['city'],
        $customer['address'],
        $customer['department'],
        $customer['latitude'] ?? null,
        $customer['longitude'] ?? null,
        (int) $companyId,
    ]);
    customer_log_sync($customerId, 'zentra', 'security_companies', $companyId, 'to_product', $customer);

        return true;
    } catch (Throwable) {
        return false;
    }
}

function customer_pull_from_zentra(string $companyId, ?int $customerId = null): int
{
    return customer_pull_from_source('zentra', 'security_companies', $companyId, $customerId);
}

function page_sync_ficha(): never
{
    $payload = sync_verify_request();
    $database = (string) ($payload['source_database'] ?? '');
    $table = (string) ($payload['source_table'] ?? '');
    $key = (string) ($payload['source_key'] ?? '');
    if ($database === '' && isset($payload['company_id'])) {
        $database = 'zentra';
        $table = 'security_companies';
        $key = (string) $payload['company_id'];
    }
    if ($database === '' || $table === '' || $key === '' || !ctype_digit($key)) {
        http_response_code(422);
        exit('Ficha inválida.');
    }
    $link = customer_link($database, $table, $key);
    $customerId = customer_pull_from_source(
        $database,
        $table,
        $key,
        $link && !empty($link['customer_id']) ? (int) $link['customer_id'] : null
    );
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'customer_id' => $customerId]);
    exit;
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
    $database = (string) ($_POST['source_database'] ?? '');
    $table = (string) ($_POST['source_table'] ?? '');
    $key = (string) ($_POST['source_key'] ?? '');
    if ($productId && $database !== '' && $table !== '' && $key !== '') {
        db()->prepare(
            'INSERT IGNORE INTO source_links (product_id, source_database, source_table, source_key, created_at, updated_at)
             VALUES (?, ?, ?, ?, NOW(), NOW())'
        )->execute([(int) $productId, $database, $table, $key]);
        if (in_array($table, ['security_companies', 'company_settings', 'shop_settings'], true)) {
            customer_pull_from_source($database, $table, $key);
        }
    }
    redirect('dashboard');
}
