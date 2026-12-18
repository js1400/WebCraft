/** tools.js - CGPA <-> percentage and SGPA -> CGPA calculators. */
(function ($) {
    'use strict';
    function toPct(c, f) { return f === 'vtu' ? Math.max(0, (c - 0.75) * 10) : f === 'cbse' ? c * 9.5 : c * 10; }
    function toCgpa(p, f) { return f === 'vtu' ? p / 10 + 0.75 : f === 'cbse' ? p / 9.5 : p / 10; }
    var $res = $('#calcResult');

    $('#calcCgpa').on('input', function () {
        var c = parseFloat(this.value);
        if (isNaN(c) || c < 0 || c > 10) { $('#calcPct').val(''); $res.text(this.value === '' ? 'Enter a value in either box.' : 'CGPA must be between 0 and 10.'); return; }
        var p = toPct(c, $('#calcUniv').val());
        $('#calcPct').val(p.toFixed(2)); $res.text(c.toFixed(2) + ' CGPA = ' + p.toFixed(2) + '%');
    });
    $('#calcPct').on('input', function () {
        var p = parseFloat(this.value);
        if (isNaN(p) || p < 0 || p > 100) { $('#calcCgpa').val(''); $res.text(this.value === '' ? 'Enter a value in either box.' : 'Percentage must be between 0 and 100.'); return; }
        var c = Math.min(10, toCgpa(p, $('#calcUniv').val()));
        $('#calcCgpa').val(c.toFixed(2)); $res.text(p.toFixed(2) + '% = ' + c.toFixed(2) + ' CGPA');
    });
    $('#calcUniv').on('change', function () { $('#calcCgpa').trigger('input'); });

    function sgpa() {
        var pts = 0, cr = 0;
        $('.sgpa-row').each(function () {
            var g = parseFloat($(this).find('.sg-gpa').val()), c = parseFloat($(this).find('.sg-cr').val());
            if (!isNaN(g) && !isNaN(c) && g >= 0 && g <= 10 && c > 0) { pts += g * c; cr += c; }
        });
        $('#sgpaResult').text(cr ? 'Overall CGPA: ' + (pts / cr).toFixed(2) + '  (' + cr + ' credits)' : 'Your overall CGPA will appear here.');
    }
    $('#sgpaRows').on('input', 'input', sgpa);
    $('#addSgpa').on('click', function () {
        $('#sgpaRows').append('<div class="grid-2 sgpa-row"><div class="field"><label>SGPA</label><input class="input sg-gpa" type="number" step="0.01" min="0" max="10"></div><div class="field"><label>Credits</label><input class="input sg-cr" type="number" step="1" min="1" max="40"></div></div>');
    });
})(jQuery);
