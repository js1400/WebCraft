/**
 * customize.js - live preview, saving settings, PDF/print buttons.
 * Used on Templates/customize.php and Templates/preview.php.
 */
(function ($) {
    'use strict';
    var $page = $('#docPage'), $scale = $('#docScale'), $stage = $('#stage');

    /* ---------- Fit the A4 page into the available width ---------- */
    function fit() {
        if (!$page.length) { return; }
        var natural = $page[0].offsetWidth, avail = $stage.innerWidth() - 48;
        var s = Math.min(1, Math.max(0.3, avail / natural));
        $page.css('transform', 'scale(' + s + ')');
        $scale.css({ height: ($page[0].offsetHeight * s) + 'px', width: (natural * s) + 'px' });
    }
    $(window).on('resize', fit);
    $(window).on('beforeprint', function () { $page.css('transform', 'none'); });
    $(window).on('afterprint', fit);
    fit(); setTimeout(fit, 150);

    $('#btnPrint').on('click', function () { window.print(); });

    var $studio = $('#studio');
    if (!$studio.length) { return; } // preview.php stops here

    /* ---------- Live preview ---------- */
    var csrf = $('meta[name=csrf-token]').attr('content');
    var dirty = false, xhr = null, timer = null;
    var DEFAULTS = { template: 'classic', font_family: 'helvetica', font_size: 11, font_color: '#1f2937', bg_color: '#ffffff', accent_color: '#4f46e5', heading_style: 'underline', text_align: 'left' };

    function payload() { return $('#styleForm').serialize() + '&csrf_token=' + encodeURIComponent(csrf); }

    function setDirty(state) {
        dirty = state;
        $('#saveState').text(state ? 'Unsaved changes' : 'All changes saved').toggleClass('dirty', state);
    }

    function renderPreview() {
        if (xhr) { xhr.abort(); }
        $('#previewBusy').prop('hidden', false);
        xhr = $.post($studio.data('endpoint'), payload()).done(function (res) {
            if (res.ok) { $page.html(res.html); fit(); }
        }).fail(function (r, status) {
            if (status !== 'abort') { BC.toast('Preview could not be updated. Please refresh the page.', 'error'); }
        }).always(function () { $('#previewBusy').prop('hidden', true); });
    }

    function onChange() {
        setDirty(true);
        $('#fontSizeVal').text($('#font_size').val() + ' pt');
        $('.tpl-box .th').css('--ac', $('#accent_color').val());
        contrastHint();
        clearTimeout(timer);
        timer = setTimeout(renderPreview, 60); // near-instant, debounced
    }
    $('#styleForm').on('input change', 'input, select', onChange);

    $('.swatches').on('click', '.swatch', function () {
        $($(this).parent().data('target')).val($(this).data('color')).trigger('input');
    });

    /* ---------- Contrast warning ---------- */
    function lum(hex) {
        var c = [1, 3, 5].map(function (i) { var v = parseInt(hex.substr(i, 2), 16) / 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
        return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
    }
    function contrastHint() {
        var a = lum($('#font_color').val()), b = lum($('#bg_color').val());
        var ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
        $('#contrastHint').text(ratio < 3.5 ? 'Low contrast between font and background colors. Text may be hard to read.' : '').css('color', '#d97706');
    }
    contrastHint();

    /* ---------- Save ---------- */
    function save(done) {
        $.post($studio.data('save'), payload()).done(function (res) {
            if (res.ok) { setDirty(false); BC.toast('Customization saved.', 'success'); if (done) { done(); } }
            else { BC.toast(res.message || 'Could not save.', 'error'); }
        }).fail(function () { BC.toast('Could not save. Check your connection and try again.', 'error'); });
    }
    $('#btnSave').on('click', function () { save(); });

    // The PDF uses the SAVED settings, so save first when there are changes.
    $('#btnPdf').on('click', function () {
        var href = $(this).data('href');
        if (dirty) { save(function () { window.location.href = href; }); } else { window.location.href = href; }
    });

    $('#btnReset').on('click', function () {
        $.each(DEFAULTS, function (k, v) {
            var $f = $('#styleForm [name="' + k + '"]');
            if ($f.is(':radio')) { $f.filter('[value="' + v + '"]').prop('checked', true); } else { $f.val(v); }
        });
        onChange();
        BC.toast('Reset to default styling. Save to keep it.', 'info');
    });

    $(window).on('beforeunload', function () { if (dirty) { return 'You have unsaved changes.'; } });
})(jQuery);
