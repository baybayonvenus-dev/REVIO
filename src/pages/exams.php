<?php
// Practice Tests hub: diagnostic, adaptive, mock, mistakes, category practice, recommendations.
$title = 'Practice Tests';
$uid = (int)$user['id'];
$r = rules();
$diag = exam_config('diagnostic', $user['level']);
$cats = level_categories($user['level']);
// One round trip for the lists on this page (fast on slow networks and in HTTPS mode).
$d = row("select
    (select coalesce(json_object_agg(category_id, n), '{}') from (select t.category_id, count(*) as n from questions q
        join topics t on t.id = q.topic_id where q.is_active group by t.category_id) qc) as q_count,
    (select count(*) from (select distinct on (a.question_id) a.is_correct from answers a join questions q on q.id = a.question_id
        where a.user_id = :u and q.is_active order by a.question_id, a.answered_at desc, a.id desc) w where not w.is_correct) as wrong,
    exists(select 1 from attempts where user_id = :u and kind = 'diagnostic' and submitted_at is not null) as has_diag,
    (select coalesce(json_agg(o), '[]') from (select id, kind, started_at from attempts where user_id = :u and submitted_at is null
        order by started_at desc limit 3) o) as open,
    (select coalesce(json_agg(x), '[]') from (select a.id, a.kind, a.percent, a.total, a.submitted_at, c.name as category from attempts a
        left join categories c on c.id = a.category_id where a.user_id = :u and a.submitted_at is not null order by a.submitted_at desc limit 4) x) as recent,
    (select count(*) from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id where q.is_active and c.name = :logic) as logic,
    (select count(distinct attempt_id) from answers where user_id = :u) as sets,
    (select count(*) from answers where user_id = :u and is_correct) as correct,
    (select count(*) from answers where user_id = :u and not is_correct) as wrong_answers,
    (select coalesce(round(avg(percent)), 0) from attempts where user_id = :u and submitted_at is not null and kind <> 'diagnostic') as avg", ['u' => $uid, 'logic' => LOGIC_CATEGORY]);
$qCount = jsonv($d['q_count']);
$mastery = category_rollup(topic_mastery($uid, $user['level']));
$wrong = (int)$d['wrong'];
$hasDiag = truthy($d['has_diag']);
$open = jsonv($d['open']);
$recent = jsonv($d['recent']);
$stats = ['sets' => (int)$d['sets'], 'correct' => (int)$d['correct'], 'wrong' => (int)$d['wrong_answers']];
$avg = (int)$d['avg'];
$recommend = array_filter($mastery, fn($c) => $c['pct'] === null || $c['pct'] < $r['strong']);
uasort($recommend, fn($a, $b) => ($a['pct'] ?? -1) <=> ($b['pct'] ?? -1));
$recommend = array_slice($recommend, 0, 3, true);
$scoreTone = fn(float $p) => $p >= $r['strong'] ? 'green' : ($p >= $r['weak'] ? 'amber' : 'red');
$tileForm = fn(string $kind, string $class, string $ic, string $label, string $sub, string $confirm = '') => '<form method="post" action="/start" class="tile-form"'
    . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="kind" value="' . $kind . '"><button class="tile ' . $class . '">'
    . icon($ic, 30) . e($label) . '<small>' . e($sub) . '</small></button></form>';
?>
<?= heading('target', 'Practice Tests', 'Practice by subject or let REVIO pick for you.') ?>
<div class="tiles">
  <?= $tileForm('diagnostic', 'tile-violet', 'target', $hasDiag ? 'Diagnostic' : 'Start Diagnostic', $diag['question_count'] . ' items') ?>
  <?= $tileForm('adaptive', 'tile-orange', 'cpu', 'Adaptive Set', setting_int('adaptive_size', 20) . ' items for you') ?>
  <a class="tile tile-amber" href="/mock"><?= icon('clock', 30) ?>Mock Exam<small>Full &amp; timed</small></a>
  <?= $wrong ? $tileForm('mistakes', 'tile-red', 'x-circle', 'Fix Mistakes', "$wrong to retry") : '<a class="tile tile-red" href="/mistakes">' . icon('x-circle', 30) . 'Mistakes<small>None yet</small></a>' ?>
</div>
<?php if ($d['logic'] > 0): ?>
<section class="card logic-card">
  <?= figure_svg(figure_draw(['t' => 'cubes', 'k' => 'b', 'c' => [[0, 0, 0], [1, 0, 0], [2, 0, 0], [0, 1, 0], [0, 0, 1], [0, 0, 2], [1, 0, 1, 'o'], [2, 1, 0, 'w']]]), 'Solid made of cubes') ?>
  <div><h2>3D Logic Test</h2><p>Turning solids, cube nets, dice, views and patterns. New random questions each time.</p><small>Extra practice. It does not change your exam readiness.</small></div>
  <form method="post" action="/start"><?= csrf_field() ?><input type="hidden" name="kind" value="logic"><button class="button button-lg"><?= icon('play', 20) ?>Start <?= min(LOGIC_ITEMS, (int)$d['logic']) ?> items</button></form>
</section>
<?php endif; ?>
<?php if ($open): [$ic, $tone] = kind_style($open[0]['kind']); ?>
<div class="resume-bar">
  <?= tone_tile($ic, $tone, 18) ?>
  <div><strong>Unfinished <?= e(strtolower(kind_label($open[0]['kind']))) ?></strong><small><?= e(ago($open[0]['started_at'])) ?><?= count($open) > 1 ? ' · +' . (count($open) - 1) . ' more' : '' ?></small></div>
  <a class="button button-small" href="/exam?id=<?= (int)$open[0]['id'] ?>"><?= icon('play', 16) ?>Continue</a>
</div>
<?php endif; ?>
<div class="grid grid-wide">
  <div class="stack">
    <form method="post" action="/start" class="card">
      <?= csrf_field() ?><input type="hidden" name="kind" value="practice">
      <div class="card-head"><h2><?= icon('layers') ?>By subject</h2>
        <select name="count" aria-label="Items" class="mini-select"><option value="10">10 items</option><option value="20" selected>20 items</option><option value="30">30 items</option><option value="50">50 items</option></select></div>
      <div class="chips" role="radiogroup" aria-label="Difficulty" style="margin-bottom:16px">
        <?php foreach (['' => ['All', ''], 'easy' => ['Easy', 'dot-green'], 'moderate' => ['Medium', 'dot-amber'], 'difficult' => ['Hard', 'dot-red']] as $v => [$lbl, $dot]): ?>
          <label class="chip"><input type="radio" name="difficulty" value="<?= $v ?>" <?= $v === '' ? 'checked' : '' ?>><?php if ($dot): ?><i class="<?= $dot ?>"></i><?php endif; ?><?= e($lbl) ?></label>
        <?php endforeach; ?>
      </div>
      <div class="subject-grid">
      <?php foreach ($cats as $c): [$ic, $tone] = cat_style($c['name']); $m = $mastery[$c['id']]['pct'] ?? null; ?>
        <button class="subject-card" name="category_id" value="<?= (int)$c['id'] ?>">
          <?= tone_tile($ic, $tone) ?>
          <span class="subject-name"><?= e($c['name']) ?></span>
          <span class="bar"><span class="bar-<?= $m === null ? 'blue' : $scoreTone($m) ?>" style="width:<?= $m === null ? 0 : max(3, (int)$m) ?>%"></span></span>
          <span class="subject-meta"><b><?= (int)($qCount[$c['id']] ?? 0) ?> questions</b><span><?= icon('play', 16) ?>Start</span></span>
        </button>
      <?php endforeach; ?>
      </div>
    </form>
    <form method="post" action="/start" class="card">
      <?= csrf_field() ?><input type="hidden" name="kind" value="practice">
      <div class="card-head"><h2><?= icon('layers') ?>Random mixed practice</h2>
        <select name="count" aria-label="Mixed practice question count" class="mini-select"><option value="10">10 items</option><option value="20" selected>20 items</option><option value="30">30 items</option><option value="50">50 items</option></select></div>
      <p style="margin-bottom:16px">A fresh random selection across your exam subjects. Review the answer and explanation after submitting.</p>
      <button class="button"><?= icon('play') ?>Start random practice</button>
    </form>
    <?php if ($recommend): ?>
    <section class="card focus-card">
      <h2><?= icon('target') ?>Focus next</h2>
      <div class="focus-list"><?php foreach ($recommend as $cid => $c): [$ic, $tone] = cat_style($c['name']); ?>
        <form method="post" action="/start" class="focus-item">
          <?= csrf_field() ?><input type="hidden" name="kind" value="practice"><input type="hidden" name="category_id" value="<?= (int)$cid ?>"><input type="hidden" name="count" value="20">
          <?= tone_tile($ic, $tone, 20) ?>
          <div><strong><?= e($c['name']) ?></strong><?= $c['pct'] === null ? pill('New', 'blue') : pill(number_format($c['pct'], 0) . '%', $c['pct'] < $r['weak'] ? 'red' : 'amber') ?></div>
          <button class="button button-small" aria-label="Practice <?= e($c['name']) ?>"><?= icon('play', 16) ?>Go</button>
        </form>
      <?php endforeach; ?></div>
    </section>
    <?php endif; ?>
  </div>
  <div class="stack">
    <section class="card overview-card">
      <?= ring($avg, 'Average', 'amber', 120) ?>
      <div class="overview-stats">
        <div><strong><?= (int)$stats['sets'] ?></strong><span>Sets</span></div>
        <div class="ok"><strong><?= (int)$stats['correct'] ?></strong><span>Correct</span></div>
        <div class="bad"><strong><?= (int)$stats['wrong'] ?></strong><span>Wrong</span></div>
      </div>
    </section>
    <section class="card">
      <div class="card-head"><h2><?= icon('chart') ?>Recent</h2><?php if ($recent): ?><a href="/history">All</a><?php endif; ?></div>
      <?php if (!$recent): ?><div class="empty" style="padding:8px"><?= mascot_img('fox-study', 80) ?><p>No scores yet.</p></div>
      <?php else: ?><ul class="list"><?php foreach ($recent as $a): [$ic, $tone] = kind_style($a['kind']); ?>
        <li><?= tone_tile($ic, $tone, 18) ?><div><a href="/result?id=<?= (int)$a['id'] ?>" style="color:var(--navy)"><?= e($a['category'] ?? kind_label($a['kind'])) ?></a><span class="cell-sub"><?= e(fmt_date($a['submitted_at'], 'M j')) ?></span></div><?= pill(number_format((float)$a['percent'], 0) . '%', $scoreTone((float)$a['percent'])) ?></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <?= mascot_card('Weak subjects first. Small sets, every day!', 'streak') ?>
  </div>
</div>
