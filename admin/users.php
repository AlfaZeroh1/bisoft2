<?php
require __DIR__ . '/includes/auth.php';
$me = require_admin();
guard_post();

$self = url('admin/users.php');
$errors = [];
$edit = null;
if (!empty($_GET['id'])) $edit = row('SELECT id, name, email, role FROM users WHERE id = ?', [(int)$_GET['id']]);

if (is_post()) {
    $op = $_POST['op'] ?? 'save';
    if ($op === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$me['id']) {
            flash('error', 'You cannot delete your own account.');
        } else {
            q('DELETE FROM users WHERE id = ?', [$id]);
            flash('success', 'User deleted.');
        }
        redirect($self);
    }

    $id    = (int)($_POST['id'] ?? 0);
    $name  = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $role  = ($_POST['role'] ?? '') === 'editor' ? 'editor' : 'admin';
    $pass  = (string)($_POST['password'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ((int)val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $id])) $errors[] = 'That email is already in use.';
    if (!$id && strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($id && $pass !== '' && strlen($pass) < 8) $errors[] = 'New password must be at least 8 characters.';
    if ($id === (int)$me['id'] && $role !== 'admin') $errors[] = 'You cannot remove your own admin role.';

    if (!$errors) {
        if ($id) {
            q('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?', [$name, $email, $role, $id]);
            if ($pass !== '') q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
            flash('success', 'User updated.');
        } else {
            q('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
            flash('success', 'User created.');
        }
        redirect($self);
    }
    $edit = ['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role];
}

$users = rows('SELECT id, name, email, role, last_login, created_at FROM users ORDER BY created_at');
admin_header('Users', 'users');
?>
<div class="dash-grid users-grid">
  <div class="panel table-panel">
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>User</th><th>Role</th><th>Last login</th><th class="w-actions"></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><div class="user-cell"><span class="av sm"><?= e(initials($u['name'])) ?></span><span><strong><?= e($u['name']) ?></strong><small class="muted"><?= e($u['email']) ?></small></span></div></td>
          <td><span class="pill <?= $u['role'] === 'admin' ? 'pill-on' : 'pill-off' ?>"><?= e($u['role']) ?></span></td>
          <td class="mono tiny"><?= $u['last_login'] ? e(fmt_date($u['last_login'], 'M j, H:i')) : '—' ?></td>
          <td class="row-actions">
            <a href="<?= $self ?>?id=<?= $u['id'] ?>" class="icon-btn" title="Edit"><i class="ri-pencil-line"></i></a>
            <?php if ($u['id'] != $me['id']): ?>
              <form method="post" onsubmit="return confirm('Delete this user?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="icon-btn danger" name="op" value="delete" title="Delete"><i class="ri-delete-bin-6-line"></i></button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
  <form method="post" class="panel">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h3 class="panel-title"><?= !empty($edit['id']) ? 'Edit user' : 'Add user' ?></h3>
    <?php if ($errors): ?><div class="alert alert-error"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
    <div class="fld"><label>Name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
    <div class="fld"><label>Email</label><input type="email" name="email" required value="<?= e($edit['email'] ?? '') ?>"></div>
    <div class="fld"><label>Role</label>
      <select name="role">
        <option value="admin" <?= ($edit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin — full access</option>
        <option value="editor" <?= ($edit['role'] ?? '') === 'editor' ? 'selected' : '' ?>>Editor — content &amp; inbox only</option>
      </select>
    </div>
    <div class="fld"><label><?= !empty($edit['id']) ? 'New password (leave blank to keep)' : 'Password' ?></label><input type="password" name="password" minlength="8" autocomplete="new-password" <?= empty($edit['id']) ? 'required' : '' ?>></div>
    <div class="btn-stack">
      <button class="btn btn-primary btn-block"><?= !empty($edit['id']) ? 'Save changes' : 'Create user' ?></button>
      <?php if (!empty($edit['id'])): ?><a href="<?= $self ?>" class="btn btn-ghost btn-block">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
<?php admin_footer(); ?>
