<?php
/**
 * threestack — core configuration.
 */
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'aurea_estates');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

define('ROOT_PATH', dirname(__DIR__));

// Detect the public base URL. Works in a subfolder (XAMPP: /Real Estate System),
// inside nested script dirs (/admin, /portal, /api), and at web root (Docker).
$_baseUrl = getenv('BASE_URL');
if ($_baseUrl === false) {
    $_scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $_scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    $_rootPath = str_replace('\\', '/', ROOT_PATH);
    // Depth of the running script inside the app (admin/index.php -> 1, index.php -> 0).
    $_rel = str_starts_with($_scriptFile, $_rootPath)
        ? trim(dirname(substr($_scriptFile, strlen($_rootPath))), '/\\')
        : '';
    $_depth = ($_rel === '' || $_rel === '.') ? 0 : substr_count($_rel, '/') + 1;
    // Strip that many trailing segments from the script's URL directory.
    $_parts = array_values(array_filter(explode('/', $_scriptDir), 'strlen'));
    $_baseUrl = implode('/', array_slice($_parts, 0, max(0, count($_parts) - $_depth)));
}
define('BASE_URL', $_baseUrl !== '' ? '/' . ltrim($_baseUrl, '/') : '');

define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');

define('MAX_UPLOAD_SIZE', 6 * 1024 * 1024); // 6 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// Session cookie hardening (before session_start).
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
