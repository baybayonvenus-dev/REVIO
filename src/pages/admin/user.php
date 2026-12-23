<?php
// Examinee performance monitoring: one examinee's mastery, readiness, and attempts.
$u = row("select * from users where id = ? and role = 'examinee'", [(int)get('id')]);
if (!$u) redirect('/admin/users');
$title = $u['full_name'];
$level = $u['level'] ?? 'professional';
$topics = topic_mastery((int)$u['id'], $level);
$cats = category_rollup($topics);
$ready = readiness_for($u + ['level' => $level]);
$attempts = rows('select id, kind, percent, score, total, submitted_at from attempts where user_id = ? and submitted_at is not null order by submitted_at desc limit 15', [$u['id']]);
?>
<?= heading('user', $u['full_name'], $u['email'] . ' · ' . (LEVELS[$u['level']] ?? 'No level') . ' · ' . ($u['city'] ?? null ? "{$u['city']}, {$u['province']}" : 'City not shared') . (payment_on() ? ' · ' . access_label($u)[0] : ''), '<a class="button button-secondary" href="/admin/users">' . icon('back') . 'Users</a>') ?>
<div class="metrics">
  <div class="stat stat-blue"><span class="stat-icon"><?= icon('target') ?></span><strong><?= $ready['index'] ?>%</strong><span><?= e($ready['label']) ?></span></div>
  <div class="stat stat-violet"><span class="stat-icon"><?= icon('flame') ?></span><strong><?= current_streak($u['last_active_date'], date('Y-m-d'), (int)$u['streak_days']) ?></strong><span>Day streak</span></div>
  <div class="stat stat-green"><span class="stat-icon"><?= icon('clipboard') ?></span><strong><?= count($attempts) ?></strong><span>Recent sets</span></div>
  <div class="stat stat-navy"><span class="stat-icon"><?= icon('calendar') ?></span><strong><?= $u['exam_date'] ? e(fmt_date($u['exam_date'], 'M j')) : '—' ?></strong><span>Exam date</span></div>
</div>
<div class="grid">
  <section class="card"><h2><?= icon('layers') ?>Subject mastery</h2><?php foreach ($cats as $c): ?><?= bar($c['name'], $c['pct'], $c['answered']) ?><?php endforeach; ?></section>
  <section class="card"><h2><?= icon('list') ?>Readiness notes</h2>
    <?php if (!$ready['reasons']): ?><?= empty_state('check', 'Meets every readiness criterion.') ?><?php else: ?><ul class="list"><?php foreach ($ready['reasons'] as $reason): ?><li><div><?= e($reason) ?></div></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
<section class="card"><h2><?= icon('clock') ?>Recent attempts</h2>
<?php if (!$attempts): ?><?= empty_state('clock', 'No finished attempts.') ?>
<?php else: ?><div class="table-wrap"><table class="responsive-table"><thead><tr><th>Activity</th><th>Date</th><th>Score</th><th>Percent</th><th></th></tr></thead><tbody>
  <?php foreach ($attempts as $a): ?><tr><td data-label="Activity"><?= e(kind_label($a['kind'])) ?></td><td data-label="Date"><?= e(fmt_date($a['submitted_at'], 'M j, Y g:i A')) ?></td>
    <td data-label="Score"><?= (int)$a['score'] ?> / <?= (int)$a['total'] ?></td><td data-label="Percent"><?= number_format((float)$a['percent'], 1) ?>%</td>
    <td data-label=""><a class="button button-secondary button-small" href="/result?id=<?= (int)$a['id'] ?>">View</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</section>
