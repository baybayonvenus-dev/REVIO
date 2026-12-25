<?php
// Feedback management: review reports, reply with a note, resolve or dismiss.
$title = 'Feedback';
if (is_post()) {
    $id = (int)post('id');
    $status = post('status');
    if (in_array($status, ['open', 'resolved', 'dismissed'], true)) {
        q('update feedback set status = ?, admin_note = ? where id = ?', [$status, mb_substr(post('admin_note'), 0, 1000) ?: null, $id]);
        audit('Updated feedback', "#$id → $status");
        flash('Feedback updated.');
    }
    redirect(safe_back(post('back'), '/admin/feedback'));
}
$status = in_array(get('status', 'open'), ['open', 'resolved', 'dismissed', 'all'], true) ? get('status', 'open') : 'open';
$params = $status === 'all' ? [] : ['s' => $status];
$per = 20;
$page = page_num();
$total = (int)val('select count(*) from feedback f' . ($status === 'all' ? '' : ' where f.status = :s'), $params);
$list = rows('select f.*, u.full_name, q.stem from feedback f join users u on u.id = f.user_id left join questions q on q.id = f.question_id'
    . ($status === 'all' ? '' : ' where f.status = :s') . " order by f.created_at desc limit $per offset " . (($page - 1) * $per), $params);
$back = $_SERVER['REQUEST_URI'] ?? '/admin/feedback';
?>
<?= heading('flag', 'Feedback', "$total " . ($status === 'all' ? '' : $status . ' ') . 'reports') ?>
<?= cover('red', 'fox-clipboard', $status === 'open' ? ($total ? "$total to answer" : 'All answered') : "$total report" . ($total === 1 ? '' : 's'), 'Reports and suggestions from examinees.') ?>
<nav class="chips filter-chips" aria-label="Status"><?php foreach (['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'All'] as $k => $n): ?><a class="chip <?= $status === $k ? 'on' : '' ?>" href="?status=<?= $k ?>"><?= $n ?></a><?php endforeach; ?></nav>
<?php if (!$list): ?><div class="card"><?= empty_state('flag', 'No reports here.') ?></div><?php endif; ?>
<?php foreach ($list as $f): ?>
<section class="card">
  <div class="question-meta"><?= pill(ucfirst($f['status']), ['open' => 'amber', 'resolved' => 'green', 'dismissed' => 'gray'][$f['status']]) ?><?= pill($f['reason'], 'violet') ?><small><?= e($f['full_name']) ?> · <?= e(fmt_date($f['created_at'], 'M j, Y g:i A')) ?></small></div>
  <?php if ($f['question_id']): ?><p style="margin-bottom:8px"><strong>Question #<?= (int)$f['question_id'] ?>:</strong> <?= e(mb_strimwidth((string)$f['stem'], 0, 200, '…')) ?> <a href="/admin/questions?edit=<?= (int)$f['question_id'] ?>">Edit question</a></p><?php endif; ?>
  <?php if ($f['message']): ?><div class="explanation" style="margin:0 0 16px"><?= e($f['message']) ?></div><?php endif; ?>
  <form method="post" class="form-grid">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
    <label>Note to examinee<input name="admin_note" value="<?= e($f['admin_note'] ?? '') ?>" maxlength="1000" placeholder="Optional"></label>
    <label>Status<select name="status"><?php foreach (['open', 'resolved', 'dismissed'] as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></label>
    <div class="full"><button class="button button-small"><?= icon('check', 18) ?>Save</button></div>
  </form>
</section>
<?php endforeach; ?>
<?= pager($total, $page, $per) ?>
