<?php
/**
 * includes/auth.php
 * Session based authentication helpers. Every page requires this file.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

/** Redirect guests to the login page. */
function require_login()
{
    if (!is_logged_in()) {
        flash('warning', 'Please log in to continue.');
        redirect('Templates/login.php');
    }
}

/** Redirect logged-in users away from login/register. */
function guest_only()
{
    if (is_logged_in()) {
        redirect('Templates/dashboard.php');
    }
}

/** Currently logged-in user row (cached per request). */
function current_user()
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (is_logged_in()) {
            $stmt = db()->prepare('SELECT id, full_name, email, created_at, last_login, prev_login FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
            if (!$user) { // account removed while logged in
                logout_user();
            }
        }
    }
    return $user;
}

function login_user(array $user)
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    // Keep the previous login time so the dashboard can show "Last login".
    $stmt = db()->prepare('UPDATE users SET prev_login = last_login, last_login = NOW() WHERE id = ?');
    $stmt->execute([$user['id']]);
}

function logout_user()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
