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
    (select count(distinct attempt_id) from answers where user_id = :u) as sets,
    (select count(*) from answers where user_id = :u and is_correct) as correct,
    (select count(*) from answers where user_id = :u and not is_correct) as wrong_answers,
    (select coalesce(round(avg(percent)), 0) from attempts where user_id = :u and submitted_at is not null and kind <> 'diagnostic') as avg", ['u' => $uid]);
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
<?= heading('target', 'Practice Tests', 'Category-based practice to strengthen your skills and improve your exam readiness.') ?>
<div class="tiles" style="margin-bottom:16px">
  <?= $tileForm('diagnostic', 'tile-violet', 'target', $hasDiag ? 'Retake Diagnostic' : 'Diagnostic Test', $diag['question_count'] . ' items · ' . ($hasDiag ? 'taken' : 'start here')) ?>
  <?= $tileForm('adaptive', 'tile-orange', 'cpu', 'Adaptive Set', setting_int('adaptive_size', 20) . ' items picked for you') ?>
  <a class="tile tile-amber" href="/mock"><?= icon('clock', 30) ?>Mock Examination<small>Full timed exam</small></a>
  <?= $wrong ? $tileForm('mistakes', 'tile-red', 'x-circle', 'Fix My Mistakes', "$wrong questions to retry") : '<a class="tile tile-red" href="/mistakes">' . icon('x-circle', 30) . 'Mistake Review<small>No mistakes yet</small></a>' ?>
</div>
<?php if ($open): ?>
<section class="card" style="margin-bottom:16px"><div class="card-head"><h2><?= icon('clock') ?>Unfinished</h2></div><ul class="list">
<?php foreach ($open as $a): [$ic, $tone] = kind_style($a['kind']); ?><li><?= tone_tile($ic, $tone, 18) ?><div><strong style="color:var(--navy)"><?= e(kind_label($a['kind'])) ?></strong><span class="cell-sub">Started <?= e(ago($a['started_at'])) ?></span></div><a class="button button-small" href="/exam?id=<?= (int)$a['id'] ?>">Continue</a></li><?php endforeach; ?>
</ul></section>
<?php endif; ?>
<div class="grid grid-wide">
  <div class="stack">
    <form method="post" action="/start" class="card">
      <?= csrf_field() ?><input type="hidden" name="kind" value="practice">
      <div class="card-head"><h2><?= icon('layers') ?>Practice Test Categories</h2><small><?= count($cats) ?> categories · <?= array_sum(array_map(fn($c) => (int)($qCount[$c['id']] ?? 0), $cats)) ?> questions</small></div>
      <div class="toolbar">
        <div class="chips" role="radiogroup" aria-label="Difficulty"><strong style="color:var(--navy);font-size:14px">Difficulty:</strong>
          <?php foreach (['' => ['All levels', ''], 'easy' => ['Easy', 'dot-green'], 'moderate' => ['Moderate', 'dot-amber'], 'difficult' => ['Challenging', 'dot-red']] as $v => [$lbl, $dot]): ?>
            <label class="chip"><input type="radio" name="difficulty" value="<?= $v ?>" <?= $v === '' ? 'checked' : '' ?>><i class="<?= $dot ?>"></i><?= e($lbl) ?></label>
          <?php endforeach; ?>
        </div>
        <span style="flex:1"></span>
        <select name="count" aria-label="Items"><option value="10">10 items</option><option value="20" selected>20 items</option><option value="30">30 items</option><option value="50">50 items</option></select>
      </div>
      <div class="grid grid-3">
      <?php foreach ($cats as $c): [$ic, $tone] = cat_style($c['name']); $m = $mastery[$c['id']]['pct'] ?? null; ?>
        <div class="practice-card">
          <header><?= tone_tile($ic, $tone) ?><div><strong><?= e($c['name']) ?></strong><small><?= (int)($qCount[$c['id']] ?? 0) ?> questions</small></div></header>
          <small><?= icon('chart', 16) ?> Mastery: <strong style="color:var(--<?= $m === null ? 'muted' : $scoreTone($m) ?>)"><?= $m === null ? 'New' : number_format($m, 0) . '%' ?></strong></small>
          <button class="button button-small button-block" name="category_id" value="<?= (int)$c['id'] ?>"><?= icon('play', 18) ?>Start Practice</button>
        </div>
      <?php endforeach; ?>
      </div>
    </form>
    <section class="card" style="background:linear-gradient(180deg,#fffaf0,#fff)">
      <h2><?= icon('target') ?>Recommended Practice for You</h2>
      <p style="margin:-8px 0 16px"><small>Based on your recent performance, focus on these areas.</small></p>
      <?php if (!$recommend): ?><?= empty_state('star', 'Every subject is strong. Try a mock exam!') ?>
      <?php else: ?><div class="grid grid-3"><?php foreach ($recommend as $cid => $c): [$ic, $tone] = cat_style($c['name']); ?>
        <form method="post" action="/start" class="practice-card">
          <?= csrf_field() ?><input type="hidden" name="kind" value="practice"><input type="hidden" name="category_id" value="<?= (int)$cid ?>"><input type="hidden" name="count" value="20">
          <header><?= tone_tile($ic, $tone) ?><div><strong><?= e($c['name']) ?></strong><?= $c['pct'] === null ? pill('Not started', 'blue') : ($c['pct'] < $r['weak'] ? pill('Weak area', 'red') : pill('Needs improvement', 'amber')) ?></div></header>
          <small><?= $c['pct'] === null ? 'No answers yet.' : 'Mastery ' . number_format($c['pct'], 0) . '% · +' . max(0, $r['strong'] - (int)$c['pct']) . '% to reach ' . $r['strong'] . '%' ?></small>
          <button class="button button-small button-block"><?= icon('play', 18) ?>Practice Now</button>
        </form>
      <?php endforeach; ?></div><?php endif; ?>
    </section>
  </div>
  <div class="stack">
    <?= mascot_card('Let\'s practice smarter! Focus on your weaker areas, answer more questions, and build your confidence for the Civil Service Examination.', 'streak') ?>
    <section class="card">
      <div class="card-head"><h2><?= icon('chart') ?>Recent Scores</h2><a href="/history">View history</a></div>
      <?php if (!$recent): ?><?= empty_state('chart', 'No scores yet.') ?>
      <?php else: ?><ul class="list"><?php foreach ($recent as $a): [$ic, $tone] = kind_style($a['kind']); ?>
        <li><?= tone_tile($ic, $tone, 18) ?><div><a href="/result?id=<?= (int)$a['id'] ?>" style="color:var(--navy)"><?= e($a['category'] ?? kind_label($a['kind'])) ?> (<?= (int)$a['total'] ?> Qs)</a><span class="cell-sub"><?= e(fmt_date($a['submitted_at'])) ?></span></div><?= pill(number_format((float)$a['percent'], 0) . '%', $scoreTone((float)$a['percent'])) ?></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="card">
      <h2><?= icon('award') ?>Your Practice Overview</h2>
      <div class="actions" style="gap:20px;flex-wrap:nowrap">
        <?= ring($avg, 'Average', 'amber', 128) ?>
        <ul class="list" style="flex:1">
          <li><?= icon('check', 18) ?><div><?= (int)$stats['sets'] ?> sets taken</div></li>
          <li><?= icon('help', 18) ?><div><?= array_sum(array_map('intval', $qCount)) ?> questions available</div></li>
          <li style="color:var(--green)"><?= icon('check', 18) ?><div><?= (int)$stats['correct'] ?> correct</div></li>
          <li style="color:var(--red)"><?= icon('x-circle', 18) ?><div><?= (int)$stats['wrong'] ?> incorrect</div></li>
        </ul>
      </div>
    </section>
  </div>
</div>
