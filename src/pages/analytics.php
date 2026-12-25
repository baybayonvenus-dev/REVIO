<?php
// Performance analytics: summary, subject cards, score trend chart, strong and focus topics, all topics.
$title = 'Analytics';
$uid = (int)$user['id'];
$r = rules();
$topics = topic_mastery($uid, $user['level']);
$cats = category_rollup($topics);
$s = row("select
    (select count(*) from answers where user_id = :u) as answers,
    (select count(*) from answers where user_id = :u and is_correct) as correct,
    (select count(*) from attempts where user_id = :u and submitted_at is not null) as sets,
    (select coalesce(json_agg(t order by t.submitted_at), '[]') from (select kind, percent, submitted_at from attempts
        where user_id = :u and submitted_at is not null order by submitted_at desc limit 12) t) as trend", ['u' => $uid]);
$answers = (int)$s['answers'];
$accuracy = $answers ? (int)round(100 * (int)$s['correct'] / $answers) : 0;
$trend = jsonv($s['trend']);
$known = array_values(array_filter($topics, fn($t) => $t['pct'] !== null));
usort($known, fn($a, $b) => $b['pct'] <=> $a['pct']);
$strong = array_slice($known, 0, 3);
$weak = array_slice(array_reverse($known), 0, 3);
$catKnown = array_filter($cats, fn($c) => $c['pct'] !== null);
uasort($catKnown, fn($a, $b) => $b['pct'] <=> $a['pct']);
$best = $catKnown ? reset($catKnown) : null;
$worst = $catKnown ? end($catKnown) : null;
$tone = fn(?float $p) => $p === null ? 'blue' : ($p >= $r['strong'] ? 'green' : ($p >= $r['weak'] ? 'amber' : 'red'));

// Score trend chart (SVG): points spread over 540 px, 0-100% mapped to 160 px.
$pts = [];
$n = count($trend);
foreach ($trend as $i => $t) {
    $pts[] = [$n > 1 ? 78 + $i * 422 / ($n - 1) : 280, 190 - (float)$t['percent'] * 1.6, $t];
}
$line = implode(' ', array_map(fn($p) => round($p[0], 1) . ',' . round($p[1], 1), $pts));
$area = $n > 1 ? 'M' . round($pts[0][0], 1) . ',190 L' . str_replace(' ', ' L', $line) . ' L' . round($pts[$n - 1][0], 1) . ',190 Z' : '';
?>
<?= heading('chart', 'Performance Analytics', "$answers answers recorded") ?>
<?= cover('blue', $accuracy >= $r['strong'] ? 'fox-cheer' : 'fox-coach', "$accuracy% accuracy", "$answers answers recorded", stat_row([['check', 'Correct', (int)$s['correct']], ['clipboard', 'Sets done', (int)$s['sets']],
    ['star', 'Best subject', $best['name'] ?? '—'], ['alert', 'Focus on', $worst && $worst !== $best ? $worst['name'] : '—']])) ?>

<section>
  <div class="dash-head"><h2>Subjects</h2><small>Last <?= setting_int('mastery_window', 20) ?> answers per topic</small></div>
  <div class="learns">
    <?php foreach ($cats as $c): ?><?= subject_card($c['name'], $c['pct'], (int)$c['answered'] . ' answer' . ((int)$c['answered'] === 1 ? '' : 's')) ?><?php endforeach; ?>
  </div>
</section>

<div class="grid">
<section class="card panel-dark hue-navy">
    <div class="card-head"><h2><?= icon('chart') ?>Score trend</h2><?php if ($n): ?><small>Last <?= $n ?> set<?= $n === 1 ? '' : 's' ?></small><?php endif; ?></div>
    <?php if ($n < 2): ?>
      <div class="trend-empty"><?= art('feat-analytics', '', 150) ?><div><h3>See your scores grow</h3><p>Finish <?= 2 - $n ?> more set<?= $n === 1 ? '' : 's' ?> to see your trend.</p><a class="button button-yellow" href="/exams"><?= icon('play', 18) ?>Start practice</a></div></div>
    <?php else: ?>
      <svg class="trend-chart" viewBox="0 0 600 215" role="img" aria-label="Scores of your last <?= $n ?> sets">
        <defs><linearGradient id="trend-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffc933" stop-opacity=".4"/><stop offset="1" stop-color="#ffc933" stop-opacity="0"/></linearGradient></defs>
        <?php foreach ([0, 50, 100] as $g): ?><line class="grid-line" x1="46" x2="590" y1="<?= 190 - $g * 1.6 ?>" y2="<?= 190 - $g * 1.6 ?>"/><text class="axis" x="38" y="<?= 195 - $g * 1.6 ?>" text-anchor="end"><?= $g ?></text><?php endforeach; ?>
        <line class="pass-line" x1="46" x2="516" y1="62" y2="62"/><text class="pass-label" x="600" y="68" text-anchor="end">Pass 80%</text>
        <path d="<?= $area ?>" fill="url(#trend-fill)"/>
        <polyline points="<?= $line ?>" class="trend-line"/>
        <?php foreach ($pts as $i => [$x, $y, $t]): $p = (float)$t['percent']; ?>
          <circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="6" class="dot dot-<?= $tone($p) ?>"><title><?= e(kind_label($t['kind']) . ' · ' . fmt_date($t['submitted_at'])) ?></title></circle>
          <?php if ($n <= 6 || ($n - 1 - $i) % 2 === 0): // every second label when there are many points ?><text x="<?= round($x, 1) ?>" y="<?= round($y + ($y < 40 || abs($y - 78) < 18 ? 30 : -14), 1) ?>" text-anchor="middle" class="pt-label"><?= number_format($p, 0) ?>%</text><?php endif; ?>
        <?php endforeach; ?>
      </svg>
    <?php endif; ?>
</section>
  <section class="card panel-dark hue-green">
    <h2><?= icon('star') ?>Strongest topics</h2>
    <?php if (!$strong): ?><div class="trend-empty"><?= art('feat-badges', '', 110) ?><p>Answer more questions to find your strengths.</p></div>
    <?php else: foreach ($strong as $i => $t): ?>
      <div class="topic-row"><span class="rank"><?= $i + 1 ?></span><div><strong><?= e($t['name']) ?></strong><small><?= e($t['category']) ?></small></div><b><?= number_format($t['pct'], 0) ?>%</b></div>
    <?php endforeach; endif; ?>
  </section>
</div>
  <section class="card panel-dark hue-red">
    <h2><?= icon('alert') ?>Focus topics</h2>
    <?php if (!$weak): ?><div class="trend-empty"><?= art('feat-diagnostic', '', 110) ?><p>Your weakest topics will show here, ready to practice.</p></div>
    <?php else: ?><div class="topic-rows"><?php foreach ($weak as $t): ?>
      <form method="post" action="/start" class="topic-row">
        <?= csrf_field() ?><input type="hidden" name="kind" value="practice"><input type="hidden" name="category_id" value="<?= (int)$t['category_id'] ?>"><input type="hidden" name="topic_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="count" value="10">
        <?= tone_tile(cat_style($t['category'])[0], 'red', 18) ?><div><strong><?= e($t['name']) ?></strong><small><?= e($t['category']) ?> · <?= number_format($t['pct'], 0) ?>%</small></div>
        <button class="button button-yellow button-small"><?= icon('play', 16) ?>Practice</button>
      </form>
    <?php endforeach; ?></div><?php endif; ?>
  </section>

<details class="card all-topics">
  <summary><h2><?= icon('list') ?>All topics <small>(<?= count($topics) ?>)</small></h2><?= icon('chevron', 20) ?></summary>
  <div class="topic-grid">
    <?php foreach ($topics as $t): $band = mastery_label($t['pct'], $r['weak'], $r['strong']); ?>
      <div class="topic-mini"><div><strong><?= e($t['name']) ?></strong><small><?= e($t['category']) ?></small></div>
        <div class="bar"><span class="bar-<?= $tone($t['pct']) ?>" style="width:<?= $t['pct'] === null ? 0 : max(3, (int)$t['pct']) ?>%"></span></div>
        <span class="topic-mini-foot"><?= pill($band, band_tone($band)) ?><b><?= $t['pct'] === null ? '—' : number_format($t['pct'], 0) . '%' ?></b></span></div>
    <?php endforeach; ?>
  </div>
</details>
