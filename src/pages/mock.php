<?php
// Mock examination overview: instructions, configuration, coverage, rules, recent results, start/resume.
$title = 'Mock Examination';
$uid = (int)$user['id'];
$cfg = exam_config('mock', $user['level']);
$cats = level_categories($user['level']);
$spread = spread(array_column($cats, 'id'), (int)$cfg['question_count']);
$names = array_column($cats, 'name', 'id');
$open = row("select id from attempts where user_id = ? and kind = 'mock' and submitted_at is null order by started_at desc limit 1", [$uid]);
$results = rows("select id, score, total, percent, submitted_at from attempts where user_id = ? and kind = 'mock' and submitted_at is not null order by submitted_at desc limit 5", [$uid]);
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
$startForm = '<form method="post" action="/start" data-confirm="Start the timed mock exam now? The timer starts right away and cannot be paused.">' . csrf_field()
    . '<input type="hidden" name="kind" value="mock"><button class="button button-yellow button-block">' . icon('play') . 'Start Mock Exam</button></form>';
?>
<?= heading('monitor', 'Mock Examination', 'Simulate the actual Civil Service Examination with full coverage, time limits, and real exam conditions.') ?>
<div class="grid grid-3">
  <section class="card">
    <h2><?= icon('help') ?>Exam Instructions</h2>
    <ol class="steps">
      <li>This is a full-length timed exam that simulates the actual Civil Service Examination.</li>
      <li>Answer all items to the best of your ability. Blank items count as wrong.</li>
      <li>Once started, the timer runs continuously and submits for you at zero.</li>
      <li>Use a stable internet connection. Your answers are saved on this device as you go.</li>
      <li>Click "Start Mock Exam" when you are ready.</li>
    </ol>
  </section>
  <section class="card">
    <h2><?= icon('settings') ?>Exam Configuration</h2>
    <div class="kv">
      <div><span><?= icon('user', 18) ?>Level</span><strong><?= e(LEVELS[$user['level']]) ?></strong></div>
      <div><span><?= icon('layers', 18) ?>Exam type</span><strong>Mock (full coverage)</strong></div>
      <div><span><?= icon('grid', 18) ?>No. of items</span><strong><?= (int)$cfg['question_count'] ?> items</strong></div>
      <div><span><?= icon('clock', 18) ?>Time limit</span><strong><?= $mins ? intdiv($mins, 60) . ' h ' . ($mins % 60) . ' min' : 'No limit' ?></strong></div>
      <div><span><?= icon('target', 18) ?>Passing score</span><strong><?= (int)$cfg['passing_score'] ?>%</strong></div>
    </div>
    <p style="margin-top:12px"><?= pill('Follows the Civil Service exam format', 'green') ?></p>
  </section>
  <section class="status-card">
    <h2><?= icon('clock') ?>Your Exam Status</h2>
    <p style="opacity:.9">Ready to take the mock examination?</p>
    <div class="countdown" aria-label="Time limit">
      <div><strong><?= sprintf('%02d', intdiv($mins, 60)) ?></strong><span>Hours</span></div><strong>:</strong>
      <div><strong><?= sprintf('%02d', $mins % 60) ?></strong><span>Minutes</span></div><strong>:</strong>
      <div><strong>00</strong><span>Seconds</span></div>
    </div>
    <div class="stack" style="gap:8px">
      <?= $startForm ?>
      <?php if ($open): ?><a class="button button-secondary button-block" href="/exam?id=<?= (int)$open['id'] ?>"><?= icon('play') ?>Resume Exam</a><?php endif; ?>
    </div>
  </section>
</div>
<div class="grid grid-3">
  <section class="card">
    <h2><?= icon('layers') ?>Subject Coverage</h2>
    <div class="actions" style="gap:20px;flex-wrap:nowrap">
      <div class="ring donut" style="--p:100;background:conic-gradient(<?= e(implode(', ', $segments)) ?>)"><div><strong><?= (int)$cfg['question_count'] ?></strong><span>Items</span></div></div>
      <ul class="legend"><?php foreach ($spread as $cid => $n): ?><li><i style="background:<?= $colors[cat_style($names[$cid])[1]] ?>"></i><?= e($names[$cid]) ?> <small><?= $n ?></small></li><?php endforeach; ?></ul>
    </div>
  </section>
  <section class="card">
    <h2><?= icon('shield') ?>Exam Rules</h2>
    <ul class="checks">
      <?php foreach (['Follow the allotted time' . ($mins ? " ($mins minutes)" : '') . '.', 'Do not use calculators or outside references.', 'Avoid any form of communication or assistance.', 'Complete the exam in one sitting.', 'Treat it like the real exam to get an honest readiness score.'] as $rule): ?>
        <li><?= icon('check', 18) ?><?= e($rule) ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="card">
    <div class="card-head"><h2><?= icon('chart') ?>Recent Results</h2><a href="/history">View all</a></div>
    <?php if (!$results): ?><?= empty_state('chart', 'No mock exams yet. Take your first one!') ?>
    <?php else: ?><ul class="list"><?php foreach ($results as $m): ?>
      <li><div><strong style="color:var(--navy)"><?= (int)$m['score'] ?> / <?= (int)$m['total'] ?></strong><span class="cell-sub"><?= e(fmt_date($m['submitted_at'])) ?></span></div>
        <?= pill(number_format((float)$m['percent'], 0) . '%', (float)$m['percent'] >= (int)$cfg['passing_score'] ? 'green' : 'amber') ?><a class="button button-secondary button-small" href="/result?id=<?= (int)$m['id'] ?>">Review</a></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
<div class="card" style="margin-top:16px;padding:0;border:0;background:none;box-shadow:none"><?= mascot_card('You\'re ready! Take a full mock exam and see how far you\'ve come. Each mock brings you closer to your goal.', 'high_score') ?></div>
