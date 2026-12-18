<?php
/**
 * includes/config.php
 * Global settings: paths, base URL and session start.
 * BASE_URL is detected automatically, so the project works at
 * http://localhost/Web_Proj/ (or any other folder name) without editing.
 */
define('APP_NAME', 'WebCraft');
define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));

$docRoot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$base = ($docRoot !== '' && strpos(ROOT_PATH, $docRoot) === 0) ? substr(ROOT_PATH, strlen($docRoot)) : '/Web_Proj';
define('BASE_URL', $base);

define('UPLOAD_DIR', ROOT_PATH . '/uploads/');
define('MAX_PHOTO_BYTES', 2 * 1024 * 1024); // 2 MB

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    session_name('biocraft_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
