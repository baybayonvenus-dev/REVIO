<?php
// User management: search, filter, activate, deactivate.
$title = 'Users';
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
$w = implode(' and ', $where);
$per = 25;
$page = page_num();
$total = (int)val("select count(*) from users u where $w", $params);
$list = rows("select u.*, (select count(*) from attempts a where a.user_id = u.id and a.submitted_at is not null) as attempts
    from users u where $w order by u.created_at desc limit $per offset " . (($page - 1) * $per), $params);
$back = $_SERVER['REQUEST_URI'] ?? '/admin/users';
?>
<?= heading('users', 'Users', "$total accounts") ?>
<form class="toolbar">
  <div class="search"><?= icon('search', 18) ?><input name="q" value="<?= e(get('q')) ?>" placeholder="Name or email" aria-label="Search users"></div>
  <select name="role" aria-label="Role"><option value="">All roles</option><option value="examinee" <?= get('role') === 'examinee' ? 'selected' : '' ?>>Examinee</option><option value="admin" <?= get('role') === 'admin' ? 'selected' : '' ?>>Admin</option></select>
  <select name="level" aria-label="Level"><option value="">All levels</option><?php foreach (LEVELS as $k => $n): ?><option value="<?= $k ?>" <?= get('level') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select>
  <select name="status" aria-label="Status"><option value="">Any status</option><option value="active" <?= get('status') === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= get('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select>
  <button class="button button-secondary">Filter</button>
</form>
<section class="card">
<?php if (!$list): ?><?= empty_state('users', 'No users found.') ?>
<?php else: ?>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>User</th><th>Level</th><th>Joined</th><th>Sets</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $u): $on = truthy($u['is_active']); ?>
      <tr><td data-label="User"><strong><?= e($u['full_name']) ?></strong><span class="cell-sub"><?= e($u['email']) ?><?= $u['role'] === 'admin' ? ' · Admin' : '' ?></span></td>
        <td data-label="Level"><?= e(LEVELS[$u['level']] ?? '—') ?></td>
        <td data-label="Joined"><?= e(fmt_date($u['created_at'])) ?></td>
        <td data-label="Sets"><?= (int)$u['attempts'] ?></td>
        <td data-label="Status"><?= $on ? pill('Active', 'green') : pill('Inactive', 'red') ?></td>
        <td data-label=""><div class="actions" style="flex-wrap:nowrap">
          <?php if ($u['role'] === 'examinee'): ?><a class="button button-secondary button-small" href="/admin/user?id=<?= (int)$u['id'] ?>" aria-label="View progress"><?= icon('chart', 18) ?></a><?php endif; ?>
          <?php if ((int)$u['id'] !== (int)$user['id']): ?>
          <form method="post" data-confirm="<?= $on ? 'Deactivate' : 'Activate' ?> <?= e($u['full_name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="button button-secondary button-small"><?= $on ? 'Deactivate' : 'Activate' ?></button></form>
          <?php endif; ?>
        </div></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= pager($total, $page, $per) ?>
<?php endif; ?>
</section>
