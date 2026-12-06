<?php

declare(strict_types=1);

const SIZE_FACTORS = ['12oz' => 0.75, '16oz' => 1, '22oz' => 1.4, 'Regular' => 1];

const ADMIN_ACTION_PERMISSIONS = [
    'category_add'    => 'product.manage',
    'product_save'    => 'product.manage',
    'product_delete'  => 'product.manage',
    'ingredient_add'  => 'inventory.manage',
    'restock'         => 'inventory.manage',
    'set_min'         => 'inventory.manage',
    'user_create'     => 'user.manage',
    'user_toggle'     => 'user.manage',
    'user_role'       => 'user.manage',
    'user_reset'      => 'user.manage',
];

function admin_redirect(string $tab, string $message, string $extra = ''): never
{
    flash($message);
    redirect('admin/?t=' . $tab . $extra);
}

function store_product_image(?array $file): ?string
{
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024 || !@getimagesize($file['tmp_name'])) {
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($extension === null) {
        return null;
    }

    $name = bin2hex(random_bytes(12)) . '.' . $extension;

    return move_uploaded_file($file['tmp_name'], APP_ROOT . '/uploads/products/' . $name) ? $name : null;
}

function other_active_admins(PDO $pdo, int $excludedUserId): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
         WHERE r.name = 'admin' AND u.is_active = 1 AND u.id <> ?"
    );
    $stmt->execute([$excludedUserId]);

    return (int) $stmt->fetchColumn();
}

function add_category(PDO $pdo, string $name): string
{
    if ($name === '' || mb_strlen($name) > 80) {
        admin_redirect('products', 'Enter a category name up to 80 characters.');
    }

    $exists = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE name = ?');
    $exists->execute([$name]);
    if ((int) $exists->fetchColumn() > 0) {
        admin_redirect('products', 'That category already exists.');
    }

    $sort = (int) $pdo->query('SELECT COALESCE(MAX(sort), 0) + 1 FROM categories')->fetchColumn();
    $pdo->prepare('INSERT INTO categories (name, sort) VALUES (?, ?)')->execute([$name, $sort]);
    audit('category.add', $name);

    return 'Category added.';
}

function save_product(PDO $pdo, int $id, string $name): void
{
    $prices = [];
    foreach ((array) ($_POST['size'] ?? []) as $index => $size) {
        $price = round((float) ($_POST['price'][$index] ?? 0), 2);
        if (is_string($size) && isset(SIZE_FACTORS[$size]) && $price > 0 && $price <= 10000) {
            $prices[$size] = $price;
        }
    }

    if ($name === '' || mb_strlen($name) > 120 || !$prices) {
        admin_redirect(
            'products',
            'A name and at least one size with a valid price (above 0 and up to 10,000) are required.',
            $id ? '&edit=' . $id : '&edit=new'
        );
    }

    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $active = isset($_POST['is_active']) ? 1 : 0;
    $image = store_product_image($_FILES['image'] ?? null);

    if ($id) {
        $pdo->prepare('UPDATE products SET category_id = ?, name = ?, is_active = ? WHERE id = ?')
            ->execute([$categoryId, $name, $active, $id]);
        if ($image) {
            $pdo->prepare('UPDATE products SET image = ? WHERE id = ?')->execute([$image, $id]);
        }
    } else {
        $pdo->prepare('INSERT INTO products (category_id, name, image, is_active) VALUES (?, ?, ?, ?)')
            ->execute([$categoryId, $name, $image, $active]);
        $id = (int) $pdo->lastInsertId();
    }

    $upsert = $pdo->prepare(
        'INSERT INTO variants (product_id, size, price, factor) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE price = VALUES(price), factor = VALUES(factor)'
    );
    foreach ($prices as $size => $price) {
        $upsert->execute([$id, $size, $price, SIZE_FACTORS[$size]]);
    }

    $placeholders = implode(',', array_fill(0, count($prices), '?'));
    $pdo->prepare("DELETE FROM variants WHERE product_id = ? AND size NOT IN ($placeholders)")
        ->execute([$id, ...array_keys($prices)]);

    audit('product.save', $name . ' #' . $id);
}

function add_ingredient(PDO $pdo, string $name): void
{
    $unit = trim((string) ($_POST['unit'] ?? ''));
    $stock = (float) ($_POST['stock'] ?? 0);
    $minimum = (float) ($_POST['min_stock'] ?? 0);

    if ($name === '' || mb_strlen($name) > 80 || $unit === '' || mb_strlen($unit) > 10 || $stock < 0 || $minimum < 0) {
        admin_redirect('inventory', 'Enter a valid ingredient name, unit, and non-negative quantities.');
    }

    $pdo->prepare('INSERT INTO ingredients (name, unit, stock, min_stock) VALUES (?, ?, ?, ?)')
        ->execute([$name, $unit, $stock, $minimum]);
    audit('inventory.add', $name);
}

function restock_ingredient(PDO $pdo, int $id): void
{
    $amount = (float) ($_POST['amount'] ?? 0);
    if ($amount <= 0 || $amount > 1000000) {
        admin_redirect('inventory', 'Enter a valid quantity.');
    }

    $pdo->prepare('UPDATE ingredients SET stock = stock + ? WHERE id = ?')->execute([$amount, $id]);
    audit('inventory.restock', 'ingredient ' . $id . ' +' . $amount);
}

function create_user(PDO $pdo, string $username): string
{
    $password = (string) ($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) || !valid_password($password)) {
        admin_redirect(
            'users',
            'The username must be 3 to 50 letters, numbers, or . _ - and the temporary password must have '
            . '10 or more characters with uppercase, lowercase, and a number.'
        );
    }

    try {
        $pdo->prepare('INSERT INTO users (username, password_hash, role_id, must_change_password) VALUES (?, ?, ?, 1)')
            ->execute([$username, password_hash($password, PASSWORD_DEFAULT), (int) ($_POST['role_id'] ?? 0)]);
    } catch (PDOException) {
        return 'That username is not available.';
    }

    audit('user.create', $username);

    return 'User created.';
}

function change_user_access(PDO $pdo, array $me, string $action, int $id): void
{
    if ($id === (int) $me['id'] || other_active_admins($pdo, $id) < 1) {
        admin_redirect(
            'users',
            'You cannot deactivate or change your own role, and at least one active administrator must remain.'
        );
    }

    if ($action === 'user_toggle') {
        $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    } else {
        $pdo->prepare('UPDATE users SET role_id = ? WHERE id = ?')->execute([(int) ($_POST['role_id'] ?? 0), $id]);
    }

    audit($action, 'user id ' . $id);
}

function reset_user_password(PDO $pdo, int $id): void
{
    $password = (string) ($_POST['password'] ?? '');
    if (!valid_password($password)) {
        admin_redirect(
            'users',
            'The temporary password must have 10 or more characters with uppercase, lowercase, and a number.'
        );
    }

    $pdo->prepare(
        'UPDATE users SET password_hash = ?, must_change_password = 1, failed_attempts = 0, locked_until = NULL WHERE id = ?'
    )->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    audit('user.reset_password', 'user id ' . $id);
}

function handle_admin_post(PDO $pdo, array $me, string $tab): never
{
    csrf_check();

    $action = (string) ($_POST['action'] ?? '');
    $permission = ADMIN_ACTION_PERMISSIONS[$action] ?? null;
    if ($permission === null || !can($permission)) {
        deny('admin action ' . substr($action, 0, 30));
    }

    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $message = 'Saved.';

    switch ($action) {
        case 'category_add':
            $message = add_category($pdo, $name);
            break;
        case 'product_save':
            save_product($pdo, $id, $name);
            break;
        case 'product_delete':
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            audit('product.delete', 'id ' . $id);
            break;
        case 'ingredient_add':
            add_ingredient($pdo, $name);
            break;
        case 'restock':
            restock_ingredient($pdo, $id);
            break;
        case 'set_min':
            $pdo->prepare('UPDATE ingredients SET min_stock = ? WHERE id = ?')
                ->execute([max(0, (float) ($_POST['min_stock'] ?? 0)), $id]);
            audit('inventory.set_min', 'ingredient ' . $id);
            break;
        case 'user_create':
            $message = create_user($pdo, $name);
            break;
        case 'user_toggle':
        case 'user_role':
            change_user_access($pdo, $me, $action, $id);
            break;
        case 'user_reset':
            reset_user_password($pdo, $id);
            break;
    }

    admin_redirect($tab, $message);
}