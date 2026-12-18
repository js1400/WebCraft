<?php
require_once __DIR__ . '/../includes/auth.php';
$totalUsers = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalBio   = (int)db()->query('SELECT COUNT(*) FROM biodata')->fetchColumn();
$pageTitle = 'Create professional bio-data online';
$layout = 'public';
require __DIR__ . '/../includes/header.php';
$templates = template_options();
$accents = ['classic' => '#4f46e5', 'modern' => '#0ea5e9', 'sidebar' => '#7c3aed', 'minimal' => '#0f172a', 'elegant' => '#be185d'];
?>
<section class="hero">
    <div class="hero-glow"></div>
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="pill"><?= icon('zap', 14) ?> Free · No design skills needed</span>
            <h1>Create a professional bio-data that <span class="grad-text">stands out</span>.</h1>
            <p class="lead">Fill in your details once, style it with live preview, and download a polished PDF. Build, customize and manage all your bio-data in one place.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="<?= url('Templates/register.php') ?>">Get Started <?= icon('arrow', 18) ?></a>
                <a class="btn btn-outline-light btn-lg" href="<?= url('Templates/login.php') ?>">Login</a>
            </div>
            <div class="hero-stats">
                <div><strong><?= $totalUsers ?></strong><span>Registered users</span></div>
                <div><strong><?= $totalBio ?></strong><span>Bio-data created</span></div>
                <div><strong>5</strong><span>Templates</span></div>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="mock-doc">
                <div class="mock-head"><div class="mock-photo"></div><div><div class="mock-line w60 dark"></div><div class="mock-line w40"></div><div class="mock-line w50 sm"></div></div></div>
                <div class="mock-bar"></div>
                <div class="mock-line w90"></div><div class="mock-line w80"></div><div class="mock-line w70"></div>
                <div class="mock-bar"></div>
                <div class="mock-chips"><i></i><i></i><i></i><i></i></div>
                <div class="mock-bar"></div>
                <div class="mock-line w85"></div><div class="mock-line w60"></div>
            </div>
            <div class="float-card fc-1"><?= icon('palette', 18) ?> Live preview</div>
            <div class="float-card fc-2"><?= icon('download', 18) ?> PDF ready</div>
            <div class="float-card fc-3"><span class="dot"></span> 92% complete</div>
        </div>
    </div>
</section>

<section class="section" id="features">
    <div class="container">
        <div class="section-head"><span class="eyebrow">Features</span><h2>Everything you need to impress</h2><p>Powerful tools wrapped in a clean, simple interface.</p></div>
        <div class="feature-grid">
            <?php
            $features = [
                ['edit', 'Smart bio-data form', 'Personal details, education, skills, projects, achievements and hobbies with instant validation.'],
                ['palette', 'Deep customization', 'Pick fonts, sizes, colors, heading styles and alignment to match your personality.'],
                ['eye', 'Live preview', 'Every change appears immediately, so you see exactly what you will download.'],
                ['download', 'Pixel-perfect PDF', 'Download an A4 PDF that keeps your photo, template and styling intact.'],
                ['chart', 'Completeness meter', 'A strength indicator shows what to add to make your bio-data stronger.'],
                ['shield', 'Private & secure', 'Hashed passwords, CSRF protection and strict per-user access to your data.'],
            ];
            foreach ($features as $f): ?>
                <div class="feature-card"><span class="feature-ic"><?= icon($f[0], 22) ?></span><h3><?= e($f[1]) ?></h3><p><?= e($f[2]) ?></p></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="how">
    <div class="container">
        <div class="section-head"><span class="eyebrow">How it works</span><h2>From blank page to PDF in 4 steps</h2></div>
        <div class="steps">
            <?php
            $steps = [['Register', 'Create your free account in seconds.'], ['Fill details', 'Enter your information and upload a photo.'], ['Customize', 'Choose a template and style it live.'], ['Download', 'Save it and download or print your bio-data.']];
            foreach ($steps as $i => $s): ?>
                <div class="step"><span class="step-no"><?= $i + 1 ?></span><h3><?= e($s[0]) ?></h3><p><?= e($s[1]) ?></p></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="templates">
    <div class="container">
        <div class="section-head"><span class="eyebrow">Templates</span><h2>Pick a layout that fits you</h2><p>Five professionally designed templates, each fully customizable.</p></div>
        <div class="template-grid">
            <?php foreach ($templates as $key => $t): ?>
                <div class="template-card">
                    <?= template_thumb($key, $accents[$key]) ?>
                    <h3><?= e($t[0]) ?></h3><p><?= e($t[1]) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta">
    <div class="container cta-inner">
        <h2>Ready to build your bio-data?</h2>
        <p>Join <?= $totalUsers ?> students and professionals already using <?= APP_NAME ?>.</p>
        <a class="btn btn-light btn-lg" href="<?= url('Templates/register.php') ?>">Create free account <?= icon('arrow', 18) ?></a>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
