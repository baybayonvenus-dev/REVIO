<?php
// Badges: streak hero, overall progress, and medallions with progress toward each locked badge.
$title = 'Achievements';
$uid = (int)$user['id'];
$list = rows('select a.*, ua.earned_at from achievements a
    left join user_achievements ua on ua.achievement_id = a.id and ua.user_id = ?
    where a.is_active or ua.earned_at is not null order by ua.earned_at is null, a.rule, a.threshold', [$uid]);
$st = row("select
    (select count(*) from attempts where user_id = :u and submitted_at is not null) as attempts,
    (select coalesce(max(percent), 0) from attempts where user_id = :u and kind = 'mock' and submitted_at is not null) as mock_score,
    (select count(*) from attempts where user_id = :u and kind = 'diagnostic' and submitted_at is not null) as diagnostic,
    (select coalesce(max(acc), 0) from (select avg(a.is_correct::int) * 100 as acc from answers a join questions q on q.id = a.question_id
        join topics t on t.id = q.topic_id where a.user_id = :u group by t.category_id having count(*) >= 10) c) as mastery", ['u' => $uid]);
$have = ['attempts' => (float)$st['attempts'], 'streak' => (float)$user['streak_days'], 'mock_score' => (float)$st['mock_score'], 'diagnostic' => (float)$st['diagnostic'], 'mastery' => (float)$st['mastery']];
$unit = ['attempts' => ' sets', 'streak' => ' days', 'mock_score' => '%', 'mastery' => '%', 'diagnostic' => ''];
$color = ['attempts' => 'blue', 'streak' => 'orange', 'mock_score' => 'amber', 'mastery' => 'violet', 'diagnostic' => 'green'];
$earned = count(array_filter($list, fn($a) => $a['earned_at']));
$streak = (int)$user['streak_days'];
?>
<?= heading('award', 'Achievements', "$earned of " . count($list) . ' badges') ?>
<section class="badge-hero">
  <div class="streak-flame"><?= icon('flame', 40) ?><strong><?= $streak ?></strong><span>day streak</span></div>
  <div class="badge-progress">
    <h2><?= $earned ? "You've earned $earned badge" . ($earned === 1 ? '' : 's') . '!' : 'Earn your first badge!' ?></h2>
    <div class="bar"><span class="bar-amber" style="width:<?= count($list) ? max(3, (int)round(100 * $earned / count($list))) : 0 ?>%"></span></div>
    <small><?= $earned ?> / <?= count($list) ?> collected · study every day to grow your streak</small>
  </div>
  <?= mascot_img('fox-cheer', 160, 'badge-fox') ?>
</section>
<div class="badge-grid">
<?php foreach ($list as $a):
    $got = (bool)$a['earned_at'];
    $now = $have[$a['rule']] ?? 0;
    $goal = max(1, (int)$a['threshold']);
    $prog = $got ? 100 : (int)min(99, round(100 * $now / $goal)); ?>
  <section class="badge <?= $got ? 'got' : 'locked' ?>">
    <div class="medal medal-<?= $color[$a['rule']] ?? 'blue' ?>"><?= icon($got ? $a['icon'] : 'lock', 34) ?></div>
    <strong><?= e($a['name']) ?></strong>
    <small><?= e($a['description']) ?></small>
    <?php if ($got): ?>
      <?= pill('Earned ' . fmt_date($a['earned_at'], 'M j'), 'green') ?>
    <?php else: ?>
      <div class="bar"><span class="bar-<?= $color[$a['rule']] === 'violet' ? 'blue' : ($color[$a['rule']] === 'orange' ? 'amber' : ($color[$a['rule']] ?? 'blue')) ?>" style="width:<?= max(3, $prog) ?>%"></span></div>
      <small class="badge-count"><?= $a['rule'] === 'diagnostic' ? ($now ? 'Done' : 'Not yet') : number_format(min($now, $goal), 0) . ' / ' . $goal . $unit[$a['rule']] ?></small>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
</div>
