<?php
require __DIR__ . '/includes/auth.php';
$me = require_login();
guard_post();

$errors = [];
if (is_post()) {
    $name  = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $cur   = (string)($_POST['current_password'] ?? '');
    $new   = (string)($_POST['new_password'] ?? '');
    $hash  = (string)val('SELECT password_hash FROM users WHERE id = ?', [$me['id']]);

    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ((int)val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $me['id']])) $errors[] = 'That email is already in use.';
    if (!password_verify($cur, $hash)) $errors[] = 'Current password is incorrect.';
    if ($new !== '' && strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';

    if (!$errors) {
        q('UPDATE users SET name = ?, email = ? WHERE id = ?', [$name, $email, $me['id']]);
        if ($new !== '') q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
        flash('success', 'Profile updated.');
        redirect(url('admin/profile.php'));
    }
    $me['name'] = $name;
    $me['email'] = $email;
}

admin_header('My profile', '');
?>
<form method="post" class="panel narrow-panel">
  <?= csrf_field() ?>
  <?php if ($errors): ?><div class="alert alert-error"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
  <div class="fld"><label>Name</label><input name="name" required value="<?= e($me['name']) ?>"></div>
  <div class="fld"><label>Email</label><input type="email" name="email" required value="<?= e($me['email']) ?>"></div>
  <div class="fld"><label>New password <small class="muted">(optional)</small></label><input type="password" name="new_password" minlength="8" autocomplete="new-password"></div>
  <hr>
  <div class="fld"><label>Current password <b class="req">*</b></label><input type="password" name="current_password" required autocomplete="current-password"><small class="help">Required to confirm any change.</small></div>
  <button class="btn btn-primary"><i class="ri-save-3-line"></i> Save profile</button>
</form>
<?php admin_footer(); ?>
