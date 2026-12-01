<?php
/**
 * One-time installer: creates tables, loads starter content and the first admin.
 * Delete this file after installation.
 */
require __DIR__ . '/includes/bootstrap.php';

$error = '';
$done = false;
$locked = false;

try {
    $hasUsers = (int)val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'");
    if ($hasUsers && (int)val('SELECT COUNT(*) FROM users') > 0) {
        $locked = true;
    }
} catch (Throwable $ex) {
    $error = 'Cannot connect to MySQL: ' . $ex->getMessage() . ' — create the database and set the credentials in config.php first.';
}

if (!$locked && !$error && is_post()) {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');

    if (!csrf_check()) {
        $error = 'Session expired, please try again.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a name and a valid email address.';
    } elseif (strlen($pass) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        try {
            $sql = file_get_contents(__DIR__ . '/database/schema.sql');
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $stmt) {
                if (trim($stmt) !== '') db()->exec($stmt);
            }
            q('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)', [
                $name, $email, password_hash($pass, PASSWORD_DEFAULT), 'admin',
            ]);
            if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
            $done = true;
        } catch (Throwable $ex) {
            $error = 'Install failed: ' . $ex->getMessage();
        }
    }
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install · Bisoft CMS</title>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin/assets/admin.css">
</head>
<body class="auth">
  <div class="auth-card">
    <img src="assets/img/logo-stacked.svg" alt="Bisoft Systems" class="auth-logo">
    <h1>Install the CMS</h1>
    <?php if ($locked): ?>
      <div class="alert alert-info">Already installed. Delete <code>install.php</code> from the server, then <a href="admin/login.php">sign in</a>.</div>
    <?php elseif ($done): ?>
      <div class="alert alert-success">Installed. Now <strong>delete install.php</strong> and <a href="admin/login.php">sign in to the dashboard →</a></div>
    <?php else: ?>
      <p class="muted">Database: <code><?= e($config['db_name']) ?></code> on <code><?= e($config['db_host']) ?></code>. This creates all tables, loads starter content and your admin account.</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="stack">
        <?= csrf_field() ?>
        <label>Your name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
        <label>Admin email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Password (min 8 chars)<input type="password" name="password" minlength="8" required></label>
        <button class="btn btn-primary btn-block">Install</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
