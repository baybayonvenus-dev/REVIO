<?php
// Examinee registration. A 6-digit code is emailed; the account works after /verify.
$title = 'Create account';
$layout = 'auth';
$errors = [];
$open = setting('registration_open', '1') === '1';
if ($open && is_post()) {
    $name = post('full_name');
    $email = strtolower(post('email'));
    $pw = (string)($_POST['password'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['full_name'] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $errors['email'] = 'Enter a valid email.';
    if (strlen($pw) < 8 || strlen($pw) > 72) $errors['password'] = 'Use 8 to 72 characters.';
    if ($pw !== ($_POST['password_confirm'] ?? '')) $errors['password_confirm'] = 'Passwords do not match.';
    if (!$errors && val('select 1 from users where email = ?', [$email])) $errors['email'] = 'This email is already registered. Try logging in.';
    if (!$errors && !within_limit('signup:ip:' . client_ip(), 100, '1 day')) $errors['email'] = 'Too many new accounts from this network today. Please try again tomorrow.';
    if (!$errors) {
        $new = row('insert into users (full_name, email, password_hash) values (?, ?, ?) returning *', [$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        login_user($new);
        if (send_code($new, 'verify') === 'sent') flash("We sent a 6-digit code to $email.");
        elseif (env('APP_DEBUG') !== '1') flash('Account created, but the email could not be sent. Tap "Resend code".', 'error');
        redirect('/verify');
    }
}
$err = fn($k) => $errors[$k] ?? '';
?>
<h1>Create your <span class="brand-text">REV<b>IO</b></span> account</h1>
<p class="lead">Start your Civil Service Exam review today. <?= e(price_note()) ?></p>
<?php if (!$open): ?>
  <div class="errors">Registration is closed right now. Please check back later.</div>
<?php else: ?>
<form method="post" novalidate data-busy="Sending your code…">
  <?= csrf_field() ?>
  <?= field('text', 'full_name', 'Full Name', 'user', post('full_name'), 'autocomplete="name" required', $err('full_name')) ?>
  <?= field('email', 'email', 'Email Address', 'mail', post('email'), 'autocomplete="email" required', $err('email')) ?>
  <?= field('password', 'password', 'Password (8+ characters)', 'lock', '', 'autocomplete="new-password" required', $err('password')) ?>
  <?= field('password', 'password_confirm', 'Confirm Password', 'lock', '', 'autocomplete="new-password" required', $err('password_confirm')) ?>
  <button class="button" style="margin-top:4px"><?= icon('user-plus') ?>Create Account</button>
</form>
<?php endif; ?>
<div class="or">or</div>
<?php if ($open) echo google_button(); ?>
<a class="button button-outline" style="width:100%" href="/login"><?= icon('log-in') ?>I already have an account</a>
