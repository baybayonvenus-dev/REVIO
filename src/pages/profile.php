<?php
// Profile management: personal details, level, exam date, password.
$title = 'Profile';
$errors = [];
if (is_post() && post('form') === 'details') {
    $name = post('full_name');
    $level = post('level');
    $date = post('exam_date');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['full_name'] = 'Enter your full name.';
    if (!isset(LEVELS[$level])) $errors['level'] = 'Choose a level.';
    if ($date !== '' && !DateTimeImmutable::createFromFormat('!Y-m-d', $date)) $errors['exam_date'] = 'Enter a valid date.';
    if (!$errors) {
        q('update users set full_name = ?, level = ?, exam_date = ? where id = ?', [$name, $level, $date ?: null, $user['id']]);
        flash('Profile saved.');
        redirect('/profile');
    }
}
if (is_post() && post('form') === 'password') {
    $new = (string)($_POST['new_password'] ?? '');
    if (!password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash'])) $errors['current_password'] = 'Current password is wrong.';
    if (strlen($new) < 8 || strlen($new) > 72) $errors['new_password'] = 'Use 8 to 72 characters.';
    if ($new !== ($_POST['new_password_confirm'] ?? '')) $errors['new_password_confirm'] = 'Passwords do not match.';
    if (!$errors) {
        // Bumping session_version signs out every other device.
        $u = row('update users set password_hash = ?, session_version = session_version + 1 where id = ? returning *', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        login_user($u);
        flash('Password changed. Other devices were signed out.');
        redirect('/profile');
    }
}
$err = fn($k) => $errors[$k] ?? '';
$v = fn($k) => is_post() && post('form') === 'details' ? post($k) : (string)($user[$k] ?? '');
$st = row("select (select count(*) from attempts where user_id = :u and submitted_at is not null) as sets,
    (select count(*) from user_achievements where user_id = :u) as badges", ['u' => $user['id']]);
$initials = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($user['full_name'])), 0, 2))));
$daysLeft = $user['exam_date'] ? (int)(new DateTimeImmutable(date('Y-m-d')))->diff(new DateTimeImmutable($user['exam_date']))->format('%r%a') : null;
?>
<?= heading('user', 'My Account', 'Your profile and security') ?>
<section class="profile-hero">
  <span class="profile-avatar"><?= e($initials) ?></span>
  <div class="profile-id">
    <h2><?= e($user['full_name']) ?></h2>
    <p><?= icon('mail', 16) ?><?= e($user['email']) ?></p>
    <div class="actions"><span class="hero-chip"><?= icon('award', 16) ?><?= e(LEVELS[$user['level']] ?? '') ?></span><span class="hero-chip"><?= icon('calendar', 16) ?>Joined <?= e(fmt_date($user['created_at'], 'M Y')) ?></span></div>
  </div>
  <div class="profile-stats">
    <div><?= icon('flame', 20) ?><strong><?= (int)$user['streak_days'] ?></strong><span>Streak</span></div>
    <div><?= icon('clipboard', 20) ?><strong><?= (int)$st['sets'] ?></strong><span>Sets</span></div>
    <div><?= icon('award', 20) ?><strong><?= (int)$st['badges'] ?></strong><span>Badges</span></div>
  </div>
</section>
<div class="grid">
  <form method="post" class="card form-card">
    <?= csrf_field() ?><input type="hidden" name="form" value="details">
    <div class="form-card-head"><?= tone_tile('user', 'blue', 20) ?><div><h2>Personal info</h2><small>Name, exam level, and date</small></div></div>
    <?= field('text', 'full_name', 'Full name', 'user', $v('full_name'), 'required autocomplete="name"', $err('full_name')) ?>
    <p class="field-label">Exam level</p>
    <div class="level-pick">
      <?php foreach (LEVELS as $k => $name): ?>
        <label class="level-opt"><input type="radio" name="level" value="<?= $k ?>" <?= ($v('level') ?: $user['level']) === $k ? 'checked' : '' ?>><?= icon($k === 'professional' ? 'briefcase' : 'clipboard', 20) ?><span><?= e($name) ?></span><i><?= icon('check', 14) ?></i></label>
      <?php endforeach; ?>
    </div>
    <?php if ($err('level')): ?><span class="field-error"><?= e($err('level')) ?></span><?php endif; ?>
    <p class="field-label">Exam date <?php if ($daysLeft !== null && $daysLeft >= 0): ?><span class="days-left"><?= $daysLeft ?> days left</span><?php endif; ?></p>
    <?= field('date', 'exam_date', 'Exam date', 'calendar', $v('exam_date'), 'min="' . date('Y-m-d') . '"', $err('exam_date')) ?>
    <button class="button button-block"><?= icon('check') ?>Save changes</button>
  </form>
  <form method="post" class="card form-card">
    <?= csrf_field() ?><input type="hidden" name="form" value="password">
    <div class="form-card-head"><?= tone_tile('shield', 'violet', 20) ?><div><h2>Security</h2><small>Change your password</small></div></div>
    <?= field('password', 'current_password', 'Current password', 'lock', '', 'required autocomplete="current-password"', $err('current_password')) ?>
    <?= field('password', 'new_password', 'New password (8+ characters)', 'key', '', 'required autocomplete="new-password" data-strength', $err('new_password')) ?>
    <div class="pw-meter" aria-hidden="true"><span></span><small>Password strength</small></div>
    <?= field('password', 'new_password_confirm', 'Confirm new password', 'lock', '', 'required autocomplete="new-password"', $err('new_password_confirm')) ?>
    <ul class="pw-tips"><li><?= icon('check', 14) ?>8+ characters</li><li><?= icon('check', 14) ?>Mix letters and numbers</li><li><?= icon('check', 14) ?>Signs out other devices</li></ul>
    <button class="button button-block"><?= icon('lock') ?>Update password</button>
  </form>
</div>
