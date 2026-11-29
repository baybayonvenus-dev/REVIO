<?php
// Examination history: every attempt with date, score, and result link.
$title = 'History';
$per = 20;
$page = page_num();
$total = (int)val('select count(*) from attempts where user_id = ?', [$user['id']]);
$list = rows('select id, kind, started_at, submitted_at, score, total, percent from attempts where user_id = ? order by started_at desc limit ? offset ?', [$user['id'], $per, ($page - 1) * $per]);
$r = rules();
?>
<?= heading('clock', 'Examination history', "$total attempts") ?>
<section class="card">
<?php if (!$list): ?><?= empty_state('clock', 'No attempts yet.', '<a class="button" href="/exams">Start practicing</a>') ?>
<?php else: ?>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>Activity</th><th>Date</th><th>Score</th><th>Result</th><th></th></tr></thead>
    <tbody><?php foreach ($list as $a): $p = (float)$a['percent']; ?>
      <tr><td data-label="Activity"><strong><?= e(kind_label($a['kind'])) ?></strong></td>
        <td data-label="Date"><?= e(fmt_date($a['started_at'], 'M j, Y g:i A')) ?></td>
        <td data-label="Score"><?= $a['submitted_at'] ? (int)$a['score'] . ' / ' . (int)$a['total'] : '—' ?></td>
        <td data-label="Result"><?= $a['submitted_at'] ? pill(number_format($p, 1) . '%', $p >= $r['strong'] ? 'green' : ($p >= $r['weak'] ? 'amber' : 'red')) : pill('Unfinished', 'gray') ?></td>
        <td data-label=""><a class="button button-secondary button-small" href="<?= $a['submitted_at'] ? '/result' : '/exam' ?>?id=<?= (int)$a['id'] ?>"><?= $a['submitted_at'] ? 'Review' : 'Continue' ?></a></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= pager($total, $page, $per) ?>
<?php endif; ?>
</section>
