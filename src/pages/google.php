<?php
// Google sign-in for examinees. /google sends the visitor to Google; Google sends them back to /google/callback.
if (!google_on()) redirect('/login');
$fail = function (string $message, string $to = '/login'): never { flash($message, 'error'); redirect($to); };
$callback = (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/google/callback';
if ($path === '/google') {
    $state = bin2hex(random_bytes(16));
    setcookie('revio_google', $state, cookie_opts(time() + 600));
    redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => env('GOOGLE_CLIENT_ID'), 'redirect_uri' => $callback,
        'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $state, 'prompt' => 'select_account']));
}

// The state proves that this browser started the sign-in, so nobody can sign a visitor in to another account.
$state = (string)($_COOKIE['revio_google'] ?? '');
setcookie('revio_google', '', cookie_opts(1));
if ($state === '' || !hash_equals($state, get('state'))) $fail('Google sign-in expired. Please try again.');
if (get('code') === '') $fail('Google sign-in was cancelled.');

$ch = curl_init(env('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token'));   // the test points this at a stand-in
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_POSTFIELDS => http_build_query(['client_id' => env('GOOGLE_CLIENT_ID'), 'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'code' => get('code'), 'grant_type' => 'authorization_code', 'redirect_uri' => $callback]),
]);
$reply = json_decode((string)curl_exec($ch), true);
// The ID token comes straight from Google over TLS, so its signature needs no second check (OpenID Connect Core 3.1.3.7).
$claims = json_decode((string)base64_decode(strtr(explode('.', (string)($reply['id_token'] ?? ''))[1] ?? '', '-_', '+/')), true);
if (!is_array($claims) || ($claims['aud'] ?? '') !== env('GOOGLE_CLIENT_ID') || empty($claims['email'])) {
    error_log('Google sign-in: ' . (curl_error($ch) ?: 'HTTP ' . curl_getinfo($ch, CURLINFO_RESPONSE_CODE) . ' ' . ($reply['error'] ?? 'no usable ID token')));
    $fail('Google could not confirm your account. Please try again.');
}
$email = strtolower((string)$claims['email']);
// Google vouches only for Gmail and Google Workspace addresses. Any other address may have a new owner since Google checked it.
if (($claims['email_verified'] ?? false) !== true || !(str_ends_with($email, '@gmail.com') || !empty($claims['hd']))) {
    $fail('Google cannot confirm who owns this email address. Please use your email and a password.');
}

$noPassword = fn() => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);   // nobody knows it; "Forgot password?" sets a real one
$u = row('select * from users where email = ?', [$email]);
if (!$u) {
    if (setting('registration_open', '1') !== '1') $fail('Registration is closed right now. Please check back later.');
    if (!within_limit('signup:ip:' . client_ip(), 100, '1 day')) $fail('Too many new accounts from this network today. Please try again tomorrow.');
    $name = mb_substr(trim((string)($claims['name'] ?? '')), 0, 100);
    q('insert into users (full_name, email, password_hash, email_verified_at) values (?, ?, ?, now()) on conflict (email) do nothing',
        [mb_strlen($name) < 2 ? strstr($email, '@', true) : $name, $email, $noPassword()]);
    $u = row('select * from users where email = ?', [$email]);
}
if ($u['role'] === 'admin') $fail("$email is already an administrator account. Sign in here with its password. For an examinee account, use a different Google account.", '/admin/login');
if (!truthy($u['is_active'])) $fail('This account is deactivated. Contact the administrator.');
if (!$u['email_verified_at']) {
    // Whoever registered this address never proved it is theirs: their password and sessions must stop working.
    $u = row('update users set email_verified_at = now(), password_hash = ?, session_version = session_version + 1 where id = ? returning *', [$noPassword(), $u['id']]);
}
login_user($u);
redirect('/dashboard');   // the front controller asks new accounts for their level and city first
