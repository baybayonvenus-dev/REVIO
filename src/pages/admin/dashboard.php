<?php
// Admin dashboard: users, activity, scores, and recent system events.
$title = 'Admin dashboard';
$s = row("select
    (select count(*) from users where role = 'examinee') as examinees,
    (select count(*) from users where role = 'examinee' and last_active_date > (now() at time zone 'Asia/Manila')::date - 7) as active,
    (select count(*) from attempts where submitted_at is not null) as attempts,
    (select count(*) from attempts where submitted_at >= date_trunc('day', now() at time zone 'Asia/Manila') at time zone 'Asia/Manila') as today,
    (select round(avg(percent), 1) from attempts where kind = 'mock' and submitted_at is not null) as mock_avg,
    (select count(*) from questions where is_active) as questions,
    (select count(*) from feedback where status = 'open') as open_feedback");
$recent = rows('select a.id, a.kind, a.percent, a.submitted_at, u.full_name from attempts a join users u on u.id = a.user_id
    where a.submitted_at is not null order by a.submitted_at desc limit 5');
$logs = rows('select l.action, l.details, l.created_at, u.full_name from audit_logs l left join users u on u.id = l.admin_id order by l.created_at desc limit 5');
$perCat = rows('select c.name, count(q.id) as n from categories c left join topics t on t.category_id = c.id
    left join questions q on q.topic_id = t.id and q.is_active group by c.id, c.name, c.sort_order order by c.sort_order');
?>
<?= heading('grid', 'Dashboard', (int)$s['open_feedback'] . ' open feedback · ' . (int)$s['questions'] . ' active questions') ?>
<div class="metrics">
  <a class="stat stat-blue" href="/admin/users"><span class="stat-icon"><?= icon('users') ?></span><strong><?= (int)$s['examinees'] ?></strong><span>Examinees</span></a>
  <a class="stat stat-green" href="/admin/users"><span class="stat-icon"><?= icon('zap') ?></span><strong><?= (int)$s['active'] ?></strong><span>Active 7 days</span></a>
  <a class="stat stat-violet" href="/admin/attempts"><span class="stat-icon"><?= icon('clipboard') ?></span><strong><?= (int)$s['attempts'] ?></strong><span><?= (int)$s['today'] ?> today</span></a>
  <a class="stat stat-navy" href="/admin/reports"><span class="stat-icon"><?= icon('target') ?></span><strong><?= $s['mock_avg'] === null ? '—' : e($s['mock_avg']) . '%' ?></strong><span>Mock average</span></a>
</div>
<div class="grid">
  <section class="card">
    <h2><?= icon('clock') ?>Recent exams</h2>
    <?php if (!$recent): ?><?= empty_state('clipboard', 'No finished exams yet.') ?>
    <?php else: ?><ul class="list"><?php foreach ($recent as $a): ?>
      <li><div><a href="/result?id=<?= (int)$a['id'] ?>"><strong><?= e($a['full_name']) ?></strong></a><span class="cell-sub"><?= e(kind_label($a['kind'])) ?> · <?= e(fmt_date($a['submitted_at'], 'M j, g:i A')) ?></span></div><?= pill(number_format((float)$a['percent'], 1) . '%', (float)$a['percent'] >= 80 ? 'green' : 'amber') ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
    <p style="margin-top:16px"><a href="/admin/attempts">All exam records</a></p>
  </section>
  <section class="card">
    <h2><?= icon('help') ?>Questions per category</h2>
    <ul class="list"><?php foreach ($perCat as $c): ?><li><div><strong><?= e($c['name']) ?></strong></div><?= pill((int)$c['n'] . ' questions', (int)$c['n'] ? 'blue' : 'red') ?></li><?php endforeach; ?></ul>
    <p style="margin-top:16px"><a href="/admin/questions">Question bank</a></p>
  </section>
</div>
<section class="card">
  <h2><?= icon('list') ?>Recent activity</h2>
  <?php if (!$logs): ?><?= empty_state('list', 'No activity yet.') ?>
  <?php else: ?><ul class="list"><?php foreach ($logs as $l): ?>
    <li><div><strong><?= e($l['action']) ?></strong> <span class="cell-sub"><?= e(($l['full_name'] ?? 'System') . ($l['details'] ? ' · ' . $l['details'] : '')) ?></span></div><small><?= e(fmt_date($l['created_at'], 'M j, g:i A')) ?></small></li>
  <?php endforeach; ?></ul><?php endif; ?>
</section>
