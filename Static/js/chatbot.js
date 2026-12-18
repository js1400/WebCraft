/** chatbot.js - talks to actions/chat.php (which talks to Ollama). */
(function ($) {
    'use strict';
    var $chat = $('#chat');
    if (!$chat.length) { return; }
    var endpoint = $chat.data('endpoint');
    var csrf = $('meta[name=csrf-token]').attr('content');
    var history = [], busy = false;

    function addMsg(role, text) {
        var $m = $('<div class="msg ' + (role === 'user' ? 'user' : 'bot') + '"><div class="bubble"></div></div>');
        $m.find('.bubble').text(text);               // .text() keeps it XSS-safe
        $('#chatBody').append($m);
        scrollDown();
        return $m;
    }
    function scrollDown() { var b = $('#chatBody')[0]; b.scrollTop = b.scrollHeight; }

    /* ---- load installed models ---- */
    $.getJSON(endpoint + '?models=1').done(function (res) {
        var $s = $('#modelSelect').empty();
        if (!res.models.length) { $s.append('<option value="' + res.default + '">' + res.default + '</option>'); $('#chatStatus').text('No models installed'); return; }
        res.models.forEach(function (m) { $s.append($('<option></option>').val(m).text(m)); });
        var pick = res.models.filter(function (m) { return m.indexOf(res['default']) === 0; })[0];
        if (pick) { $s.val(pick); }
        $('#chatStatus').text('Online · running locally').css('color', '#059669');
    }).fail(function (x) {
        var msg = (x.responseJSON && x.responseJSON.message) || 'Cannot reach Ollama.';
        $('#modelSelect').html('<option>Offline</option>');
        $('#chatStatus').text(msg).css('color', '#dc2626');
    });

    /* ---- send ---- */
    function send(text) {
        text = $.trim(text);
        if (!text || busy) { return; }
        busy = true; $('#chatSend').prop('disabled', true);
        $('#chatSuggest').hide();
        addMsg('user', text);
        $('#chatText').val('').css('height', 'auto');
        var $typing = addMsg('bot', '').addClass('typing');
        $typing.find('.bubble').html('<span class="dots"><i></i><i></i><i></i></span>');

        $.ajax({
            url: endpoint, method: 'POST', contentType: 'application/json',
            headers: { 'X-CSRF-Token': csrf },
            data: JSON.stringify({ message: text, model: $('#modelSelect').val(), history: history })
        }).done(function (res) {
            $typing.remove();
            addMsg('bot', res.reply);
            history.push({ role: 'user', content: text }, { role: 'assistant', content: res.reply });
        }).fail(function (x) {
            $typing.remove();
            var msg = (x.responseJSON && x.responseJSON.message) || 'Something went wrong. Please try again.';
            addMsg('bot', msg).find('.bubble').addClass('err');
        }).always(function () { busy = false; $('#chatSend').prop('disabled', false); $('#chatText').trigger('focus'); });
    }

    $('#chatForm').on('submit', function (e) { e.preventDefault(); send($('#chatText').val()); });
    $('#chatText').on('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(this.value); }
    }).on('input', function () { this.style.height = 'auto'; this.style.height = Math.min(this.scrollHeight, 140) + 'px'; });
    $('#chatSuggest').on('click', 'button', function () { send($(this).text()); });
    $('#chatClear').on('click', function () {
        history = [];
        $('#chatBody').html('<div class="msg bot"><div class="bubble">New chat started. How can I help?</div></div>');
        $('#chatSuggest').show();
    });
})(jQuery);