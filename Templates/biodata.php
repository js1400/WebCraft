<?php
/**
 * Create / edit a bio-data.   biodata.php        -> new
 *                             biodata.php?id=5   -> edit (only if it is YOUR bio-data)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = (int)$_SESSION['user_id'];
$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editing = $id > 0;

$existing = null;
if ($editing) {
    $existing = require_own_biodata($id);
}

$errors = [];
$blank = [
    'title' => '', 'full_name' => '', 'headline' => '', 'dob' => '', 'gender' => '', 'phone' => '', 'email' => '',
    'address' => '', 'nationality' => 'Indian', 'languages' => '', 'website' => '', 'career_objective' => '',
    'skills' => '', 'achievements' => '', 'hobbies' => '', 'extra_info' => '',
];
$form = $blank;
$eduRows  = [['degree' => '', 'institution' => '', 'year_passed' => '', 'score_type' => 'CGPA', 'score' => '']];
$projRows = [];
if ($existing) {
    foreach ($blank as $k => $v) {
        $form[$k] = (string)$existing['bio'][$k];
    }
    $eduRows  = $existing['education'];
    $projRows = $existing['projects'];
} else {
    $me = current_user();
    $form['full_name'] = $me['full_name'];
    $form['email'] = $me['email'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    list($errors, $clean, $eduClean, $projClean) = validate_biodata($_POST);

    $photoFile = isset($_FILES['photo']) ? $_FILES['photo'] : ['error' => UPLOAD_ERR_NO_FILE];
    $photoError = validate_photo($photoFile);
    if ($photoError !== '') {
        $errors['photo'] = $photoError;
    }

    if (!$errors) {
        $pdo = db();
        $newPhoto = null;
        try {
            $pdo->beginTransaction();
            $oldPhoto = $existing ? $existing['bio']['photo_path'] : null;
            $photoPath = $oldPhoto;
            if ($photoFile['error'] === UPLOAD_ERR_OK) {
                $newPhoto = save_photo($photoFile);
                if ($newPhoto) {
                    $photoPath = $newPhoto;
                }
            } elseif (post('remove_photo') === '1') {
                $photoPath = null;
            }

            $fields = ['title', 'full_name', 'headline', 'dob', 'gender', 'phone', 'email', 'address', 'nationality', 'languages', 'website', 'career_objective', 'skills', 'achievements', 'hobbies', 'extra_info'];
            $clean['phone'] = normalize_phone($clean['phone']);
            if ($editing) {
                $sql = 'UPDATE biodata SET ' . implode(' = ?, ', $fields) . ' = ?, photo_path = ? WHERE id = ? AND user_id = ?';
                $vals = [];
                foreach ($fields as $f) { $vals[] = $clean[$f]; }
                $vals[] = $photoPath; $vals[] = $id; $vals[] = $uid;
                $pdo->prepare($sql)->execute($vals);
                $bioId = $id;
                $pdo->prepare('DELETE FROM education WHERE biodata_id = ?')->execute([$bioId]);
                $pdo->prepare('DELETE FROM projects WHERE biodata_id = ?')->execute([$bioId]);
            } else {
                $sql = 'INSERT INTO biodata (user_id, photo_path, ' . implode(', ', $fields) . ') VALUES (?, ?, ' . implode(', ', array_fill(0, count($fields), '?')) . ')';
                $vals = [$uid, $photoPath];
                foreach ($fields as $f) { $vals[] = $clean[$f]; }
                $pdo->prepare($sql)->execute($vals);
                $bioId = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO customization (biodata_id) VALUES (?)')->execute([$bioId]);
            }

            $ins = $pdo->prepare('INSERT INTO education (biodata_id, degree, institution, year_passed, score_type, score, sort_order) VALUES (?,?,?,?,?,?,?)');
            foreach ($eduClean as $i => $r) {
                $ins->execute([$bioId, $r['degree'], $r['institution'], $r['year_passed'], $r['score_type'], $r['score'] === '' ? null : $r['score'], $i]);
            }
            $ins = $pdo->prepare('INSERT INTO projects (biodata_id, title, technologies, description, project_link, sort_order) VALUES (?,?,?,?,?,?)');
            foreach ($projClean as $i => $r) {
                $ins->execute([$bioId, $r['title'], $r['technologies'], $r['description'], $r['project_link'], $i]);
            }
            $pdo->commit();

            if ($newPhoto && $oldPhoto) {
                delete_photo_file($oldPhoto);
            } elseif (!$newPhoto && $editing && $photoPath === null && $oldPhoto) {
                delete_photo_file($oldPhoto);
            }
            if ($editing) {
                flash('success', 'Bio-data updated successfully.');
                redirect('Templates/preview.php?id=' . $bioId);
            }
            flash('success', 'Bio-data saved! Now choose a template and style it.');
            redirect('Templates/customize.php?id=' . $bioId);
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            if ($newPhoto) { delete_photo_file($newPhoto); }
            $errors['form'] = 'Could not save your bio-data. Please try again.';
        }
    }
    // Validation failed: show what the user typed
    $form = $clean;
    $eduRows = $eduClean ?: $eduRows;
    $projRows = $projClean;
    if ($errors && isset($errors['education']) === false && !$eduClean) {
        $eduRows = [['degree' => '', 'institution' => '', 'year_passed' => '', 'score_type' => 'CGPA', 'score' => '']];
    }
}

/* ------- row renderers (also used for the JS <template>) ------- */
function field_error($errors, $key)
{
    return '<div class="field-error">' . (isset($errors[$key]) ? e($errors[$key]) : '') . '</div>';
}
function edu_row_html($r, $n, $errors)
{
    $err = function ($k) use ($errors, $n) { return isset($errors["edu_{$n}_{$k}"]) ? 'has-error' : ''; };
    ob_start(); ?>
    <div class="row-card" data-row="edu">
        <div class="row-head"><strong>Qualification</strong><button type="button" class="icon-btn danger remove-row" title="Remove"><?= icon('trash', 16) ?></button></div>
        <div class="grid-2">
            <div class="field <?= $err('degree') ?>"><label>Degree / Course *</label>
                <input class="input" type="text" name="edu_degree[]" value="<?= e($r['degree']) ?>" placeholder="e.g. B.E. in Computer Science" data-rules="required|max:150"><?= field_error($errors, "edu_{$n}_degree") ?></div>
            <div class="field <?= $err('institution') ?>"><label>Institution *</label>
                <input class="input" type="text" name="edu_institution[]" value="<?= e($r['institution']) ?>" placeholder="College / School name" data-rules="required|max:200"><?= field_error($errors, "edu_{$n}_institution") ?></div>
        </div>
        <div class="grid-3">
            <div class="field <?= $err('year') ?>"><label>Year *</label>
                <input class="input" type="text" name="edu_year[]" value="<?= e($r['year_passed']) ?>" placeholder="2026 or 2022-2026" data-rules="required|year"><?= field_error($errors, "edu_{$n}_year") ?></div>
            <div class="field"><label>Score type</label>
                <select class="input edu-type" name="edu_score_type[]">
                    <option value="CGPA" <?= $r['score_type'] === 'CGPA' ? 'selected' : '' ?>>CGPA (out of 10)</option>
                    <option value="Percentage" <?= $r['score_type'] === 'Percentage' ? 'selected' : '' ?>>Percentage</option>
                </select></div>
            <div class="field <?= $err('score') ?>"><label>Score</label>
                <input class="input edu-score" type="text" inputmode="decimal" name="edu_score[]" value="<?= e($r['score'] !== null && $r['score'] !== '' ? rtrim(rtrim(number_format((float)$r['score'], 2, '.', ''), '0'), '.') : '') ?>" placeholder="e.g. 8.6" data-rules="score">
                <small class="hint edu-hint"></small><?= field_error($errors, "edu_{$n}_score") ?></div>
        </div>
    </div>
    <?php return ob_get_clean();
}
function proj_row_html($r, $n, $errors)
{
    $err = function ($k) use ($errors, $n) { return isset($errors["proj_{$n}_{$k}"]) ? 'has-error' : ''; };
    ob_start(); ?>
    <div class="row-card" data-row="proj">
        <div class="row-head"><strong>Project</strong><button type="button" class="icon-btn danger remove-row" title="Remove"><?= icon('trash', 16) ?></button></div>
        <div class="grid-2">
            <div class="field <?= $err('title') ?>"><label>Project title *</label>
                <input class="input" type="text" name="proj_title[]" value="<?= e($r['title']) ?>" placeholder="e.g. Online Bio-data Builder" data-rules="projtitle|max:150"><?= field_error($errors, "proj_{$n}_title") ?></div>
            <div class="field <?= $err('tech') ?>"><label>Technologies</label>
                <input class="input" type="text" name="proj_tech[]" value="<?= e($r['technologies']) ?>" placeholder="PHP, MySQL, jQuery" data-rules="max:200"><?= field_error($errors, "proj_{$n}_tech") ?></div>
        </div>
        <div class="field <?= $err('desc') ?>"><label>Description</label>
            <textarea class="input" name="proj_desc[]" rows="2" placeholder="What did you build and what was your role?" data-rules="max:600"><?= e($r['description']) ?></textarea><?= field_error($errors, "proj_{$n}_desc") ?></div>
        <div class="field <?= $err('link') ?>"><label>Project link (optional)</label>
            <input class="input" type="text" name="proj_link[]" value="<?= e($r['project_link']) ?>" placeholder="https://github.com/you/project" data-rules="url"><?= field_error($errors, "proj_{$n}_link") ?></div>
    </div>
    <?php return ob_get_clean();
}

$emptyEdu  = ['degree' => '', 'institution' => '', 'year_passed' => '', 'score_type' => 'CGPA', 'score' => ''];
$emptyProj = ['title' => '', 'technologies' => '', 'description' => '', 'project_link' => ''];
$photoNow  = $existing ? $existing['photo_src'] : '';

$pageTitle = $editing ? 'Edit bio-data' : 'Create bio-data';
$layout = 'app';
$active = 'create';
$pageScripts = ['biodata-form.js'];
require __DIR__ . '/../includes/header.php';
?>
<form class="bio-form-layout" method="post" action="" enctype="multipart/form-data" novalidate data-validate id="bioForm">
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_PHOTO_BYTES ?>">
    <div class="bio-form-main">
        <?php if ($errors): ?>
            <div class="alert alert-error"><?= icon('x', 16) ?> <?= isset($errors['form']) ? e($errors['form']) : 'Please fix the highlighted fields below.' ?>
                <?php if (isset($errors['education'])): ?><br><?= e($errors['education']) ?><?php endif; ?></div>
        <?php endif; ?>

        <section class="card form-card">
            <div class="card-head"><span class="step-badge">1</span><div><h3>Basic information</h3><p>Name this bio-data and add your photograph.</p></div></div>
            <div class="photo-row">
                <div class="photo-box" id="photoBox">
                    <?php if ($photoNow): ?><img src="<?= e($photoNow) ?>" alt="Photo" id="photoImg">
                    <?php else: ?><img src="" alt="" id="photoImg" hidden><span id="photoPlaceholder"><?= icon('camera', 28) ?></span><?php endif; ?>
                </div>
                <div class="photo-info <?= isset($errors['photo']) ? 'has-error' : '' ?>">
                    <label class="btn btn-soft btn-sm" for="photo"><?= icon('upload', 16) ?> Choose photograph</label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png" hidden>
                    <?php if ($photoNow): ?>
                        <label class="check"><input type="checkbox" name="remove_photo" value="1" id="removePhoto"> Remove current photo</label>
                    <?php endif; ?>
                    <small class="hint">JPG or PNG, max 2 MB. It is auto-cropped to a 4:5 portrait. Preview appears instantly.</small>
                    <div class="field-error" id="photoError"><?= isset($errors['photo']) ? e($errors['photo']) : '' ?></div>
                </div>
            </div>
            <div class="field <?= isset($errors['title']) ? 'has-error' : '' ?>"><label for="title">Bio-data title *</label>
                <input class="input" type="text" id="title" name="title" value="<?= e($form['title']) ?>" placeholder="e.g. Software Developer Bio-data" data-rules="required|min:3|max:100">
                <?= field_error($errors, 'title') ?></div>
        </section>

        <section class="card form-card">
            <div class="card-head"><span class="step-badge">2</span><div><h3>Personal details</h3><p>These appear on your bio-data.</p></div></div>
            <div class="grid-2">
                <div class="field <?= isset($errors['full_name']) ? 'has-error' : '' ?>"><label for="full_name">Full name *</label>
                    <input class="input" type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" data-rules="required|name"><?= field_error($errors, 'full_name') ?></div>
                <div class="field <?= isset($errors['headline']) ? 'has-error' : '' ?>"><label for="headline">Headline</label>
                    <input class="input" type="text" id="headline" name="headline" value="<?= e($form['headline']) ?>" placeholder="e.g. B.E. Computer Science Student" data-rules="max:100"><?= field_error($errors, 'headline') ?></div>
                <div class="field <?= isset($errors['dob']) ? 'has-error' : '' ?>"><label for="dob">Date of birth *</label>
                    <input class="input" type="date" id="dob" name="dob" value="<?= e($form['dob']) ?>" max="<?= date('Y-m-d') ?>" data-rules="required|dob"><?= field_error($errors, 'dob') ?></div>
                <div class="field <?= isset($errors['gender']) ? 'has-error' : '' ?>"><label>Gender *</label>
                    <div class="radio-row" data-rules="gender">
                        <?php foreach (gender_options() as $g): ?>
                            <label class="radio"><input type="radio" name="gender" value="<?= e($g) ?>" <?= $form['gender'] === $g ? 'checked' : '' ?>><span><?= e($g) ?></span></label>
                        <?php endforeach; ?>
                    </div><?= field_error($errors, 'gender') ?></div>
                <div class="field <?= isset($errors['phone']) ? 'has-error' : '' ?>"><label for="phone">Contact number *</label>
                    <input class="input" type="tel" id="phone" name="phone" value="<?= e($form['phone']) ?>" placeholder="9876543210 or +919876543210" data-rules="required|phone"><?= field_error($errors, 'phone') ?></div>
                <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>"><label for="email">Email *</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($form['email']) ?>" data-rules="required|email"><?= field_error($errors, 'email') ?></div>
            </div>
            <div class="field <?= isset($errors['address']) ? 'has-error' : '' ?>"><label for="address">Address *</label>
                <textarea class="input" id="address" name="address" rows="2" data-rules="required|min:10|max:500" placeholder="House no., street, city, state, PIN"><?= e($form['address']) ?></textarea><?= field_error($errors, 'address') ?></div>
            <div class="grid-3">
                <div class="field <?= isset($errors['nationality']) ? 'has-error' : '' ?>"><label for="nationality">Nationality</label>
                    <input class="input" type="text" id="nationality" name="nationality" value="<?= e($form['nationality']) ?>" data-rules="max:50"><?= field_error($errors, 'nationality') ?></div>
                <div class="field <?= isset($errors['languages']) ? 'has-error' : '' ?>"><label for="languages">Languages known</label>
                    <input class="input" type="text" id="languages" name="languages" value="<?= e($form['languages']) ?>" placeholder="English, Hindi, Kannada" data-rules="max:150"><?= field_error($errors, 'languages') ?></div>
                <div class="field <?= isset($errors['website']) ? 'has-error' : '' ?>"><label for="website">Website / LinkedIn / GitHub</label>
                    <input class="input" type="text" id="website" name="website" value="<?= e($form['website']) ?>" placeholder="https://" data-rules="url"><?= field_error($errors, 'website') ?></div>
            </div>
        </section>

        <section class="card form-card">
            <div class="card-head"><span class="step-badge">3</span><div><h3>Career objective</h3><p>A short summary of your goals (20–800 characters).</p></div></div>
            <div class="field <?= isset($errors['career_objective']) ? 'has-error' : '' ?>">
                <textarea class="input" id="career_objective" name="career_objective" rows="4" data-rules="required|min:20|max:800" data-counter="800" placeholder="Seeking a challenging role where I can apply my skills..."><?= e($form['career_objective']) ?></textarea>
                <div class="counter-row"><?= field_error($errors, 'career_objective') ?><small class="counter" id="count_career_objective">0 / 800</small></div></div>
        </section>

        <section class="card form-card">
            <div class="card-head"><span class="step-badge">4</span><div><h3>Educational qualifications</h3><p>Add as many as you need. Most recent first.</p></div>
                <a class="btn btn-soft btn-sm push-right" href="<?= url('Templates/tools.php') ?>" target="_blank"><?= icon('calc', 15) ?> CGPA calculator</a></div>
            <div id="eduList">
                <?php foreach ($eduRows as $n => $r) { echo edu_row_html($r, $n, $errors); } ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="addEdu"><?= icon('plus', 16) ?> Add qualification</button>
        </section>

        <section class="card form-card">
            <div class="card-head"><span class="step-badge">5</span><div><h3>Skills &amp; hobbies</h3><p>Separate items with commas.</p></div></div>
            <div class="field <?= isset($errors['skills']) ? 'has-error' : '' ?>"><label for="skills">Technical skills *</label>
                <textarea class="input" id="skills" name="skills" rows="2" placeholder="PHP, MySQL, JavaScript, jQuery, Git" data-rules="required|min:2|max:600"><?= e($form['skills']) ?></textarea><?= field_error($errors, 'skills') ?></div>
            <div class="field <?= isset($errors['hobbies']) ? 'has-error' : '' ?>"><label for="hobbies">Hobbies</label>
                <input class="input" type="text" id="hobbies" name="hobbies" value="<?= e($form['hobbies']) ?>" placeholder="Chess, Photography, Reading" data-rules="max:300"><?= field_error($errors, 'hobbies') ?></div>
        </section>

        <section class="card form-card">
            <div class="card-head"><span class="step-badge">6</span><div><h3>Projects</h3><p>Showcase what you have built.</p></div></div>
            <div id="projList">
                <?php foreach ($projRows as $n => $r) { echo proj_row_html($r, $n, $errors); } ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="addProj"><?= icon('plus', 16) ?> Add project</button>
        </section>

        <section class="card form-card">
            <div class="card-head"><span class="step-badge">7</span><div><h3>Achievements &amp; other information</h3><p>One achievement per line.</p></div></div>
            <div class="field <?= isset($errors['achievements']) ? 'has-error' : '' ?>"><label for="achievements">Achievements</label>
                <textarea class="input" id="achievements" name="achievements" rows="3" placeholder="Won 1st prize in college hackathon&#10;Completed NPTEL certification" data-rules="max:1500"><?= e($form['achievements']) ?></textarea><?= field_error($errors, 'achievements') ?></div>
            <div class="field <?= isset($errors['extra_info']) ? 'has-error' : '' ?>"><label for="extra_info">Additional information</label>
                <textarea class="input" id="extra_info" name="extra_info" rows="2" placeholder="Declaration, availability, references..." data-rules="max:1000"><?= e($form['extra_info']) ?></textarea><?= field_error($errors, 'extra_info') ?></div>
        </section>
    </div>

    <aside class="bio-form-side">
        <div class="card sticky">
            <h4 class="card-title">Completeness</h4>
            <div class="ring-wrap">
                <svg class="ring" viewBox="0 0 120 120"><circle class="ring-bg" cx="60" cy="60" r="52"/><circle class="ring-fg" id="ringFg" cx="60" cy="60" r="52"/></svg>
                <div class="ring-text"><strong id="ringPct">0%</strong><small id="ringLabel">Needs work</small></div>
            </div>
            <ul class="tips" id="tipList"></ul>
            <button class="btn btn-primary btn-block" type="submit"><?= icon('save', 18) ?> <?= $editing ? 'Update bio-data' : 'Save & continue' ?></button>
            <a class="btn btn-ghost btn-block" href="<?= url('Templates/dashboard.php') ?>">Cancel</a>
        </div>
    </aside>
</form>

<template id="eduTpl"><?= edu_row_html($emptyEdu, -1, []) ?></template>
<template id="projTpl"><?= proj_row_html($emptyProj, -1, []) ?></template>
<?php require __DIR__ . '/../includes/footer.php'; ?>
