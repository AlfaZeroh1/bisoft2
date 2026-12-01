<?php
/**
 * Bootstrap: config, session, database and shared helpers.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('UPLOAD_DIR', ROOT . '/assets/uploads');

$GLOBALS['config'] = require ROOT . '/config.php';

if (!empty($GLOBALS['config']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('bisoft_sess');
    session_start();
}

/* ---------------------------------------------------------------
 * Database
 * ------------------------------------------------------------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = $GLOBALS['config'];
    $dsn = "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        if (basename($_SERVER['SCRIPT_NAME']) !== 'install.php') {
            http_response_code(500);
            $msg = !empty($c['debug']) ? htmlspecialchars($ex->getMessage()) : 'Check the credentials in config.php.';
            exit('<!doctype html><meta charset="utf-8"><title>Database error</title>'
                . '<body style="font-family:system-ui;background:#05060a;color:#e6e9f2;display:grid;place-items:center;min-height:100vh">'
                . '<div style="max-width:520px;padding:32px;border:1px solid #222a3a;border-radius:16px">'
                . '<h2 style="margin-top:0">Database connection failed</h2><p>' . $msg . '</p>'
                . '<p>New install? Open <a style="color:#22d3ee" href="install.php">install.php</a>.</p></div>');
        }
        throw $ex;
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function val(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}

/* ---------------------------------------------------------------
 * URLs & output
 * ------------------------------------------------------------- */

function base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;
    $base = rtrim((string)($GLOBALS['config']['base_url'] ?? ''), '/');
    if ($base === '') {
        $doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $root = str_replace('\\', '/', ROOT);
        $base = ($doc !== '' && strpos($root, $doc) === 0) ? substr($root, strlen($doc)) : '';
        $base = rtrim($base, '/');
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . pretty_path(ltrim($path, '/'));
}

/**
 * Turns public "file.php" links into the clean URLs served by .htaccess:
 *   about.php -> about,  service.php?slug=x -> services/x,  project.php?slug=x -> projects/x,
 *   post.php?slug=x -> blog/x,  page.php?slug=x -> x,  index.php -> (site root).
 * Admin links are left as they are.
 */
function pretty_path(string $p): string
{
    if ($p === '' || strpos($p, 'admin/') === 0 || strpos($p, 'assets/') === 0) return $p;
    $prefix = ['service' => 'services/', 'project' => 'projects/', 'post' => 'blog/', 'page' => ''];
    if (preg_match('~^(service|project|post|page)\.php\?slug=([^&#]+)$~', $p, $m)) return $prefix[$m[1]] . $m[2];
    if (preg_match('~^index\.php(?=$|\?)~', $p)) return substr($p, 9);
    return preg_replace('~^([a-z0-9_-]+)\.php(?=$|[?#])~i', '$1', $p);
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . ltrim($path, '/')) . $v;
}

function upload_url(?string $file): string
{
    return $file ? url('assets/uploads/' . rawurlencode($file)) : '';
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escapes text and turns *word* into an accented <em>word</em> (used in headlines). */
function emph(?string $s): string
{
    return preg_replace('/\*([^*]+)\*/', '<em>$1</em>', e($s));
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function current_page(): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '', '.php');
}

/* ---------------------------------------------------------------
 * Settings
 * ------------------------------------------------------------- */

function settings(): array
{
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach (rows('SELECT `key`, `value` FROM settings') as $r) {
            $all[$r['key']] = $r['value'];
        }
    }
    return $all;
}

function setting(string $key, string $default = ''): string
{
    $s = settings();
    return isset($s[$key]) && $s[$key] !== '' ? (string)$s[$key] : $default;
}

/* ---------------------------------------------------------------
 * Security: CSRF + flash messages
 * ------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $t = $_POST['_csrf'] ?? '';
    return is_string($t) && hash_equals(csrf_token(), $t);
}

function flash(string $type, string $msg): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/* ---------------------------------------------------------------
 * Text helpers
 * ------------------------------------------------------------- */

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('~[^a-z0-9]+~', '-', $text);
    $text = trim((string)$text, '-');
    return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(3));
}

function lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$text))));
}

function csv_list(?string $text): array
{
    return array_values(array_filter(array_map('trim', explode(',', (string)$text))));
}

function excerpt(?string $html, int $len = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', strip_tags((string)$html)));
    return mb_strlen($t) > $len ? rtrim(mb_substr($t, 0, $len)) . '…' : $t;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $i = '';
    foreach (array_slice($parts, 0, 2) as $p) $i .= mb_strtoupper(mb_substr($p, 0, 1));
    return $i;
}

function fmt_date(?string $dt, string $format = 'M j, Y'): string
{
    $ts = $dt ? strtotime($dt) : false;
    return $ts ? date($format, $ts) : '';
}

function reading_time(?string $html): int
{
    return max(1, (int)ceil(str_word_count(strip_tags((string)$html)) / 220));
}

/* ---------------------------------------------------------------
 * Uploads (images only)
 * ------------------------------------------------------------- */

/**
 * Saves an uploaded image from $_FILES[$field]. Returns the stored filename,
 * null when nothing was uploaded, or throws RuntimeException on a bad file.
 */
function handle_upload(string $field): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed (code ' . $f['error'] . ').');
    }
    $max = (int)($GLOBALS['config']['max_upload_mb'] ?? 5) * 1024 * 1024;
    if ($f['size'] > $max) {
        throw new RuntimeException('Image is larger than ' . ($max / 1048576) . ' MB.');
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.');
    }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Could not save the uploaded file. Is assets/uploads writable?');
    }
    return $name;
}

function delete_upload(?string $file): void
{
    if ($file && preg_match('/^[\w.-]+$/', $file) && is_file(UPLOAD_DIR . '/' . $file)) {
        @unlink(UPLOAD_DIR . '/' . $file);
    }
}
