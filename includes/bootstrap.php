<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$cfg = require APP_ROOT . '/config/config.php';
if (is_file(APP_ROOT . '/config/config.local.php')) {
    $cfg = array_replace($cfg, require APP_ROOT . '/config/config.local.php');
}
$GLOBALS['cfg'] = $cfg;
date_default_timezone_set($cfg['timezone']);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/logs/app.log');

set_exception_handler(static function (Throwable $t): void {
    error_log(sprintf('%s: %s in %s:%d', get_class($t), $t->getMessage(), $t->getFile(), $t->getLine()));
    http_response_code(500);
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
        header('Content-Type: application/json');
        exit(json_encode(['error' => 'A server error occurred. Please try again.']));
    }
    exit('A server error occurred. Please contact the administrator.');
});

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}
session_name('AUDIBREWSESS');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
if (!empty($_SESSION['uid']) && time() - (int) ($_SESSION['last'] ?? 0) > $cfg['session_idle']) {
    $_SESSION = [];
}
$_SESSION['last'] = time();

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = $GLOBALS['cfg'];
        $pdo = new PDO(
            "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
            $c['db_user'],
            $c['db_pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    return $pdo;
}

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|string $v): string
{
    return '₱' . number_format((float) $v, 2);
}

function url(string $path = ''): string
{
    return $GLOBALS['cfg']['base_url'] . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(?string $m = null): ?string
{
    if ($m !== null) {
        $_SESSION['flash'] = $m;

        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $f;
}

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare(
                'SELECT u.id, u.username, u.full_name, u.contact_no, u.avatar, u.role_id,
                        u.must_change_password, r.name AS role
                 FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.id = ? AND u.is_active = 1'
            );
            $st->execute([$_SESSION['uid']]);
            $u = $st->fetch() ?: null;
            if (!$u) {
                $_SESSION = [];
            }
        }
    }

    return $u;
}

function display_name(array $user): string
{
    $name = trim((string) ($user['full_name'] ?? ''));

    return $name !== '' ? $name : (string) ($user['username'] ?? '');
}

function role_label(string $role): string
{
    return ['admin' => 'Admin', 'cashier' => 'Cashier', 'kitchen' => 'Kitchen'][$role] ?? $role;
}

function avatar_html(?string $file, string $name, string $class = 'avatar'): string
{
    if ($file) {
        return '<img class="' . e($class) . '" src="' . e(url('uploads/avatars/' . basename($file))) . '" alt="">';
    }
    $initial = mb_strtoupper(mb_substr($name !== '' ? $name : '?', 0, 1));

    return '<span class="' . e($class) . '">' . e($initial) . '</span>';
}

function staff_on_duty(): array
{
    return db()->query(
        "SELECT u.id, u.username, u.full_name, u.avatar, r.name AS role
         FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.is_active = 1 AND r.name IN ('cashier', 'kitchen')
           AND u.last_login IS NOT NULL AND u.last_login >= NOW() - INTERVAL 12 HOUR
         ORDER BY r.name, u.username"
    )->fetchAll();
}

function can(string $perm): bool
{
    static $set = null;
    $u = current_user();
    if (!$u) {
        return false;
    }
    if ($set === null) {
        $st = db()->prepare('SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?');
        $st->execute([$u['role_id']]);
        $set = $st->fetchAll(PDO::FETCH_COLUMN);
    }

    return in_array($perm, $set, true);
}

function audit(string $action, string $detail = '', ?string $username = null): void
{
    $u = current_user();
    db()->prepare('INSERT INTO audit_log(user_id, username, action, detail, ip, created_at) VALUES(?,?,?,?,?,NOW())')
        ->execute([
            $u['id'] ?? null,
            mb_substr($username ?? ($u['username'] ?? ''), 0, 50),
            $action,
            mb_substr($detail, 0, 255),
            $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
}

function deny(string $detail): never
{
    audit('access.denied', $detail);
    http_response_code(403);
    exit('403 Forbidden: your role does not have permission for this action.');
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if ($u['must_change_password'] && basename($_SERVER['SCRIPT_NAME']) !== 'account.php') {
        redirect('account.php');
    }

    return $u;
}

function require_perm(string $perm): array
{
    $u = require_login();
    if (!can($perm)) {
        deny($perm);
    }

    return $u;
}

function valid_password(string $p): bool
{
    return $p !== '';
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid request token.');
    }
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function site_setting(string $key): ?string
{
    static $cache = null;
    if ($cache === null) {
        try {
            $cache = db()->query('SELECT setting_name, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException) {
            $cache = [];
        }
    }

    return $cache[$key] ?? null;
}

function brand_mark_html(int $height): string
{
    $logo = site_setting('logo');

    if ($logo) {
        return '<img class="custom-mark" src="' . e(url('uploads/' . $logo))
            . '" alt="Audibrew Café" style="height:' . $height . 'px;width:auto;display:block">';
    }

    return '<span class="mark">A</span>';
}

function brand_html(): string
{
    return '<a class="brand" href="' . e(url()) . '">' . brand_mark_html(44)
        . '<span>AUDI<b>BREW</b></span></a>';
}

function head(string $title, string $nav = ''): void
{
    $user = current_user();
    ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Audibrew Café</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&amp;family=Inter:wght@400;500;600;700&amp;display=swap">
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<header class="top">
    <?= brand_html() ?>
    <nav class="tools">
        <?php if ($user): ?>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= e(url('admin/?t=dashboard')) ?>"<?= $nav === 'Dashboard' ? ' class="on"' : '' ?>>Dashboard</a>
            <?php endif; ?>
            <?php if (can('order.view')): ?>
                <a href="<?= e(url('cashier/')) ?>"<?= $nav === 'Cashier' ? ' class="on"' : '' ?>>Cashier</a>
            <?php endif; ?>
            <?php if (can('kitchen.view')): ?>
                <a href="<?= e(url('kitchen/')) ?>"<?= $nav === 'Kitchen' ? ' class="on"' : '' ?>>Kitchen</a>
            <?php endif; ?>
            <a class="me" href="<?= e(url('account.php')) ?>"<?= $nav === 'Settings' ? ' class="on"' : '' ?>>
                <?= avatar_html($user['avatar'], display_name($user)) ?>
                <span>Settings</span>
            </a>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" data-confirm="Log out of Audibrew now?">Logout</button>
            </form>
        <?php else: ?>
            <a href="<?= e(url('login.php')) ?>">Staff login</a>
        <?php endif; ?>
    </nav>
</header>
    <?php
}

function foot(string $js = ''): void
{
    ?>
<script src="<?= e(url('assets/js/ui.js')) ?>"></script>
    <?php if ($js !== ''): ?>
<script src="<?= e(url($js)) ?>"></script>
    <?php endif; ?>
</body>
</html>
    <?php
}

function pending_orders(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM orders WHERE payment_status<>'void' AND kitchen_status IN ('new','preparing')")->fetchColumn();
}