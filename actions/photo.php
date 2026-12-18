<?php
/**
 * Serves a bio-data photograph ONLY to its owner (user-level access control).
 */
require_once __DIR__ . '/../includes/auth.php';
if (!is_logged_in()) {
    http_response_code(403);
    exit;
}
$stmt = db()->prepare('SELECT photo_path FROM biodata WHERE id = ? AND user_id = ?');
$stmt->execute([(int)(isset($_GET['id']) ? $_GET['id'] : 0), $_SESSION['user_id']]);
$row = $stmt->fetch();
$file = ($row && $row['photo_path']) ? ROOT_PATH . '/' . $row['photo_path'] : '';
if (!$file || !is_file($file)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . (substr($file, -4) === '.png' ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, max-age=86400');
readfile($file);
