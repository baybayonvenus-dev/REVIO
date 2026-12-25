<?php
// Payments sent by examinees. The admin compares each one with the GCash or Maya app, then approves or rejects it.
$title = 'Payments';
if (is_post()) {
    $id = (int)post('id');
    $new = post('status');
    $note = mb_substr(post('note'), 0, 300);
    $p = row("select p.*, u.full_name from payments p join users u on u.id = p.user_id where p.id = ? and p.status = 'pending'", [$id]);
    if ($p && in_array($new, ['approved', 'rejected'], true)) {
        review_payment($id, $new, $note, (int)$user['id']);
        audit(ucfirst($new) . ' payment', "#$id {$p['full_name']}, ₱{$p['amount']}, {$p['method']} {$p['reference']}");
        flash($new === 'approved' ? "Approved. {$p['full_name']} has {$p['days']} more days." : 'Payment rejected.');
    } else {
        flash('This payment was already checked.', 'error');
    }
    redirect(safe_back(post('back'), '/admin/payments'));
}
$status = in_array(get('status'), ['approved', 'rejected', 'all'], true) ? get('status') : 'pending';
$where = $status === 'all' ? 'true' : 'p.status = :s';
$params = $status === 'all' ? [] : ['s' => $status];
$per = 20;
$page = page_num();
$total = (int)val("select count(*) from payments p where $where", $params);
$list = rows("select p.*, u.full_name, u.email, a.full_name as reviewer from payments p join users u on u.id = p.user_id left join users a on a.id = p.reviewed_by
    where $where order by p.created_at desc limit $per offset " . (($page - 1) * $per), $params);
$income = (int)val("select coalesce(sum(amount), 0) from payments where status = 'approved'");
$back = $_SERVER['REQUEST_URI'] ?? '/admin/payments';
$names = ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
?>
<?= heading('wallet', 'Payments', '₱' . number_format($income) . ' approved in total') ?>
<?= cover('green', 'fox-coach', '₱' . number_format($income), 'Approved in total. Check each reference number before you approve it.') ?>
<?php if (!payment_on()): ?><section class="card pay-status"><?= tone_tile('wallet', 'blue', 22) ?><div><strong>Payment is off</strong><small>REVIO is free for everyone. Nobody is asked to pay until you turn it on.</small></div><a class="button button-secondary button-small" href="/admin/payment-setup">Payment setup</a></section><?php endif; ?>
<nav class="chips filter-chips" aria-label="Status"><?php foreach ($names as $k => $n): ?><a class="chip <?= $status === $k ? 'on' : '' ?>" href="?status=<?= $k ?>"><?= $n ?></a><?php endforeach; ?></nav>
<?php if (!$list): ?><section class="card"><?= empty_state('wallet', $status === 'pending' ? 'No payments are waiting.' : 'No payments here.') ?></section><?php endif; ?>
<?php foreach ($list as $p): ?>
<section class="card">
  <div class="question-meta"><?= pill($names[$p['status']], ['pending' => 'amber', 'approved' => 'green', 'rejected' => 'red'][$p['status']]) ?><small><?= e(fmt_date($p['created_at'], 'M j, Y g:i A')) ?></small></div>
  <div class="facts" style="margin-bottom:16px">
    <div><span>Examinee</span><strong><a href="/admin/user?id=<?= (int)$p['user_id'] ?>"><?= e($p['full_name']) ?></a></strong><small><?= e($p['email']) ?></small></div>
    <div><span><?= $p['method'] === 'maya' ? 'Maya' : 'GCash' ?> reference</span><strong><?= e($p['reference']) ?></strong></div>
    <div><span>Amount</span><strong>₱<?= number_format((int)$p['amount']) ?></strong><small><?= (int)$p['days'] ?> days</small></div>
  </div>
  <?php if ($p['status'] === 'pending'): ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
    <label>Note to examinee<input name="note" maxlength="300" placeholder="Optional, for example why it was rejected"></label>
    <div class="actions"><button class="button button-small" name="status" value="approved"><?= icon('check', 18) ?>Approve</button><button class="button button-secondary button-small" name="status" value="rejected"><?= icon('x-circle', 18) ?>Reject</button></div>
    <p style="margin-top:12px"><small>First check that this reference number and amount are in your <?= $p['method'] === 'maya' ? 'Maya' : 'GCash' ?> history.</small></p>
  </form>
  <?php else: ?><p><small>Checked by <?= e($p['reviewer'] ?? 'a removed admin') ?>, <?= e(fmt_date($p['reviewed_at'], 'M j, Y g:i A')) ?><?= $p['note'] ? '. Note: ' . e($p['note']) : '' ?></small></p><?php endif; ?>
</section>
<?php endforeach; ?>
<?= pager($total, $page, $per) ?>
