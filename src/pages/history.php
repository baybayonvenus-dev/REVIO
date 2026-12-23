<?php
// Examination history: summary and a timeline of every attempt.
$title = 'History';
$per = 15;
$page = page_num();
$kind = in_array(get('kind'), ['diagnostic', 'practice', 'mock', 'adaptive', 'mistakes', 'bookmarks', 'logic', 'charts', 'assumptions'], true) ? get('kind') : '';
$params = ['u' => $user['id']];
$where = 'a.user_id = :u' . ($kind ? ' and a.kind = :k' : '');
if ($kind) $params['k'] = $kind;
$sum = row("select count(*) as total, count(*) filter (where submitted_at is not null) as done,
    coalesce(round(avg(percent)), 0) as avg, coalesce(max(percent), 0) as best from attempts a where $where", $params);
$total = (int)$sum['total'];
$list = rows("select a.id, a.kind, a.started_at, a.submitted_at, a.score, a.total, a.percent, c.name as category
    from attempts a left join categories c on c.id = a.category_id where $where order by a.started_at desc limit $per offset " . (($page - 1) * $per), $params);
$r = rules();
$tone = fn(float $p) => $p >= $r['strong'] ? 'green' : ($p >= $r['weak'] ? 'amber' : 'red');
?>
<?= heading('clock', 'Examination History', "$total attempts") ?>
<div class="mini-stats">
  <div><?= tone_tile('clipboard', 'blue', 20) ?><span><strong><?= (int)$sum['done'] ?></strong><small>Finished</small></span></div>
  <div><?= tone_tile('chart', 'violet', 20) ?><span><strong><?= (int)$sum['avg'] ?>%</strong><small>Average</small></span></div>
  <div><?= tone_tile('award', 'amber', 20) ?><span><strong><?= number_format((float)$sum['best'], 0) ?>%</strong><small>Best</small></span></div>
  <div><?= tone_tile('clock', 'orange', 20) ?><span><strong><?= $total - (int)$sum['done'] ?></strong><small>Unfinished</small></span></div>
</div>
<nav class="chips filter-chips">
  <a class="chip <?= $kind === '' ? 'on' : '' ?>" href="/history">All</a>
  <?php foreach (['practice', 'mock', 'adaptive', 'diagnostic', 'mistakes', 'logic', 'charts', 'assumptions'] as $k): ?><a class="chip <?= $kind === $k ? 'on' : '' ?>" href="?kind=<?= $k ?>"><?= e(kind_label($k)) ?></a><?php endforeach; ?>
</nav>
<?php if (!$list): ?>
  <div class="card"><div class="empty"><?= mascot_img('fox-study', 110) ?><p>No attempts yet.</p><a class="button" href="/exams"><?= icon('play', 18) ?>Start practicing</a></div></div>
<?php else: ?>
<div class="history-list">
  <?php foreach ($list as $a): [$ic, $kt] = kind_style($a['kind']); $done = (bool)$a['submitted_at']; $p = (float)$a['percent']; ?>
    <a class="history-item" href="<?= $done ? '/result' : '/exam' ?>?id=<?= (int)$a['id'] ?>">
      <?= tone_tile($ic, $kt, 20) ?>
      <div class="history-main"><strong><?= e(kind_label($a['kind'])) ?><?= $a['category'] ? ' · ' . e($a['category']) : '' ?></strong><small><?= e(fmt_date($a['started_at'], 'M j, Y · g:i A')) ?></small></div>
      <?php if ($done): ?>
        <div class="history-score"><div class="bar"><span class="bar-<?= $tone($p) ?>" style="width:<?= max(3, (int)$p) ?>%"></span></div><small><?= (int)$a['score'] ?>/<?= (int)$a['total'] ?></small></div>
        <?= pill(number_format($p, 0) . '%', $tone($p)) ?>
      <?php else: ?>
        <div class="history-score"></div><?= pill('Unfinished', 'gray') ?>
      <?php endif; ?>
      <span class="history-go"><?= icon('arrow-right', 18) ?></span>
    </a>
  <?php endforeach; ?>
</div>
<?= pager($total, $page, $per) ?>
<?php endif; ?>
