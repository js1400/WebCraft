<?php
/**
 * includes/functions.php
 * Reusable helpers: escaping, flash messages, CSRF, validation,
 * photo upload, database access for bio-data and the completeness score.
 */

/* ------------------------------------------------------------------ */
/* Basic helpers                                                       */
/* ------------------------------------------------------------------ */

/** Escape output (prevents XSS). */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect($path)
{
    header('Location: ' . url($path));
    exit;
}

function post($key, $default = '')
{
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? trim($_POST[$key]) : $default;
}

function post_array($key)
{
    return (isset($_POST[$key]) && is_array($_POST[$key])) ? $_POST[$key] : [];
}

function format_date($date, $format = 'd M Y')
{
    if (!$date || $date === '0000-00-00') {
        return '';
    }
    $time = strtotime($date);
    return $time ? date($format, $time) : '';
}

function json_response(array $data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function str_len($s)
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

/* ------------------------------------------------------------------ */
/* Flash messages (shown as toast notifications)                       */
/* ------------------------------------------------------------------ */

function flash($type, $message)
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes()
{
    $items = isset($_SESSION['flash']) ? $_SESSION['flash'] : [];
    unset($_SESSION['flash']);
    return $items;
}

/* ------------------------------------------------------------------ */
/* CSRF protection                                                     */
/* ------------------------------------------------------------------ */

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid()
{
    $sent = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : (isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '');
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}

/** Stop the request when the CSRF token is wrong. */
function require_csrf($ajax = false)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
        if ($ajax) {
            json_response(['ok' => false, 'message' => 'Security token expired. Please refresh the page.'], 419);
        }
        flash('error', 'Your session expired. Please try again.');
        redirect('Templates/dashboard.php');
    }
}

/* ------------------------------------------------------------------ */
/* Icons (inline SVG, no external files needed)                        */
/* ------------------------------------------------------------------ */

function icon($name, $size = 18)
{
    static $paths = [
        'home'      => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'file'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'plus'      => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'edit'      => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'trash'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'printer'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'sliders'   => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'calc'      => '<rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="11" x2="8.01" y2="11"/><line x1="12" y1="11" x2="12.01" y2="11"/><line x1="16" y1="11" x2="16.01" y2="11"/><line x1="8" y1="15" x2="8.01" y2="15"/><line x1="12" y1="15" x2="12.01" y2="15"/><line x1="16" y1="15" x2="16.01" y2="15"/><line x1="8" y1="18" x2="12" y2="18"/>',
        'check'     => '<polyline points="20 6 9 17 4 12"/>',
        'x'         => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'copy'      => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'clock'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'camera'    => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'layout'    => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
        'zap'       => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'star'      => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'arrow'     => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'back'      => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'grid'      => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'upload'    => '<polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/>',
        'chart'     => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
        'save'      => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
        'palette'   => '<circle cx="13.5" cy="6.5" r="1"/><circle cx="17.5" cy="10.5" r="1"/><circle cx="8.5" cy="7.5" r="1"/><circle cx="6.5" cy="12.5" r="1"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
        'refresh'   => '<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>',
        'external'  => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
    ];
    $inner = isset($paths[$name]) ? $paths[$name] : '';
    return '<svg class="ic" width="' . (int)$size . '" height="' . (int)$size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}

/* ------------------------------------------------------------------ */
/* Option lists                                                        */
/* ------------------------------------------------------------------ */

function gender_options()
{
    return ['Male', 'Female', 'Other'];
}

/* ------------------------------------------------------------------ */
/* Validation                                                          */
/* ------------------------------------------------------------------ */

function valid_name($name)
{
    return (bool)preg_match("/^[\p{L}][\p{L} .'\-]{1,99}$/u", $name);
}

function normalize_phone($phone)
{
    return preg_replace('/[\s\-()]/', '', $phone);
}

function valid_phone($phone)
{
    return (bool)preg_match('/^\+?[0-9]{10,13}$/', normalize_phone($phone));
}

function valid_year($year)
{
    return (bool)preg_match('/^(19|20)\d{2}(\s?[-–]\s?((19|20)\d{2}|Present))?$/i', $year);
}

/** Password rule: 8+ characters with a letter and a number. */
function valid_password($pw)
{
    return strlen($pw) >= 8 && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw);
}

/**
 * Validate the bio-data form.
 * Returns [errors, bio, education, projects]. Errors is empty when valid.
 */
function validate_biodata(array $in)
{
    $errors = [];
    $g = function ($k) use ($in) {
        return (isset($in[$k]) && is_string($in[$k])) ? trim($in[$k]) : '';
    };

    $bio = [
        'title'            => $g('title'),
        'full_name'        => $g('full_name'),
        'headline'         => $g('headline'),
        'dob'              => $g('dob'),
        'gender'           => $g('gender'),
        'phone'            => $g('phone'),
        'email'            => $g('email'),
        'address'          => $g('address'),
        'nationality'      => $g('nationality'),
        'languages'        => $g('languages'),
        'website'          => $g('website'),
        'career_objective' => $g('career_objective'),
        'skills'           => $g('skills'),
        'achievements'     => $g('achievements'),
        'hobbies'          => $g('hobbies'),
        'extra_info'       => $g('extra_info'),
    ];

    if ($bio['title'] === '' || str_len($bio['title']) < 3 || str_len($bio['title']) > 100) {
        $errors['title'] = 'Give this bio-data a title (3–100 characters).';
    }
    if ($bio['full_name'] === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (!valid_name($bio['full_name'])) {
        $errors['full_name'] = 'Use letters, spaces, dots, hyphens or apostrophes only.';
    }
    if (str_len($bio['headline']) > 100) {
        $errors['headline'] = 'Headline can have at most 100 characters.';
    }

    $dob = DateTime::createFromFormat('Y-m-d', $bio['dob']);
    if ($bio['dob'] === '') {
        $errors['dob'] = 'Date of birth is required.';
    } elseif (!$dob || $dob->format('Y-m-d') !== $bio['dob']) {
        $errors['dob'] = 'Enter a valid date of birth.';
    } elseif ($dob > new DateTime('today') || (int)$dob->format('Y') < 1940) {
        $errors['dob'] = 'Date of birth must be a real past date.';
    }

    if (!in_array($bio['gender'], gender_options(), true)) {
        $errors['gender'] = 'Please select a gender.';
    }
    if ($bio['phone'] === '') {
        $errors['phone'] = 'Contact number is required.';
    } elseif (!valid_phone($bio['phone'])) {
        $errors['phone'] = 'Enter a valid number (10–13 digits, optional +country code).';
    }
    if ($bio['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($bio['email'], FILTER_VALIDATE_EMAIL) || str_len($bio['email']) > 150) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (str_len($bio['address']) < 10 || str_len($bio['address']) > 500) {
        $errors['address'] = 'Address must be 10–500 characters.';
    }
    if (str_len($bio['nationality']) > 50) {
        $errors['nationality'] = 'Nationality is too long.';
    }
    if (str_len($bio['languages']) > 150) {
        $errors['languages'] = 'Languages field is too long.';
    }
    if ($bio['website'] !== '' && (!filter_var($bio['website'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $bio['website']) || str_len($bio['website']) > 200)) {
        $errors['website'] = 'Enter a valid link starting with http:// or https://';
    }
    if (str_len($bio['career_objective']) < 20 || str_len($bio['career_objective']) > 800) {
        $errors['career_objective'] = 'Career objective must be 20–800 characters.';
    }
    if (str_len($bio['skills']) < 2 || str_len($bio['skills']) > 600) {
        $errors['skills'] = 'Add your technical skills (separate with commas).';
    }
    if (str_len($bio['achievements']) > 1500) {
        $errors['achievements'] = 'Achievements can have at most 1500 characters.';
    }
    if (str_len($bio['hobbies']) > 300) {
        $errors['hobbies'] = 'Hobbies can have at most 300 characters.';
    }
    if (str_len($bio['extra_info']) > 1000) {
        $errors['extra_info'] = 'Additional information can have at most 1000 characters.';
    }

    /* ---- Education rows ---- */
    $education = [];
    $deg  = isset($in['edu_degree']) && is_array($in['edu_degree']) ? array_values($in['edu_degree']) : [];
    $inst = isset($in['edu_institution']) && is_array($in['edu_institution']) ? array_values($in['edu_institution']) : [];
    $yr   = isset($in['edu_year']) && is_array($in['edu_year']) ? array_values($in['edu_year']) : [];
    $type = isset($in['edu_score_type']) && is_array($in['edu_score_type']) ? array_values($in['edu_score_type']) : [];
    $sc   = isset($in['edu_score']) && is_array($in['edu_score']) ? array_values($in['edu_score']) : [];
    for ($i = 0; $i < count($deg) && $i < 12; $i++) {
        $row = [
            'degree'      => trim((string)$deg[$i]),
            'institution' => trim((string)(isset($inst[$i]) ? $inst[$i] : '')),
            'year_passed' => trim((string)(isset($yr[$i]) ? $yr[$i] : '')),
            'score_type'  => (isset($type[$i]) && $type[$i] === 'Percentage') ? 'Percentage' : 'CGPA',
            'score'       => trim((string)(isset($sc[$i]) ? $sc[$i] : '')),
        ];
        if ($row['degree'] === '' && $row['institution'] === '' && $row['year_passed'] === '' && $row['score'] === '') {
            continue; // completely empty row, ignore
        }
        $n = count($education);
        if ($row['degree'] === '' || str_len($row['degree']) > 150) {
            $errors["edu_{$n}_degree"] = 'Degree / course is required.';
        }
        if ($row['institution'] === '' || str_len($row['institution']) > 200) {
            $errors["edu_{$n}_institution"] = 'Institution is required.';
        }
        if (!valid_year($row['year_passed'])) {
            $errors["edu_{$n}_year"] = 'Use a year like 2026 or 2022-2026.';
        }
        if ($row['score'] !== '') {
            $max = $row['score_type'] === 'CGPA' ? 10 : 100;
            if (!is_numeric($row['score']) || $row['score'] < 0 || $row['score'] > $max) {
                $errors["edu_{$n}_score"] = "Score must be between 0 and {$max}.";
            }
        }
        $education[] = $row;
    }
    if (count($education) === 0) {
        $errors['education'] = 'Add at least one educational qualification.';
    }

    /* ---- Project rows ---- */
    $projects = [];
    $pt = isset($in['proj_title']) && is_array($in['proj_title']) ? array_values($in['proj_title']) : [];
    $pk = isset($in['proj_tech']) && is_array($in['proj_tech']) ? array_values($in['proj_tech']) : [];
    $pd = isset($in['proj_desc']) && is_array($in['proj_desc']) ? array_values($in['proj_desc']) : [];
    $pl = isset($in['proj_link']) && is_array($in['proj_link']) ? array_values($in['proj_link']) : [];
    for ($i = 0; $i < count($pt) && $i < 12; $i++) {
        $row = [
            'title'        => trim((string)$pt[$i]),
            'technologies' => trim((string)(isset($pk[$i]) ? $pk[$i] : '')),
            'description'  => trim((string)(isset($pd[$i]) ? $pd[$i] : '')),
            'project_link' => trim((string)(isset($pl[$i]) ? $pl[$i] : '')),
        ];
        if (implode('', $row) === '') {
            continue;
        }
        $n = count($projects);
        if ($row['title'] === '' || str_len($row['title']) > 150) {
            $errors["proj_{$n}_title"] = 'Project title is required.';
        }
        if (str_len($row['technologies']) > 200) {
            $errors["proj_{$n}_tech"] = 'Technologies text is too long.';
        }
        if (str_len($row['description']) > 600) {
            $errors["proj_{$n}_desc"] = 'Description can have at most 600 characters.';
        }
        if ($row['project_link'] !== '' && (!filter_var($row['project_link'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $row['project_link']))) {
            $errors["proj_{$n}_link"] = 'Enter a valid link starting with http:// or https://';
        }
        $projects[] = $row;
    }

    return [$errors, $bio, $education, $projects];
}

/* ------------------------------------------------------------------ */
/* Photo upload (secure)                                               */
/* ------------------------------------------------------------------ */

/** Returns an error message or '' when the uploaded file is acceptable. */
function validate_photo(array $file)
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'Photo is too large (max 2 MB).';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'Photo upload failed. Please try again.';
    }
    if ($file['size'] > MAX_PHOTO_BYTES) {
        return 'Photo is too large (max 2 MB).';
    }
    $info = @getimagesize($file['tmp_name']);
    $mime = $info ? $info['mime'] : '';
    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        return 'Only JPG and PNG images are allowed.';
    }
    return '';
}

/**
 * Store an uploaded photo. The image is centre-cropped to a 4:5 portrait
 * (400x500) with GD so it always fits the templates and the PDF.
 * Returns the stored relative path, e.g. "uploads/ab12cd.jpg".
 */
function save_photo(array $file)
{
    $info = getimagesize($file['tmp_name']);
    $isPng = $info['mime'] === 'image/png';
    $name = bin2hex(random_bytes(12)) . ($isPng ? '.png' : '.jpg');
    $dest = UPLOAD_DIR . $name;

    $done = false;
    if (function_exists('imagecreatetruecolor') && function_exists('imagecreatefromjpeg')) {
        $src = $isPng ? @imagecreatefrompng($file['tmp_name']) : @imagecreatefromjpeg($file['tmp_name']);
        if ($src) {
            $sw = imagesx($src);
            $sh = imagesy($src);
            // Largest 4:5 rectangle centred in the source image
            $cw = $sw;
            $ch = (int)round($sw * 1.25);
            if ($ch > $sh) {
                $ch = $sh;
                $cw = (int)round($sh * 0.8);
            }
            $sx = (int)(($sw - $cw) / 2);
            $sy = (int)(($sh - $ch) / 2);
            $out = imagecreatetruecolor(400, 500);
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            imagecopyresampled($out, $src, 0, 0, $sx, $sy, 400, 500, $cw, $ch);
            $done = $isPng ? imagepng($out, $dest, 6) : imagejpeg($out, $dest, 88);
            imagedestroy($src);
            imagedestroy($out);
        }
    }
    if (!$done) { // GD not available: store the validated file as it is
        $done = move_uploaded_file($file['tmp_name'], $dest);
    }
    return $done ? 'uploads/' . $name : null;
}

function delete_photo_file($relativePath)
{
    if ($relativePath && preg_match('#^uploads/[a-f0-9]{24}\.(jpg|png)$#', $relativePath)) {
        $full = ROOT_PATH . '/' . $relativePath;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

/* ------------------------------------------------------------------ */
/* Bio-data data access (always scoped to the logged-in user)          */
/* ------------------------------------------------------------------ */

/**
 * Load one bio-data with education, projects and customization.
 * Returns null when it does not exist OR belongs to another user.
 */
function load_biodata_full($biodataId, $userId)
{
    $stmt = db()->prepare('SELECT * FROM biodata WHERE id = ? AND user_id = ?');
    $stmt->execute([(int)$biodataId, (int)$userId]);
    $bio = $stmt->fetch();
    if (!$bio) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM education WHERE biodata_id = ? ORDER BY sort_order, id');
    $stmt->execute([$bio['id']]);
    $education = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT * FROM projects WHERE biodata_id = ? ORDER BY sort_order, id');
    $stmt->execute([$bio['id']]);
    $projects = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT * FROM customization WHERE biodata_id = ?');
    $stmt->execute([$bio['id']]);
    $settings = sanitize_settings($stmt->fetch() ?: []);

    $photoSrc = '';
    if ($bio['photo_path'] && is_file(ROOT_PATH . '/' . $bio['photo_path'])) {
        $photoSrc = url('actions/photo.php?id=' . $bio['id'] . '&v=' . strtotime($bio['updated_at']));
    }
    return [
        'bio'       => $bio,
        'education' => $education,
        'projects'  => $projects,
        'settings'  => $settings,
        'photo_src' => $photoSrc,
    ];
}

/** Ownership check for ajax/actions: loads data or ends the request. */
function require_own_biodata($biodataId, $ajax = false)
{
    $data = load_biodata_full($biodataId, $_SESSION['user_id']);
    if (!$data) {
        if ($ajax) {
            json_response(['ok' => false, 'message' => 'Bio-data not found.'], 404);
        }
        flash('error', 'That bio-data was not found or does not belong to your account.');
        redirect('Templates/dashboard.php');
    }
    return $data;
}

/** Read a stored photo as a data-URI (used by Dompdf, no remote access). */
function photo_data_uri($relativePath)
{
    if (!$relativePath) {
        return '';
    }
    $full = ROOT_PATH . '/' . $relativePath;
    if (!is_file($full)) {
        return '';
    }
    $mime = (substr($full, -4) === '.png') ? 'image/png' : 'image/jpeg';
    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($full));
}

function slugify($text)
{
    $text = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $text !== '' ? $text : 'biodata';
}

/* ------------------------------------------------------------------ */
/* Completeness / strength indicator                                   */
/* ------------------------------------------------------------------ */

/** Score out of 100 for a bio-data. $educationCount / $projectCount are row counts. */
function completeness_score(array $bio, $educationCount, $projectCount)
{
    $score = 0;
    foreach (['full_name', 'dob', 'gender', 'phone', 'email', 'address'] as $f) {
        if (!empty($bio[$f])) {
            $score += 5;
        }
    }
    if (!empty($bio['photo_path'])) {
        $score += 10;
    }
    if (!empty($bio['headline'])) {
        $score += 3;
    }
    if (str_len((string)$bio['career_objective']) >= 20) {
        $score += 10;
    }
    if ($educationCount >= 1) {
        $score += 15;
    }
    if (str_len((string)$bio['skills']) >= 2) {
        $score += 10;
    }
    if ($projectCount >= 1) {
        $score += 8;
    }
    if ($projectCount >= 2) {
        $score += 4;
    }
    if (!empty($bio['achievements'])) {
        $score += 6;
    }
    if (!empty($bio['hobbies'])) {
        $score += 4;
    }
    return min(100, $score);
}

function completeness_label($score)
{
    if ($score >= 90) {
        return ['Excellent', 'good'];
    }
    if ($score >= 70) {
        return ['Good', 'good'];
    }
    if ($score >= 45) {
        return ['Fair', 'fair'];
    }
    return ['Needs work', 'weak'];
}

require_once __DIR__ . '/render.php';
