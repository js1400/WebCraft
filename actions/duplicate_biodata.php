<?php
/** Creates a copy of one of the user's bio-data (including photo and styling). */
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_csrf();
$d = require_own_biodata((int)post('id'));
$b = $d['bio'];
$pdo = db();
try {
    $pdo->beginTransaction();
    $newPhoto = null;
    if ($b['photo_path'] && is_file(ROOT_PATH . '/' . $b['photo_path'])) {
        $ext = substr($b['photo_path'], -4) === '.png' ? '.png' : '.jpg';
        $newPhoto = 'uploads/' . bin2hex(random_bytes(12)) . $ext;
        copy(ROOT_PATH . '/' . $b['photo_path'], ROOT_PATH . '/' . $newPhoto);
    }
    $cols = ['full_name', 'headline', 'dob', 'gender', 'phone', 'email', 'address', 'nationality', 'languages', 'website', 'career_objective', 'skills', 'achievements', 'hobbies', 'extra_info'];
    $sql = 'INSERT INTO biodata (user_id, title, photo_path, ' . implode(',', $cols) . ') VALUES (?, ?, ?, ' . implode(',', array_fill(0, count($cols), '?')) . ')';
    $vals = [$_SESSION['user_id'], mb_substr($b['title'], 0, 90) . ' (copy)', $newPhoto];
    foreach ($cols as $c) {
        $vals[] = $b[$c];
    }
    $pdo->prepare($sql)->execute($vals);
    $newId = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare('INSERT INTO education (biodata_id, degree, institution, year_passed, score_type, score, sort_order) VALUES (?,?,?,?,?,?,?)');
    foreach ($d['education'] as $r) {
        $ins->execute([$newId, $r['degree'], $r['institution'], $r['year_passed'], $r['score_type'], $r['score'], $r['sort_order']]);
    }
    $ins = $pdo->prepare('INSERT INTO projects (biodata_id, title, technologies, description, project_link, sort_order) VALUES (?,?,?,?,?,?)');
    foreach ($d['projects'] as $r) {
        $ins->execute([$newId, $r['title'], $r['technologies'], $r['description'], $r['project_link'], $r['sort_order']]);
    }
    $s = $d['settings'];
    $pdo->prepare('INSERT INTO customization (biodata_id, template, font_family, font_size, font_color, bg_color, accent_color, heading_style, text_align) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$newId, $s['template'], $s['font_family'], $s['font_size'], $s['font_color'], $s['bg_color'], $s['accent_color'], $s['heading_style'], $s['text_align']]);
    $pdo->commit();
    flash('success', 'Bio-data duplicated. You can edit the copy now.');
} catch (Exception $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Could not duplicate the bio-data.');
}
redirect('Templates/dashboard.php');
