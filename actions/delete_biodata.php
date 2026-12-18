<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_csrf();
$data = require_own_biodata((int)post('id'));   // ownership check
$stmt = db()->prepare('DELETE FROM biodata WHERE id = ? AND user_id = ?'); // education/projects/customization cascade
$stmt->execute([$data['bio']['id'], $_SESSION['user_id']]);
delete_photo_file($data['bio']['photo_path']);
flash('success', 'Bio-data "' . $data['bio']['title'] . '" was deleted.');
redirect('Templates/dashboard.php');
