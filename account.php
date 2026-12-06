<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$pdo = db();
$error = '';

function store_avatar(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file($file['tmp_name'])
        || $file['size'] > 3 * 1024 * 1024
    ) {
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($extension === null) {
        return null;
    }

    $dir = APP_ROOT . '/uploads/avatars';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(12)) . '.' . $extension;

    return move_uploaded_file($file['tmp_name'], $dir . '/' . $name) ? $name : null;
}

function store_logo(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file($file['tmp_name'])
        || $file['size'] > 2 * 1024 * 1024
    ) {
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($extension === null || !@getimagesize($file['tmp_name'])) {
        return null;
    }

    $dir = APP_ROOT . '/uploads/logo';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(12)) . '.' . $extension;

    return move_uploaded_file($file['tmp_name'], $dir . '/' . $name) ? 'logo/' . $name : null;
}

function delete_logo_file(?string $path): void
{
    if ($path && str_starts_with($path, 'logo/')) {
        @unlink(APP_ROOT . '/uploads/logo/' . basename($path));
    }
}

function save_setting(PDO $pdo, string $name, ?string $value): void
{
    $pdo->prepare(
        'INSERT INTO settings (setting_name, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    )->execute([$name, $value]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'profile') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $contact = trim((string) ($_POST['contact_no'] ?? ''));
        $avatarFile = $_FILES['avatar'] ?? null;
        $newAvatar = null;

        if ($user['must_change_password']) {
            $error = 'Change your temporary password first.';
        } elseif ($fullName === '' || mb_strlen($fullName) > 120) {
            $error = 'Enter your full name (up to 120 characters).';
        } elseif ($contact !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $contact)) {
            $error = 'Enter a valid contact number, or leave it blank.';
        } else {
            if ($avatarFile && ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $newAvatar = store_avatar($avatarFile);
                if ($newAvatar === null) {
                    $error = 'The picture must be a JPG, PNG, or WebP up to 3 MB.';
                }
            }
        }

        if ($error === '') {
            $avatarToSave = $newAvatar ?? $user['avatar'];
            if ($newAvatar !== null && $user['avatar']) {
                @unlink(APP_ROOT . '/uploads/avatars/' . basename((string) $user['avatar']));
            }
            $pdo->prepare('UPDATE users SET full_name = ?, contact_no = ?, avatar = ? WHERE id = ?')
                ->execute([$fullName, $contact !== '' ? $contact : null, $avatarToSave, $user['id']]);
            audit('profile.update');
            flash('Profile saved.');
            redirect('account.php');
        }
    } elseif ($action === 'password') {
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        $new = (string) ($_POST['new'] ?? '');

        if (!password_verify((string) ($_POST['current'] ?? ''), (string) $st->fetchColumn())) {
            $error = 'The current password is incorrect.';
        } elseif ($new !== (string) ($_POST['confirm'] ?? '')) {
            $error = 'The new passwords do not match.';
        } elseif (!valid_password($new)) {
            $error = 'The new password must have at least 10 characters, including uppercase, lowercase, and a number.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            audit('password.change');
            $home = ['admin' => 'admin/', 'cashier' => 'cashier/', 'kitchen' => 'kitchen/'];
            redirect($home[$user['role']] ?? '');
        }
    } elseif ($action === 'logo' && $user['role'] === 'admin') {
        $newLogo = store_logo($_FILES['logo'] ?? []);
        if ($newLogo === null) {
            $error = 'The logo must be a JPG, PNG, or WebP image up to 2 MB.';
        } else {
            delete_logo_file(site_setting('logo'));
            save_setting($pdo, 'logo', $newLogo);
            audit('logo.update');
            flash('Logo updated.');
            redirect('account.php');
        }
    } elseif ($action === 'logo_reset' && $user['role'] === 'admin') {
        delete_logo_file(site_setting('logo'));
        save_setting($pdo, 'logo', null);
        audit('logo.reset');
        flash('Logo reset to default.');
        redirect('account.php');
    }
}

$notice = flash();
$name = display_name($user);
$logo = site_setting('logo');

head('Settings', 'Settings');
?>
<main class="wrap">
    <h1 class="script page-title">Account</h1>

    <?php if ($notice): ?>
        <p class="notice"><?= e($notice) ?></p>
    <?php endif; ?>
    <?php if ($user['must_change_password']): ?>
        <p class="notice">You are using a temporary password. Set a new password to continue.</p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="err"><?= e($error) ?></p>
    <?php endif; ?>

    <div class="grid-2">
        <?php if (!$user['must_change_password']): ?>
            <form method="post" enctype="multipart/form-data" class="panel form-card">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <h2>Profile</h2>

                <div class="inline">
                    <?= avatar_html($user['avatar'], $name, 'avatar lg') ?>
                    <div>
                        <div><b><?= e($name) ?></b></div>
                        <div class="muted"><?= e(role_label($user['role'])) ?> · <?= e($user['username']) ?></div>
                    </div>
                </div>

                <label>Full name
                    <input name="full_name" maxlength="120" required value="<?= e((string) $user['full_name']) ?>">
                </label>
                <label>Contact number (optional)
                    <input name="contact_no" maxlength="20" inputmode="tel" placeholder="09XX XXX XXXX" value="<?= e((string) $user['contact_no']) ?>">
                </label>
                <label>Profile picture (JPG, PNG, or WebP, up to 3 MB)
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
                </label>
                <button class="btn">Save profile</button>
            </form>
        <?php endif; ?>

        <form method="post" class="panel form-card">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <h2>Change password</h2>
            <label>Current password<input name="current" type="password" required autocomplete="current-password"></label>
            <label>New password<input name="new" type="password" required autocomplete="new-password"></label>
            <label>Confirm new password<input name="confirm" type="password" required autocomplete="new-password"></label>
            <button class="btn">Update password</button>
        </form>

        <?php if ($user['role'] === 'admin' && !$user['must_change_password']): ?>
            <div class="panel form-card">
                <h2>Store logo</h2>

                <div style="display:flex;justify-content:center;align-items:center;min-height:90px;padding:16px;border-radius:14px;background:rgba(0,0,0,0.25);">
                    <?php if ($logo): ?>
                        <img src="<?= e(url('uploads/' . $logo)) ?>" alt="Current logo" style="height:56px;width:auto;display:block">
                    <?php else: ?>
                        <span class="mark">A</span><span>AUDI<b>BREW</b></span>
                    <?php endif; ?>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="logo">
                    <label>Upload new logo (PNG, JPG, or WebP, up to 2 MB)
                        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" required>
                    </label>
                    <button class="btn">Save logo</button>
                </form>

                <?php if ($logo): ?>
                    <form method="post" data-confirm="Reset the logo to the default AUDIBREW mark?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="logo_reset">
                        <button class="btn ghost">Reset to default</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php
foot();