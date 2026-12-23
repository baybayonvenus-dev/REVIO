<?php
// Forgot password: email a 6-digit reset code. The reply is the same whether or not the email exists.
$title = 'Forgot password';
$layout = 'auth';
if (is_post()) {
    $email = strtolower(post('email'));
    $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? row('select * from users where email = ? and is_active', [$email]) : null;
    if ($u) send_code($u, 'reset');
    flash('If that email has an account, we sent a 6-digit code to it (up to 5 an hour).');
    redirect('/reset?email=' . urlencode($email));
}
?>
<div class="actions" style="justify-content:center;margin-bottom:8px"><span class="tone-tile tone-amber" style="width:56px;height:56px"><?= icon('key', 26) ?></span></div>
<h1>Forgot your password?</h1>
<p class="lead">Enter your account email. We'll send you a 6-digit code to set a new password.</p>
<form method="post" novalidate data-busy="Sending your code…">
  <?= csrf_field() ?>
  <?= field('email', 'email', 'Email Address', 'mail', '', 'autocomplete="email" required autofocus') ?>
  <button class="button"><?= icon('mail') ?>Send Reset Code</button>
</form>
<div class="auth-links"><a href="/login"><?= icon('back', 18) ?>Back to login</a></div>
