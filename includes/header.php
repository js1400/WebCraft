<?php
/**
 * includes/header.php  -  shared page shell.
 * Set before including:  $pageTitle, $layout ('public' | 'auth' | 'app'), $active (sidebar key)
 */
$pageTitle = isset($pageTitle) ? $pageTitle : APP_NAME;
$layout    = isset($layout) ? $layout : 'public';
$active    = isset($active) ? $active : '';
$bodyClass = isset($bodyClass) ? $bodyClass : '';
$me        = is_logged_in() ? current_user() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> · <?= APP_NAME ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%236366f1'/%3E%3Cpath d='M10 9h9l4 4v10H10z' fill='none' stroke='white' stroke-width='2' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= url('Static/style.css') ?>">
</head>
<body class="layout-<?= e($layout) ?> <?= e($bodyClass) ?>" data-base="<?= e(BASE_URL) ?>">

<?php if ($layout === 'public'): ?>
<header class="site-nav">
    <div class="container nav-inner">
        <a class="brand" href="<?= url('index.php') ?>"><span class="brand-mark"><?= icon('file', 18) ?></span><?= APP_NAME ?></a>
        <nav class="nav-links" id="navLinks">
            <a href="<?= url('index.php#features') ?>">Features</a>
            <a href="<?= url('index.php#how') ?>">How it works</a>
            <a href="<?= url('index.php#templates') ?>">Templates</a>
        </nav>
        <div class="nav-cta">
            <?php if ($me): ?>
                <a class="btn btn-primary btn-sm" href="<?= url('Templates/dashboard.php') ?>">Open dashboard</a>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= url('Templates/login.php') ?>">Login</a>
                <a class="btn btn-primary btn-sm" href="<?= url('Templates/register.php') ?>">Get Started</a>
            <?php endif; ?>
        </div>
        <button class="icon-btn nav-toggle" type="button" id="navToggle" aria-label="Menu"><?= icon('menu', 22) ?></button>
    </div>
</header>

<?php elseif ($layout === 'app'): ?>
<?php
    $nav = [
        'dashboard' => ['Dashboard', 'Templates/dashboard.php', 'grid'],
        'create'    => ['Create Bio-data', 'Templates/biodata.php', 'plus'],
        'tools'     => ['CGPA Calculator', 'Templates/tools.php', 'calc'],
        'chatbot'   => ['AI Chatbot', 'Templates/chatbot.php', 'zap'],
        'profile'   => ['Profile & Security', 'Templates/profile.php', 'user'],
    ];
?>
<div class="app-shell">
    <aside class="sidebar no-print" id="sidebar">
        <a class="brand brand-light" href="<?= url('Templates/dashboard.php') ?>"><span class="brand-mark"><?= icon('file', 18) ?></span><?= APP_NAME ?></a>
        <nav class="side-nav">
            <div class="side-label">Menu</div>
            <?php foreach ($nav as $key => $item): ?>
                <a class="side-link <?= $active === $key ? 'active' : '' ?>" href="<?= url($item[1]) ?>"><?= icon($item[2], 18) ?><span><?= e($item[0]) ?></span></a>
            <?php endforeach; ?>
        </nav>
        <div class="side-foot">
            <div class="side-user">
                <span class="avatar"><?= e(bd_initials($me['full_name'])) ?></span>
                <div class="side-user-txt"><strong><?= e($me['full_name']) ?></strong><small><?= e($me['email']) ?></small></div>
            </div>
            <form method="post" action="<?= url('actions/logout.php') ?>">
                <?= csrf_field() ?>
                <button class="side-link side-logout" type="submit"><?= icon('logout', 18) ?><span>Log out</span></button>
            </form>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="app-main">
        <div class="topbar no-print">
            <button class="icon-btn menu-btn" type="button" id="menuBtn" aria-label="Open menu"><?= icon('menu', 22) ?></button>
            <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
            <div class="topbar-right">
                <a class="btn btn-primary btn-sm" href="<?= url('Templates/biodata.php') ?>"><?= icon('plus', 16) ?> New bio-data</a>
                <span class="avatar sm" title="<?= e($me['full_name']) ?>"><?= e(bd_initials($me['full_name'])) ?></span>
            </div>
        </div>
        <main class="content">
<?php endif; ?>
