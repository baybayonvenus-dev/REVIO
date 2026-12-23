<?php
// Second step of the admin sign-in: the 6-digit code emailed after the right password.
$u = token_user((string)($_COOKIE['revio_admin_step'] ?? ''), 'admin-step');
if (!$u || $u['role'] !== 'admin') redirect('/admin/login');
$title = 'Admin sign-in code';
$layout = 'auth';
$error = '';
if (is_post() && post('action') === 'resend') {
    $r = send_code($u, 'admin');
    if ($r === 'sent') {
        setcookie('revio_admin_step', user_token($u, 600, 'admin-step'), cookie_opts(time() + 600));   // stays open as long as the new code
        flash('New code sent. Check your inbox and spam folder.');
    } elseif ($r === 'cooldown') flash('Please wait a minute before asking for another code.', 'error');
    elseif ($r === 'limit') flash('Too many codes were requested. Please try again later.', 'error');
    elseif (env('APP_DEBUG') !== '1') flash('The code could not be sent. Check the email settings (SMTP).', 'error');
    redirect('/admin/code');
}
if (is_post()) {
    $result = check_code((int)$u['id'], 'admin', preg_replace('/\D/', '', post('code')));
    if ($result === 'ok') enter_admin($u);
    $error = ['wrong' => 'That code is not correct. Check the email and try again.', 'expired' => 'This code has expired. Tap "Resend code" for a new one.',
        'locked' => 'Too many wrong tries. Tap "Resend code" for a new one.'][$result];
}
?>
<div class="actions" style="justify-content:center;margin-bottom:8px"><span class="tone-tile tone-violet" style="width:56px;height:56px"><?= icon('shield', 26) ?></span></div>
<h1>Confirm it's you</h1>
<p class="lead">Enter the 6-digit code we emailed to <strong style="color:var(--navy)"><?= e($u['email']) ?></strong> to open the admin portal.</p>
<?php if ($error): ?><div class="errors" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <label class="field"><span class="sr-only">6-digit code</span><input class="code-input" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" placeholder="••••••" required autofocus></label>
  <button class="button"><?= icon('log-in') ?>Open admin portal</button>
</form>
<form method="post" style="margin-top:12px" data-busy="Sending a new code…"><?= csrf_field() ?><input type="hidden" name="action" value="resend"><button class="button button-outline"><?= icon('mail') ?>Resend code</button></form>
<p style="margin-top:16px;text-align:center;font-size:14px"><small>The code expires in 10 minutes. Check your spam folder too.</small></p>
<div class="auth-links"><a href="/admin/login"><?= icon('back', 18) ?>Back to admin sign in</a></div>
