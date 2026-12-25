<?php
// Examination record management: all completed attempts, filter, view, delete.
$title = 'Exam records';
if (is_post() && post('action') === 'delete') {
    $id = (int)post('id');
    if ($a = row('delete from attempts where id = ? returning kind, user_id', [$id])) {
        audit('Deleted exam record', "#$id " . kind_label($a['kind']) . " of user #{$a['user_id']}");
        flash('Record deleted.');
    }
    redirect(safe_back(post('back'), '/admin/attempts'));
}
$where = ['a.submitted_at is not null'];
$params = [];
if (get('q') !== '') { $where[] = '(u.full_name ilike :q or u.email ilike :q)'; $params['q'] = '%' . get('q') . '%'; }
if (in_array(get('kind'), ['diagnostic', 'practice', 'mock', 'adaptive', 'mistakes', 'bookmarks', 'logic', 'charts', 'assumptions'], true)) { $where[] = 'a.kind = :kind'; $params['kind'] = get('kind'); }
if (isset(LEVELS[get('level')])) { $where[] = 'a.level = :level'; $params['level'] = get('level'); }
$w = implode(' and ', $where);
$per = 25;
$page = page_num();
$total = (int)val("select count(*) from attempts a join users u on u.id = a.user_id where $w", $params);
$list = rows("select a.*, u.full_name, u.email from attempts a join users u on u.id = a.user_id where $w
    order by a.submitted_at desc limit $per offset " . (($page - 1) * $per), $params);
$back = $_SERVER['REQUEST_URI'] ?? '/admin/attempts';
?>
<?= heading('clock', 'Exam records', "$total completed attempts") ?>
<?php ob_start(); ?>
<form class="cover-search flow" data-autosubmit>
  <span class="search"><?= icon('search', 18) ?><input name="q" value="<?= e(get('q')) ?>" placeholder="Examinee name or email" aria-label="Search"></span>
  <button class="button button-yellow" aria-label="Search"><?= icon('search', 20) ?><span>Search</span></button>
  <select name="kind" aria-label="Type"><option value="">All types</option><?php foreach (['diagnostic', 'practice', 'mock', 'adaptive', 'mistakes', 'bookmarks', 'logic', 'charts', 'assumptions'] as $k): ?><option value="<?= $k ?>" <?= get('kind') === $k ? 'selected' : '' ?>><?= e(kind_label($k)) ?></option><?php endforeach; ?></select>
  <select name="level" aria-label="Level"><option value="">All levels</option><?php foreach (LEVELS as $k => $n): ?><option value="<?= $k ?>" <?= get('level') === $k ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select>
</form>
<?php $filters = ob_get_clean(); ?>
<?= cover('blue', 'fox-clock', number_format($total) . ' exam record' . ($total === 1 ? '' : 's'), 'Every set the examinees finished.', $filters . '<div class="actions"><a class="button button-glass" href="/admin/export?type=attempts">' . icon('download') . 'Export CSV</a></div>') ?>
<section class="card">
<?php if (!$list): ?><?= empty_state('clock', 'No records found.') ?>
<?php else: ?>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>Examinee</th><th>Type</th><th>Date</th><th>Score</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $a): ?>
      <tr><td data-label="Examinee"><?= person($a['full_name'], $a['email']) ?></td>
        <td data-label="Type"><?= e(kind_label($a['kind'])) ?><span class="cell-sub"><?= e(LEVELS[$a['level']] ?? '') ?></span></td>
        <td data-label="Date"><?= e(fmt_date($a['submitted_at'], 'M j, Y g:i A')) ?></td>
        <td data-label="Score"><?= (int)$a['score'] ?> / <?= (int)$a['total'] ?> · <?= number_format((float)$a['percent'], 1) ?>%</td>
        <td data-label=""><div class="actions" style="flex-wrap:nowrap">
          <a class="button button-secondary button-small" href="/result?id=<?= (int)$a['id'] ?>" aria-label="View"><?= icon('eye', 18) ?></a>
          <form method="post" data-confirm="Delete this exam record and its answers? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="button button-secondary button-small" aria-label="Delete"><?= icon('trash', 18) ?></button></form>
        </div></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= pager($total, $page, $per) ?>
<?php endif; ?>
</section>
