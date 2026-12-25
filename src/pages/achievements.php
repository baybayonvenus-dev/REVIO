<?php
// Badges: overall progress, then one full-colour card per badge with a medal and the progress toward it.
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
$earned = count(array_filter($list, fn($a) => $a['earned_at']));
$streak = (int)$user['streak_days'];
?>
<?= heading('award', 'Achievements', "$earned of " . count($list) . ' badges') ?>
<?= cover('amber', 'fox-cheer', $earned ? "You've earned $earned badge" . ($earned === 1 ? '' : 's') . '!' : 'Earn your first badge!', 'Study every day to grow your streak.',
    '<div class="bar"><span style="width:' . (count($list) ? max(3, (int)round(100 * $earned / count($list))) : 0) . '%"></span></div>' . stat_row([['flame', 'Day streak', $streak], ['award', 'Collected', "$earned / " . count($list)]])) ?>
<div class="badge-grid">
<?php foreach ($list as $i => $a):
    $got = (bool)$a['earned_at'];
    $now = $have[$a['rule']] ?? 0;
    $goal = max(1, (int)$a['threshold']); ?>
  <section class="badge hue-<?= ['blue', 'red', 'green', 'violet', 'amber', 'navy'][$i % 6] ?>">
    <?= medal($a['icon'], $got) ?>
    <div class="badge-copy">
      <strong><?= e($a['name']) ?></strong>
      <small><?= e($a['description']) ?></small>
      <?php if ($got): ?>
        <span class="badge-won"><?= icon('check', 16) ?>Earned <?= e(fmt_date($a['earned_at'], 'M j')) ?></span>
      <?php else: ?>
        <div class="bar"><span style="width:<?= (int)min(99, round(100 * $now / $goal)) ?>%"></span></div>
        <b class="badge-count"><?= $a['rule'] === 'diagnostic' ? ($now ? 'Done' : 'Not yet') : number_format(min($now, $goal), 0) . ' / ' . $goal . $unit[$a['rule']] ?></b>
      <?php endif; ?>
    </div>
  </section>
<?php endforeach; ?>
</div>
