<?php
/** Customization studio: controls on the left, live preview on the right. */
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$d  = require_own_biodata($id);
$s  = $d['settings'];
$b  = $d['bio'];

$pageTitle = 'Customize';
$layout = 'app';
$active = 'dashboard';
$bodyClass = 'page-studio';
$pageScripts = ['customize.js'];
require __DIR__ . '/../includes/header.php';

$swatchesAccent = ['#4f46e5', '#0ea5e9', '#7c3aed', '#be185d', '#059669', '#d97706', '#0f172a'];
$swatchesBg = ['#ffffff', '#fdf8ee', '#f1f5f9', '#eef2ff', '#ecfdf5', '#0f172a'];
?>
<div class="studio-bar no-print">
    <div class="studio-title">
        <a class="icon-btn" href="<?= url('Templates/dashboard.php') ?>" title="Back to dashboard"><?= icon('back', 20) ?></a>
        <div><strong><?= e($b['title']) ?></strong><small class="muted" id="saveState">All changes saved</small></div>
    </div>
    <div class="studio-actions">
        <a class="btn btn-ghost btn-sm" href="<?= url('Templates/biodata.php?id=' . $id) ?>"><?= icon('edit', 15) ?> Edit data</a>
        <button class="btn btn-ghost btn-sm" type="button" id="btnPrint"><?= icon('printer', 15) ?> Print</button>
        <button class="btn btn-soft btn-sm" type="button" id="btnSave"><?= icon('save', 15) ?> Save settings</button>
        <button class="btn btn-primary btn-sm" type="button" id="btnPdf" data-href="<?= url('actions/pdf.php?id=' . $id) ?>"><?= icon('download', 15) ?> Download PDF</button>
    </div>
</div>

<div class="studio" id="studio" data-id="<?= $id ?>" data-endpoint="<?= url('actions/preview_render.php') ?>" data-save="<?= url('actions/save_customization.php') ?>">
    <form class="studio-controls no-print" id="styleForm" onsubmit="return false">
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="ctl-group">
            <h4><?= icon('layout', 16) ?> Template</h4>
            <div class="tpl-picker">
                <?php foreach (template_options() as $key => $t): ?>
                    <label class="tpl-option">
                        <input type="radio" name="template" value="<?= e($key) ?>" <?= $s['template'] === $key ? 'checked' : '' ?>>
                        <span class="tpl-box"><?= template_thumb($key, $s['accent_color']) ?><em><?= e($t[0]) ?></em></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ctl-group">
            <h4><?= icon('edit', 16) ?> Typography</h4>
            <div class="field"><label for="font_family">Font style</label>
                <select class="input" id="font_family" name="font_family">
                    <?php foreach (font_options() as $key => $f): ?>
                        <option value="<?= e($key) ?>" <?= $s['font_family'] === $key ? 'selected' : '' ?> style="font-family:<?= e($f[1]) ?>"><?= e($f[0]) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="font_size">Font size <b id="fontSizeVal"><?= (int)$s['font_size'] ?> pt</b></label>
                <input type="range" id="font_size" name="font_size" min="9" max="14" step="1" value="<?= (int)$s['font_size'] ?>"></div>
            <div class="field"><label>Text alignment</label>
                <div class="seg">
                    <?php foreach (align_options() as $key => $label): ?>
                        <label><input type="radio" name="text_align" value="<?= e($key) ?>" <?= $s['text_align'] === $key ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
                    <?php endforeach; ?>
                </div></div>
        </div>

        <div class="ctl-group">
            <h4><?= icon('palette', 16) ?> Colors</h4>
            <div class="color-row"><label for="font_color">Font color</label><input type="color" id="font_color" name="font_color" value="<?= e($s['font_color']) ?>"></div>
            <div class="color-row"><label for="accent_color">Accent / heading color</label><input type="color" id="accent_color" name="accent_color" value="<?= e($s['accent_color']) ?>"></div>
            <div class="swatches" data-target="#accent_color"><?php foreach ($swatchesAccent as $c): ?><button type="button" class="swatch" style="background:<?= $c ?>" data-color="<?= $c ?>" title="<?= $c ?>"></button><?php endforeach; ?></div>
            <div class="color-row"><label for="bg_color">Background color</label><input type="color" id="bg_color" name="bg_color" value="<?= e($s['bg_color']) ?>"></div>
            <div class="swatches" data-target="#bg_color"><?php foreach ($swatchesBg as $c): ?><button type="button" class="swatch" style="background:<?= $c ?>" data-color="<?= $c ?>" title="<?= $c ?>"></button><?php endforeach; ?></div>
            <small class="hint" id="contrastHint"></small>
        </div>

        <div class="ctl-group">
            <h4><?= icon('sliders', 16) ?> Heading style</h4>
            <div class="seg seg-wrap">
                <?php foreach (heading_options() as $key => $label): ?>
                    <label><input type="radio" name="heading_style" value="<?= e($key) ?>" <?= $s['heading_style'] === $key ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="button" class="btn btn-ghost btn-block" id="btnReset"><?= icon('refresh', 16) ?> Reset to defaults</button>
    </form>

    <section class="studio-stage" id="stage">
        <div class="stage-label no-print"><?= icon('eye', 14) ?> Live preview <span id="previewBusy" class="spinner" hidden></span></div>
        <div class="doc-scale" id="docScale"><div class="doc-page" id="docPage"><?= render_biodata_web($d, $s) ?></div></div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
