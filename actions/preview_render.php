<?php
/** AJAX: returns the document HTML for the live preview using the posted (unsaved) settings. */
require_once __DIR__ . '/../includes/auth.php';
if (!is_logged_in()) {
    json_response(['ok' => false, 'message' => 'Please log in again.'], 401);
}
require_csrf(true);
$d = require_own_biodata((int)post('id'), true);
$settings = sanitize_settings($_POST);
json_response(['ok' => true, 'html' => render_biodata_web($d, $settings)]);
