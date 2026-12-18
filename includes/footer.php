<?php
/**
 * includes/footer.php - closes the layout opened in header.php,
 * loads jQuery + app scripts and pushes flash messages to toasts.
 * Optional: $pageScripts = ['biodata-form.js'];
 */
$layout = isset($layout) ? $layout : 'public';
if ($layout === 'app'): ?>
        </main>
    </div>
</div>
<?php elseif ($layout === 'public'): ?>
<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <a class="brand brand-light" href="<?= url('index.php') ?>"><span class="brand-mark"><?= icon('file', 18) ?></span><?= APP_NAME ?></a>
            <p>Create, customize and download professional bio-data in minutes.</p>
        </div>
        <div class="footer-links">
            <a href="<?= url('index.php#features') ?>">Features</a>
            <a href="<?= url('index.php#templates') ?>">Templates</a>
            <a href="<?= url('Templates/login.php') ?>">Login</a>
            <a href="<?= url('Templates/register.php') ?>">Register</a>
        </div>
    </div>
    <div class="container footer-bottom">&copy; <?= date('Y') ?> <?= APP_NAME ?> · Web Development Lab (24CSL54) Case Study · Built with HTML, CSS, JavaScript, jQuery, PHP &amp; MySQL</div>
</footer>
<?php endif; ?>

<div class="toast-wrap" id="toastWrap" aria-live="polite"></div>
<div class="modal-backdrop" id="confirmModal" hidden>
    <div class="modal" role="dialog" aria-modal="true">
        <div class="modal-icon"><?= icon('trash', 22) ?></div>
        <h3 id="confirmTitle">Are you sure?</h3>
        <p id="confirmText"></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" id="confirmCancel">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmOk">Yes, delete</button>
        </div>
    </div>
</div>

<script>window.FLASH = <?= json_encode(pull_flashes(), JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= url('Static/js/jquery.min.js') ?>"></script>
<script src="<?= url('Static/js/app.js') ?>"></script>
<?php foreach ((isset($pageScripts) ? $pageScripts : []) as $script): ?>
<script src="<?= url('Static/js/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
