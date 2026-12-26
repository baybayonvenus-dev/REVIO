<?php
// REVIO decision rules. Pure functions only (no database), so tests/engine_test.php can check them.
// All thresholds come from the settings table, which admins edit in Admin > Rules.
declare(strict_types=1);

/** Mastery band for a topic or category accuracy (0-100). null = no answers yet. */
function mastery_label(?float $pct, int $weak, int $strong): string
{
    if ($pct === null) return 'New';
    return $pct < $weak ? 'Weak' : ($pct < $strong ? 'Developing' : 'Strong');
}

/** Difficulty to serve next: easier while weak, harder once strong. */
function adaptive_difficulty(?float $pct, int $weak, int $strong): string
{
    if ($pct === null) return 'moderate';
    return $pct < $weak ? 'easy' : ($pct < $strong ? 'moderate' : 'difficult');
}

/** Split $n evenly over $ids, earlier ids get the remainder. Returns [id => count], zero counts left out. */
function spread(array $ids, int $n): array
{
    $ids = array_values($ids);
    $k = count($ids);
    $out = [];
    foreach ($ids as $i => $id) {
        $c = $k ? intdiv($n, $k) + ($i < $n % $k ? 1 : 0) : 0;
        if ($c > 0) $out[$id] = $c;
    }
    return $out;
}

/**
 * Adaptive allocation: $weakShare percent of $n goes to weak or new topics (weakest first),
 * the rest to the other topics. $topicPct = [topicId => pct|null].
 */
function allocate(array $topicPct, int $n, int $weakShare, int $weak): array
{
    $weakOnes = array_filter($topicPct, fn($p) => $p === null || $p < $weak);
    $others = array_diff_key($topicPct, $weakOnes);
    uasort($weakOnes, fn($a, $b) => ($a ?? -1) <=> ($b ?? -1));
    if (!$weakOnes || !$others) return spread(array_keys($weakOnes ?: $others), $n);
    $nWeak = (int)round($n * $weakShare / 100);
    return spread(array_keys($weakOnes), $nWeak) + spread(array_keys($others), $n - $nWeak);
}

/** Roll topic rows [category_id, category, answered, pct] up to categories, weighted by answers. */
function category_rollup(array $topics): array
{
    $out = [];
    foreach ($topics as $t) {
        $id = $t['category_id'];
        $out[$id] ??= ['name' => $t['category'], 'answered' => 0, 'sum' => 0.0];
        $out[$id]['answered'] += (int)$t['answered'];
        $out[$id]['sum'] += ($t['pct'] ?? 0) * (int)$t['answered'];
    }
    foreach ($out as &$c) {
        $c['pct'] = $c['answered'] ? round($c['sum'] / $c['answered'], 1) : null;
        unset($c['sum']);
    }
    return $out;
}

function stddev(array $xs): float
{
    $m = array_sum($xs) / count($xs);
    return sqrt(array_sum(array_map(fn($x) => ($x - $m) ** 2, $xs)) / count($xs));
}

/**
 * Exam readiness from recent mock scores (newest first) and category mastery [name => pct|null].
 * $cfg keys: ready, almost, min_mocks, max_sd, min_category.
 * Ready = no unmet criterion. Almost Ready = average (or mastery when no mocks) reaches "almost".
 */
function readiness(array $mocks, array $categoryPct, array $cfg): array
{
    $recent = array_slice($mocks, 0, 3);
    $avg = $recent ? array_sum($recent) / count($recent) : null;
    $sd = count($recent) > 1 ? stddev($recent) : null;
    $known = array_filter($categoryPct, fn($p) => $p !== null);
    $weakest = $known ? min($known) : null;

    $reasons = [];
    if (count($mocks) < $cfg['min_mocks']) $reasons[] = "Take at least {$cfg['min_mocks']} mock exams.";
    if ($avg !== null && $avg < $cfg['ready']) $reasons[] = sprintf('Raise your mock average from %.0f%% to %d%%.', $avg, $cfg['ready']);
    if ($sd !== null && $sd > $cfg['max_sd']) $reasons[] = sprintf('Your scores vary by %.0f points. Aim for %d or less.', $sd, $cfg['max_sd']);
    foreach ($categoryPct as $name => $p) {
        if ($p === null) $reasons[] = "Practice $name. No answers yet.";
        elseif ($p < $cfg['min_category']) $reasons[] = sprintf('Raise %s from %.0f%% to %d%%.', $name, $p, $cfg['min_category']);
    }

    $base = $avg ?? ($known ? array_sum($known) / count($known) : 0);
    // Index for display: 60% score level, 25% weakest category, 15% consistency (needs 2+ mocks).
    $index = (int)round(0.6 * $base + 0.25 * ($weakest ?? 0) + 0.15 * ($sd === null ? 0 : max(0, 100 - 2 * $sd)));
    $label = !$reasons ? 'Ready' : ($base >= $cfg['almost'] ? 'Almost Ready' : 'Not Ready');
    return compact('label', 'index', 'avg', 'sd', 'weakest', 'reasons');
}

/**
 * Study plan for the next $days days (shorter when the exam is sooner).
 * $topics: rows with id, name, category_id, category, pct. Weak and new topics come first;
 * strong topics are only used when nothing else is left. Every 7th day and the day before the exam is a mock.
 */
function study_plan(array $topics, ?string $examDate, string $today, int $weak, int $strong, int $days = 7): array
{
    if (!$topics) return [];
    usort($topics, fn($a, $b) => ($a['pct'] ?? -1) <=> ($b['pct'] ?? -1));
    $queue = array_values(array_filter($topics, fn($t) => mastery_label($t['pct'], $weak, $strong) !== 'Strong')) ?: $topics;

    $start = new DateTimeImmutable($today);
    $left = $examDate ? (int)$start->diff(new DateTimeImmutable($examDate))->format('%r%a') : null;
    if ($left !== null && $left < 0) $left = null;          // exam date already passed
    $n = $left === null ? $days : min($days, $left + 1);

    $plan = [];
    for ($i = 0, $slot = 0; $i < $n; $i++) {
        $day = ['date' => $start->modify("+$i day")->format('Y-m-d'), 'topics' => []];
        if ($i === $left) {
            $day['type'] = 'exam';
        } elseif (($i + 1) % 7 === 0 || ($left !== null && $i === $left - 1)) {
            $day['type'] = 'mock';
        } else {
            $day['type'] = 'study';
            $day['topics'][] = $queue[$slot++ % count($queue)];
            if (count($queue) > 1) $day['topics'][] = $queue[$slot++ % count($queue)];
        }
        $plan[] = $day;
    }
    return $plan;
}

/** New streak after studying on $today, given the last study date. */
function next_streak(?string $last, string $today, int $streak): int
{
    if ($last === $today) return max(1, $streak);
    $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
    return $last === $yesterday ? $streak + 1 : 1;
}

/** Streak to show: 0 once a whole day was missed. The saved number changes only on the next activity. */
function current_streak(?string $last, string $today, int $streak): int
{
    $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
    return $last !== null && $last >= $yesterday ? $streak : 0;
}

/**
 * How far an examinee is with one badge: done, share (0 to 1, for the bar), text ("12 / 50 right answers"), hint ("38 more to go").
 * $stats: a number for each rule, and subjects = [name => [different questions right, answers, % right in the last 100, is a category]].
 */
function badge_progress(array $badge, array $stats): array
{
    $goal = max(1, (int)$badge['threshold']);
    $subject = $badge['subject'] ?? null;
    if ($badge['rule'] === 'mastery') {
        $need = $subject ? 100 : 10;   // answers before the percent counts; "any category" asks for fewer
        $best = ['done' => false, 'share' => 0.0, 'text' => "0 / $need answers", 'hint' => "$need more to go"];
        foreach ($stats['subjects'] ?? [] as $name => [, $n, $pct, $isCategory]) {
            if ($subject ? $name !== $subject : !$isCategory) continue;
            $share = min(1, $n / $need, $pct / $goal);
            if ($share < $best['share'] || $n < 1) continue;
            $best = ['done' => $share >= 1, 'share' => $share] + ($n < $need
                ? ['text' => "$n / $need answers", 'hint' => floor($pct) . '% right so far']
                : ['text' => floor($pct) . "% / $goal%", 'hint' => ceil($goal - $pct) . '% more to go']);
        }
        return $best;
    }
    $now = (float)($badge['rule'] === 'correct' && $subject ? $stats['subjects'][$subject][0] ?? 0 : $stats[$badge['rule']] ?? 0);
    $unit = ['attempts' => ' sets', 'streak' => ' days', 'mocks' => ' mock exams', 'correct' => ' right answers', 'perfect' => ' perfect sets', 'fixed' => ' mistakes fixed'][$badge['rule']] ?? '';
    $percent = $badge['rule'] === 'mock_score' ? '%' : '';
    // floor: 79.6% must not read as "80% / 80%" while the badge is still locked.
    return ['done' => $now >= $goal, 'share' => min(1, $now / $goal),
        'text' => $badge['rule'] === 'diagnostic' ? 'Not taken yet' : number_format(floor(min($now, $goal))) . $percent . ' / ' . number_format($goal) . $percent . $unit,
        'hint' => number_format(max(0, ceil($goal - $now))) . $percent . ' more to go'];
}

/** Achievements whose rule is met. $stats: see badge_progress(). */
function earned_achievements(array $achievements, array $stats): array
{
    return array_values(array_filter($achievements, fn($a) => badge_progress($a, $stats)['done']));
}
