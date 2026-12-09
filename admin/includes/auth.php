<?php
/**
 * Admin bootstrap: loads the core and guards every admin page.
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once __DIR__ . '/entities.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/invoices.php';

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = empty($_SESSION['admin_id']) ? null
            : row('SELECT id, name, email, role FROM users WHERE id = ?', [(int)$_SESSION['admin_id']]);
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        unset($_SESSION['admin_id']);
        redirect(url('admin/login.php'));
    }
    // idle timeout: 2 hours
    if (isset($_SESSION['admin_seen']) && time() - $_SESSION['admin_seen'] > 7200) {
        unset($_SESSION['admin_id']);
        flash('error', 'Session timed out. Please sign in again.');
        redirect(url('admin/login.php'));
    }
    $_SESSION['admin_seen'] = time();
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        flash('error', 'Only administrators can access that area.');
        redirect(url('admin/'));
    }
    return $u;
}

/** Verifies CSRF on every POST; aborts on mismatch. */
function guard_post(): void
{
    if (is_post() && !csrf_check()) {
        http_response_code(419);
        flash('error', 'Security token expired — please try again.');
        redirect(url('admin/'));
    }
}
