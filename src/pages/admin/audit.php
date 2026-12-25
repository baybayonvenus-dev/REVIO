<?php
// Audit logs: who changed what, and when.
$title = 'Audit logs';
$params = [];
$where = 'true';
if (get('q') !== '') {
    $where = '(l.action ilike :q or l.details ilike :q or u.full_name ilike :q)';
    $params['q'] = '%' . get('q') . '%';
}
$per = 30;
$page = page_num();
$total = (int)val("select count(*) from audit_logs l left join users u on u.id = l.admin_id where $where", $params);
$list = rows("select l.*, u.full_name from audit_logs l left join users u on u.id = l.admin_id where $where
    order by l.created_at desc limit $per offset " . (($page - 1) * $per), $params);
?>
<?= heading('list', 'Audit logs', "$total events") ?>
<?php ob_start(); ?>
<form class="cover-search flow" data-autosubmit><span class="search"><?= icon('search', 18) ?><input name="q" value="<?= e(get('q')) ?>" placeholder="Action, details, or admin" aria-label="Search logs"></span>
  <button class="button button-yellow" aria-label="Search"><?= icon('search', 20) ?><span>Search</span></button></form>
<?php $filters = ob_get_clean(); ?>
<?= cover('navy', 'fox-clipboard', number_format($total) . ' event' . ($total === 1 ? '' : 's'), 'What every admin did, newest first.', $filters) ?>
<section class="card">
<?php if (!$list): ?><?= empty_state('list', 'No events found.') ?>
<?php else: ?>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Details</th></tr></thead>
    <tbody><?php foreach ($list as $l): ?>
      <tr><td data-label="When"><?= e(fmt_date($l['created_at'], 'M j, Y g:i A')) ?></td><td data-label="Admin"><?= e($l['full_name'] ?? 'System') ?></td>
        <td data-label="Action"><strong><?= e($l['action']) ?></strong></td><td data-label="Details"><span class="truncate"><?= e($l['details'] ?? '') ?></span></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= pager($total, $page, $per) ?>
<?php endif; ?>
</section>
