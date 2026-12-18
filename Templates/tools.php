<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'CGPA Calculator';
$layout = 'app';
$active = 'tools';
require __DIR__ . '/../includes/header.php';
?>
<div class="two-col">
    <section class="card form-card">
        <div class="card-head"><span class="step-badge"><?= icon('calc', 16) ?></span><div><h3>CGPA ⇄ Percentage</h3><p>Convert your score and paste it into your bio-data.</p></div></div>
        <div class="field"><label for="calcUniv">Conversion formula</label>
            <select class="input" id="calcUniv">
                <option value="vtu">VTU: % = (CGPA − 0.75) × 10</option>
                <option value="cbse">CBSE: % = CGPA × 9.5</option>
                <option value="simple">Simple: % = CGPA × 10</option>
            </select></div>
        <div class="grid-2">
            <div class="field"><label for="calcCgpa">CGPA (0 – 10)</label><input class="input" type="number" id="calcCgpa" step="0.01" min="0" max="10" placeholder="e.g. 8.6"></div>
            <div class="field"><label for="calcPct">Percentage (0 – 100)</label><input class="input" type="number" id="calcPct" step="0.01" min="0" max="100" placeholder="e.g. 78.5"></div>
        </div>
        <div class="calc-result" id="calcResult">Enter a value in either box.</div>
    </section>
    <section class="card form-card">
        <div class="card-head"><span class="step-badge"><?= icon('chart', 16) ?></span><div><h3>Semester CGPA (SGPA → CGPA)</h3><p>Average your semester grade points with credits.</p></div></div>
        <div id="sgpaRows">
            <div class="grid-2 sgpa-row"><div class="field"><label>SGPA</label><input class="input sg-gpa" type="number" step="0.01" min="0" max="10"></div><div class="field"><label>Credits</label><input class="input sg-cr" type="number" step="1" min="1" max="40"></div></div>
            <div class="grid-2 sgpa-row"><div class="field"><label>SGPA</label><input class="input sg-gpa" type="number" step="0.01" min="0" max="10"></div><div class="field"><label>Credits</label><input class="input sg-cr" type="number" step="1" min="1" max="40"></div></div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="addSgpa"><?= icon('plus', 16) ?> Add semester</button>
        <div class="calc-result" id="sgpaResult">Your overall CGPA will appear here.</div>
    </section>
</div>
<?php
$pageScripts = ['tools.js'];
require __DIR__ . '/../includes/footer.php'; ?>
