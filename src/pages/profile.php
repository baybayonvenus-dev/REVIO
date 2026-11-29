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
$err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$v = fn($k) => e(is_post() && post('form') === 'details' ? post($k) : ($user[$k] ?? ''));
?>
<?= heading('user', 'Profile', $user['email']) ?>
<div class="grid">
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="form" value="details">
    <h2><?= icon('user') ?>Details</h2>
    <label>Full name<input name="full_name" value="<?= $v('full_name') ?>" required><?= $err('full_name') ?></label>
    <label>Exam level<select name="level"><?php foreach (LEVELS as $k => $name): ?><option value="<?= $k ?>" <?= $user['level'] === $k ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select><?= $err('level') ?></label>
    <label>Exam date<input type="date" name="exam_date" value="<?= $v('exam_date') ?>"><?= $err('exam_date') ?></label>
    <button class="button"><?= icon('check') ?>Save details</button>
  </form>
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="form" value="password">
    <h2><?= icon('lock') ?>Password</h2>
    <label class="pw">Current password<input type="password" name="current_password" autocomplete="current-password" placeholder="Current password" required><button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button><?= $err('current_password') ?></label>
    <label class="pw">New password<input type="password" name="new_password" autocomplete="new-password" placeholder="At least 8 characters" required><button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button><?= $err('new_password') ?></label>
    <label class="pw">Confirm new password<input type="password" name="new_password_confirm" autocomplete="new-password" placeholder="Type it again" required><button type="button" class="pw-toggle" aria-label="Show password"><?= icon('eye', 18) ?></button><?= $err('new_password_confirm') ?></label>
    <button class="button"><?= icon('lock') ?>Change password</button>
  </form>
</div>
