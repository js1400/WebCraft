<?php
/** AJAX: saves the customization settings of one bio-data (insert or update). */
require_once __DIR__ . '/../includes/auth.php';
if (!is_logged_in()) {
    json_response(['ok' => false, 'message' => 'Please log in again.'], 401);
}
require_csrf(true);
$d = require_own_biodata((int)post('id'), true);
$s = sanitize_settings($_POST);
$sql = 'INSERT INTO customization (biodata_id, template, font_family, font_size, font_color, bg_color, accent_color, heading_style, text_align)
        VALUES (?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE template=VALUES(template), font_family=VALUES(font_family), font_size=VALUES(font_size),
        font_color=VALUES(font_color), bg_color=VALUES(bg_color), accent_color=VALUES(accent_color),
        heading_style=VALUES(heading_style), text_align=VALUES(text_align)';
db()->prepare($sql)->execute([$d['bio']['id'], $s['template'], $s['font_family'], $s['font_size'], $s['font_color'], $s['bg_color'], $s['accent_color'], $s['heading_style'], $s['text_align']]);
db()->prepare('UPDATE biodata SET updated_at = NOW() WHERE id = ?')->execute([$d['bio']['id']]);
json_response(['ok' => true, 'message' => 'Customization saved.']);
