<?php

declare(strict_types=1);

function staff_users_ensure_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $columns = [
        'document_type' => 'ALTER TABLE staff_users ADD COLUMN document_type varchar(8) NULL AFTER name',
        'document_number' => 'ALTER TABLE staff_users ADD COLUMN document_number varchar(30) NULL AFTER document_type',
        'support_email' => 'ALTER TABLE staff_users ADD COLUMN support_email varchar(180) NULL AFTER email',
        'is_archived' => 'ALTER TABLE staff_users ADD COLUMN is_archived tinyint(1) NOT NULL DEFAULT 0 AFTER is_active',
    ];
    $changed = false;
    $addedArchived = false;
    foreach ($columns as $column => $sql) {
        if (!panel_has_column('staff_users', $column)) {
            db()->exec($sql);
            $changed = true;
            if ($column === 'is_archived') {
                $addedArchived = true;
            }
        }
    }
    if ($changed) {
        panel_columns_forget('staff_users');
    }
    if ($addedArchived) {
        db()->exec('UPDATE staff_users SET is_archived = 1 WHERE is_active = 0');
    }

    $indexes = db()->query('SHOW INDEX FROM staff_users')->fetchAll();
    $indexNames = [];
    foreach ($indexes as $index) {
        $indexNames[(string) $index['Key_name']] = true;
    }
    if (!isset($indexNames['staff_users_document'])) {
        db()->exec('ALTER TABLE staff_users ADD UNIQUE KEY staff_users_document (document_type, document_number)');
    }
    if (!isset($indexNames['staff_users_support_email'])) {
        db()->exec('ALTER TABLE staff_users ADD UNIQUE KEY staff_users_support_email (support_email)');
    }

    if (panel_has_column('staff_grants', 'grant_key')) {
        db()->exec('DROP TABLE staff_grants');
        panel_columns_forget('staff_grants');
    }
    db()->exec(
        'CREATE TABLE IF NOT EXISTS staff_grants (
            id int unsigned NOT NULL AUTO_INCREMENT,
            staff_user_id int unsigned NOT NULL,
            customer_id int unsigned NOT NULL,
            created_at datetime DEFAULT NULL,
            updated_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY staff_grants_user_customer (staff_user_id, customer_id),
            KEY staff_grants_customer_id (customer_id),
            CONSTRAINT staff_grants_staff_user_id FOREIGN KEY (staff_user_id) REFERENCES staff_users (id),
            CONSTRAINT staff_grants_customer_id FOREIGN KEY (customer_id) REFERENCES customers (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    db()->exec(
        'CREATE TABLE IF NOT EXISTS staff_user_history (
            id int unsigned NOT NULL AUTO_INCREMENT,
            staff_user_id int unsigned NOT NULL,
            accion varchar(32) NOT NULL,
            detalle text NOT NULL,
            actor_id int unsigned DEFAULT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY (id),
            KEY staff_user_history_staff_user_id (staff_user_id),
            KEY staff_user_history_actor_id (actor_id),
            CONSTRAINT staff_user_history_staff_user_id FOREIGN KEY (staff_user_id) REFERENCES staff_users (id),
            CONSTRAINT staff_user_history_actor_id FOREIGN KEY (actor_id) REFERENCES staff_users (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $ready = true;
}

function staff_roles(): array
{
    return [
        'support' => 'Soporte',
        'sales' => 'Ventas',
        'superadmin' => 'Superadministrador',
    ];
}

function staff_document_types(): array
{
    return [
        'CC' => 'Cédula de ciudadanía',
        'CE' => 'Cédula de extranjería',
        'PPT' => 'PPT',
        'PAS' => 'Pasaporte',
    ];
}

function staff_is_superadmin(?array $user): bool
{
    return ($user['role'] ?? '') === 'superadmin';
}

function staff_allowed_customer_ids(?array $user): ?array
{
    staff_users_ensure_schema();
    if ($user === null) {
        return [];
    }
    if (staff_is_superadmin($user)) {
        return null;
    }
    $statement = db()->prepare('SELECT customer_id FROM staff_grants WHERE staff_user_id = ? ORDER BY customer_id');
    $statement->execute([(int) $user['id']]);

    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

function staff_can_access_customer(?array $user, int $customerId): bool
{
    if ($customerId < 1 || $user === null) {
        return false;
    }
    $allowed = staff_allowed_customer_ids($user);

    return $allowed === null || in_array($customerId, $allowed, true);
}

function staff_filter_empresas_html(string $html, array $user): string
{
    if (staff_is_superadmin($user)) {
        return $html;
    }

    return preg_replace_callback('/<tr\b[^>]*>.*?<\/tr>/is', static function (array $match) use ($user): string {
        $row = $match[0];
        if (!preg_match('/ficha=(\d+)/', $row, $ficha)) {
            return $row;
        }

        return staff_can_access_customer($user, (int) $ficha[1]) ? $row : '';
    }, $html) ?? $html;
}

function staff_require_customer_access(array $user, int $customerId): void
{
    if (!staff_can_access_customer($user, $customerId)) {
        http_response_code(403);
        layout('Empresas', '<p class="err">No tiene acceso a esta empresa.</p>', $user);
        exit;
    }
}

function staff_customer_sql(?array $user, string $column = 'customers.id'): array
{
    $allowed = staff_allowed_customer_ids($user);
    if ($allowed === null) {
        return ['', []];
    }
    if ($allowed === []) {
        return [' AND 1 = 0', []];
    }

    return [' AND '.$column.' IN ('.implode(',', array_fill(0, count($allowed), '?')).')', $allowed];
}

function staff_history_write(int $staffUserId, string $accion, string $detalle, int $actorId): void
{
    db()->prepare(
        'INSERT INTO staff_user_history (staff_user_id, accion, detalle, actor_id, created_at) VALUES (?, ?, ?, ?, NOW())'
    )->execute([$staffUserId, $accion, $detalle, $actorId > 0 ? $actorId : null]);
}

function staff_user_row(int $id): ?array
{
    staff_users_ensure_schema();
    $statement = db()->prepare(
        'SELECT id, name, document_type, document_number, email, support_email, role, is_active, is_archived
         FROM staff_users WHERE id = ?'
    );
    $statement->execute([$id]);
    $row = $statement->fetch();

    return $row ?: null;
}

function staff_user_customer_ids(int $staffUserId): array
{
    $statement = db()->prepare('SELECT customer_id FROM staff_grants WHERE staff_user_id = ? ORDER BY customer_id');
    $statement->execute([$staffUserId]);

    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

function staff_customer_labels(array $ids): string
{
    if ($ids === []) {
        return 'Ninguna';
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = db()->prepare('SELECT legal_name, trade_name FROM customers WHERE id IN ('.$placeholders.') ORDER BY legal_name');
    $statement->execute($ids);
    $names = [];
    foreach ($statement->fetchAll() as $row) {
        $names[] = (string) (($row['trade_name'] ?? '') !== '' ? $row['trade_name'] : $row['legal_name']);
    }

    return $names === [] ? 'Ninguna' : implode(', ', $names);
}

function staff_posted_customer_ids(): array
{
    $raw = $_POST['customer_ids'] ?? [];
    if (!is_array($raw)) {
        return [];
    }
    $ids = [];
    foreach ($raw as $value) {
        $id = (int) $value;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    if ($ids === []) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = db()->prepare('SELECT id FROM customers WHERE id IN ('.$placeholders.')');
    $statement->execute(array_values($ids));

    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

function staff_sync_grants(int $staffUserId, array $customerIds, int $actorId): void
{
    $before = staff_user_customer_ids($staffUserId);
    sort($before);
    $after = $customerIds;
    sort($after);
    if ($before === $after) {
        return;
    }

    db()->prepare('DELETE FROM staff_grants WHERE staff_user_id = ?')->execute([$staffUserId]);
    $insert = db()->prepare(
        'INSERT INTO staff_grants (staff_user_id, customer_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())'
    );
    foreach ($after as $customerId) {
        $insert->execute([$staffUserId, $customerId]);
    }

    $added = array_values(array_diff($after, $before));
    $removed = array_values(array_diff($before, $after));
    if ($added !== []) {
        staff_history_write(
            $staffUserId,
            'asignar_empresas',
            'Empresas asignadas: '.staff_customer_labels($added).($actorId === $staffUserId ? '. Autoasignación registrada.' : ''),
            $actorId
        );
    }
    if ($removed !== []) {
        staff_history_write(
            $staffUserId,
            'quitar_empresas',
            'Empresas retiradas: '.staff_customer_labels($removed).($actorId === $staffUserId ? '. Cambio propio registrado.' : ''),
            $actorId
        );
    }
}

function staff_validate_payload(array $input, bool $creating, int $ignoreId = 0): array
{
    $roles = staff_roles();
    $types = staff_document_types();
    $name = trim((string) ($input['name'] ?? ''));
    $documentType = strtoupper(trim((string) ($input['document_type'] ?? '')));
    $documentNumber = strtoupper(trim((string) ($input['document_number'] ?? '')));
    $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
    $supportEmail = mb_strtolower(trim((string) ($input['support_email'] ?? '')));
    $role = (string) ($input['role'] ?? '');
    $password = (string) ($input['password'] ?? '');
    $isActive = 1;

    if ($name === '' || !isset($types[$documentType]) || $documentNumber === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset($roles[$role])) {
        return ['ok' => false, 'error' => 'Indica nombre, documento, correo personal y rol válidos.'];
    }
    if ($role === 'support' && !filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'El correo de soporte es obligatorio para el rol Soporte.'];
    }
    if ($supportEmail !== '' && !filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'El correo de soporte no es válido.'];
    }
    if ($creating && strlen($password) < 10) {
        return ['ok' => false, 'error' => 'La clave debe tener al menos 10 caracteres.'];
    }
    if (!$creating && $password !== '' && strlen($password) < 10) {
        return ['ok' => false, 'error' => 'La clave debe tener al menos 10 caracteres.'];
    }

    $emailStmt = db()->prepare('SELECT id FROM staff_users WHERE email = ? AND id <> ?');
    $emailStmt->execute([$email, $ignoreId]);
    if ($emailStmt->fetchColumn() !== false) {
        return ['ok' => false, 'error' => 'Ese correo personal ya está registrado.'];
    }
    if ($supportEmail !== '') {
        $supportStmt = db()->prepare('SELECT id FROM staff_users WHERE support_email = ? AND id <> ?');
        $supportStmt->execute([$supportEmail, $ignoreId]);
        if ($supportStmt->fetchColumn() !== false) {
            return ['ok' => false, 'error' => 'Ese correo de soporte ya está registrado.'];
        }
    }
    $docStmt = db()->prepare('SELECT id FROM staff_users WHERE document_type = ? AND document_number = ? AND id <> ?');
    $docStmt->execute([$documentType, $documentNumber, $ignoreId]);
    if ($docStmt->fetchColumn() !== false) {
        return ['ok' => false, 'error' => 'Ese documento ya está registrado.'];
    }

    return [
        'ok' => true,
        'data' => [
            'name' => $name,
            'document_type' => $documentType,
            'document_number' => $documentNumber,
            'email' => $email,
            'support_email' => $supportEmail !== '' ? $supportEmail : null,
            'role' => $role,
            'password' => $password,
            'is_active' => $isActive,
        ],
    ];
}

function staff_active_superadmin_count(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM staff_users WHERE role = 'superadmin' AND is_active = 1 AND is_archived = 0")->fetchColumn();
}

function staff_user_status(array $row): string
{
    if ((int) ($row['is_archived'] ?? 0) === 1) {
        return 'archivado';
    }

    return ((int) ($row['is_active'] ?? 1) === 1) ? 'activo' : 'desactivado';
}

function staff_status_label(string $status): string
{
    return match ($status) {
        'desactivado' => 'Desactivado',
        'archivado' => 'Archivado',
        default => 'Activo',
    };
}

function staff_status_action_button(string $action, int $id, string $name, string $label): string
{
    return '<button type="button" class="staff-action-btn" data-staff-archive="'.e($action).'" data-staff-id="'.$id.'" data-staff-name="'.e($name).'">'.e($label).'</button>';
}

function staff_edit_status_html(array $userRow): string
{
    $id = (int) ($userRow['id'] ?? 0);
    $name = (string) ($userRow['name'] ?? '');
    $status = staff_user_status($userRow);
    $label = staff_status_label($status);
    $actions = '';
    if ($status === 'activo') {
        $actions = staff_status_action_button('desactivar', $id, $name, 'Desactivar');
    } elseif ($status === 'desactivado') {
        $actions = staff_status_action_button('activar', $id, $name, 'Activar');
    } else {
        $actions = staff_status_action_button('desarchivar', $id, $name, 'Desarchivar')
            .' '.staff_status_action_button('activar', $id, $name, 'Activar');
    }

    return '<div class="field"><label>Estado</label><p class="staff-status staff-status--'.$status.'">'.e($label).'</p>'
        .'<p class="staff-status-actions">'.$actions.'</p></div>';
}

function staff_form_html(string $mode, array $userRow, array $selectedIds, array $customers): string
{
    $roles = staff_roles();
    $types = staff_document_types();
    $typeOptions = '';
    foreach ($types as $value => $label) {
        $selected = ((string) ($userRow['document_type'] ?? '')) === $value ? ' selected' : '';
        $typeOptions .= '<option value="'.e($value).'"'.$selected.'>'.e($label).'</option>';
    }
    $roleOptions = '';
    foreach ($roles as $value => $label) {
        $selected = ((string) ($userRow['role'] ?? 'support')) === $value ? ' selected' : '';
        $roleOptions .= '<option value="'.e($value).'"'.$selected.'>'.e($label).'</option>';
    }
    $companyOptions = '';
    foreach ($customers as $customer) {
        $id = (int) $customer['id'];
        $label = (string) (($customer['trade_name'] ?? '') !== '' ? $customer['trade_name'] : $customer['legal_name']);
        $selected = in_array($id, $selectedIds, true) ? ' selected' : '';
        $companyOptions .= '<option value="'.$id.'"'.$selected.'>'.e($label).'</option>';
    }
    $passwordRequired = $mode === 'crear' ? ' required' : '';
    $passwordHint = $mode === 'crear' ? 'Clave' : 'Clave (opcional)';

    return '<form class="card staff-user-form" method="post" action="/index.php?p=usuarios">'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="accion" value="'.e($mode === 'crear' ? 'crear' : 'editar').'">'
        .'<input type="hidden" name="id" value="'.(int) ($userRow['id'] ?? 0).'">'
        .'<p class="form-title">'.($mode === 'crear' ? 'Crear usuario' : 'Editar usuario').'</p>'
        .'<div class="form-grid cols-2">'
        .'<div class="field"><label for="staff_name">Nombre completo</label><input id="staff_name" name="name" value="'.e((string) ($userRow['name'] ?? '')).'" required></div>'
        .'<div class="field"><label for="staff_document_type">Tipo de documento</label><select id="staff_document_type" name="document_type" required>'.$typeOptions.'</select></div>'
        .'<div class="field"><label for="staff_document_number">Número de documento</label><input id="staff_document_number" name="document_number" value="'.e((string) ($userRow['document_number'] ?? '')).'" required></div>'
        .'<div class="field"><label for="staff_email">Correo personal</label><input id="staff_email" name="email" type="email" value="'.e((string) ($userRow['email'] ?? '')).'" required></div>'
        .'<div class="field"><label for="staff_support_email">Correo de soporte</label><input id="staff_support_email" name="support_email" type="email" value="'.e((string) ($userRow['support_email'] ?? '')).'"></div>'
        .'<div class="field"><label for="staff_role">Rol</label><select id="staff_role" name="role" required>'.$roleOptions.'</select></div>'
        .'<div class="field"><label for="staff_password">'.$passwordHint.'</label><input id="staff_password" name="password" type="password"'.$passwordRequired.'></div>'
        .($mode === 'editar' ? staff_edit_status_html($userRow) : '')
        .'<div class="field staff-companies"><label for="staff_customer_ids">Empresas asignadas</label><select id="staff_customer_ids" name="customer_ids[]" multiple size="4">'.$companyOptions.'</select></div>'
        .'<p class="form-actions"><button type="submit">'.($mode === 'crear' ? 'Crear usuario' : 'Guardar cambios').'</button> <button type="button" class="staff-btn-ghost" data-staff-close>Cancelar</button></p>'
        .'</div></form>';
}

function page_personal(array $user): void
{
    staff_users_ensure_schema();
    if (!staff_is_superadmin($user)) {
        http_response_code(403);
        layout('Usuarios', '<p class="err">Solo un superadministrador puede administrar cuentas del panel.</p>', $user);
        return;
    }

    if (isset($_GET['historial'])) {
        $staffId = (int) $_GET['historial'];
        $row = staff_user_row($staffId);
        header('Content-Type: application/json; charset=utf-8');
        if ($row === null) {
            echo json_encode(['ok' => false, 'items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        $statement = db()->prepare(
            'SELECT h.accion, h.detalle, h.created_at, a.name AS actor_name
             FROM staff_user_history h
             LEFT JOIN staff_users a ON a.id = h.actor_id
             WHERE h.staff_user_id = ?
             ORDER BY h.id DESC'
        );
        $statement->execute([$staffId]);
        echo json_encode([
            'ok' => true,
            'name' => (string) $row['name'],
            'items' => $statement->fetchAll(),
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    $notice = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $accion = (string) ($_POST['accion'] ?? '');
        $actorId = (int) $user['id'];
        if ($accion === 'crear') {
            $check = staff_validate_payload($_POST, true);
            if (!$check['ok']) {
                $notice = '<p class="err">'.e((string) $check['error']).'</p>';
            } else {
                $data = $check['data'];
                db()->prepare(
                    'INSERT INTO staff_users (name, document_type, document_number, email, support_email, password_hash, role, is_active, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
                )->execute([
                    $data['name'],
                    $data['document_type'],
                    $data['document_number'],
                    $data['email'],
                    $data['support_email'],
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $data['role'],
                    $data['is_active'],
                ]);
                $newId = (int) db()->lastInsertId();
                staff_history_write($newId, 'crear', 'Usuario creado: '.$data['name'].' · '.$data['email'], $actorId);
                staff_sync_grants($newId, staff_posted_customer_ids(), $actorId);
                redirect_url('/index.php?p=usuarios');
            }
        } elseif ($accion === 'editar') {
            $id = (int) ($_POST['id'] ?? 0);
            $current = staff_user_row($id);
            $check = $current ? staff_validate_payload($_POST, false, $id) : ['ok' => false, 'error' => 'Usuario no encontrado.'];
            if (!$check['ok']) {
                $notice = '<p class="err">'.e((string) $check['error']).'</p>';
            } else {
                $data = $check['data'];
                if ($current['role'] === 'superadmin' && $data['role'] !== 'superadmin' && staff_user_status($current) === 'activo' && staff_active_superadmin_count() <= 1) {
                    $notice = '<p class="err">Debe quedar al menos un superadministrador activo.</p>';
                } else {
                    $sql = 'UPDATE staff_users SET name = ?, document_type = ?, document_number = ?, email = ?, support_email = ?, role = ?, updated_at = NOW()';
                    $params = [
                        $data['name'],
                        $data['document_type'],
                        $data['document_number'],
                        $data['email'],
                        $data['support_email'],
                        $data['role'],
                    ];
                    if ($data['password'] !== '') {
                        $sql .= ', password_hash = ?';
                        $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
                    }
                    $sql .= ' WHERE id = ?';
                    $params[] = $id;
                    db()->prepare($sql)->execute($params);
                    staff_history_write($id, 'editar', 'Usuario actualizado: '.$data['name'].' · '.$data['email'].' · '.$data['role'], $actorId);
                    staff_sync_grants($id, staff_posted_customer_ids(), $actorId);
                    redirect_url('/index.php?p=usuarios');
                }
            }
        } elseif (in_array($accion, ['archivar', 'desarchivar', 'desactivar', 'activar'], true)) {
            $id = (int) ($_POST['id'] ?? 0);
            $observacion = trim((string) ($_POST['observacion'] ?? ''));
            $current = staff_user_row($id);
            $status = $current ? staff_user_status($current) : '';
            if ($current === null) {
                $notice = '<p class="err">Usuario no encontrado.</p>';
            } elseif ($observacion === '') {
                $notice = '<p class="err">La observación es obligatoria.</p>';
            } elseif (($accion === 'archivar' || $accion === 'desactivar') && $id === $actorId) {
                $notice = '<p class="err">No puede cambiar su propio estado.</p>';
            } elseif (($accion === 'archivar' || $accion === 'desactivar') && $current['role'] === 'superadmin' && $status === 'activo' && staff_active_superadmin_count() <= 1) {
                $notice = '<p class="err">Debe quedar al menos un superadministrador activo.</p>';
            } elseif ($accion === 'archivar' && $status === 'archivado') {
                $notice = '<p class="err">Ese usuario ya está archivado.</p>';
            } elseif ($accion === 'desarchivar' && $status !== 'archivado') {
                $notice = '<p class="err">Ese usuario no está archivado.</p>';
            } elseif ($accion === 'desactivar' && $status !== 'activo') {
                $notice = '<p class="err">Solo se puede desactivar un usuario activo.</p>';
            } elseif ($accion === 'activar' && $status === 'activo') {
                $notice = '<p class="err">Ese usuario ya está activo.</p>';
            } else {
                if ($accion === 'archivar') {
                    db()->prepare('UPDATE staff_users SET is_active = 0, is_archived = 1, updated_at = NOW() WHERE id = ?')->execute([$id]);
                    $verbo = 'archivado';
                } elseif ($accion === 'desarchivar') {
                    db()->prepare('UPDATE staff_users SET is_active = 0, is_archived = 0, updated_at = NOW() WHERE id = ?')->execute([$id]);
                    $verbo = 'desarchivado';
                } elseif ($accion === 'desactivar') {
                    db()->prepare('UPDATE staff_users SET is_active = 0, is_archived = 0, updated_at = NOW() WHERE id = ?')->execute([$id]);
                    $verbo = 'desactivado';
                } else {
                    db()->prepare('UPDATE staff_users SET is_active = 1, is_archived = 0, updated_at = NOW() WHERE id = ?')->execute([$id]);
                    $verbo = 'activado';
                }
                staff_history_write($id, $accion, 'Usuario '.$verbo.': '.$current['name'].'. Observación: '.$observacion, $actorId);
                redirect_url('/index.php?p=usuarios');
            }
        }
    }

    $roles = staff_roles();
    $customers = db()->query('SELECT id, legal_name, trade_name FROM customers ORDER BY legal_name')->fetchAll();
    $rows = db()->query(
        'SELECT id, name, document_type, document_number, email, support_email, role, is_active, is_archived
         FROM staff_users ORDER BY name'
    )->fetchAll();

    $body = $notice
        .'<div class="staff-toolbar"><button type="button" data-staff-open="crear">Crear</button></div>'
        .'<div class="staff-modal" data-staff-dialog="crear" hidden>'
        .'<div class="staff-modal__backdrop" data-staff-close></div>'
        .'<div class="staff-modal__card staff-modal__card--wide">'
        .'<header class="staff-modal__head"><h2>Crear usuario</h2>'
        .'<button type="button" class="staff-btn-ghost" data-staff-close>Cerrar</button></header>'
        .staff_form_html('crear', ['role' => 'support', 'is_active' => 1], [], $customers)
        .'</div></div>'
        .'<table class="staff-users-table"><tr><th>Nombre</th><th>Documento</th><th>Correo de soporte</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr>';

    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $document = trim((string) ($row['document_type'] ?? '').' '.(string) ($row['document_number'] ?? ''));
        $status = staff_user_status($row);
        $grants = staff_user_customer_ids($id);
        $body .= '<tr>'
            .'<td class="staff-name" title="'.e((string) $row['name']).'">'.e((string) $row['name']).'</td>'
            .'<td class="staff-doc">'.e($document !== '' ? $document : '—').'</td>'
            .'<td class="staff-mail">'.e((string) (($row['support_email'] ?? '') !== '' ? $row['support_email'] : '—')).'</td>'
            .'<td>'.e($roles[$row['role']] ?? (string) $row['role']).'</td>'
            .'<td><span class="staff-status staff-status--'.$status.'">'.e(staff_status_label($status)).'</span></td>';
        $actionButtons = '<button type="button" class="staff-action-btn" data-staff-open="editar" data-staff-id="'.$id.'">Editar</button>'
            .'<button type="button" class="staff-action-btn" data-staff-history="'.$id.'">Historial</button>';
        $self = $id === (int) $user['id'];
        if ($status === 'activo') {
            if (!$self) {
                $actionButtons .= staff_status_action_button('desactivar', $id, (string) $row['name'], 'Desactivar')
                    .staff_status_action_button('archivar', $id, (string) $row['name'], 'Archivar');
            }
        } elseif ($status === 'desactivado') {
            $actionButtons .= staff_status_action_button('activar', $id, (string) $row['name'], 'Activar');
            if (!$self) {
                $actionButtons .= staff_status_action_button('archivar', $id, (string) $row['name'], 'Archivar');
            }
        } else {
            $actionButtons .= staff_status_action_button('desarchivar', $id, (string) $row['name'], 'Desarchivar')
                .staff_status_action_button('activar', $id, (string) $row['name'], 'Activar');
        }
        $body .= '<td class="staff-actions">'
            .'<span class="staff-actions__inline">'.$actionButtons.'</span>'
            .'<span class="staff-actions__menu">'
            .'<button type="button" class="staff-action-btn" data-staff-manage>Gestionar</button>'
            .'<span class="staff-actions__list" hidden>'.$actionButtons.'</span>'
            .'</span></td></tr>';
        $body .= '<template data-staff-edit="'.$id.'">'.staff_form_html('editar', $row, $grants, $customers).'</template>';
    }
    if ($rows === []) {
        $body .= '<tr><td colspan="6">Sin usuarios del panel.</td></tr>';
    }
    $body .= '</table>'
        .'<div class="staff-modal" data-staff-dialog="editar" hidden>'
        .'<div class="staff-modal__backdrop" data-staff-close></div>'
        .'<div class="staff-modal__card staff-modal__card--wide">'
        .'<header class="staff-modal__head"><h2>Editar usuario</h2>'
        .'<button type="button" class="staff-btn-ghost" data-staff-close>Cerrar</button></header>'
        .'<div data-staff-edit-body></div></div></div>'
        .'<div class="staff-modal" data-staff-history-panel hidden>'
        .'<div class="staff-modal__backdrop" data-staff-close></div>'
        .'<div class="staff-modal__card staff-modal__card--wide">'
        .'<header class="staff-modal__head"><h2 data-staff-history-title>Historial</h2>'
        .'<button type="button" class="staff-btn-ghost" data-staff-close>Cerrar</button></header>'
        .'<div class="staff-history-body" data-staff-history-body></div></div></div>'
        .'<div class="staff-modal" data-staff-archive-modal hidden>'
        .'<div class="staff-modal__backdrop" data-staff-close></div>'
        .'<form class="staff-modal__card" method="post" action="/index.php?p=usuarios" data-staff-archive-form>'
        .'<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'
        .'<input type="hidden" name="accion" value="" data-staff-archive-action>'
        .'<input type="hidden" name="id" value="" data-staff-archive-id>'
        .'<h2 data-staff-archive-title>Archivar usuario</h2>'
        .'<p data-staff-archive-lead></p>'
        .'<label for="staff_observacion">Observación</label>'
        .'<textarea id="staff_observacion" name="observacion" required rows="3" data-staff-archive-note></textarea>'
        .'<p class="staff-modal__actions"><button type="submit" data-staff-archive-confirm disabled>Confirmar</button> '
        .'<button type="button" class="staff-btn-ghost" data-staff-close>Cancelar</button></p>'
        .'</form></div>'
        .'<script src="/js/staff-users.js?v=12"></script>';

    layout('Usuarios', $body, $user);
}
