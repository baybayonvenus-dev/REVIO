<?php
// Gamification: badges earned and locked, plus the study streak.
$title = 'Achievements';
$list = rows('select a.*, ua.earned_at from achievements a
    left join user_achievements ua on ua.achievement_id = a.id and ua.user_id = ?
    where a.is_active or ua.earned_at is not null order by ua.earned_at is null, a.rule, a.threshold', [$user['id']]);
$earned = count(array_filter($list, fn($a) => $a['earned_at']));
?>
<?= heading('award', 'Achievements', "$earned of " . count($list) . ' badges · ' . (int)$user['streak_days'] . '-day streak') ?>
<?= mascot_card($earned ? "You've earned $earned badge" . ($earned === 1 ? '' : 's') . '. Keep your streak going to unlock more!' : 'Finish your first set to earn your first badge!', 'high_score') ?>
<div class="grid grid-3">
<?php foreach ($list as $a): ?>
  <section class="card" style="<?= $a['earned_at'] ? '' : 'opacity:.6' ?>">
    <span class="icon-tile" style="<?= $a['earned_at'] ? 'background:var(--amber-soft);color:var(--amber)' : '' ?>"><?= icon($a['earned_at'] ? $a['icon'] : 'lock') ?></span>
    <h3 style="margin:16px 0 4px"><?= e($a['name']) ?></h3>
    <p style="margin-bottom:12px"><?= e($a['description']) ?></p>
    <?= $a['earned_at'] ? pill('Earned ' . fmt_date($a['earned_at']), 'green') : pill('Locked', 'gray') ?>
  </section>
<?php endforeach; ?>
</div>
