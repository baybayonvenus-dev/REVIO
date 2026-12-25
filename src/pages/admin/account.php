<?php
// The signed-in admin's own name and password.
$title = 'My account';
$errors = [];
if (is_post() && post('form') === 'details') {
    $name = post('full_name');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['full_name'] = 'Enter your full name.';
    if (!$errors) {
        q('update users set full_name = ? where id = ?', [$name, $user['id']]);
        audit('Updated own account', "#{$user['id']} $name");
        flash('Name saved.');
        redirect('/admin/account');
    }
}
if (is_post() && post('form') === 'password') {
    $errors = change_password($user);
    if (!$errors) {
        audit('Changed own password', "#{$user['id']} {$user['full_name']}");
        flash('Password changed. Other devices were signed out.');
        redirect('/admin/account');
    }
}
$err = fn($k) => $errors[$k] ?? '';
$logins = rows("select details, created_at from audit_logs where admin_id = ? and action = 'Signed in' order by created_at desc limit 5", [$user['id']]);
?>
<?= heading('user', 'My account', $user['email']) ?>
<?= cover('blue', 'fox-wave', $user['full_name'], $user['email'], '', '<span class="profile-avatar">' . e(initials($user['full_name'])) . '</span>') ?>
<div class="grid">
  <div>
    <form method="post" class="card form-card">
      <?= csrf_field() ?><input type="hidden" name="form" value="details">
      <div class="form-card-head"><?= tone_tile('user', 'blue', 20) ?><div><h2>Personal info</h2><small>Shown in the audit logs</small></div></div>
      <?= field('text', 'full_name', 'Full name', 'user', post('form') === 'details' ? post('full_name') : $user['full_name'], 'required autocomplete="name"', $err('full_name')) ?>
      <button class="button button-block"><?= icon('check') ?>Save name</button>
    </form>
    <section class="card" style="margin-top:16px">
      <h2><?= icon('clock') ?>Last sign-ins</h2>
      <?php if (!$logins): ?><?= empty_state('clock', 'No sign-ins recorded yet.') ?>
      <?php else: ?><ul class="list"><?php foreach ($logins as $l): ?><li><div><strong><?= e(fmt_date($l['created_at'], 'M j, Y g:i A')) ?></strong><span class="cell-sub"><?= e($l['details'] ?: 'address not recorded') ?></span></div></li><?php endforeach; ?></ul>
      <p style="margin-top:12px"><small>Not you? Change your password now. That signs out every other device.</small></p><?php endif; ?>
    </section>
  </div>
  <form method="post" class="card form-card">
    <?= csrf_field() ?><input type="hidden" name="form" value="password">
    <div class="form-card-head"><?= tone_tile('shield', 'violet', 20) ?><div><h2>Security</h2><small>Change your password</small></div></div>
    <?= field('password', 'current_password', 'Current password', 'lock', '', 'required autocomplete="current-password"', $err('current_password')) ?>
    <?= field('password', 'new_password', 'New password (8+ characters)', 'key', '', 'required autocomplete="new-password" data-strength', $err('new_password')) ?>
    <div class="pw-meter" aria-hidden="true"><span></span><small>Password strength</small></div>
    <?= field('password', 'new_password_confirm', 'Confirm new password', 'lock', '', 'required autocomplete="new-password"', $err('new_password_confirm')) ?>
    <button class="button button-block"><?= icon('lock') ?>Update password</button>
  </form>
</div>
