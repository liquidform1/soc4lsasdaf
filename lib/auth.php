<?php
function current_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    if (empty($_SESSION['uid'])) return $u = null;
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch() ?: null;
    // Google is the only way in: end sessions that were started with a password.
    if ($u && google_enabled() && empty($_SESSION['google_ok'])) { unset($_SESSION['uid']); $u = null; }
    if ($u) $u['is_admin'] = !empty($_SESSION['google_ok']) && is_admin_account($u);
    return $u;
}

/** Only the Google account whose email is admin_email in config.php is an admin. The is_admin column is not used. */
function is_admin_account(array $u): bool {
    $admin = strtolower(trim((string)cfg('admin_email')));
    return $admin !== '' && $u['google_id'] !== null && $u['email'] === $admin;
}

function require_login(): array {
    $u = current_user();
    if (!$u && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') $_SESSION['next'] = $_SERVER['REQUEST_URI'] ?? '';
    if (!$u) { flash('info', 'Please sign in first.'); redirect(base_url('login.php')); }
    return $u;
}

/** Where to go after logging in: the page that asked for it, or New order. */
function after_login(): string {
    $next = (string)($_SESSION['next'] ?? '');
    unset($_SESSION['next']);
    return preg_match('~^/(?![/\\\\])[^\s\\\\]*$~', $next) ? $next : base_url('order.php');
}

function require_admin(): array {
    $u = require_login();
    if (!$u['is_admin']) { http_response_code(403); exit('Admins only.'); }
    return $u;
}

function login_user(int $id): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    $_SESSION['google_ok'] = true;
}

/**
 * Sign in the person Google vouched for, creating their account the first time.
 * Returns true when the admin signs in for the first time.
 * $g is ['id', 'email', 'name'] from google_identity(), so the email is verified.
 */
function sign_in_google(array $g): bool {
    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $st = $pdo->prepare('SELECT * FROM users WHERE google_id = ?');
        $st->execute([$g['id']]);
        $u = $st->fetch();
        $new = $firstTime = false;
        if (!$u) {
            $firstTime = true;
            $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $st->execute([$g['email']]);
            $u = $st->fetch();
            if ($u && $u['google_id'] !== null) {
                throw new GoogleSignInError('An account with ' . $g['email'] . ' is already connected to a different Google account.');
            }
            if ($u) {
                // An account from when the site had passwords. Its owner is whoever holds the email, so the old password goes.
                $pdo->prepare("UPDATE users SET google_id = ?, password = '' WHERE id = ?")->execute([$g['id'], $u['id']]);
            } else {
                $new = true;
                $pdo->prepare("INSERT INTO users(name,email,password,google_id) VALUES (?,?,'',?)")->execute([$g['name'], $g['email'], $g['id']]);
                $u = ['id' => (int)$pdo->lastInsertId(), 'email' => $g['email']];
            }
            $u['google_id'] = $g['id'];
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) { $pdo->exec('ROLLBACK'); throw $e; }

    login_user((int)$u['id']);
    $isNewAdmin = $firstTime && is_admin_account($u);
    if ($isNewAdmin) flash('success', 'You are signed in as the admin of this panel.');
    elseif ($new) flash('success', 'Your account is ready.');
    return $isNewAdmin;
}

/** Full address including https://, for links that leave the site. */
function site_url(string $path = ''): string {
    $base = rtrim((string)cfg('site_url'), '/');
    if ($base !== '') return $base . '/' . ltrim($path, '/');
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_url($path);
}

function base_url(string $path = ''): string {
    // Works whether the app sits at / or in a sub-folder; admin pages live one level down.
    $script = $_SERVER['SCRIPT_NAME'] ?? '/';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if (str_ends_with($dir, '/admin')) $dir = substr($dir, 0, -6);
    return $dir . '/' . ltrim($path, '/');
}
