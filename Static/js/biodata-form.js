/**
 * biodata-form.js - bio-data form behaviour:
 * dynamic education/project rows, photo preview, CGPA hint,
 * live completeness indicator and character counters.
 */
(function ($) {
    'use strict';
    var $form = $('#bioForm');
    if (!$form.length) { return; }

    /* ---------- Dynamic rows ---------- */
    function addRow(listSel, tplSel) {
        var $row = $($(tplSel).html().trim());
        $(listSel).append($row);
        $row.find('input').first().trigger('focus');
        refresh();
    }
    $('#addEdu').on('click', function () { addRow('#eduList', '#eduTpl'); });
    $('#addProj').on('click', function () { addRow('#projList', '#projTpl'); });

    $form.on('click', '.remove-row', function () {
        var $row = $(this).closest('.row-card');
        var type = $row.data('row');
        if (type === 'edu' && $('#eduList .row-card').length === 1) {
            $row.find('input[type=text]').val(''); // keep at least one qualification row
            $row.find('.field').removeClass('has-error').find('.field-error').text('');
            BC.toast('At least one qualification is needed, so the row was cleared.', 'warning');
        } else {
            $row.fadeOut(160, function () { $row.remove(); refresh(); });
        }
        refresh();
    });

    /* ---------- Photo preview before upload ---------- */
    $('#photo').on('change', function () {
        var file = this.files[0], $err = $('#photoError');
        $err.text('');
        if (!file) { return; }
        if (['image/jpeg', 'image/png'].indexOf(file.type) === -1) {
            $err.text('Only JPG and PNG images are allowed.'); this.value = ''; return;
        }
        if (file.size > 2 * 1024 * 1024) {
            $err.text('Photo is too large (max 2 MB).'); this.value = ''; return;
        }
        var reader = new FileReader();
        reader.onload = function (e) {
            $('#photoImg').attr('src', e.target.result).prop('hidden', false);
            $('#photoPlaceholder').hide();
            $('#removePhoto').prop('checked', false);
            refresh();
        };
        reader.readAsDataURL(file);
    });
    $('#removePhoto').on('change', function () { $('#photoImg').css('opacity', this.checked ? 0.25 : 1); refresh(); });

    /* ---------- CGPA -> percentage hint (VTU formula) ---------- */
    function updateHint($row) {
        var type = $row.find('.edu-type').val(), v = parseFloat($row.find('.edu-score').val());
        var $hint = $row.find('.edu-hint');
        if (type === 'CGPA' && !isNaN(v) && v >= 0 && v <= 10) {
            $hint.text('\u2248 ' + Math.max(0, (v - 0.75) * 10).toFixed(2) + '% (VTU formula)');
        } else { $hint.text(''); }
    }
    $form.on('input change', '.edu-score, .edu-type', function () { updateHint($(this).closest('.row-card')); });
    $('#eduList .row-card').each(function () { updateHint($(this)); });

    /* ---------- Character counter ---------- */
    $form.on('input', '[data-counter]', function () {
        $('#count_' + this.id).text(this.value.length + ' / ' + $(this).data('counter'));
    });
    $('[data-counter]').trigger('input');

    /* ---------- Completeness indicator (same weights as PHP) ---------- */
    var C = 326.7;
    function val(name) { return $.trim($form.find('[name="' + name + '"]').val() || ''); }
    function filledRows(listSel, fieldSel) {
        var n = 0;
        $(listSel + ' .row-card').each(function () { if ($.trim($(this).find(fieldSel).val()) !== '') { n++; } });
        return n;
    }
    function refresh() {
        var score = 0, tips = [];
        function add(cond, pts, tipText) { if (cond) { score += pts; } else if (tipText) { tips.push(tipText); } }
        ['full_name', 'dob', 'phone', 'email', 'address'].forEach(function (f) { add(val(f) !== '', 5, 'Fill in your ' + f.replace('_', ' ')); });
        add($form.find('[name=gender]:checked').length > 0, 5, 'Select your gender');
        var hasPhoto = !$('#photoImg').prop('hidden') && !!$('#photoImg').attr('src') && !$('#removePhoto').is(':checked');
        add(hasPhoto, 10, 'Upload a photograph (+10%)');
        add(val('headline') !== '', 3, 'Add a headline (+3%)');
        add(val('career_objective').length >= 20, 10, 'Write a career objective (+10%)');
        var edu = filledRows('#eduList', '[name="edu_degree[]"]');
        add(edu >= 1, 15, 'Add an educational qualification (+15%)');
        add(val('skills').length >= 2, 10, 'List your technical skills (+10%)');
        var pr = filledRows('#projList', '[name="proj_title[]"]');
        add(pr >= 1, 8, 'Add a project (+8%)'); add(pr >= 2, 4, pr >= 1 ? 'Add a second project (+4%)' : '');
        add(val('achievements') !== '', 6, 'Add achievements (+6%)');
        add(val('hobbies') !== '', 4, 'Add hobbies (+4%)');
        score = Math.min(100, score);

        var label = score >= 90 ? 'Excellent' : score >= 70 ? 'Good' : score >= 45 ? 'Fair' : 'Needs work';
        var color = score >= 70 ? '#10b981' : score >= 45 ? '#f59e0b' : '#ef4444';
        $('#ringFg').css({ strokeDashoffset: C * (1 - score / 100), stroke: color });
        $('#ringPct').text(score + '%'); $('#ringLabel').text(label);
        var $ul = $('#tipList').empty();
        if (!tips.length) { $ul.append('<li class="ok">Your bio-data looks complete!</li>'); }
        tips.slice(0, 4).forEach(function (t) { $ul.append($('<li></li>').text(t)); });
    }
    $form.on('input change', 'input, textarea, select', refresh);
    refresh();
})(jQuery);
