<?php
/**
 * includes/render.php
 * Builds the bio-data document (HTML + CSS) from saved data and the
 * customization settings. The SAME code is used for the live preview,
 * the print view and the Dompdf PDF, so all three always match.
 * Layouts use tables (not flexbox) because Dompdf supports tables best.
 */

/* ---------------- Customization options ---------------- */

function template_options()
{
    return [
        'classic'  => ['Classic', 'Traditional single column'],
        'modern'   => ['Modern Band', 'Colour banner + two columns'],
        'sidebar'  => ['Side Panel', 'Coloured profile sidebar'],
        'minimal'  => ['Minimal', 'Clean, label-left layout'],
        'elegant'  => ['Elegant', 'Centered with a framed border'],
    ];
}

function font_options()
{
    // key => [label, CSS font stack]. Only fonts bundled with Dompdf are used,
    // so the preview and the PDF look the same.
    return [
        'helvetica'    => ['Helvetica / Arial', "Helvetica, Arial, sans-serif"],
        'times'        => ['Times (Serif)', "'Times New Roman', Times, serif"],
        'courier'      => ['Courier (Mono)', "'Courier New', Courier, monospace"],
        'dejavu-sans'  => ['DejaVu Sans', "'DejaVu Sans', Verdana, sans-serif"],
        'dejavu-serif' => ['DejaVu Serif', "'DejaVu Serif', Georgia, serif"],
    ];
}

function heading_options()
{
    return [
        'underline' => 'Underlined',
        'filled'    => 'Filled bar',
        'leftbar'   => 'Left accent',
        'plain'     => 'Spaced caps',
    ];
}

function align_options()
{
    return ['left' => 'Left', 'justify' => 'Justify', 'center' => 'Center'];
}

function default_settings()
{
    return [
        'template'      => 'classic',
        'font_family'   => 'helvetica',
        'font_size'     => 11,
        'font_color'    => '#1f2937',
        'bg_color'      => '#ffffff',
        'accent_color'  => '#4f46e5',
        'heading_style' => 'underline',
        'text_align'    => 'left',
    ];
}

/** Whitelist every setting so nothing unsafe reaches the CSS. */
function sanitize_settings($in)
{
    $s = default_settings();
    if (!is_array($in)) {
        return $s;
    }
    if (isset($in['template']) && isset(template_options()[$in['template']])) {
        $s['template'] = $in['template'];
    }
    if (isset($in['font_family']) && isset(font_options()[$in['font_family']])) {
        $s['font_family'] = $in['font_family'];
    }
    if (isset($in['font_size'])) {
        $s['font_size'] = max(9, min(14, (int)$in['font_size']));
    }
    foreach (['font_color', 'bg_color', 'accent_color'] as $c) {
        if (isset($in[$c]) && is_string($in[$c]) && preg_match('/^#[0-9a-fA-F]{6}$/', $in[$c])) {
            $s[$c] = strtolower($in[$c]);
        }
    }
    if (isset($in['heading_style']) && isset(heading_options()[$in['heading_style']])) {
        $s['heading_style'] = $in['heading_style'];
    }
    if (isset($in['text_align']) && isset(align_options()[$in['text_align']])) {
        $s['text_align'] = $in['text_align'];
    }
    return $s;
}

/* ---------------- Colour helpers ---------------- */

function hex_to_rgb($hex)
{
    $hex = ltrim($hex, '#');
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

/** Mix colour A with colour B. $ratio = share of A (0..1). */
function mix_color($a, $b, $ratio)
{
    $x = hex_to_rgb($a);
    $y = hex_to_rgb($b);
    $out = '#';
    for ($i = 0; $i < 3; $i++) {
        $out .= str_pad(dechex((int)round($x[$i] * $ratio + $y[$i] * (1 - $ratio))), 2, '0', STR_PAD_LEFT);
    }
    return $out;
}

/** Readable text colour (dark or white) for a given background. */
function contrast_color($hex)
{
    list($r, $g, $b) = hex_to_rgb($hex);
    $luma = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    return $luma > 0.62 ? '#111827' : '#ffffff';
}

/* ---------------- CSS ---------------- */

function biodata_css(array $s, $mode = 'web')
{
    $fonts = font_options();
    $ff    = $fonts[$s['font_family']][1];
    $fs    = (int)$s['font_size'];
    $fc    = $s['font_color'];
    $bg    = $s['bg_color'];
    $ac    = $s['accent_color'];
    $al    = $s['text_align'];
    $tint  = mix_color($ac, '#ffffff', 0.12);
    $soft  = mix_color($ac, '#ffffff', 0.45);
    $on    = contrast_color($ac);
    $onSoft = mix_color($on, $ac, 0.75);
    $muted = mix_color($fc, $bg, 0.6);
    $line  = mix_color($fc, $bg, 0.18);
    $sm    = $fs - 1;
    $name  = round($fs * 2.3, 1);
    $hl    = round($fs * 1.15, 1);
    $panelChip = mix_color($on, $ac, 0.2);

    $css = '';
    if ($mode === 'pdf') {
        $css .= "@page { margin: 34pt 30pt; }\nbody { background: {$bg}; }\n#pdf-bg { position: fixed; left: -30pt; top: -34pt; width: 595.3pt; height: 841.9pt; background: {$bg}; z-index: -1; }\n";
        $css .= ".bio-doc { width: 100%; }\n";
    } else {
        $css .= ".bio-doc { width: 210mm; min-height: 296mm; box-sizing: border-box; padding: 34pt 30pt; margin: 0; }\n";
    }

    $css .= <<<CSS
.bio-doc { font-family: {$ff}; font-size: {$fs}pt; color: {$fc}; background: {$bg}; line-height: 1.45; text-align: left; }
.bio-doc * { box-sizing: border-box; }
.bio-doc table { border-collapse: collapse; width: 100%; border: 0; }
.bio-doc td { vertical-align: top; padding: 0; border: 0; }
.bio-doc p { margin: 0 0 4pt 0; text-align: {$al}; }
.bio-doc .name { font-size: {$name}pt; font-weight: bold; color: {$ac}; line-height: 1.1; margin: 0 0 3pt 0; }
.bio-doc .headline { font-size: {$hl}pt; color: {$fc}; margin: 0 0 4pt 0; }
.bio-doc .contact { font-size: {$sm}pt; color: {$muted}; }
.bio-doc .sec { margin-bottom: 11pt; }
.bio-doc .sh { font-size: {$fs}pt; font-weight: bold; margin: 0 0 6pt 0; }
.bio-doc .item { margin-bottom: 6pt; }
.bio-doc .it-title { font-weight: bold; }
.bio-doc .it-sub { color: {$muted}; font-size: {$sm}pt; }
.bio-doc .it-tech { color: {$ac}; font-size: {$sm}pt; margin-bottom: 1pt; }
.bio-doc .it-link { color: {$muted}; font-size: {$sm}pt; }
.bio-doc td.it-r { width: 70pt; text-align: right; color: {$muted}; font-size: {$sm}pt; white-space: nowrap; }
.bio-doc ul.list { margin: 0; padding-left: 14pt; }
.bio-doc ul.list li { margin-bottom: 2pt; text-align: {$al}; }
.bio-doc .chip { display: inline-block; background: {$tint}; color: {$fc}; border: 0.6pt solid {$soft}; padding: 1.5pt 7pt; margin: 0 3pt 4pt 0; border-radius: 9pt; font-size: {$sm}pt; }
.bio-doc table.kv td { padding: 1.5pt 0; font-size: {$sm}pt; }
.bio-doc table.kv td.k { width: 26%; font-weight: bold; color: {$ac}; padding-right: 6pt; }
.bio-doc .photo { width: 80pt; height: 100pt; border: 2pt solid {$ac}; display: block; }
.bio-doc .ph { background: {$tint}; color: {$ac}; font-size: 26pt; font-weight: bold; text-align: center; line-height: 96pt; }
.bio-doc td.hdr-photo { width: 90pt; text-align: right; }
.bio-doc .rule { height: 0; border-bottom: 1pt solid {$line}; margin: 8pt 0 10pt 0; }
CSS;

    // Heading styles
    switch ($s['heading_style']) {
        case 'filled':
            $css .= ".bio-doc .sh { background: {$ac}; color: {$on}; padding: 2.5pt 8pt; text-transform: uppercase; letter-spacing: 1pt; font-size: {$sm}pt; }\n";
            break;
        case 'leftbar':
            $css .= ".bio-doc .sh { border-left: 4pt solid {$ac}; padding: 1pt 0 1pt 7pt; color: {$ac}; text-transform: uppercase; letter-spacing: 0.8pt; }\n";
            break;
        case 'plain':
            $css .= ".bio-doc .sh { color: {$ac}; text-transform: uppercase; letter-spacing: 2.5pt; font-size: {$sm}pt; }\n";
            break;
        default: // underline
            $css .= ".bio-doc .sh { color: {$ac}; border-bottom: 1.4pt solid {$ac}; padding-bottom: 2pt; text-transform: uppercase; letter-spacing: 1pt; }\n";
    }

    // Template specific rules
    switch ($s['template']) {
        case 'modern':
            $css .= <<<CSS
.bio-doc .band { background: {$ac}; color: {$on}; padding: 16pt 18pt; border-radius: 8pt; margin-bottom: 14pt; }
.bio-doc .band .name { color: {$on}; }
.bio-doc .band .headline, .bio-doc .band .contact { color: {$onSoft}; }
.bio-doc .band .photo { border-color: {$on}; }
.bio-doc td.band-photo { width: 96pt; }
.bio-doc td.col-l { width: 33%; }
.bio-doc td.gap { width: 16pt; }
.bio-doc .lbox { background: {$tint}; border-radius: 8pt; padding: 12pt 12pt 2pt 12pt; }
CSS;
            break;
        case 'sidebar':
            $css .= <<<CSS
.bio-doc td.panel { width: 33%; background: {$ac}; color: {$on}; padding: 16pt 14pt; }
.bio-doc td.main { padding: 6pt 0 0 20pt; }
.bio-doc td.panel .sh { background: transparent; color: {$on}; border: 0; border-bottom: 1pt solid {$onSoft}; border-left: 0; padding: 0 0 2pt 0; letter-spacing: 1.2pt; text-transform: uppercase; font-size: {$sm}pt; }
.bio-doc td.panel .pk { font-size: {$sm}pt; color: {$onSoft}; text-transform: uppercase; letter-spacing: 0.6pt; margin-top: 4pt; }
.bio-doc td.panel .pv { font-size: {$sm}pt; color: {$on}; margin-bottom: 2pt; word-wrap: break-word; }
.bio-doc td.panel .chip { background: {$panelChip}; color: {$on}; border-color: {$onSoft}; }
.bio-doc td.panel .photo { border-color: {$on}; margin: 0 auto 12pt auto; }
.bio-doc td.panel .ph { background: {$panelChip}; color: {$on}; }
.bio-doc td.panel p, .bio-doc td.panel li { color: {$on}; }
CSS;
            break;
        case 'minimal':
            $css .= <<<CSS
.bio-doc .name { color: {$fc}; font-weight: normal; letter-spacing: 1pt; }
.bio-doc td.lbl { width: 24%; padding: 0 10pt 12pt 0; }
.bio-doc td.cnt { padding: 0 0 12pt 0; }
.bio-doc .photo { border-width: 0.8pt; }
CSS;
            break;
        case 'elegant':
            $css .= <<<CSS
.bio-doc .frame { border: 3pt double {$ac}; padding: 12pt 18pt; }
.bio-doc .center { text-align: center; }
.bio-doc .center .photo { margin: 0 auto 8pt auto; }
.bio-doc .name { text-align: center; font-weight: normal; letter-spacing: 2pt; text-transform: uppercase; }
.bio-doc .headline, .bio-doc .contact { text-align: center; }
.bio-doc .sh { text-align: center; border-left: 0; padding-left: 0; }
.bio-doc .sec .chips { text-align: center; }
CSS;
            break;
    }
    return $css . "\n";
}

/* ---------------- HTML building blocks ---------------- */

function bd_split($text, $commaToo)
{
    $parts = preg_split($commaToo ? '/[\r\n,;]+/' : '/\r\n|\r|\n/', (string)$text);
    return array_values(array_filter(array_map('trim', $parts), 'strlen'));
}

function bd_chips(array $items)
{
    $h = '';
    foreach ($items as $i) {
        $h .= '<span class="chip">' . e($i) . '</span> ';
    }
    return $h;
}

function bd_section($title, $body)
{
    return $body === '' ? '' : '<div class="sec"><div class="sh">' . e($title) . '</div>' . $body . '</div>';
}

function bd_initials($name)
{
    $out = '';
    foreach (preg_split('/\s+/', trim((string)$name)) as $w) {
        if ($w !== '' && strlen($out) < 2) {
            $out .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($w, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper($w[0]);
        }
    }
    return $out;
}

function bd_photo(array $d)
{
    if (!empty($d['photo_src'])) {
        return '<img class="photo" src="' . e($d['photo_src']) . '" alt="Photograph">';
    }
    return '<div class="photo ph">' . e(bd_initials($d['bio']['full_name'])) . '</div>';
}

function bd_objective(array $b)
{
    return bd_section('Career Objective', $b['career_objective'] !== '' ? '<p>' . nl2br(e($b['career_objective'])) . '</p>' : '');
}

function bd_education(array $rows)
{
    $h = '';
    foreach ($rows as $r) {
        $score = '';
        if ($r['score'] !== null && $r['score'] !== '') {
            $score = rtrim(rtrim(number_format((float)$r['score'], 2, '.', ''), '0'), '.') . ($r['score_type'] === 'CGPA' ? ' CGPA' : '%');
        }
        $h .= '<div class="item"><table><tr><td><div class="it-title">' . e($r['degree']) . '</div>'
            . '<div class="it-sub">' . e($r['institution']) . ($score !== '' ? ' &middot; ' . e($score) : '') . '</div></td>'
            . '<td class="it-r">' . e($r['year_passed']) . '</td></tr></table></div>';
    }
    return bd_section('Education', $h);
}

function bd_skills(array $b)
{
    $items = bd_split($b['skills'], true);
    return bd_section('Technical Skills', $items ? '<div class="chips">' . bd_chips($items) . '</div>' : '');
}

function bd_projects(array $rows)
{
    $h = '';
    foreach ($rows as $p) {
        $h .= '<div class="item"><div class="it-title">' . e($p['title']) . '</div>'
            . ($p['technologies'] !== '' ? '<div class="it-tech">' . e($p['technologies']) . '</div>' : '')
            . ($p['description'] !== '' ? '<p>' . nl2br(e($p['description'])) . '</p>' : '')
            . ($p['project_link'] !== '' ? '<div class="it-link">' . e($p['project_link']) . '</div>' : '')
            . '</div>';
    }
    return bd_section('Projects', $h);
}

function bd_achievements(array $b)
{
    $items = bd_split($b['achievements'], false);
    $h = '';
    if ($items) {
        $h = '<ul class="list">';
        foreach ($items as $i) {
            $h .= '<li>' . e($i) . '</li>';
        }
        $h .= '</ul>';
    }
    return bd_section('Achievements', $h);
}

function bd_hobbies(array $b)
{
    $items = bd_split($b['hobbies'], true);
    return bd_section('Hobbies', $items ? '<div class="chips">' . bd_chips($items) . '</div>' : '');
}

function bd_extra(array $b)
{
    return bd_section('Additional Information', $b['extra_info'] !== '' ? '<p>' . nl2br(e($b['extra_info'])) . '</p>' : '');
}

/** Personal details as [label => html-safe value]. */
function bd_detail_rows(array $b)
{
    $rows = [
        'Date of Birth' => e(format_date($b['dob'], 'd F Y')),
        'Gender'        => e($b['gender']),
        'Nationality'   => e($b['nationality']),
        'Languages'     => e($b['languages']),
        'Phone'         => e($b['phone']),
        'Email'         => e($b['email']),
        'Address'       => nl2br(e($b['address'])),
        'Website'       => e($b['website']),
    ];
    return array_filter($rows, 'strlen');
}

function bd_details_table(array $b, $title = 'Personal Details')
{
    $h = '<table class="kv">';
    foreach (bd_detail_rows($b) as $k => $v) {
        $h .= '<tr><td class="k">' . e($k) . '</td><td>' . $v . '</td></tr>';
    }
    return bd_section($title, $h . '</table>');
}

function bd_details_stacked(array $b, $title = 'Details')
{
    $h = '';
    foreach (bd_detail_rows($b) as $k => $v) {
        $h .= '<div class="pk">' . e($k) . '</div><div class="pv">' . $v . '</div>';
    }
    return bd_section($title, $h);
}

function bd_contact_line(array $b)
{
    $parts = array_filter([e($b['email']), e($b['phone']), e($b['website'])], 'strlen');
    return implode(' &nbsp;|&nbsp; ', $parts);
}

function bd_header_text(array $b, $classHeadline = 'headline')
{
    return '<div class="name">' . e($b['full_name']) . '</div>'
        . ($b['headline'] !== '' ? '<div class="' . $classHeadline . '">' . e($b['headline']) . '</div>' : '')
        . '<div class="contact">' . bd_contact_line($b) . '</div>';
}

/* ---------------- The five templates ---------------- */

/**
 * $d = ['bio' => row, 'education' => rows, 'projects' => rows, 'photo_src' => url or data URI]
 * $s = sanitized settings. Returns the document HTML (no <style>).
 */
function render_biodata(array $d, array $s)
{
    $b  = $d['bio'];
    $ed = $d['education'];
    $pr = $d['projects'];
    $photo = bd_photo($d);

    switch ($s['template']) {
        case 'modern':
            $h  = '<div class="bio-doc tpl-modern"><div class="band"><table><tr><td class="band-photo">' . $photo . '</td><td>'
                . bd_header_text($b) . '</td></tr></table></div>';
            $h .= '<table><tr><td class="col-l"><div class="lbox">' . bd_details_table($b, 'Details') . bd_skills($b) . bd_hobbies($b) . '</div></td>'
                . '<td class="gap"></td><td>' . bd_objective($b) . bd_education($ed) . bd_projects($pr) . bd_achievements($b) . bd_extra($b) . '</td></tr></table></div>';
            return $h;

        case 'sidebar':
            $h  = '<div class="bio-doc tpl-sidebar"><table><tr><td class="panel">' . $photo
                . bd_details_stacked($b, 'Contact') . bd_skills($b) . bd_hobbies($b) . '</td>'
                . '<td class="main"><div class="name">' . e($b['full_name']) . '</div>'
                . ($b['headline'] !== '' ? '<div class="headline">' . e($b['headline']) . '</div>' : '') . '<div class="rule"></div>'
                . bd_objective($b) . bd_education($ed) . bd_projects($pr) . bd_achievements($b) . bd_extra($b) . '</td></tr></table></div>';
            return $h;

        case 'minimal':
            $rows = [
                'Objective'    => $b['career_objective'] !== '' ? '<p>' . nl2br(e($b['career_objective'])) . '</p>' : '',
                'Education'    => strip_section(bd_education($ed)),
                'Skills'       => strip_section(bd_skills($b)),
                'Projects'     => strip_section(bd_projects($pr)),
                'Achievements' => strip_section(bd_achievements($b)),
                'Hobbies'      => strip_section(bd_hobbies($b)),
                'Details'      => strip_section(bd_details_table($b)),
                'Additional'   => $b['extra_info'] !== '' ? '<p>' . nl2br(e($b['extra_info'])) . '</p>' : '',
            ];
            $h  = '<div class="bio-doc tpl-minimal"><table><tr><td>' . bd_header_text($b) . '</td><td class="hdr-photo">' . $photo . '</td></tr></table><div class="rule"></div><table>';
            foreach ($rows as $label => $html) {
                if ($html !== '') {
                    $h .= '<tr><td class="lbl"><div class="sh">' . e($label) . '</div></td><td class="cnt">' . $html . '</td></tr>';
                }
            }
            return $h . '</table></div>';

        case 'elegant':
            $h  = '<div class="bio-doc tpl-elegant"><div class="frame"><div class="center">' . $photo . bd_header_text($b) . '</div><div class="rule"></div>'
                . bd_objective($b) . bd_education($ed) . bd_skills($b) . bd_projects($pr) . bd_achievements($b) . bd_hobbies($b)
                . bd_details_table($b) . bd_extra($b) . '</div></div>';
            return $h;

        default: // classic
            $h  = '<div class="bio-doc tpl-classic"><table><tr><td>' . bd_header_text($b) . '</td><td class="hdr-photo">' . $photo . '</td></tr></table><div class="rule"></div>'
                . bd_objective($b) . bd_education($ed) . bd_skills($b) . bd_projects($pr) . bd_achievements($b) . bd_hobbies($b)
                . bd_details_table($b) . bd_extra($b) . '</div>';
            return $h;
    }
}

/** Remove the wrapping heading of a section (used by the minimal template). */
function strip_section($html)
{
    return preg_replace('#^<div class="sec"><div class="sh">.*?</div>(.*)</div>$#s', '$1', $html);
}

/** Full HTML for the browser preview: <style> + document. */
function render_biodata_web(array $d, array $s)
{
    return '<style>' . biodata_css($s, 'web') . '</style>' . render_biodata($d, $s);
}

/** Tiny CSS thumbnail of a template (landing page, dashboard, customizer). */
function template_thumb($key, $accent = '#4f46e5')
{
    $a = '<i></i><i></i><i class="s"></i>';
    return '<div class="th th-' . e($key) . '" style="--ac:' . e($accent) . '">'
        . '<span class="th-hd"></span><span class="th-ph"></span><span class="th-col"></span>'
        . '<span class="th-ln l1"></span><span class="th-ln l2"></span><span class="th-ln l3"></span><span class="th-ln l4"></span><span class="th-ln l5"></span>'
        . '</div>';
}
