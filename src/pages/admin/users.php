<?php
// User management: search, filter, activate, deactivate, and give or remove the admin role.
$title = 'Users';
if (is_post() && post('action') === 'role') {
    // Your own password is asked again, so a computer left signed in cannot create admins.
    $id = (int)post('id');
    $role = post('role');
    $t = row('select * from users where id = ?', [$id]);
    $problem = match (true) {
        !$t || !in_array($role, ['admin', 'examinee'], true) || $t['role'] === $role || $id === (int)$user['id'] => 'That change is not possible.',
        !within_limit("password:{$user['id']}", 10, '1 hour') => 'Too many tries. Please try again in an hour.',
        !password_verify((string)($_POST['password'] ?? ''), $user['password_hash']) => 'Your password is wrong. Nothing was changed.',
        $role === 'admin' && (!truthy($t['is_active']) || !$t['email_verified_at']) => 'The account must be active and its email confirmed first.',
        default => '',
    };
    if ($problem) {
        flash($problem, 'error');
        redirect($t ? "/admin/users?manage=$id" : '/admin/users');
    }
    // Bumping session_version signs the person out, so they come back through the right sign-in page.
    q('update users set role = ?, session_version = session_version + 1 where id = ?', [$role, $id]);
    audit($role === 'admin' ? 'Made admin' : 'Removed admin', "#$id {$t['full_name']}");
    flash($t['full_name'] . ($role === 'admin' ? ' is now an admin.' : ' is no longer an admin.'));
    redirect('/admin/users?' . http_build_query(['q' => $t['email']]));
}
if (is_post()) {
    $id = (int)post('id');
    if ($id === (int)$user['id']) {
        flash('You cannot deactivate your own account.', 'error');
    } elseif ($u = row('update users set is_active = not is_active where id = ? returning full_name, is_active', [$id])) {
        $on = truthy($u['is_active']);
        audit($on ? 'Activated user' : 'Deactivated user', "#$id {$u['full_name']}");
        flash($u['full_name'] . ($on ? ' activated.' : ' deactivated.'));
    }
    redirect(safe_back(post('back'), '/admin/users'));
}
$where = ['true'];
$params = [];
if (get('q') !== '') { $where[] = '(u.full_name ilike :q or u.email ilike :q)'; $params['q'] = '%' . get('q') . '%'; }
if (isset(LEVELS[get('level')])) { $where[] = 'u.level = :level'; $params['level'] = get('level'); }
if (in_array(get('status'), ['active', 'inactive'], true)) $where[] = get('status') === 'active' ? 'u.is_active' : 'not u.is_active';
if (in_array(get('role'), ['examinee', 'admin'], true)) { $where[] = 'u.role = :role'; $params['role'] = get('role'); }
foreach (['province', 'city'] as $k) if (get($k) !== '') { $where[] = "u.$k = :$k"; $params[$k] = get($k); }
$w = implode(' and ', $where);
$per = 25;
$page = page_num();
$total = (int)val("select count(*) from users u where $w", $params);
$list = rows("select u.*, (select count(*) from attempts a where a.user_id = u.id and a.submitted_at is not null) as attempts
    from users u where $w order by u.created_at desc limit $per offset " . (($page - 1) * $per), $params);
$back = $_SERVER['REQUEST_URI'] ?? '/admin/users';
$manage = get('manage') !== '' ? row('select * from users where id = ?', [(int)get('manage')]) : null;
$closeUrl = '/admin/users' . (($qs = http_build_query(array_diff_key($_GET, ['manage' => 1]))) ? "?$qs" : '');
$paying = payment_on();
?>
<?= heading('users', 'Users', "$total accounts") ?>
<?php ob_start(); ?>
<form class="cover-search flow" data-autosubmit>
  <span class="search"><?= icon('search', 18) ?><input name="q" value="<?= e(get('q')) ?>" placeholder="Name or email" aria-label="Search users"></span>
  <button class="button button-yellow" aria-label="Search"><?= icon('search', 20) ?><span>Search</span></button>
  <select name="role" aria-label="Role"><option value="">All roles</option><option value="examinee" <?= get('role') === 'examinee' ? 'selected' : '' ?>>Examinee</option><option value="admin" <?= get('role') === 'admin' ? 'selected' : '' ?>>Admin</option></select>
  <select name="level" aria-label="Level"><option value="">All levels</option><?php foreach (LEVELS as $k => $n): ?><option value="<?= $k ?>" <?= get('level') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select>
  <select name="status" aria-label="Status"><option value="">Any status</option><option value="active" <?= get('status') === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= get('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select>
  <?php foreach (['province', 'city'] as $k) if (get($k) !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e(get($k)) ?>"><?php endif; ?>
  <?php if (get('city') !== '' || get('province') !== ''): ?><a class="chip" href="/admin/users" aria-label="Clear the place filter"><?= icon('map', 16) ?><?= e(implode(', ', array_filter([get('city'), get('province')]))) ?> ×</a><?php endif; ?>
</form>
<?php $filters = ob_get_clean(); ?>
<?= cover('violet', 'fox-wave', number_format($total) . ' account' . ($total === 1 ? '' : 's'), 'Find an examinee or an admin.', $filters) ?>
<section class="card">
<?php if (!$list): ?><?= empty_state('users', 'No users found.') ?>
<?php else: ?>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>User</th><th>Level</th><th>Location</th><th>Joined</th><th>Sets</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $u): $on = truthy($u['is_active']); ?>
      <tr><td data-label="User"><?= person($u['full_name'], $u['email'] . ($u['role'] === 'admin' ? ' · Admin' : '')) ?></td>
        <td data-label="Level"><?= e(LEVELS[$u['level']] ?? '—') ?></td>
        <td data-label="Location"><?php if ($u['city'] ?? null): ?><span><?= e($u['city']) ?><span class="cell-sub"><?= e($u['province']) ?></span></span><?php else: ?>—<?php endif; ?></td>
        <td data-label="Joined"><?= e(fmt_date($u['created_at'])) ?></td>
        <td data-label="Sets"><?= (int)$u['attempts'] ?></td>
        <td data-label="Status"><?= $on ? pill('Active', 'green') : pill('Inactive', 'red') ?><?= $paying && $u['role'] === 'examinee' ? ' ' . pill(...access_label($u)) : '' ?></td>
        <td data-label=""><div class="actions" style="flex-wrap:nowrap">
          <?php if ($u['role'] === 'examinee'): ?><a class="button button-secondary button-small" href="/admin/user?id=<?= (int)$u['id'] ?>" aria-label="View progress"><?= icon('chart', 18) ?><span class="phone-only">Progress</span></a><?php endif; ?>
          <?php if ((int)$u['id'] !== (int)$user['id']): ?>
          <a class="button button-secondary button-small" href="?<?= e(http_build_query(array_merge($_GET, ['manage' => $u['id']]))) ?>" aria-label="Change role"><?= icon('shield', 18) ?><span class="phone-only">Role</span></a>
          <form method="post" data-confirm="<?= $on ? 'Deactivate' : 'Activate' ?> <?= e($u['full_name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="button button-secondary button-small"><?= $on ? 'Deactivate' : 'Activate' ?></button></form>
          <?php endif; ?>
        </div></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= pager($total, $page, $per) ?>
<?php endif; ?>
</section>

<?php if ($manage): $isAdm = $manage['role'] === 'admin'; ?>
<a class="modal-backdrop" href="<?= e($closeUrl) ?>" aria-label="Close"></a>
<dialog open class="modal modal-small" aria-labelledby="role-title">
  <div class="modal-head"><h2 id="role-title"><?= $isAdm ? 'Remove admin' : 'Make admin' ?></h2><a class="icon-button" href="<?= e($closeUrl) ?>" aria-label="Close" style="color:var(--muted)">×</a></div>
  <p style="margin-bottom:16px"><strong style="color:var(--navy)"><?= e($manage['full_name']) ?></strong> · <?= e($manage['email']) ?><br>
    <?= $isAdm ? 'This person becomes an examinee and can no longer open the admin portal.' : 'An admin can see every user, change questions and settings, and make other admins.' ?></p>
  <?php if ((int)$manage['id'] === (int)$user['id']): ?><p>You cannot change your own role. Ask another admin.</p>
  <?php else: ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$manage['id'] ?>"><input type="hidden" name="role" value="<?= $isAdm ? 'examinee' : 'admin' ?>">
    <?= field('password', 'password', 'Your own password', 'lock', '', 'required autocomplete="current-password"') ?>
    <div class="actions" style="justify-content:flex-end"><a class="button button-secondary" href="<?= e($closeUrl) ?>">Cancel</a><button class="button <?= $isAdm ? 'button-danger' : '' ?>"><?= icon('shield') ?><?= $isAdm ? 'Remove admin' : 'Make admin' ?></button></div>
  </form>
  <?php endif; ?>
</dialog>
<?php endif; ?>
