<?php
// Sign-in for examinees (/login) and administrators (/admin/login).
$isAdmin = $path === '/admin/login';
$title = $isAdmin ? 'Admin sign in' : 'Login';
$layout = 'auth';
$error = '';
if (is_post()) {
    $email = strtolower(post('email'));
    $pw = (string)($_POST['password'] ?? '');
    $max = max(1, setting_int('max_login_attempts', 5));
    $fails = (int)val("select count(*) from login_attempts where email = ? and created_at > now() - interval '15 minutes'", [$email]);
    $u = row('select * from users where email = ?', [$email]);
    if ($fails >= $max) {
        $error = 'Too many failed attempts. Try again in 15 minutes.';
    } elseif (!password_verify($pw, $u['password_hash'] ?? DUMMY_HASH) || !$u) {
        // Other rate limits share this table with keys that have no "@": a sign-in must not be able to use them up.
        if (str_contains($email, '@')) q('insert into login_attempts (email, ip) values (?, ?)', [$email, client_ip()]);
        $error = 'Wrong email or password.';
    } elseif (!truthy($u['is_active'])) {
        $error = 'This account is deactivated. Contact the administrator.';
    } elseif ($isAdmin && $u['role'] !== 'admin') {
        $error = 'This page is for administrators. Examinees sign in at /login.';
    } elseif (!$isAdmin && $u['role'] === 'admin') {
        $error = 'Administrators sign in at /admin/login.';
    } else {
        q("delete from login_attempts where email = ? or created_at < now() - interval '1 day'", [$email]);
        if ($isAdmin && setting('admin_email_code', '1') === '1') {
            // The password alone does not open the admin portal: /admin/code finishes the sign-in.
            $sent = send_code($u, 'admin');
            if ($sent === 'limit') flash('Too many codes were requested. Please try again later.', 'error');
            if ($sent === 'failed' && env('APP_DEBUG') !== '1') flash('The code could not be sent. Check the email settings (SMTP).', 'error');
            setcookie('revio_admin_step', user_token($u, 600, 'admin-step'), cookie_opts(time() + 600));
            redirect('/admin/code');
        }
        if ($isAdmin) enter_admin($u);
        login_user($u, post('remember') === '1');
        redirect(!$u['email_verified_at'] ? '/verify' : ($u['level'] ? '/dashboard' : '/level'));
    }
}
?>
<?php if ($isAdmin): ?><div class="actions" style="justify-content:center;margin-bottom:8px"><span class="status status-violet">Administrator</span></div><?php endif; ?>
<h1>Welcome Back to <span class="brand-text">REV<b>IO</b></span></h1>
<p class="lead"><?= $isAdmin ? 'Manage REVIO content, users, and reports.' : 'Continue your Civil Service exam preparation with structured lessons, practice tests, and more.' ?></p>
<?php if ($error): ?><div class="errors" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <?= field('email', 'email', 'Email Address', 'mail', post('email'), 'autocomplete="username" required') ?>
  <?= field('password', 'password', 'Password', 'lock', '', 'autocomplete="current-password" required') ?>
  <div class="form-row"><?php if (!$isAdmin): ?><label class="check"><input type="checkbox" name="remember" value="1">Remember me</label><?php endif; ?><a href="/forgot">Forgot Password?</a></div>
  <button class="button"><?= icon('log-in') ?>Login</button>
</form>
<?php if (!$isAdmin): ?>
  <div class="or">or</div>
  <?= google_button() ?>
  <a class="button button-outline" style="width:100%" href="/register"><?= icon('user-plus') ?>Create Account</a>
<?php else: ?>
  <div class="auth-links"><a href="/login"><?= icon('back', 18) ?>Examinee sign in</a></div>
<?php endif; ?>
