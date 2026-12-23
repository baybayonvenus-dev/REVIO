<?php
// Reports and analytics: activity, results by type, subject performance, hardest questions.
$title = 'Reports';
$valid = fn(string $d) => valid_date($d) ? $d : null;
$from = $valid(get('from')) ?? date('Y-m-d', strtotime('-29 days'));
$to = $valid(get('to')) ?? date('Y-m-d');
$range = ['from' => $from, 'to' => $to];
$summary = row("select
    (select count(*) from users where role = 'examinee' and created_at >= (:from::date::timestamp at time zone 'Asia/Manila') and created_at < ((:to::date + 1)::timestamp at time zone 'Asia/Manila')) as new_users,
    (select count(*) from attempts where submitted_at >= (:from::date::timestamp at time zone 'Asia/Manila') and submitted_at < ((:to::date + 1)::timestamp at time zone 'Asia/Manila')) as sets,
    (select count(distinct user_id) from attempts where submitted_at >= (:from::date::timestamp at time zone 'Asia/Manila') and submitted_at < ((:to::date + 1)::timestamp at time zone 'Asia/Manila')) as active,
    (select round(100.0 * count(*) filter (where a.percent >= c.passing_score) / nullif(count(*), 0)) from attempts a
        join exam_configs c on c.kind = 'mock' and c.level = a.level where a.kind = 'mock'
        and a.submitted_at >= (:from::date::timestamp at time zone 'Asia/Manila') and a.submitted_at < ((:to::date + 1)::timestamp at time zone 'Asia/Manila')) as mock_pass", $range);
[, $kinds] = report_data('kinds', $from, $to);
[, $cats] = report_data('categories', $from, $to);
[, $hard] = report_data('questions', $from, $to);
$levels = rows("select coalesce(level, 'none') as level, count(*) as n from users where role = 'examinee' group by 1 order by 1");
$qs = 'from=' . urlencode($from) . '&to=' . urlencode($to);
$export = fn(string $type, string $label = 'CSV') => '<a class="button button-secondary button-small" href="/admin/export?type=' . $type . '&' . e($qs) . '">' . icon('download', 18) . $label . '</a>';
?>
<?= heading('chart', 'Reports and analytics', fmt_date($from) . ' – ' . fmt_date($to), '<button class="button button-secondary" type="button" data-print>' . icon('printer') . 'Save as PDF</button>') ?>
<form class="toolbar">
  <label style="margin:0">From<input type="date" name="from" value="<?= e($from) ?>"></label>
  <label style="margin:0">To<input type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="button button-secondary" style="align-self:flex-end">Apply</button>
  <span style="flex:1"></span>
  <?= $export('users', 'Users CSV') ?><?= $export('attempts', 'Attempts CSV') ?>
</form>
<div class="metrics">
  <div class="stat stat-blue"><span class="stat-icon"><?= icon('users') ?></span><strong><?= (int)$summary['new_users'] ?></strong><span>New examinees</span></div>
  <div class="stat stat-green"><span class="stat-icon"><?= icon('zap') ?></span><strong><?= (int)$summary['active'] ?></strong><span>Active examinees</span></div>
  <div class="stat stat-violet"><span class="stat-icon"><?= icon('clipboard') ?></span><strong><?= (int)$summary['sets'] ?></strong><span>Sets taken</span></div>
  <div class="stat stat-navy"><span class="stat-icon"><?= icon('target') ?></span><strong><?= $summary['mock_pass'] === null ? '—' : (int)$summary['mock_pass'] . '%' ?></strong><span>Mock exams passed</span></div>
</div>
<div class="grid">
  <section class="card">
    <div class="actions" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0"><?= icon('layers') ?>Subject performance</h2><?= $export('categories') ?></div>
    <?php if (!$cats): ?><?= empty_state('chart', 'No answers in this period.') ?><?php else: foreach ($cats as $c): ?><?= bar($c['name'], (float)$c['accuracy'], (int)$c['answers']) ?><?php endforeach; endif; ?>
  </section>
  <section class="card">
    <div class="actions" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0"><?= icon('clipboard') ?>Results by type</h2><?= $export('kinds') ?></div>
    <?php if (!$kinds): ?><?= empty_state('clipboard', 'No sets in this period.') ?>
    <?php else: ?><div class="table-wrap"><table class="responsive-table"><thead><tr><th>Type</th><th>Sets</th><th>Average</th><th>≥ 80%</th></tr></thead><tbody>
      <?php foreach ($kinds as $k): $k = array_values($k); ?><tr><td data-label="Type"><?= e(kind_label($k[0])) ?></td><td data-label="Sets"><?= (int)$k[1] ?></td><td data-label="Average"><?= e($k[2]) ?>%</td><td data-label="≥ 80%"><?= (int)$k[3] ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <h3 style="margin:24px 0 8px">Examinees by level</h3>
    <div class="facts"><?php foreach ($levels as $l): ?><div><span><?= e(LEVELS[$l['level']] ?? 'Not set') ?></span><strong><?= (int)$l['n'] ?></strong></div><?php endforeach; ?></div>
  </section>
</div>
<section class="card">
  <div class="actions" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0"><?= icon('alert') ?>Hardest questions</h2><?= $export('questions') ?></div>
  <?php if (!$hard): ?><?= empty_state('help', 'Needs at least 3 answers per question in this period.') ?>
  <?php else: ?><div class="table-wrap"><table class="responsive-table"><thead><tr><th>Question</th><th>Topic</th><th>Difficulty</th><th>Answers</th><th>Accuracy</th><th></th></tr></thead><tbody>
    <?php foreach (array_slice($hard, 0, 10) as $h): $h = array_values($h); ?><tr>
      <td data-label="Question"><span class="truncate"><?= e($h[6]) ?></span></td><td data-label="Topic"><?= e($h[2]) ?></td><td data-label="Difficulty"><?= e(ucfirst($h[3])) ?></td>
      <td data-label="Answers"><?= (int)$h[4] ?></td><td data-label="Accuracy"><?= pill($h[5] . '%', (float)$h[5] < 50 ? 'red' : 'amber') ?></td>
      <td data-label=""><a class="button button-secondary button-small" href="/admin/questions?edit=<?= (int)$h[0] ?>" aria-label="Edit question"><?= icon('edit', 18) ?></a></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</section>
