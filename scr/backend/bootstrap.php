<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Display and "today" in Vietnam time (phase 36). XAMPP's php.ini says Europe/Berlin; MySQL already returns
// times in the system zone (UTC+07:00), so stored values and their display are unchanged.
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Phase 56: session cookie flags set here, before any session_start(), without changing php.ini.
// HttpOnly keeps the cookie away from JavaScript; SameSite=Lax stops it on cross-site POSTs;
// strict mode refuses session IDs the server did not create.
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
}

// Preserve the public PHP namespace; all classes now live in backend.
spl_autoload_register(static function (string $class): void {
    $prefix = 'MotoParts\\App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $relative = substr($class, strlen($prefix));
    if (!preg_match('/\A[A-Za-z0-9_\\\\]+\z/', $relative)) return;
    $path = str_replace('\\', '/', $relative) . '.php';
    if (is_file(__DIR__ . '/' . $path)) require_once __DIR__ . '/' . $path;
});

// Phase 58: APP_BASE_URL (URL of the scr folder), used by Authenticate::BASE_URL and the layouts.
require_once __DIR__ . '/config/app.php';
