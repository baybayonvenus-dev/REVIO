<?php
// Performance analytics: summary, subject rings, score trend chart, strong and focus topics, all topics.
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
    $pts[] = [$n > 1 ? 60 + $i * 510 / ($n - 1) : 315, 190 - (float)$t['percent'] * 1.6, $t];
}
$line = implode(' ', array_map(fn($p) => round($p[0], 1) . ',' . round($p[1], 1), $pts));
$area = $n > 1 ? 'M' . round($pts[0][0], 1) . ',190 L' . str_replace(' ', ' L', $line) . ' L' . round($pts[$n - 1][0], 1) . ',190 Z' : '';
?>
<?= heading('chart', 'Performance Analytics', "$answers answers recorded") ?>
<section class="stat-hero">
  <?= ring($accuracy, 'Accuracy', $tone((float)$accuracy), 128) ?>
  <div class="stat-hero-grid">
    <div><span><?= icon('check', 18) ?>Answers</span><strong><?= $answers ?></strong></div>
    <div><span><?= icon('clipboard', 18) ?>Sets done</span><strong><?= (int)$s['sets'] ?></strong></div>
    <div><span><?= icon('star', 18) ?>Best subject</span><strong class="sm"><?= $best ? e($best['name']) : '—' ?></strong></div>
    <div><span><?= icon('alert', 18) ?>Focus on</span><strong class="sm"><?= $worst && $worst !== $best ? e($worst['name']) : '—' ?></strong></div>
  </div>
  <?= mascot_img($accuracy >= $r['strong'] ? 'fox-cheer' : 'fox-coach', 150, 'stat-hero-fox') ?>
</section>

<div class="grid grid-wide">
  <section class="card">
    <div class="card-head"><h2><?= icon('layers') ?>Subjects</h2><small>Last <?= setting_int('mastery_window', 20) ?> answers per topic</small></div>
    <div class="subject-rings">
      <?php foreach ($cats as $c): [$ic, $ct] = cat_style($c['name']); $band = mastery_label($c['pct'], $r['weak'], $r['strong']); ?>
        <div class="subject-ring">
          <?= ring((int)round($c['pct'] ?? 0), $c['pct'] === null ? 'New' : $band, $tone($c['pct']), 104) ?>
          <strong><?= e($c['name']) ?></strong>
          <small><?= (int)$c['answered'] ?> answers</small>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card">
    <div class="card-head"><h2><?= icon('chart') ?>Score trend</h2><small>Last <?= $n ?> sets</small></div>
    <?php if ($n < 2): ?>
      <div class="empty" style="padding:8px"><?= mascot_img('fox-study', 90) ?><p>Finish <?= 2 - $n ?> more set<?= $n === 1 ? '' : 's' ?> to see your trend.</p></div>
    <?php else: ?>
      <svg class="trend-chart" viewBox="0 0 600 215" role="img" aria-label="Scores of your last <?= $n ?> sets">
        <defs><linearGradient id="trend-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1f5af0" stop-opacity=".35"/><stop offset="1" stop-color="#1f5af0" stop-opacity="0"/></linearGradient></defs>
        <?php foreach ([0, 50, 100] as $g): ?><line class="grid-line" x1="46" x2="590" y1="<?= 190 - $g * 1.6 ?>" y2="<?= 190 - $g * 1.6 ?>"/><text class="axis" x="38" y="<?= 195 - $g * 1.6 ?>" text-anchor="end"><?= $g ?></text><?php endforeach; ?>
        <line class="pass-line" x1="46" x2="590" y1="62" y2="62"/><text class="pass-label" x="590" y="54" text-anchor="end">Pass 80%</text>
        <path d="<?= $area ?>" fill="url(#trend-fill)"/>
        <polyline points="<?= $line ?>" class="trend-line"/>
        <?php foreach ($pts as [$x, $y, $t]): $p = (float)$t['percent']; ?>
          <circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="6" class="dot dot-<?= $tone($p) ?>"><title><?= e(kind_label($t['kind']) . ' · ' . fmt_date($t['submitted_at'])) ?></title></circle>
          <text x="<?= round($x, 1) ?>" y="<?= round($y - 14, 1) ?>" text-anchor="middle" class="pt-label"><?= number_format($p, 0) ?>%</text>
        <?php endforeach; ?>
      </svg>
    <?php endif; ?>
  </section>
</div>

<div class="grid">
  <section class="card topic-card topic-good">
    <h2><?= icon('star') ?>Strongest topics</h2>
    <?php if (!$strong): ?><p class="muted-line">Answer more questions to find your strengths.</p>
    <?php else: foreach ($strong as $i => $t): ?>
      <div class="topic-row"><span class="rank"><?= $i + 1 ?></span><div><strong><?= e($t['name']) ?></strong><small><?= e($t['category']) ?></small></div><b class="tone-<?= $tone($t['pct']) ?>-text"><?= number_format($t['pct'], 0) ?>%</b></div>
    <?php endforeach; endif; ?>
  </section>
  <section class="card topic-card topic-bad">
    <h2><?= icon('alert') ?>Focus topics</h2>
    <?php if (!$weak): ?><p class="muted-line">No data yet.</p>
    <?php else: foreach ($weak as $t): ?>
      <form method="post" action="/start" class="topic-row">
        <?= csrf_field() ?><input type="hidden" name="kind" value="practice"><input type="hidden" name="category_id" value="<?= (int)$t['category_id'] ?>"><input type="hidden" name="topic_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="count" value="10">
        <?= tone_tile(cat_style($t['category'])[0], 'red', 18) ?><div><strong><?= e($t['name']) ?></strong><small><?= e($t['category']) ?> · <?= number_format($t['pct'], 0) ?>%</small></div>
        <button class="button button-small"><?= icon('play', 16) ?>Practice</button>
      </form>
    <?php endforeach; endif; ?>
  </section>
</div>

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
