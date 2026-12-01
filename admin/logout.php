<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
unset($_SESSION['admin_id'], $_SESSION['admin_seen']);
session_regenerate_id(true);
flash('success', 'You have been signed out.');
redirect(url('admin/login.php'));
