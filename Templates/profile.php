<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$me = current_user();
$errors = [];
$name = $me['full_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post('action');

    if ($action === 'profile') {
        $name = post('full_name');
        if (!valid_name($name)) {
            $errors['full_name'] = 'Enter a valid name (letters, spaces, dots and hyphens).';
        } else {
            db()->prepare('UPDATE users SET full_name = ? WHERE id = ?')->execute([$name, $me['id']]);
            flash('success', 'Profile updated.');
            redirect('Templates/profile.php');
        }
    } elseif ($action === 'password') {
        $current = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
        $new     = isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$me['id']]);
        $hash = $stmt->fetchColumn();
        if (!password_verify($current, $hash)) {
            $errors['current_password'] = 'Current password is incorrect.';
        }
        if (!valid_password($new)) {
            $errors['new_password'] = 'Use at least 8 characters with a letter and a number.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'New password must be different from the current one.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed successfully.');
            redirect('Templates/profile.php');
        }
    }
}
$bioCount = (int)db()->query('SELECT COUNT(*) FROM biodata WHERE user_id = ' . (int)$me['id'])->fetchColumn();

$pageTitle = 'Profile & Security';
$layout = 'app';
$active = 'profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="two-col">
    <section class="card form-card">
        <div class="card-head"><span class="avatar lg"><?= e(bd_initials($me['full_name'])) ?></span><div><h3><?= e($me['full_name']) ?></h3><p><?= e($me['email']) ?></p></div></div>
        <div class="info-list">
            <div><span>Member since</span><strong><?= e(format_date($me['created_at'], 'd M Y')) ?></strong></div>
            <div><span>Last login</span><strong><?= e($me['prev_login'] ? format_date($me['prev_login'], 'd M Y, h:i A') : 'First login') ?></strong></div>
            <div><span>Saved bio-data</span><strong><?= $bioCount ?></strong></div>
        </div>
        <form method="post" action="" novalidate data-validate>
            <?= csrf_field() ?><input type="hidden" name="action" value="profile">
            <div class="field <?= isset($errors['full_name']) ? 'has-error' : '' ?>"><label for="full_name">Full name</label>
                <input class="input" type="text" id="full_name" name="full_name" value="<?= e($name) ?>" data-rules="required|name">
                <div class="field-error"><?= isset($errors['full_name']) ? e($errors['full_name']) : '' ?></div></div>
            <div class="field"><label>Email (cannot be changed)</label><input class="input" type="email" value="<?= e($me['email']) ?>" disabled></div>
            <button class="btn btn-primary" type="submit">Save profile</button>
        </form>
    </section>

    <section class="card form-card" id="password">
        <div class="card-head"><span class="step-badge"><?= icon('lock', 16) ?></span><div><h3>Change password</h3><p>Use a strong password you do not use elsewhere.</p></div></div>
        <form method="post" action="" novalidate data-validate>
            <?= csrf_field() ?><input type="hidden" name="action" value="password">
            <div class="field <?= isset($errors['current_password']) ? 'has-error' : '' ?>"><label for="current_password">Current password</label>
                <input class="input" type="password" id="current_password" name="current_password" data-rules="required" autocomplete="current-password">
                <div class="field-error"><?= isset($errors['current_password']) ? e($errors['current_password']) : '' ?></div></div>
            <div class="field <?= isset($errors['new_password']) ? 'has-error' : '' ?>"><label for="new_password">New password</label>
                <input class="input" type="password" id="new_password" name="new_password" data-rules="required|strongpw" autocomplete="new-password">
                <div class="pw-meter" id="pwMeter"><span></span></div>
                <div class="field-error"><?= isset($errors['new_password']) ? e($errors['new_password']) : '' ?></div></div>
            <div class="field <?= isset($errors['confirm_password']) ? 'has-error' : '' ?>"><label for="confirm_password">Confirm new password</label>
                <input class="input" type="password" id="confirm_password" name="confirm_password" data-rules="required|match:#new_password" autocomplete="new-password">
                <div class="field-error"><?= isset($errors['confirm_password']) ? e($errors['confirm_password']) : '' ?></div></div>
            <button class="btn btn-primary" type="submit">Update password</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
