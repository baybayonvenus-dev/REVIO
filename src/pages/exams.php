<?php
// Practice Tests hub: diagnostic, adaptive, mock, mistakes, category practice, recommendations.
$title = 'Practice Tests';
$uid = (int)$user['id'];
$r = rules();
$diag = exam_config('diagnostic', $user['level']);
$cats = level_categories($user['level']);
$specialCounts = implode(' union all ', array_map(fn($k) => "select '$k' as kind, count(*) as n from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
    where q.is_active and " . str_replace(':name', ":$k", special_filter($k, $user['level'])), array_keys(SPECIAL)));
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
    (select json_object_agg(kind, n) from ($specialCounts) k) as special,
    (select count(distinct attempt_id) from answers where user_id = :u) as sets,
    (select count(*) from answers where user_id = :u and is_correct) as correct,
    (select count(*) from answers where user_id = :u and not is_correct) as wrong_answers,
    (select coalesce(round(avg(percent)), 0) from attempts where user_id = :u and submitted_at is not null and kind <> 'diagnostic') as avg", ['u' => $uid] + SPECIAL);
$qCount = jsonv($d['q_count']);
$special = array_filter(jsonv($d['special']));   // only exams that have questions for this level
$art = fn(string $svg) => '<svg class="figure" viewBox="0 0 96 96" aria-hidden="true" stroke-linecap="round" stroke-linejoin="round">' . $svg . '</svg>';
$cards = [
    'logic' => ['3D Logic Test', 'Turn, fold, cut and count solids. 12 kinds of picture puzzles.', 'Extra practice. It does not change your exam readiness.',
        figure_svg(figure_draw(['t' => 'cubes', 'k' => 'b', 'c' => [[0, 0, 0], [1, 0, 0], [2, 0, 0], [0, 1, 0], [0, 0, 1], [0, 0, 2], [1, 0, 1, 'o'], [2, 1, 0, 'w']]]), 'Solid made of cubes')],
    'charts' => ['Chart Exam', 'Read bar, line and pie charts and tables.', 'Counts as Analytical Ability.',
        $art('<path d="M12 84h74" stroke="#8a97b8" stroke-width="3"/><path d="M18 82V58q0-4 4-4h6q4 0 4 4v24zM40 82V38q0-4 4-4h6q4 0 4 4v44zM62 82V48q0-4 4-4h6q4 0 4 4v34z" fill="#2a5fe0"/><path d="M25 38 47 18 69 28 86 12" fill="none" stroke="#eb6834" stroke-width="4"/><g fill="#eb6834" stroke="#fff" stroke-width="2"><circle cx="25" cy="38" r="5.5"/><circle cx="47" cy="18" r="5.5"/><circle cx="69" cy="28" r="5.5"/></g>')],
    'assumptions' => ['Assumptions and Conclusions', 'Find what an argument needs, what weakens it, and what must be true.', 'Counts as Analytical Ability.',
        $art('<path d="M16 12h42q8 0 8 8v20q0 8-8 8H36L22 60V48h-6q-8 0-8-8V20q0-8 8-8z" fill="#8db0ff" stroke="#16307d" stroke-width="2.5"/><path d="M20 26h34M20 36h22" stroke="#fff" stroke-width="5"/><circle cx="66" cy="66" r="22" fill="#1baf7a" stroke="#0c6b48" stroke-width="2.5"/><path d="m56 67 7 7 14-15" fill="none" stroke="#fff" stroke-width="5.5"/>')],
];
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
<?php if ($special): ?>
<section>
  <h2 class="section-title"><?= icon('star') ?>Special exams</h2>
  <div class="special-grid">
  <?php foreach ($special as $kind => $n): [$name, $text, $note, $art] = $cards[$kind]; ?>
    <form method="post" action="/start" class="card special-card">
      <?= csrf_field() ?><input type="hidden" name="kind" value="<?= $kind ?>">
      <div class="special-top"><?= $art ?><div><h3><?= e($name) ?></h3><p><?= e($text) ?></p></div></div>
      <small><?= e($note) ?></small>
      <div class="special-actions">
        <select name="count" aria-label="Items" class="mini-select"><?php foreach ([20, 50, 100] as $c): if ($c > 20 && $c > $n) continue; ?><option value="<?= $c ?>" <?= $c === ($kind === 'logic' ? LOGIC_ITEMS : 20) ? 'selected' : '' ?>><?= min($c, $n) ?> items</option><?php endforeach; ?></select>
        <button class="button"><?= icon('play', 18) ?>Start</button>
        <?php if ($kind === 'logic'): ?><a class="button button-secondary" href="/logic">Choose a type</a><?php endif; ?>
      </div>
    </form>
  <?php endforeach; ?>
  </div>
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
