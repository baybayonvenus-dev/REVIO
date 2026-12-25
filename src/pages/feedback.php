<?php
// Feedback and question reporting.
$title = 'Feedback';
$reasons = ['Wrong answer key', 'Unclear question', 'Typo or formatting', 'Explanation needs work', 'Suggestion', 'Other'];
$question = get('question_id') !== '' ? row('select id, stem from questions where id = ?', [(int)get('question_id')]) : null;
if (is_post()) {
    $reason = post('reason');
    $message = mb_substr(post('message'), 0, 2000);
    $qid = post('question_id') !== '' ? (int)post('question_id') : null;
    if (!in_array($reason, $reasons, true)) {
        flash('Choose a reason.', 'error');
    } else {
        if ($qid && !val('select 1 from questions where id = ?', [$qid])) $qid = null;
        q('insert into feedback (user_id, question_id, reason, message) values (?, ?, ?, ?)', [$user['id'], $qid, $reason, $message ?: null]);
        flash('Thank you! An administrator will review it.');
    }
    redirect('/feedback');
}
$mine = rows('select f.*, q.stem from feedback f left join questions q on q.id = f.question_id where f.user_id = ? order by f.created_at desc limit 30', [$user['id']]);
?>
<?= heading('flag', 'Feedback', 'Report a question or tell us how to improve') ?>
<?= cover('violet', 'fox-clipboard', 'Help us improve', 'Report a question or send a suggestion.') ?>
<div class="grid">
  <form method="post" class="card">
    <?= csrf_field() ?>
    <h2><?= icon('flag') ?><?= $question ? 'Report question' : 'Send feedback' ?></h2>
    <?php if ($question): ?><input type="hidden" name="question_id" value="<?= (int)$question['id'] ?>"><div class="explanation" style="margin:0 0 16px"><?= e(mb_strimwidth($question['stem'], 0, 200, '…')) ?></div><?php endif; ?>
    <label>Reason<select name="reason" required><?php foreach ($reasons as $rs): ?><option><?= e($rs) ?></option><?php endforeach; ?></select></label>
    <label>Details<textarea name="message" maxlength="2000" placeholder="What is wrong or unclear?"></textarea></label>
    <button class="button"><?= icon('check') ?>Send</button>
  </form>
  <section class="card">
    <h2><?= icon('list') ?>Your reports</h2>
    <?php if (!$mine): ?><?= empty_state('flag', 'Nothing sent yet.') ?>
    <?php else: ?><ul class="list"><?php foreach ($mine as $f): ?>
      <li><div><strong><?= e($f['reason']) ?></strong><span class="cell-sub"><?= e($f['stem'] ? mb_strimwidth($f['stem'], 0, 80, '…') : 'General feedback') ?></span>
        <?= $f['admin_note'] ? '<span class="cell-sub">Admin: ' . e($f['admin_note']) . '</span>' : '' ?></div>
        <?= pill(ucfirst($f['status']), ['open' => 'amber', 'resolved' => 'green', 'dismissed' => 'gray'][$f['status']]) ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
