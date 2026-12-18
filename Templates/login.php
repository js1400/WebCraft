<?php
require_once __DIR__ . '/../includes/auth.php';
guest_only();

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email    = post('email');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    // Simple brute-force protection: 5 wrong attempts => 60 second pause
    $locked = isset($_SESSION['lock_until']) && $_SESSION['lock_until'] > time();

    if ($locked) {
        $errors['form'] = 'Too many failed attempts. Please wait a minute and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif ($password === '') {
        $errors['password'] = 'Password is required.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            login_user($user);
            flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect('Templates/dashboard.php');
        }
        $_SESSION['fails'] = (isset($_SESSION['fails']) ? $_SESSION['fails'] : 0) + 1;
        if ($_SESSION['fails'] >= 5) {
            $_SESSION['lock_until'] = time() + 60;
            $_SESSION['fails'] = 0;
        }
        $errors['form'] = 'Incorrect email or password.';
    }
}

$pageTitle = 'Login';
$layout = 'auth';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-page">
    <aside class="auth-side">
        <a class="brand brand-light" href="<?= url('index.php') ?>"><span class="brand-mark"><?= icon('file', 18) ?></span><?= APP_NAME ?></a>
        <div class="auth-side-body">
            <h2>Your story, beautifully formatted.</h2>
            <p>Log in to continue editing, customizing and downloading your bio-data.</p>
            <ul class="auth-points">
                <li><?= icon('check', 16) ?> 5 professional templates</li>
                <li><?= icon('check', 16) ?> Live preview while you style</li>
                <li><?= icon('check', 16) ?> One-click PDF download</li>
            </ul>
        </div>
        <small>Demo account: demo@biocraft.test / Demo@1234</small>
    </aside>
    <section class="auth-main">
        <form class="auth-card" method="post" action="" novalidate data-validate>
            <?= csrf_field() ?>
            <h1>Welcome back</h1>
            <p class="muted">Log in to your account</p>
            <?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>

            <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
                <label for="email">Email address</label>
                <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" data-rules="required|email" autocomplete="email" autofocus>
                <div class="field-error"><?= isset($errors['email']) ? e($errors['email']) : '' ?></div>
            </div>
            <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
                <label for="password">Password</label>
                <div class="input-group">
                    <input class="input" type="password" id="password" name="password" placeholder="Your password" data-rules="required" autocomplete="current-password">
                    <button type="button" class="pw-toggle" data-toggle-pw="#password" aria-label="Show password"><?= icon('eye', 18) ?></button>
                </div>
                <div class="field-error"><?= isset($errors['password']) ? e($errors['password']) : '' ?></div>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Log in</button>
            <p class="auth-alt">New to <?= APP_NAME ?>? <a href="<?= url('Templates/register.php') ?>">Create an account</a></p>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
