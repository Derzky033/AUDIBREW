<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cfg = $GLOBALS['cfg'];
    $name = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    $st = db()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$name]);
    $u = $st->fetch();
    $locked = $u && $u['locked_until'] && strtotime($u['locked_until']) > time();
    $ok = $u && !$locked && $u['is_active'] && password_verify($pass, $u['password_hash']);
    if (!$u) {
        password_verify($pass, '$2y$10$usesomesillystringforsalt$');
    }
    if ($ok) {
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
        }
        db()->prepare('UPDATE users SET failed_attempts=0, locked_until=NULL, last_login=NOW() WHERE id=?')->execute([$u['id']]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['last'] = time();
        audit('login.success', '', $u['username']);
        $base = $cfg['base_url'];
        $next = (string) ($_GET['next'] ?? '');
        $home = ['admin' => 'admin/', 'cashier' => 'cashier/', 'kitchen' => 'kitchen/'];
        $role = db()->query('SELECT name FROM roles WHERE id=' . (int) $u['role_id'])->fetchColumn();
        redirect(str_starts_with($next, $base . '/') ? substr($next, strlen($base)) : ($home[$role] ?? ''));
    }
    if ($u && !$locked) {
        $n = (int) $u['failed_attempts'] + 1;
        $until = $n >= $cfg['max_attempts'] ? date('Y-m-d H:i:s', time() + 60 * $cfg['lock_minutes']) : null;
        db()->prepare('UPDATE users SET failed_attempts=?, locked_until=? WHERE id=?')->execute([$until ? 0 : $n, $until, $u['id']]);
    }
    audit($locked ? 'login.locked' : 'login.failure', '', $name);
    $error = $locked ? 'This account is temporarily locked. Try again later.' : 'Incorrect username or password.';
}
head('Login');
?>
<style>
.login-stage {
    min-height: calc(100vh - 90px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 32px 16px;
    background: radial-gradient(circle at 20% 10%, #3a2c22 0%, #16110d 55%, #0e0b09 100%);
}
.login-card {
    width: 100%;
    max-width: 420px;
    padding: 40px 36px;
    background: rgba(28, 22, 19, 0.78);
    -webkit-backdrop-filter: blur(14px);
    backdrop-filter: blur(14px);
    border: 1px solid rgba(196, 154, 108, 0.35);
    border-radius: 22px;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.45);
}
.login-card h1 {
    margin: 0 0 8px;
    text-align: center;
}
.login-card .err {
    text-align: center;
}
.login-card label {
    display: block;
    margin-top: 18px;
}
.login-card .btn {
    width: 100%;
    margin-top: 26px;
}
</style>
<main class="login-stage">
    <form method="post" class="login-card">
        <h1 class="script">Staff Login</h1>
        <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <label>Username<input name="username" required autofocus autocomplete="username" maxlength="50"></label>
        <label>Password<input name="password" type="password" required autocomplete="current-password"></label>
        <button class="btn">Sign in</button>
    </form>
</main>
<?php foot();