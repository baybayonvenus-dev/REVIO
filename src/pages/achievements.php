<?php
// Badges: the closest ones first, then one colour card per subject or goal. Tap a medal to see how to earn it and how far you are.
$title = 'Achievements';
$uid = (int)$user['id'];
// A subject badge shows only when that subject is in the examinee's level (abstract reasoning is for everyone), or when it is already earned.
$list = rows('select a.*, ua.earned_at from achievements a
    left join user_achievements ua on ua.achievement_id = a.id and ua.user_id = :u
    where ua.earned_at is not null or a.is_active and (a.subject is null or exists (select 1 from categories c left join topics t on t.category_id = c.id
        where (' . level_column((string)$user['level']) . ' or c.name = :logic) and a.subject in (c.name, t.name)))
    order by a.threshold, a.id', ['u' => $uid, 'logic' => LOGIC_CATEGORY]);
$stats = jsonv(row('select ' . BADGE_STATS . ' as stats', ['u' => $uid])['stats']) + ['streak' => (int)$user['streak_days']];
// Badges added after an examinee already did the work are given here, not only after the next set.
$new = array_column(award_badges($uid, array_filter($list, fn($a) => !$a['earned_at']), $stats), 'name', 'id');

// Card for a badge without a subject: [title, icon, colour, its rules in order].
$goals = [
    'sets' => ['Practice sets', 'clipboard', 'blue', ['diagnostic', 'attempts']],
    'mocks' => ['Mock exams', 'clock', 'red', ['mocks', 'mock_score']],
    'streak' => ['Study streak', 'flame', 'amber', ['streak']],
    'right' => ['Right answers', 'check', 'green', ['correct', 'mastery']],
    'sharp' => ['Sharp mind', 'zap', 'violet', ['perfect', 'fixed']],
];
$special = ['Data Interpretation' => ['chart', 'navy'], 'Assumptions and Conclusions' => ['help', 'green']];
$todo = ['diagnostic' => ['/exams', 'Take the test'], 'mocks' => ['/mock', 'Take a mock exam'], 'mock_score' => ['/mock', 'Take a mock exam'], 'fixed' => ['/mistakes', 'Fix my mistakes'], 'streak' => ['/exams', 'Study today']];
$trails = [];
foreach ([LOGIC_CATEGORY, ...array_column(level_categories((string)$user['level']), 'name'), ...array_keys($special), ...array_keys($goals)] as $key) $trails[$key] = [];
foreach ($list as $a) {
    $a['earned_at'] ??= isset($new[$a['id']]) ? date('c') : null;
    $a += badge_progress($a, $stats);
    $key = $a['subject'] ?? array_key_first(array_filter($goals, fn($g) => in_array($a['rule'], $g[3], true)));
    [$a['href'], $a['go']] = match (true) {
        $a['subject'] === LOGIC_CATEGORY => ['/logic', 'Start a pattern test'],
        isset($special[$a['subject'] ?? '']) => ['/exams#special', 'Start this exam'],
        $a['subject'] !== null => ['/exams#subjects', 'Practice this subject'],
        default => $todo[$a['rule']] ?? ['/exams', 'Practice now'],
    };
    $a['hue'] = $goals[$key][2] ?? $special[$key][1] ?? cat_style($key)[1];
    $trails[$key][] = $a;
}
$trails = array_filter($trails);
$order = ['diagnostic', 'attempts', 'mocks', 'correct', 'mock_score', 'mastery', 'streak', 'perfect', 'fixed'];
foreach ($trails as &$t) usort($t, fn($a, $b) => [array_search($a['rule'], $order), (int)$a['threshold']] <=> [array_search($b['rule'], $order), (int)$b['threshold']]);
unset($t);

// The closest locked badge of each card, then the three closest of those.
$next = array_filter(array_map(function (array $t): ?array {
    $open = array_filter($t, fn($a) => !$a['earned_at']);
    usort($open, fn($a, $b) => $b['share'] <=> $a['share']);
    return $open[0] ?? null;
}, $trails));
usort($next, fn($a, $b) => [$b['share'], (int)$a['threshold']] <=> [$a['share'], (int)$b['threshold']]);
$next = array_slice($next, 0, 3);

$total = count($list);
$earned = array_sum(array_map(fn($t) => count(array_filter($t, fn($a) => $a['earned_at'])), $trails));
$subjects = array_sum(array_map('count', array_diff_key($trails, $goals)));
$bar = fn(array $a) => '<div class="bar" role="progressbar" aria-label="' . e($a['name']) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int)floor(100 * $a['share']) . '"><span style="width:' . (int)floor(100 * $a['share']) . '%"></span></div>'
    . '<div class="badge-count"><b>' . e($a['text']) . '</b><span>' . e($a['hint']) . '</span></div>';
$names = array_values($new);
?>
<?= heading('award', 'Achievements', "$earned of $total badges") ?>
<?= cover('amber', 'fox-cheer', $earned ? "You've earned $earned badge" . ($earned === 1 ? '' : 's') . '!' : 'Earn your first badge!',
    $names ? 'New: ' . implode(', ', array_slice($names, 0, 3)) . (count($names) > 3 ? ' and ' . (count($names) - 3) . ' more' : '') . '!' : 'Tap a medal to see how to earn it.',
    '<div class="bar"><span style="width:' . ($total ? max(3, (int)round(100 * $earned / $total)) : 0) . '%"></span></div>' . stat_row([['flame', 'Day streak', (int)$user['streak_days']], ['award', 'Collected', "$earned / $total"], ['check', 'Correct', number_format($stats['correct'])]])) ?>
<?php if ($next): ?>
<section>
  <h2 class="section-title"><?= icon('target') ?><?= $next[0]['share'] > 0 ? 'Almost there' : 'Start here' ?></h2>
  <div class="badge-next">
  <?php foreach ($next as $a): ?>
    <a class="badge hue-<?= $a['hue'] ?>" href="<?= $a['href'] ?>">
      <?= medal($a['icon'], false) ?>
      <span class="badge-copy"><strong><?= e($a['name']) ?></strong><small><?= e($a['description']) ?></small><?= $bar($a) ?></span>
    </a>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<div class="dash-head"><h2>All badges</h2></div>
<div class="chips" role="radiogroup" aria-label="Show badges">
  <?php foreach (['all' => ['All', $total], 'subject' => ['Subjects', $subjects], 'goal' => ['Exams and habits', $total - $subjects]] as $k => [$label, $n]): ?>
  <label class="chip"><input type="radio" name="show" id="show-<?= $k ?>" <?= $k === 'all' ? 'checked' : '' ?>><?= $label ?> <?= $n ?></label>
  <?php endforeach; ?>
</div>
<div class="trails">
<?php foreach ($trails as $key => $steps):
    [$name, $ic] = isset($goals[$key]) ? $goals[$key] : [$key, $special[$key][0] ?? cat_style($key)[0]];
    $got = count(array_filter($steps, fn($a) => $a['earned_at']));
    $open = array_key_first(array_filter($steps, fn($a) => !$a['earned_at'])) ?? count($steps) - 1;   // the next badge to earn is open first ?>
  <section class="trail hue-<?= $steps[0]['hue'] ?>" data-kind="<?= isset($goals[$key]) ? 'goal' : 'subject' ?>">
    <header><span class="criterion-icon"><?= icon($ic, 26) ?></span><h3><?= e($name) ?></h3><b><?= $got ?> / <?= count($steps) ?></b></header>
    <div class="steps" style="--n:<?= min(4, count($steps)) ?>">
    <?php foreach ($steps as $i => $a): ?>
      <label class="step<?= $a['earned_at'] ? ' got' : '' ?>"><input type="radio" class="sr-only" name="trail-<?= e($key) ?>" <?= $i === $open ? 'checked' : '' ?>><?= medal($a['icon'], (bool)$a['earned_at']) ?><span><?= e($a['name']) ?></span></label>
      <div class="step-info">
        <strong><?= e($a['name']) ?></strong>
        <p><?= e($a['description']) ?></p>
        <?php if ($a['earned_at']): ?>
        <span class="badge-won"><?= icon('check', 16) ?><?= isset($new[$a['id']]) ? 'New! Earned today' : 'Earned ' . e(fmt_date($a['earned_at'], 'M j, Y')) ?></span>
        <?php else: ?>
        <?= $bar($a) ?>
        <a class="button" href="<?= $a['href'] ?>"><?= icon('play', 18) ?><?= $a['go'] ?></a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>
</div>
