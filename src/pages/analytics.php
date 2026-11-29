<?php
// Performance analytics: category and topic mastery, strengths, weaknesses, score trend.
$title = 'Analytics';
$uid = (int)$user['id'];
$r = rules();
$topics = topic_mastery($uid, $user['level']);
$cats = category_rollup($topics);
$known = array_filter($topics, fn($t) => $t['pct'] !== null);
usort($known, fn($a, $b) => $b['pct'] <=> $a['pct']);
$strong = array_slice($known, 0, 3);
$weak = array_slice(array_reverse($known), 0, 3);
$trend = array_reverse(rows('select id, kind, percent, submitted_at from attempts where user_id = ? and submitted_at is not null order by submitted_at desc limit 12', [$uid]));
$byKind = rows('select kind, count(*) as n, round(avg(percent), 1) as avg from attempts where user_id = ? and submitted_at is not null group by kind order by kind', [$uid]);
$total = (int)val('select count(*) from answers where user_id = ?', [$uid]);
?>
<?= heading('chart', 'Performance analytics', "$total answers recorded · mastery uses your last " . setting_int('mastery_window', 20) . ' answers per topic') ?>
<div class="grid">
  <section class="card">
    <h2><?= icon('layers') ?>Subject mastery</h2>
    <?php foreach ($cats as $c): ?><?= bar($c['name'], $c['pct'], $c['answered']) ?><?php endforeach; ?>
  </section>
  <section class="card">
    <h2><?= icon('chart') ?>Score trend</h2>
    <?php if (!$trend): ?><?= empty_state('chart', 'Finish a set to see your trend.') ?>
    <?php else: ?><div class="trend" role="img" aria-label="Scores of your last <?= count($trend) ?> sets">
      <?php foreach ($trend as $t): ?><div title="<?= e(kind_label($t['kind']) . ' · ' . fmt_date($t['submitted_at'])) ?>"><?= number_format((float)$t['percent'], 0) ?>%<span style="height:<?= max(2, (float)$t['percent']) ?>%"></span></div><?php endforeach; ?>
    </div><?php endif; ?>
  </section>
  <section class="card">
    <h2><?= icon('star') ?>Strengths</h2>
    <?php if (!$strong): ?><?= empty_state('star', 'Answer more questions to find your strengths.') ?><?php else: foreach ($strong as $t): ?><?= bar($t['name'], $t['pct'], $t['answered']) ?><?php endforeach; endif; ?>
  </section>
  <section class="card">
    <h2><?= icon('alert') ?>Weaknesses</h2>
    <?php if (!$weak): ?><?= empty_state('alert', 'No data yet.') ?><?php else: foreach ($weak as $t): ?><?= bar($t['name'], $t['pct'], $t['answered']) ?><?php endforeach; endif; ?>
  </section>
</div>
<section class="card">
  <h2><?= icon('list') ?>All topics</h2>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>Category</th><th>Topic</th><th>Answers</th><th>Mastery</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($topics as $t): $band = mastery_label($t['pct'], $r['weak'], $r['strong']); ?>
      <tr><td data-label="Category"><?= e($t['category']) ?></td><td data-label="Topic"><?= e($t['name']) ?></td><td data-label="Answers"><?= $t['answered'] ?></td>
      <td data-label="Mastery"><?= $t['pct'] === null ? '—' : number_format($t['pct'], 1) . '%' ?></td><td data-label="Status"><?= pill($band, band_tone($band)) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
</section>
<?php if ($byKind): ?>
<section class="card">
  <h2><?= icon('clipboard') ?>By activity</h2>
  <div class="facts"><?php foreach ($byKind as $k): ?><div><span><?= e(kind_label($k['kind'])) ?></span><strong><?= e($k['avg']) ?>%</strong> <small><?= (int)$k['n'] ?> sets</small></div><?php endforeach; ?></div>
</section>
<?php endif; ?>
