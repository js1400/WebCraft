<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pageTitle = 'AI Chatbot';
$layout = 'app';
$active = 'chatbot';
$bodyClass = 'page-chat';
$pageScripts = ['chatbot.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="chat-card" id="chat" data-endpoint="<?= url('actions/chat.php') ?>">
    <div class="chat-head">
        <div class="chat-title"><span class="avatar"><?= icon('zap', 18) ?></span>
            <div><strong>BioCraft Assistant</strong><small class="muted" id="chatStatus">Connecting to Ollama…</small></div></div>
        <div class="chat-tools">
            <select class="input" id="modelSelect" title="Ollama model"><option>Loading…</option></select>
            <button class="btn btn-ghost btn-sm" type="button" id="chatClear"><?= icon('refresh', 15) ?> New chat</button>
        </div>
    </div>

    <div class="chat-body" id="chatBody">
        <div class="msg bot"><div class="bubble">Hi! I'm your local AI assistant. I can help you write a career objective, describe projects, pick skills or improve your bio-data. What would you like to do?</div></div>
    </div>

    <div class="chat-suggest" id="chatSuggest">
        <button type="button">Write a career objective for a CSE student</button>
        <button type="button">How do I describe my project in 2 lines?</button>
        <button type="button">Suggest technical skills for a web developer</button>
    </div>

    <form class="chat-input" id="chatForm" autocomplete="off">
        <textarea class="input" id="chatText" rows="1" maxlength="2000" placeholder="Ask anything… (Enter to send, Shift+Enter for new line)"></textarea>
        <button class="btn btn-primary" type="submit" id="chatSend"><?= icon('arrow', 18) ?> Send</button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>