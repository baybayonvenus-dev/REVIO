<?php
// Reset password with the emailed 6-digit code.
$title = 'Reset password';
$layout = 'auth';
$errors = [];
$email = strtolower(is_post() ? post('email') : get('email'));
if (is_post()) {
    $pw = (string)($_POST['password'] ?? '');
    if (strlen($pw) < 8 || strlen($pw) > 72) $errors['password'] = 'Use 8 to 72 characters.';
    if ($pw !== ($_POST['password_confirm'] ?? '')) $errors['password_confirm'] = 'Passwords do not match.';
    $u = row('select id from users where email = ? and is_active', [$email]);
    if (!$errors) {
        $result = $u ? check_code((int)$u['id'], 'reset', preg_replace('/\D/', '', post('code'))) : 'wrong';
        if ($result === 'ok') {
            // Proving the email also verifies it; bumping session_version signs out other devices.
            q('update users set password_hash = ?, session_version = session_version + 1, email_verified_at = coalesce(email_verified_at, now()) where id = ?',
                [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
            flash('Password changed. You can log in now.');
            redirect('/login');
        }
        $errors['code'] = ['wrong' => 'That code is not correct.', 'expired' => 'This code has expired. Ask for a new one.', 'locked' => 'Too many wrong tries. Ask for a new code.'][$result];
    }
}
$err = fn($k) => $errors[$k] ?? '';
?>
<div class="actions" style="justify-content:center;margin-bottom:8px"><span class="tone-tile tone-green" style="width:56px;height:56px"><?= icon('lock', 26) ?></span></div>
<h1>Set a new password</h1>
<p class="lead">Enter the 6-digit code from your email and choose a new password.</p>
<?php if (isset($errors['code'])): ?><div class="errors" role="alert"><?= e($errors['code']) ?></div><?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <?= field('email', 'email', 'Email Address', 'mail', $email, 'autocomplete="email" required') ?>
  <label class="field"><span class="sr-only">6-digit code</span><input class="code-input" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" placeholder="••••••" required></label>
  <?= field('password', 'password', 'New Password (8+ characters)', 'lock', '', 'autocomplete="new-password" required', $err('password')) ?>
  <?= field('password', 'password_confirm', 'Confirm New Password', 'lock', '', 'autocomplete="new-password" required', $err('password_confirm')) ?>
  <button class="button"><?= icon('check') ?>Change Password</button>
</form>
<div class="auth-links"><a href="/forgot">Send a new code</a><a href="/login"><?= icon('back', 18) ?>Back to login</a></div>
