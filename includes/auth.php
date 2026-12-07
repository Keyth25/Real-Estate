<?php
require_once __DIR__ . '/functions.php';

function auth_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}
function user_role(): ?string {
    return $_SESSION['user']['role'] ?? null;
}
function is_admin(): bool {
    return user_role() === 'admin';
}
function is_salesperson(): bool {
    return user_role() === 'salesperson';
}

/** The salespersons row for the logged-in salesperson (or null). */
function my_salesperson(): ?array {
    if (!is_salesperson()) return null;
    static $sp = null;
    if ($sp === null) {
        $s = db()->prepare('SELECT * FROM salespersons WHERE user_id = ?');
        $s->execute([$_SESSION['user']['id']]);
        $sp = $s->fetch() ?: false;
    }
    return $sp ?: null;
}

function attempt_login(string $email, string $password): bool {
    $s = db()->prepare('SELECT u.*, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? LIMIT 1');
    $s->execute([$email]);
    $u = $s->fetch();
    if (!$u || !password_verify($password, $u['password'])) return false;
    if ($u['status'] !== 'active') return false;

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int)$u['id'],
        'name'  => $u['name'],
        'email' => $u['email'],
        'role'  => $u['role'],
    ];
    db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
    log_activity('login', $u['name'] . ' signed in');
    return true;
}

function logout(): void {
    if (is_logged_in()) log_activity('logout', $_SESSION['user']['name'] . ' signed out');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------------- Guards ---------------- */
function require_login(): void {
    if (!is_logged_in()) {
        flash('Please sign in to continue.', 'error');
        redirect('login.php');
    }
}
function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied.');
    }
}
function require_salesperson(): void {
    require_login();
    if (!is_salesperson()) {
        http_response_code(403);
        exit('Access denied.');
    }
}
function require_staff(): void { // admin or salesperson
    require_login();
    if (!is_admin() && !is_salesperson()) {
        http_response_code(403);
        exit('Access denied.');
    }
}
