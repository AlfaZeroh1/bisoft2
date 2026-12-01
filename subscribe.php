<?php
require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json');
$email = trim((string)($_POST['email'] ?? ''));

if (!is_post() || !csrf_check()) {
    echo json_encode(['ok' => false, 'message' => 'Session expired — refresh and try again.']);
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'message' => 'Enter a valid email.']);
} else {
    q('INSERT IGNORE INTO subscribers (email) VALUES (?)', [mb_strtolower($email)]);
    echo json_encode(['ok' => true, 'message' => 'Subscribed. Welcome aboard ✓']);
}
