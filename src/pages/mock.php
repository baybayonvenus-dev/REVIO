<?php
// Mock examination overview: instructions, configuration, coverage, rules, recent results, start/resume.
$title = 'Mock Examination';
$uid = (int)$user['id'];
$cfg = exam_config('mock', $user['level']);
$cats = level_categories($user['level']);
$spread = spread(array_column($cats, 'id'), (int)$cfg['question_count']);
$names = array_column($cats, 'name', 'id');
$open = row("select id from attempts where user_id = ? and kind = 'mock' and level = ? and submitted_at is null order by started_at desc limit 1", [$uid, $user['level']]);
$results = rows("select id, score, total, percent, submitted_at from attempts where user_id = ? and kind = 'mock' and submitted_at is not null order by submitted_at desc limit 5", [$uid]);
$warnings = setting_int('exam_warnings', 2);
$mins = (int)($cfg['time_limit_minutes'] ?? 0);
$colors = ['blue' => '#1f5af0', 'amber' => '#f5a400', 'red' => '#e8394a', 'violet' => '#7048e8', 'green' => '#12a15e', 'orange' => '#f7761f'];
// Conic-gradient donut: one segment per category, sized by item count.
$segments = [];
$at = 0;
$total = max(1, array_sum($spread));
foreach ($spread as $cid => $n) {
    $color = $colors[cat_style($names[$cid])[1]];
    $end = $at + 100 * $n / $total;
    $segments[] = "$color {$at}% {$end}%";
    $at = $end;
}
$best = $results ? max(array_map(fn($m) => (float)$m['percent'], $results)) : null;
$startForm = '<form method="post" action="/start" data-confirm="Start now? The timer begins right away and cannot be paused.">' . csrf_field()
    . '<input type="hidden" name="kind" value="mock"><button class="button button-yellow button-lg">' . icon('play', 22) . 'Start Mock Exam</button></form>';
?>
<?= heading('monitor', 'Mock Examination', 'A full, timed practice exam.') ?>
<section class="mock-hero">
  <div class="mock-hero-copy">
    <h2>Ready for your mock exam?</h2>
    <div class="mock-chips">
      <span><?= icon('grid', 18) ?><?= (int)$cfg['question_count'] ?> items</span>
      <span><?= icon('clock', 18) ?><?= $mins ? intdiv($mins, 60) . 'h ' . ($mins % 60) . 'm' : 'No limit' ?></span>
      <span><?= icon('target', 18) ?>Pass <?= (int)$cfg['passing_score'] ?>%</span>
      <span><?= icon('user', 18) ?><?= e(LEVELS[$user['level']]) ?></span>
    </div>
    <div class="actions"><?= $startForm ?><?php if ($open): ?><a class="button button-secondary button-lg" href="/exam?id=<?= (int)$open['id'] ?>"><?= icon('play', 22) ?>Resume</a><?php endif; ?></div>
  </div>
  <div class="countdown" aria-label="Time limit">
    <div><strong><?= sprintf('%02d', intdiv($mins, 60)) ?></strong><span>Hours</span></div><strong>:</strong>
    <div><strong><?= sprintf('%02d', $mins % 60) ?></strong><span>Minutes</span></div><strong>:</strong>
    <div><strong>00</strong><span>Seconds</span></div>
  </div>
  <?= mascot_img('fox-coach', 200, 'mock-fox') ?>
</section>
<div class="grid grid-3">
  <section class="card">
    <h2><?= icon('shield') ?>Quick rules</h2>
    <ul class="rule-list">
      <li><?= tone_tile('clock', 'amber', 18) ?><span>Timer can't pause</span></li>
      <li><?= tone_tile('zap', 'orange', 18) ?><span>Auto-submits at 00:00</span></li>
      <li><?= tone_tile('x-circle', 'red', 18) ?><span>Blank = wrong</span></li>
      <li><?= tone_tile('lock', 'violet', 18) ?><span>Leaving the page: <?= $warnings ? "$warnings warning" . ($warnings === 1 ? '' : 's') . ', then a reset' : 'the exam resets' ?></span></li>
      <li><?= tone_tile('check', 'green', 18) ?><span>Answers saved as you go</span></li>
    </ul>
  </section>
  <section class="card">
    <h2><?= icon('layers') ?>Coverage</h2>
    <div class="actions" style="gap:20px">
      <div class="ring donut" style="--p:100;--s:132px;background:conic-gradient(<?= e(implode(', ', $segments)) ?>)"><div><strong><?= (int)$cfg['question_count'] ?></strong><span>Items</span></div></div>
      <ul class="legend" style="flex:1 1 140px"><?php foreach ($spread as $cid => $n): ?><li><i style="background:<?= $colors[cat_style($names[$cid])[1]] ?>"></i><?= e($names[$cid]) ?> <small><?= $n ?></small></li><?php endforeach; ?></ul>
    </div>
  </section>
  <section class="card">
    <div class="card-head"><h2><?= icon('chart') ?>Results</h2><?php if ($results): ?><a href="/history">View all</a><?php endif; ?></div>
    <?php if (!$results): ?>
      <div class="empty" style="padding:8px"><?= mascot_img('fox-study', 80) ?><p>No mock exams yet.</p></div>
    <?php else: ?>
      <div class="mock-best"><span>Best</span><strong><?= number_format($best, 0) ?>%</strong></div>
      <ul class="list"><?php foreach (array_slice($results, 0, 3) as $m): ?>
        <li><div><strong style="color:var(--navy)"><?= (int)$m['score'] ?>/<?= (int)$m['total'] ?></strong><span class="cell-sub"><?= e(fmt_date($m['submitted_at'], 'M j')) ?></span></div>
          <?= pill(number_format((float)$m['percent'], 0) . '%', (float)$m['percent'] >= (int)$cfg['passing_score'] ? 'green' : 'amber') ?><a class="icon-button" href="/result?id=<?= (int)$m['id'] ?>" aria-label="Review"><?= icon('arrow-right', 18) ?></a></li>
      <?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>
