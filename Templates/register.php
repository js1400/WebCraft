<?php
require_once __DIR__ . '/../includes/auth.php';
guest_only();

$errors = [];
$old = ['full_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old['full_name'] = post('full_name');
    $old['email']     = post('email');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirm  = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // ----- server-side validation -----
    if (!valid_name($old['full_name'])) {
        $errors['full_name'] = 'Enter your full name (letters, spaces, dots and hyphens only).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!valid_password($password)) {
        $errors['password'] = 'Password needs at least 8 characters with a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }
    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'This email is already registered. Try logging in.';
        }
    }
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$old['full_name'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]);
        flash('success', 'Account created! Please log in.');
        redirect('Templates/login.php');
    }
}

$pageTitle = 'Create account';
$layout = 'auth';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-page">
    <aside class="auth-side">
        <a class="brand brand-light" href="<?= url('index.php') ?>"><span class="brand-mark"><?= icon('file', 18) ?></span><?= APP_NAME ?></a>
        <div class="auth-side-body">
            <h2>Build a bio-data that gets noticed.</h2>
            <p>Create a free account and design your first professional bio-data in minutes.</p>
            <ul class="auth-points">
                <li><?= icon('check', 16) ?> Add education &amp; projects dynamically</li>
                <li><?= icon('check', 16) ?> Upload your photograph</li>
                <li><?= icon('check', 16) ?> Your data stays private to you</li>
            </ul>
        </div>
        <small>Passwords are stored securely using password_hash().</small>
    </aside>
    <section class="auth-main">
        <form class="auth-card" method="post" action="" novalidate data-validate>
            <?= csrf_field() ?>
            <h1>Create your account</h1>
            <p class="muted">It only takes a minute</p>

            <div class="field <?= isset($errors['full_name']) ? 'has-error' : '' ?>">
                <label for="full_name">Full name</label>
                <input class="input" type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" placeholder="e.g. Aarav Sharma" data-rules="required|name" autocomplete="name" autofocus>
                <div class="field-error"><?= isset($errors['full_name']) ? e($errors['full_name']) : '' ?></div>
            </div>
            <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
                <label for="email">Email address</label>
                <input class="input" type="email" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="you@example.com" data-rules="required|email" autocomplete="email">
                <div class="field-error"><?= isset($errors['email']) ? e($errors['email']) : '' ?></div>
            </div>
            <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
                <label for="password">Password</label>
                <div class="input-group">
                    <input class="input" type="password" id="password" name="password" placeholder="Min. 8 characters, letters + numbers" data-rules="required|strongpw" autocomplete="new-password">
                    <button type="button" class="pw-toggle" data-toggle-pw="#password" aria-label="Show password"><?= icon('eye', 18) ?></button>
                </div>
                <div class="pw-meter" id="pwMeter"><span></span></div>
                <div class="field-error"><?= isset($errors['password']) ? e($errors['password']) : '' ?></div>
            </div>
            <div class="field <?= isset($errors['confirm_password']) ? 'has-error' : '' ?>">
                <label for="confirm_password">Confirm password</label>
                <input class="input" type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" data-rules="required|match:#password" autocomplete="new-password">
                <div class="field-error"><?= isset($errors['confirm_password']) ? e($errors['confirm_password']) : '' ?></div>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Create account</button>
            <p class="auth-alt">Already registered? <a href="<?= url('Templates/login.php') ?>">Log in</a></p>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
