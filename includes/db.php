<?php
/**
 * includes/db.php
 * PDO connection (XAMPP defaults: root user, empty password).
 * All queries in the project use prepared statements.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'biodata_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';port=2306;dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $ex) {
            http_response_code(500);
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database error</title></head>'
               . '<body style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:80px auto;color:#0f172a">'
               . '<h2>Database connection failed</h2>'
               . '<p>Please make sure <b>MySQL is running</b> in the XAMPP Control Panel and that '
               . '<code>database.sql</code> has been imported into phpMyAdmin (database name: <b>biodata_db</b>).</p>'
               . '<p style="color:#64748b">Details: ' . htmlspecialchars($ex->getMessage()) . '</p></body></html>';
            exit;
        }
    }
    return $pdo;
}
