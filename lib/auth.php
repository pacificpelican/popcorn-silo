<?php
declare(strict_types=1);

// Use an app-local session dir; the shared cPanel dir can be unreadable/full.
$sessionDir = dirname(__DIR__) . '/data/sessions';
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0700, true);
}
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    session_save_path($sessionDir);
    // Many hosts disable PHP's session GC and rely on a cron job that only cleans
    // the default dir, so clean ours ourselves: ~1% of requests remove sessions idle 7+ days.
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.gc_maxlifetime', (string)(7 * 86400));
}
session_name('popcornsilo');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return store()->getUser((int)$_SESSION['user_id']);
}

/** Fetch the logged-in user or redirect to the login page. */
function require_login(): array {
    $user = current_user();
    if (!$user) {
        flash('Please log in first.', 'err');
        header('Location: login.php');
        exit;
    }
    return $user;
}

function log_in(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Bad request.');
    }
}

/** Shared files are public; private files are visible only to their owner. */
function can_view_file(?array $user, array $file): bool {
    return !empty($file['shared'])
        || ($user !== null && (int)$file['user_id'] === (int)$user['id']);
}
