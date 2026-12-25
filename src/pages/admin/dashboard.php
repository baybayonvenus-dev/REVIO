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
<?= cover('blue', 'fox-wave', 'Hello, ' . explode(' ', trim($user['full_name']))[0] . '!', (int)$s['open_feedback'] . ' open feedback · ' . number_format((int)$s['questions']) . ' active questions', stat_row([
    ['users', 'Examinees', (int)$s['examinees'], '/admin/users'], ['zap', 'Active 7 days', (int)$s['active'], '/admin/users'],
    ['clipboard', (int)$s['today'] . ' today', (int)$s['attempts'] . ' sets', '/admin/attempts'], ['target', 'Mock average', $s['mock_avg'] === null ? '—' : $s['mock_avg'] . '%', '/admin/reports']])) ?>
<nav class="dash-launch" aria-label="Quick links">
  <a href="/admin/questions?add=1"><span class="tile-violet"><?= art('qa-practice', '', 64) ?></span><strong>Question</strong><small>Add to the bank</small></a>
  <a href="/admin/materials?add=1"><span class="tile-blue"><?= art('qa-review', '', 64) ?></span><strong>Lesson</strong><small>Add a material</small></a>
  <a href="/admin/announcements?add=1"><span class="tile-amber"><?= icon('megaphone', 34) ?></span><strong>News</strong><small>Tell every examinee</small></a>
  <a href="/admin/feedback"><span class="tile-red"><?= icon('flag', 34) ?></span><strong>Feedback</strong><small><?= (int)$s['open_feedback'] ?> open</small></a>
</nav>
<section>
  <div class="dash-head"><h2>Question bank</h2><a href="/admin/questions">See all</a></div>
  <div class="cat-pops"><?php foreach ($perCat as $c): ?><a class="cat-pop hue-<?= cat_style($c['name'])[1] ?>" href="/admin/questions"><?= subject_art($c['name']) ?><span><strong><?= e($c['name']) ?></strong><small><?= number_format((int)$c['n']) ?> questions</small></span></a><?php endforeach; ?></div>
</section>
<div class="grid">
  <section class="card">
    <div class="card-head"><h2><?= icon('clock') ?>Recent exams</h2><a href="/admin/attempts">All</a></div>
    <?php if (!$recent): ?><?= empty_state('clipboard', 'No finished exams yet.') ?>
    <?php else: ?><ul class="list"><?php foreach ($recent as $a): ?>
      <li><span class="avatar"><?= e(initials($a['full_name'])) ?></span><div><a href="/result?id=<?= (int)$a['id'] ?>"><strong><?= e($a['full_name']) ?></strong></a><span class="cell-sub"><?= e(kind_label($a['kind'])) ?> · <?= e(fmt_date($a['submitted_at'], 'M j, g:i A')) ?></span></div><?= pill(number_format((float)$a['percent'], 1) . '%', (float)$a['percent'] >= 80 ? 'green' : 'amber') ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
  <section class="card">
    <div class="card-head"><h2><?= icon('list') ?>Recent activity</h2><a href="/admin/audit">All</a></div>
    <?php if (!$logs): ?><?= empty_state('list', 'No activity yet.') ?>
    <?php else: ?><ul class="list"><?php foreach ($logs as $l): ?>
      <li><div><strong><?= e($l['action']) ?></strong> <span class="cell-sub"><?= e(($l['full_name'] ?? 'System') . ($l['details'] ? ' · ' . $l['details'] : '')) ?></span></div><small><?= e(fmt_date($l['created_at'], 'M j, g:i A')) ?></small></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
