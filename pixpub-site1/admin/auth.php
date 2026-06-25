<?php
/* auth.php — session sécurisée, CSRF, anti-force-brute, helpers JSON.
   Inclus par api.php. Ne s'exécute pas seul. */
declare(strict_types=1);

const CONTENT_FILE   = __DIR__ . '/../content.json';
const BACKUP_DIR     = __DIR__ . '/../.backups';
const UPLOAD_DIR     = __DIR__ . '/../uploads';
const UPLOAD_URLBASE = '/uploads';
const RATE_FILE      = __DIR__ . '/../.rate.json';
const MAX_TRIES      = 6;    // essais avant blocage
const LOCK_MINUTES   = 15;   // durée du blocage

function boot_session(): void {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['SERVER_PORT'] ?? '') == '443')
          || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'samesite' => 'Strict', 'secure' => $https,
    ]);
    session_name('pixadmin');
    session_start();
}

function is_authed(): bool { return !empty($_SESSION['auth']); }

function require_auth(): void {
    if (!is_authed()) json_out(['error' => 'auth'], 401);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function check_csrf(): void {
    $sent = $_SERVER['HTTP_X_CSRF'] ?? ($_POST['csrf'] ?? '');
    if (!is_authed() || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)$sent)) {
        json_out(['error' => 'csrf'], 403);
    }
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function json_input(): array {
    $d = json_decode((string)file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

/* ---- anti-force-brute (par IP, fichier) ---- */
function rate_key(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? 'x'); }
function rate_state(): array {
    if (!is_file(RATE_FILE)) return [];
    $d = json_decode((string)@file_get_contents(RATE_FILE), true);
    return is_array($d) ? $d : [];
}
function rate_blocked(): bool {
    $s = rate_state(); $e = $s[rate_key()] ?? null;
    return $e && (($e['until'] ?? 0) > time());
}
function rate_fail(): void {
    $s = rate_state(); $k = rate_key();
    $e = $s[$k] ?? ['n' => 0, 'until' => 0];
    $e['n'] = ($e['n'] ?? 0) + 1;
    if ($e['n'] >= MAX_TRIES) { $e['until'] = time() + LOCK_MINUTES * 60; $e['n'] = 0; }
    $s[$k] = $e;
    @file_put_contents(RATE_FILE, json_encode($s));
}
function rate_reset(): void {
    $s = rate_state(); unset($s[rate_key()]);
    @file_put_contents(RATE_FILE, json_encode($s));
}
