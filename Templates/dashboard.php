<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$me  = current_user();
$uid = (int)$me['id'];

// Load all of this user's bio-data (only their own rows)
$stmt = db()->prepare('SELECT id FROM biodata WHERE user_id = ? ORDER BY updated_at DESC');
$stmt->execute([$uid]);
$list = [];
foreach ($stmt->fetchAll() as $row) {
    $full = load_biodata_full($row['id'], $uid);
    $full['score'] = completeness_score($full['bio'], count($full['education']), count($full['projects']));
    $list[] = $full;
}
$count = count($list);
$avg = $count ? (int)round(array_sum(array_map(function ($x) { return $x['score']; }, $list)) / $count) : 0;
$totalUsers = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$lastLogin = $me['prev_login'] ? format_date($me['prev_login'], 'd M Y, h:i A') : 'First login';

$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim($me['full_name']))[0];

$pageTitle = 'Dashboard';
$layout = 'app';
$active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="welcome">
    <div>
        <h2><?= e($greeting) ?>, <?= e($firstName) ?></h2>
        <p>Manage your bio-data, jump into customization or download a PDF.</p>
    </div>
    <a class="btn btn-light" href="<?= url('Templates/biodata.php') ?>"><?= icon('plus', 18) ?> Create new bio-data</a>
</section>

<section class="stat-grid">
    <div class="stat-card"><span class="stat-ic c1"><?= icon('file', 20) ?></span><div><small>Saved bio-data</small><strong><?= $count ?></strong></div></div>
    <div class="stat-card"><span class="stat-ic c2"><?= icon('chart', 20) ?></span><div><small>Avg. completeness</small><strong><?= $avg ?>%</strong></div></div>
    <div class="stat-card"><span class="stat-ic c3"><?= icon('users', 20) ?></span><div><small>Registered users</small><strong><?= $totalUsers ?></strong></div></div>
    <div class="stat-card"><span class="stat-ic c4"><?= icon('clock', 20) ?></span><div><small>Last login</small><strong class="sm"><?= e($lastLogin) ?></strong></div></div>
</section>

<div class="dash-grid">
    <section class="dash-main">
        <div class="section-title"><h3>Your bio-data</h3><span class="muted"><?= $count ?> saved</span></div>
        <?php if (!$list): ?>
            <div class="empty-state">
                <div class="empty-ic"><?= icon('file', 32) ?></div>
                <h3>No bio-data yet</h3>
                <p>Create your first bio-data. It takes just a few minutes.</p>
                <a class="btn btn-primary" href="<?= url('Templates/biodata.php') ?>"><?= icon('plus', 16) ?> Create bio-data</a>
            </div>
        <?php else: ?>
            <div class="bio-grid">
                <?php foreach ($list as $item):
                    $b = $item['bio']; $s = $item['settings']; $lab = completeness_label($item['score']); ?>
                    <article class="bio-card">
                        <div class="bio-card-top">
                            <?= template_thumb($s['template'], $s['accent_color']) ?>
                            <div class="bio-card-info">
                                <h4><?= e($b['title']) ?></h4>
                                <p><?= e($b['full_name']) ?></p>
                                <small class="muted"><?= icon('clock', 13) ?> Updated <?= e(format_date($b['updated_at'], 'd M Y, h:i A')) ?></small>
                                <span class="badge"><?= e(template_options()[$s['template']][0]) ?> template</span>
                            </div>
                        </div>
                        <div class="meter-row">
                            <div class="meter"><span class="meter-fill <?= e($lab[1]) ?>" style="width:<?= (int)$item['score'] ?>%"></span></div>
                            <small><strong><?= (int)$item['score'] ?>%</strong> · <?= e($lab[0]) ?></small>
                        </div>
                        <div class="bio-actions">
                            <a class="btn btn-soft btn-sm" href="<?= url('Templates/preview.php?id=' . $b['id']) ?>"><?= icon('eye', 15) ?> View</a>
                            <a class="btn btn-soft btn-sm" href="<?= url('Templates/biodata.php?id=' . $b['id']) ?>"><?= icon('edit', 15) ?> Edit</a>
                            <a class="btn btn-soft btn-sm" href="<?= url('Templates/customize.php?id=' . $b['id']) ?>"><?= icon('palette', 15) ?> Style</a>
                            <a class="btn btn-primary btn-sm" href="<?= url('actions/pdf.php?id=' . $b['id']) ?>"><?= icon('download', 15) ?> PDF</a>
                            <form method="post" action="<?= url('actions/duplicate_biodata.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                <button class="icon-btn" type="submit" title="Duplicate"><?= icon('copy', 16) ?></button></form>
                            <form method="post" action="<?= url('actions/delete_biodata.php') ?>" data-confirm="This will permanently delete &quot;<?= e($b["title"]) ?>&quot; and its photo. This cannot be undone."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                <button class="icon-btn danger" type="submit" title="Delete"><?= icon('trash', 16) ?></button></form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <aside class="dash-side">
        <div class="card profile-card">
            <span class="avatar lg"><?= e(bd_initials($me['full_name'])) ?></span>
            <h4><?= e($me['full_name']) ?></h4>
            <p class="muted"><?= e($me['email']) ?></p>
            <small class="muted">Member since <?= e(format_date($me['created_at'], 'M Y')) ?></small>
            <a class="btn btn-soft btn-block" href="<?= url('Templates/profile.php') ?>">Profile &amp; password</a>
        </div>
        <div class="card">
            <h4 class="card-title">Quick actions</h4>
            <div class="quick-list">
                <a href="<?= url('Templates/biodata.php') ?>"><?= icon('plus', 18) ?> New bio-data</a>
                <?php if ($list): ?><a href="<?= url('Templates/customize.php?id=' . $list[0]['bio']['id']) ?>"><?= icon('palette', 18) ?> Customize latest</a>
                <a href="<?= url('actions/pdf.php?id=' . $list[0]['bio']['id']) ?>"><?= icon('download', 18) ?> Download latest PDF</a><?php endif; ?>
                <a href="<?= url('Templates/tools.php') ?>"><?= icon('calc', 18) ?> CGPA calculator</a>
                <a href="<?= url('Templates/profile.php#password') ?>"><?= icon('lock', 18) ?> Change password</a>
            </div>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
