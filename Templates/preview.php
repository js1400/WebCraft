<?php
/** Read-only preview of a saved bio-data with the SAVED customization. */
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$d  = require_own_biodata($id);
$score = completeness_score($d['bio'], count($d['education']), count($d['projects']));
$lab = completeness_label($score);

$pageTitle = 'Preview';
$layout = 'app';
$active = 'dashboard';
$bodyClass = 'page-preview';
$pageScripts = ['customize.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="studio-bar no-print">
    <div class="studio-title">
        <a class="icon-btn" href="<?= url('Templates/dashboard.php') ?>" title="Back to dashboard"><?= icon('back', 20) ?></a>
        <div><strong><?= e($d['bio']['title']) ?></strong>
            <small class="muted">Completeness: <b><?= $score ?>%</b> · <?= e($lab[0]) ?></small></div>
    </div>
    <div class="studio-actions">
        <a class="btn btn-ghost btn-sm" href="<?= url('Templates/biodata.php?id=' . $id) ?>"><?= icon('edit', 15) ?> Edit data</a>
        <a class="btn btn-ghost btn-sm" href="<?= url('Templates/customize.php?id=' . $id) ?>"><?= icon('palette', 15) ?> Customize</a>
        <button class="btn btn-ghost btn-sm" type="button" id="btnPrint"><?= icon('printer', 15) ?> Print</button>
        <a class="btn btn-primary btn-sm" href="<?= url('actions/pdf.php?id=' . $id) ?>"><?= icon('download', 15) ?> Download PDF</a>
    </div>
</div>
<section class="studio-stage solo" id="stage">
    <div class="doc-scale" id="docScale"><div class="doc-page" id="docPage"><?= render_biodata_web($d, $d['settings']) ?></div></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
