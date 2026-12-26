<?php
// Self-check for src/engine.php. Run: php tests/engine_test.php
declare(strict_types=1);
require __DIR__ . '/../src/engine.php';

$failed = 0;
function check(bool $ok, string $what): void
{
    global $failed;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . PHP_EOL;
    if (!$ok) $failed++;
}

// Mastery bands and difficulty
check(mastery_label(null, 60, 80) === 'New', 'no answers = New');
check(mastery_label(59.9, 60, 80) === 'Weak', 'below weak threshold = Weak');
check(mastery_label(60, 60, 80) === 'Developing', 'at weak threshold = Developing');
check(mastery_label(80, 60, 80) === 'Strong', 'at strong threshold = Strong');
check(adaptive_difficulty(40, 60, 80) === 'easy' && adaptive_difficulty(90, 60, 80) === 'difficult', 'difficulty follows mastery');

// Allocation
check(spread([1, 2, 3], 10) === [1 => 4, 2 => 3, 3 => 3], 'spread gives remainder to first ids');
check(spread([], 5) === [], 'spread over no ids is empty');
$alloc = allocate([1 => 90.0, 2 => 30.0, 3 => null, 4 => 85.0], 20, 70, 60);
check(array_sum($alloc) === 20, 'allocation uses all 20 questions');
check(($alloc[2] ?? 0) + ($alloc[3] ?? 0) === 14, '70% of questions go to weak and new topics');
check(array_key_first($alloc) === 3, 'new topic (null) is served first');
check(array_sum(allocate([1 => 90.0, 2 => 95.0], 10, 70, 60)) === 10, 'no weak topics: spread over all');

// Category rollup weights by answer count
$cats = category_rollup([
    ['category_id' => 1, 'category' => 'Verbal', 'answered' => 10, 'pct' => 50.0],
    ['category_id' => 1, 'category' => 'Verbal', 'answered' => 30, 'pct' => 90.0],
    ['category_id' => 2, 'category' => 'Numerical', 'answered' => 0, 'pct' => null],
]);
check($cats[1]['pct'] === 80.0 && $cats[1]['answered'] === 40, 'weighted category mastery = 80');
check($cats[2]['pct'] === null, 'category with no answers stays null');

// Readiness
$cfg = ['ready' => 80, 'almost' => 70, 'min_mocks' => 2, 'max_sd' => 10, 'min_category' => 70];
$r = readiness([85, 82, 88], ['Verbal' => 85.0, 'Numerical' => 78.0], $cfg);
check($r['label'] === 'Ready' && $r['reasons'] === [], 'good scores = Ready');
$r = readiness([72, 75], ['Verbal' => 85.0, 'Numerical' => 60.0], $cfg);
check($r['label'] === 'Almost Ready' && count($r['reasons']) === 2, 'average 73.5 and one weak category = Almost Ready');
$r = readiness([], ['Verbal' => null], $cfg);
check($r['label'] === 'Not Ready' && $r['index'] === 0, 'no data = Not Ready, index 0');
$r = readiness([95, 60], ['Verbal' => 90.0], $cfg);
check(in_array('Your scores vary by 18 points. Aim for 10 or less.', $r['reasons'], true), 'inconsistent scores flagged');

// Study plan
$topics = [
    ['id' => 1, 'name' => 'Vocabulary', 'pct' => 90.0],
    ['id' => 2, 'name' => 'Series', 'pct' => 40.0],
    ['id' => 3, 'name' => 'RA 6713', 'pct' => null],
];
$plan = study_plan($topics, null, '2026-12-01', 60, 80);
check(count($plan) === 7 && $plan[6]['type'] === 'mock', '7-day plan ends with a mock');
check($plan[0]['topics'][0]['id'] === 3 && $plan[0]['topics'][1]['id'] === 2, 'new and weak topics first');
check(!in_array(1, array_column(array_merge(...array_column($plan, 'topics')), 'id'), true), 'strong topic skipped while weak ones remain');
$plan = study_plan($topics, '2026-12-03', '2026-12-01', 60, 80);
check(array_column($plan, 'type') === ['study', 'mock', 'exam'], 'exam in 2 days: study, mock, exam');
check(count(study_plan($topics, '2026-11-01', '2026-12-01', 60, 80)) === 7, 'past exam date ignored');
check(study_plan([], null, '2026-12-01', 60, 80) === [], 'no topics = empty plan');

// Streak
check(next_streak('2026-11-30', '2026-12-01', 4) === 5, 'studied yesterday: streak +1');
check(next_streak('2026-12-01', '2026-12-01', 5) === 5, 'same day: streak unchanged');
check(next_streak('2026-11-25', '2026-12-01', 9) === 1, 'gap: streak resets to 1');
check(next_streak(null, '2026-12-01', 0) === 1, 'first activity: streak 1');
check(current_streak('2026-12-01', '2026-12-01', 5) === 5, 'studied today: streak shown');
check(current_streak('2026-11-30', '2026-12-01', 5) === 5, 'studied yesterday: streak still shown');
check(current_streak('2026-11-29', '2026-12-01', 5) === 0, 'missed a day: streak shows 0');
check(current_streak(null, '2026-12-01', 0) === 0, 'never studied: streak shows 0');

// Achievements
$badges = [
    ['id' => 1, 'rule' => 'attempts', 'threshold' => 1],
    ['id' => 2, 'rule' => 'streak', 'threshold' => 7],
    ['id' => 3, 'rule' => 'mock_score', 'threshold' => 80],
];
$got = earned_achievements($badges, ['attempts' => 3, 'streak' => 2, 'mock_score' => 81.5, 'diagnostic' => 1]);
check(array_column($got, 'id') === [1, 3], 'attempts and mock badges earned, streak not yet');
$badge = fn(string $rule, int $goal, ?string $subject = null) => ['id' => 1, 'rule' => $rule, 'threshold' => $goal, 'subject' => $subject];
$stats = ['correct' => 60, 'mock_score' => 79.6, 'subjects' => ['Verbal Ability' => [8, 9, 88.9, true], 'Abstract Reasoning' => [42, 60, 85.5, true],
    'Numerical Ability' => [90, 120, 79.6, true], 'Word Problems' => [40, 40, 100, false]]];
$p = badge_progress($badge('correct', 50, 'Abstract Reasoning'), $stats);
check(!$p['done'] && $p['share'] === 0.84 && $p['text'] === '42 / 50 right answers' && $p['hint'] === '8 more to go', 'subject badge counts only its own subject');
check(badge_progress($badge('correct', 50), $stats)['done'], 'badge without a subject counts every subject');
check(badge_progress($badge('correct', 10, 'Clerical Ability'), $stats)['text'] === '0 / 10 right answers', 'subject not practised yet: 0');
$p = badge_progress($badge('mock_score', 80), $stats);
check(!$p['done'] && $p['text'] === '79% / 80%' && $p['hint'] === '1% more to go', 'progress never rounds up to the goal');
$p = badge_progress($badge('mastery', 80, 'Abstract Reasoning'), $stats);
check(!$p['done'] && $p['text'] === '60 / 100 answers' && $p['hint'] === '85% right so far', 'subject mastery needs 100 answers');
$p = badge_progress($badge('mastery', 80, 'Numerical Ability'), $stats);
check(!$p['done'] && $p['text'] === '79% / 80%', 'subject mastery needs the full percent');
check(badge_progress($badge('mastery', 80, 'Numerical Ability'), ['subjects' => ['Numerical Ability' => [90, 100, 80, true]]])['done'], 'subject mastery earned at exactly 100 answers and 80%');
check(badge_progress($badge('mastery', 80), $stats)['done'], 'mastery in any category needs 10 answers');
check(!badge_progress($badge('mastery', 80), ['subjects' => ['Verbal Ability' => [9, 9, 100, true], 'Word Problems' => [40, 40, 100, false]]])['done'], '9 answers or a single topic is not a mastered category');
check(!badge_progress($badge('unknown', 1), $stats)['done'], 'unknown rule is never earned');

echo $failed ? "\n$failed check(s) failed\n" : "\nAll checks passed\n";
exit($failed ? 1 : 0);
