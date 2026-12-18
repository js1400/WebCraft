<?php
/**
 * Proxy between the browser and your local Ollama server.
 *   GET  chat.php?models=1  -> list of installed models
 *   POST chat.php (JSON)    -> {message, model, history[]} -> {reply}
 */
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    json_response(['ok' => false, 'message' => 'Please log in again.'], 401);
}

// ---- Ollama settings (change here if needed) ----
define('OLLAMA_URL', 'http://127.0.0.1:11434');
define('OLLAMA_DEFAULT_MODEL', 'qwen2.5:3b');

const CHAT_SYSTEM_PROMPT = 'You are BioCraft Assistant, a friendly helper inside a bio-data / resume builder. '
    . 'Help users write career objectives, describe projects and achievements, choose skills, improve wording, '
    . 'and give short practical tips for bio-data and interviews. Keep answers concise and well structured.';

/** Calls Ollama. Returns [httpCode, decodedJson|null, curlError]. */
function ollama_call($path, $payload = null)
{
    $ch = curl_init(OLLAMA_URL . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 120,   // first request can be slow while the model loads
    ]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return [$code, $body ? json_decode($body, true) : null, $err];
}

session_write_close();      // don't block other pages while the model is thinking
set_time_limit(130);

/* ---------- list installed models ---------- */
if (isset($_GET['models'])) {
    list($code, $data, $err) = ollama_call('/api/tags');
    if ($code !== 200 || !isset($data['models'])) {
        json_response(['ok' => false, 'message' => 'Ollama is not running. Start it and refresh.'], 502);
    }
    $names = array_map(function ($m) { return $m['name']; }, $data['models']);
    json_response(['ok' => true, 'models' => $names, 'default' => OLLAMA_DEFAULT_MODEL]);
}

/* ---------- chat ---------- */
session_start();            // re-open the session only to verify the CSRF token
require_csrf(true);
session_write_close();

$in = json_decode(file_get_contents('php://input'), true);
$message = is_array($in) && isset($in['message']) ? trim((string)$in['message']) : '';
$model   = is_array($in) && !empty($in['model']) ? (string)$in['model'] : OLLAMA_DEFAULT_MODEL;

if ($message === '' || str_len($message) > 2000) {
    json_response(['ok' => false, 'message' => 'Type a message (max 2000 characters).'], 422);
}
if (!preg_match('/^[A-Za-z0-9._:\/\-]{1,80}$/', $model)) {
    json_response(['ok' => false, 'message' => 'Invalid model name.'], 422);
}

$messages = [['role' => 'system', 'content' => CHAT_SYSTEM_PROMPT]];
$history = (is_array($in) && isset($in['history']) && is_array($in['history'])) ? array_slice($in['history'], -10) : [];
foreach ($history as $h) {
    if (isset($h['role'], $h['content']) && in_array($h['role'], ['user', 'assistant'], true)) {
        $messages[] = ['role' => $h['role'], 'content' => mb_substr((string)$h['content'], 0, 2000)];
    }
}
$messages[] = ['role' => 'user', 'content' => $message];

list($code, $data, $err) = ollama_call('/api/chat', ['model' => $model, 'messages' => $messages, 'stream' => false]);

if ($code === 0) {
    json_response(['ok' => false, 'message' => 'Cannot reach Ollama. Make sure it is running (ollama serve).'], 502);
}
if ($code === 404) {
    json_response(['ok' => false, 'message' => "Model \"$model\" is not installed. Run: ollama pull $model"], 404);
}
if ($code !== 200 || !isset($data['message']['content'])) {
    json_response(['ok' => false, 'message' => 'Ollama returned an error. Try again.'], 502);
}
json_response(['ok' => true, 'reply' => $data['message']['content']]);