<?php
// Email verification with the 6-digit code sent after registration.
if ($user['email_verified_at']) redirect('/dashboard');
$title = 'Verify your email';
$layout = 'auth';
$error = '';
if (is_post() && post('action') === 'resend') {
    $r = send_code($user, 'verify');
    if ($r === 'sent') flash('New code sent. Check your inbox and spam folder.');
    elseif ($r === 'cooldown') flash('Please wait a minute before asking for another code.', 'error');
    elseif ($r === 'limit') flash('Too many codes were requested. Please try again later.', 'error');
    elseif (env('APP_DEBUG') !== '1') flash('The email could not be sent. Try again in a moment.', 'error');
    redirect('/verify');
}
if (is_post()) {
    $result = check_code((int)$user['id'], 'verify', preg_replace('/\D/', '', post('code')));
    if ($result === 'ok') {
        q('update users set email_verified_at = now() where id = ?', [$user['id']]);
        flash('Email verified. Welcome to REVIO!');
        redirect($user['level'] ? '/dashboard' : '/level');
    }
    $error = ['wrong' => 'That code is not correct. Check the email and try again.', 'expired' => 'This code has expired. Tap "Resend code" for a new one.',
        'locked' => 'Too many wrong tries. Tap "Resend code" for a new one.'][$result];
}
?>
<div class="actions" style="justify-content:center;margin-bottom:8px"><span class="tone-tile tone-blue" style="width:56px;height:56px"><?= icon('mail', 26) ?></span></div>
<h1>Check your email</h1>
<p class="lead">We sent a 6-digit code to <strong style="color:var(--navy)"><?= e($user['email']) ?></strong>. Enter it below to activate your account.</p>
<?php if ($error): ?><div class="errors" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <label class="field"><span class="sr-only">6-digit code</span><input class="code-input" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" placeholder="••••••" required autofocus></label>
  <button class="button"><?= icon('check') ?>Verify Email</button>
</form>
<form method="post" style="margin-top:12px" data-busy="Sending a new code…"><?= csrf_field() ?><input type="hidden" name="action" value="resend"><button class="button button-outline"><?= icon('mail') ?>Resend code</button></form>
<p style="margin-top:16px;text-align:center;font-size:14px"><small>The code expires in 10 minutes. Check your spam folder too.</small></p>
<div class="auth-links"><form method="post" action="/logout"><?= csrf_field() ?><button class="button button-secondary button-small"><?= icon('logout', 16) ?>Use a different email</button></form></div>
