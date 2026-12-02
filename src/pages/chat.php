<?php
// POST /chat: one Revi chat turn, answered as JSON. Guests get help about REVIO and the exam;
// verified examinees also get answers about their own progress.
if (!is_post()) redirect('/');
require_once ROOT . '/src/chat.php';
header('Content-Type: application/json; charset=utf-8');
$send = function (int $code, array $body): never {
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

$message = mb_substr(post('message'), 0, 1000);
if ($message === '') $send(422, ['error' => 'Type a question first.']);
$me = $user && $user['role'] === 'examinee' && $user['email_verified_at'] && $user['level'] ? $user : null;

// Every message costs an AI call, so cap it per account (or per IP for guests).
// shortcut: login_attempts doubles as the chat rate log ("chat:" keys never match a real email); give chat its own table if traffic grows.
$key = $me ? 'chat:user:' . $me['id'] : 'chat:ip:' . client_ip();
if ((int)val("select count(*) from login_attempts where email = ? and created_at > now() - interval '1 hour'", [$key]) >= ($me ? 40 : 15)) {
    $send(429, ['error' => "You've sent a lot of messages. Let's take a short break. Try again in a little while!"]);
}
q('insert into login_attempts (email, ip) values (?, ?)', [$key, client_ip()]);

$notes = [];
try { $notes = chat_retrieve($message, $me['level'] ?? null); } catch (Throwable $e) { error_log('chat retrieve: ' . $e->getMessage()); }
$contents = chat_history(json_decode(post('history'), true));
$contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

try {
    $profile = $me ? chat_profile($me) : null;
    $reply = gemini_reply(chat_system($profile['text'] ?? null, $notes), $contents);
} catch (Throwable $e) {
    error_log('chat: ' . $e->getMessage());
    $send($e->getCode() === 429 ? 429 : 503, ['error' => match ($e->getCode()) {
        503 => 'Revi is not set up yet. Please try again later.',
        429 => 'Revi is answering lots of questions right now. Try again in a minute.',
        default => 'Sorry, I could not answer just now. Please try again.',
    }]);
}

// Progress chart: when Revi placed [[progress]] or the question is about their own results. The chat draws it at the marker.
$chart = $profile && (str_contains($reply, '[[progress]]')
    || preg_match('/\b(progress|performance|scores?|results?|grades?|marka|mastery|readiness|improve|weak(est)?|strong(est)?|kumusta|kamusta)\b|how am i|how.{0,15}doing/i', $message))
    ? $profile['chart'] : null;
if (!$chart) $reply = trim(str_replace('[[progress]]', '', $reply));
// Lessons used as notes appear under the reply as links into the portal, so only examinees get them.
$sources = $me ? array_values(array_map(fn($n) => ['title' => $n['title'], 'url' => '/material?id=' . (int)$n['id']],
    array_filter($notes, fn($n) => $n['kind'] === 'lesson'))) : [];
$send(200, ['reply' => $reply ?: "Sorry, I didn't catch that. Could you ask again?", 'sources' => $sources, 'chart' => $chart]);
