<?php
/**
 * Generates the PDF of one bio-data with Dompdf.
 * Only the owner can download it. Uses the SAVED customization settings.
 *   ?id=5            -> downloads the file
 *   ?id=5&inline=1   -> opens it in the browser tab
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();

$d = require_own_biodata((int)(isset($_GET['id']) ? $_GET['id'] : 0));

$dompdfAutoload = ROOT_PATH . '/lib/dompdf/autoload.inc.php';
if (!is_file($dompdfAutoload)) {
    flash('error', 'Dompdf library not found. See README.md (section "Installing Dompdf").');
    redirect('Templates/dashboard.php');
}
require_once $dompdfAutoload;

// The photo is embedded as a data-URI so Dompdf never needs remote access.
$d['photo_src'] = photo_data_uri($d['bio']['photo_path']);
$settings = $d['settings'];

$html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' . biodata_css($settings, 'pdf') . '</style></head><body><div id="pdf-bg"></div>'
      . render_biodata($d, $settings) . '</body></html>';

$options = new Dompdf\Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'Helvetica');
$options->set('chroot', ROOT_PATH);
$options->set('tempDir', sys_get_temp_dir());

$dompdf = new Dompdf\Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

if (ob_get_length()) {
    ob_end_clean();
}
$dompdf->stream(slugify($d['bio']['full_name']) . '-biodata.pdf', ['Attachment' => empty($_GET['inline'])]);
exit;
