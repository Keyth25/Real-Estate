<?php
/**
 * threestack — core configuration.
 */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'aurea_estates');
define('DB_USER', 'root');
define('DB_PASS', '');

define('ROOT_PATH', dirname(__DIR__));

// Detect the public base URL (handles the space in the project folder).
$_scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$_parts = explode('/', trim($_scriptDir, '/'));
// The app folder is the first path segment.
$_appFolder = $_parts[0] ?? '';
define('BASE_URL', ($_appFolder !== '' ? '/' . $_appFolder : ''));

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
