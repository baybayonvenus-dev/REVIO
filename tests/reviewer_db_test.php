<?php
// Read-only integration checks against the configured database, after import-reviewers.php.
declare(strict_types=1);
require __DIR__ . '/../src/app.php';
$checks = 0;
function expect_review(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) throw new RuntimeException($message);
    $checks++;
}
try {
    $counts = rows('select c.name, count(*) as n from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id where q.is_active and c.name <> ? group by c.name', [LOGIC_CATEGORY]);
    expect_review(count($counts) === 5, 'All five subject categories must be present.');
    foreach ($counts as $c) expect_review((int)$c['n'] >= 120, $c['name'] . ' has fewer than 120 questions.');
    foreach (['professional' => 170, 'subprofessional' => 165] as $level => $size) {
        $ids = pick_by_category($level, $size, false);
        expect_review(count($ids) === $size && count(array_unique($ids)) === $size, "$level mock must have $size distinct questions.");
        expect_review((int)val('select count(*) from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id where q.id = any(?::bigint[]) and not ' . level_column($level), [pg_array($ids)]) === 0, "$level mock contains excluded subjects.");
        [$where, $params] = practice_filter($level, 0, 0, '');
        $first = pick($where, $params, 50);
        $second = pick($where, $params, 50);
        expect_review(count($first) === 50 && count(array_unique($first)) === 50, "$level mixed practice must return 50 distinct questions.");
        expect_review($first !== $second, "$level repeated random selection did not change.");
        expect_review((int)val('select count(*) from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id where q.id = any(?::bigint[]) and not ' . level_column($level), [pg_array($first)]) === 0, "$level mixed practice contains excluded subjects.");
    }
    $stored = rows('select file_url, title from materials where is_published');
    $urls = array_column($stored, 'file_url');
    foreach (reviewer_resources() as $r) expect_review(in_array($r['file_url'], $urls, true), 'Missing imported resource: ' . $r['title']);
    foreach (range(2020, 2025) as $year) expect_review(count(reviewer_filter_materials($stored, '', (string)$year)) > 0, "No stored $year resource.");
    echo "$checks database checks passed: full mock sizes, unique randomized selections, level coverage, and all source records.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Reviewer database check failed: ' . preg_replace('#://[^@\s]*@#', '://****@', $e->getMessage()) . "\n");
    exit(1);
}
