/**
 * app.js - shared behaviour: toasts, confirm dialog, form validation,
 * password helpers and mobile navigation.   (requires jQuery)
 */
(function ($) {
    'use strict';

    /* ---------------- Toast notifications ---------------- */
    var ICONS = {
        success: '<svg class="t-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="8 12 11 15 16 9"/></svg>',
        error: '<svg class="t-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        warning: '<svg class="t-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        info: '<svg class="t-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
    };

    function toast(message, type) {
        type = ICONS[type] ? type : 'info';
        var $t = $('<div class="toast ' + type + '" role="status"></div>');
        $t.append(ICONS[type]);
        $t.append($('<div class="t-msg"></div>').text(message));
        $t.append('<button type="button" class="t-x" aria-label="Close">&times;</button>');
        $('#toastWrap').append($t);
        function close() { $t.addClass('leaving'); setTimeout(function () { $t.remove(); }, 260); }
        $t.find('.t-x').on('click', close);
        setTimeout(close, 4800);
    }

    /* ---------------- Confirm dialog ---------------- */
    function confirmDialog(text, onOk) {
        var $m = $('#confirmModal');
        $('#confirmText').text(text);
        $m.prop('hidden', false);
        $('#confirmOk').trigger('focus');
        function hide() { $m.prop('hidden', true); $('#confirmOk, #confirmCancel').off('.cf'); $(document).off('keydown.cf'); }
        $('#confirmOk').off('.cf').on('click.cf', function () { hide(); onOk(); });
        $('#confirmCancel').off('.cf').on('click.cf', hide);
        $(document).off('keydown.cf').on('keydown.cf', function (e) { if (e.key === 'Escape') { hide(); } });
        $m.off('click.cf').on('click.cf', function (e) { if (e.target === this) { hide(); } });
    }

    $(document).on('submit', 'form[data-confirm]', function (e) {
        var form = this;
        e.preventDefault();
        confirmDialog($(form).data('confirm'), function () { form.submit(); });
    });

    /* ---------------- Validation ---------------- */
    var RX = {
        email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/,
        phone: /^\+?[0-9]{10,13}$/,
        name: /^[A-Za-z\u00C0-\uFFFF][A-Za-z\u00C0-\uFFFF .'\-]{1,99}$/,
        url: /^https?:\/\/[^\s\/$.?#][^\s]*\.[^\s]{2,}$/i,
        year: /^(19|20)\d{2}(\s?[-\u2013]\s?((19|20)\d{2}|Present))?$/i
    };

    /** Returns an error message for one field or '' when valid. */
    function checkField($el) {
        var rules = String($el.data('rules') || '').split('|');
        var isGroup = $el.is('.radio-row');
        var val = isGroup ? ($el.find('input:checked').val() || '') : $.trim($el.val() || '');
        var len = val.length;

        for (var i = 0; i < rules.length; i++) {
            var parts = rules[i].split(':');
            var rule = parts[0], arg = parts.slice(1).join(':');
            if (rule === 'required' && val === '') { return 'This field is required.'; }
            if (rule === 'gender' && val === '') { return 'Please select a gender.'; }
            if (val === '' && rule !== 'projtitle') { continue; } // optional + empty = fine
            switch (rule) {
                case 'min': if (len < +arg) { return 'Enter at least ' + arg + ' characters.'; } break;
                case 'max': if (len > +arg) { return 'Maximum ' + arg + ' characters allowed.'; } break;
                case 'email': if (!RX.email.test(val)) { return 'Enter a valid email address.'; } break;
                case 'phone': if (!RX.phone.test(val.replace(/[\s\-()]/g, ''))) { return 'Enter a valid number (10-13 digits, optional +code).'; } break;
                case 'name': if (!RX.name.test(val)) { return 'Use letters, spaces, dots, hyphens or apostrophes only.'; } break;
                case 'url': if (!RX.url.test(val)) { return 'Enter a valid link starting with http:// or https://'; } break;
                case 'year': if (!RX.year.test(val)) { return 'Use a year like 2026 or 2022-2026.'; } break;
                case 'strongpw': if (val.length < 8 || !/[A-Za-z]/.test(val) || !/\d/.test(val)) { return 'Use 8+ characters with a letter and a number.'; } break;
                case 'match': if (val !== $(arg).val()) { return 'Passwords do not match.'; } break;
                case 'dob':
                    var d = new Date(val + 'T00:00:00');
                    if (isNaN(d.getTime())) { return 'Enter a valid date of birth.'; }
                    if (d > new Date() || d.getFullYear() < 1940) { return 'Date of birth must be a real past date.'; }
                    break;
                case 'score':
                    var max = ($el.closest('.row-card').find('.edu-type').val() === 'Percentage') ? 100 : 10;
                    if (isNaN(val) || +val < 0 || +val > max) { return 'Score must be between 0 and ' + max + '.'; }
                    break;
            }
        }
        // Project title is required once any other project field is filled
        if (rules.indexOf('projtitle') > -1) {
            var anyFilled = false;
            $el.closest('.row-card').find('input[type=text], textarea').each(function () { if ($.trim(this.value) !== '') { anyFilled = true; } });
            if (anyFilled && val === '') { return 'Project title is required.'; }
        }
        return '';
    }

    function showFieldError($el, msg) {
        var $field = $el.closest('.field');
        var $err = $field.find('.field-error').first();
        if (!$err.length) { $err = $('<div class="field-error"></div>').appendTo($field); }
        $field.toggleClass('has-error', msg !== '');
        $err.text(msg);
    }

    function validateField($el) { var m = checkField($el); showFieldError($el, m); return m === ''; }

    function rowIsEmpty($row) {
        var empty = true;
        $row.find('input[type=text], textarea').each(function () { if ($.trim(this.value) !== '') { empty = false; } });
        return empty;
    }

    function validateForm($form) {
        var ok = true, $first = null;
        $form.find('[data-rules]').each(function () {
            var $el = $(this), $row = $el.closest('.row-card');
            if ($row.length && rowIsEmpty($row) && $row.siblings('.row-card').length > 0 && $row.data('row') === 'edu') {
                showFieldError($el, ''); return; // blank extra education rows are ignored
            }
            if ($row.length && $row.data('row') === 'proj' && rowIsEmpty($row)) { showFieldError($el, ''); return; }
            if (!validateField($el)) { ok = false; if (!$first) { $first = $el; } }
        });
        if (!ok && $first) {
            var target = $first.closest('.field');
            $('html, body').animate({ scrollTop: Math.max(target.offset().top - 130, 0) }, 250);
            if ($first.is('input, textarea, select')) { $first.trigger('focus'); }
        }
        return ok;
    }

    $(document).on('submit', 'form[data-validate]', function (e) {
        if (!validateForm($(this))) {
            e.preventDefault();
            toast('Please fix the highlighted fields.', 'error');
        }
    });
    $(document).on('blur change', 'form[data-validate] [data-rules]', function () { validateField($(this)); });
    $(document).on('input', 'form[data-validate] .field.has-error [data-rules]', function () { validateField($(this)); });

    /* ---------------- Password helpers ---------------- */
    $(document).on('click', '[data-toggle-pw]', function () {
        var $i = $($(this).data('toggle-pw'));
        $i.attr('type', $i.attr('type') === 'password' ? 'text' : 'password');
    });
    $(document).on('input', '#password, #new_password', function () {
        var v = this.value, score = 0;
        if (v.length >= 8) { score++; } if (/[A-Z]/.test(v) && /[a-z]/.test(v)) { score++; } if (/\d/.test(v)) { score++; } if (/[^A-Za-z0-9]/.test(v)) { score++; }
        var colors = ['#ef4444', '#f59e0b', '#eab308', '#10b981', '#059669'];
        $('#pwMeter span').css({ width: (v ? Math.max(1, score) * 25 : 0) + '%', background: colors[score] });
    });

    /* ---------------- Navigation (mobile) ---------------- */
    $('#menuBtn, #sidebarBackdrop').on('click', function () { $('#sidebar').toggleClass('open'); $('#sidebarBackdrop').toggleClass('show'); });
    $('#navToggle').on('click', function () { $('.site-nav').toggleClass('open'); });

    /* ---------------- Flash messages -> toasts ---------------- */
    $(function () {
        $.each(window.FLASH || [], function (i, f) { setTimeout(function () { toast(f.message, f.type); }, 120 + i * 200); });
    });

    window.BC = { toast: toast, confirm: confirmDialog, validateField: validateField, validateForm: validateForm };
})(jQuery);
