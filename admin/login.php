<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!empty($_SESSION['admin_id'])) redirect(url('admin/'));

$error = '';
$email = '';
$_SESSION['login_fails'] = $_SESSION['login_fails'] ?? [];
// keep failures from the last 15 minutes
$_SESSION['login_fails'] = array_filter($_SESSION['login_fails'], fn($t) => $t > time() - 900);
$locked = count($_SESSION['login_fails']) >= 5;

if (is_post()) {
    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    if (!csrf_check()) {
        $error = 'Session expired — please try again.';
    } elseif ($locked) {
        $error = 'Too many failed attempts. Try again in 15 minutes.';
    } else {
        $u = row('SELECT * FROM users WHERE email = ?', [$email]);
        if ($u && password_verify($pass, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$u['id'];
            $_SESSION['admin_seen'] = time();
            $_SESSION['login_fails'] = [];
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            }
            q('UPDATE users SET last_login = NOW() WHERE id = ?', [$u['id']]);
            redirect(url('admin/'));
        }
        $_SESSION['login_fails'][] = time();
        usleep(400000);
        $error = 'Invalid email or password.';
    }
}
$flashes = flashes();
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sign in · <?= e(setting('site_name', 'Bisoft')) ?> CMS</title>
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css" rel="stylesheet">
<link rel="stylesheet" href="<?= url('admin/assets/admin.css') ?>">
</head>
<body class="auth">
  <div class="auth-card">
    <img src="<?= asset('img/logo.svg') ?>" alt="Bisoft Systems" class="auth-logo">
    <h1>Control panel</h1>
    <p class="muted mono tiny">// authenticate to continue</p>
    <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack">
      <?= csrf_field() ?>
      <label>Email<input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username"></label>
      <label>Password
        <span class="pw-wrap"><input type="password" name="password" required autocomplete="current-password"><button type="button" class="pw-eye" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password'" aria-label="Show password"><i class="ri-eye-line"></i></button></span>
      </label>
      <button class="btn btn-primary btn-block"><i class="ri-login-circle-line"></i> Sign in</button>
    </form>
    <a href="<?= url() ?>" class="back mono tiny">← back to website</a>
  </div>
</body>
</html>
