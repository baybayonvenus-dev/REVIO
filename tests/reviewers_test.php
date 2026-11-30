<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$count = 0;
$stems = [];
$answers = array_fill_keys(['A', 'B', 'C', 'D'], 0);
$failures = [];
$topics = [
    'verbal' => ['Verbal Ability', ['Vocabulary', 'Grammar and Correct Usage', 'Reading Comprehension']],
    'numerical' => ['Numerical Ability', ['Basic Operations', 'Fractions and Percent', 'Word Problems']],
    'analytical' => ['Analytical Ability', ['Number and Letter Series', 'Logical Reasoning', 'Data Interpretation']],
    'clerical' => ['Clerical Ability', ['Alphabetical Filing', 'Spelling', 'Clerical Checking']],
    'general' => ['General Information', ['Philippine Constitution', 'RA 6713 (Code of Conduct)', 'Peace and Human Rights', 'Environmental Management']],
];
$check = function (bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };
foreach ($topics as $file => [$category, $allowedTopics]) {
    $path = "$root/data/reviewers/$file.json";
    if (!is_file($path)) { $check(false, "Missing $file question bank"); continue; }
    $bank = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    $check(count($bank) === 120, "$file must contain 120 questions");
    foreach ($bank as $i => $q) {
        $label = "$file question " . ($i + 1);
        $check(($q['category'] ?? '') === $category, "$label category");
        $check(in_array($q['topic'] ?? '', $allowedTopics, true), "$label topic");
        $check(in_array($q['difficulty'] ?? '', ['easy', 'moderate', 'difficult'], true), "$label difficulty");
        $check(is_bool($q['in_diagnostic'] ?? null), "$label diagnostic flag");
        $stem = strtolower(trim($q['stem'] ?? ''));
        $check(strlen($stem) >= 15 && !isset($stems[$stem]), "$label empty or duplicate stem");
        $stems[$stem] = true;
        $choices = $q['choices'] ?? [];
        $check(array_keys($choices) === ['A', 'B', 'C', 'D'], "$label choice keys");
        $check(count(array_unique(array_map(fn($c) => strtolower(trim((string)$c)), $choices))) === 4, "$label repeated choices");
        $check(count(array_filter($choices, fn($c) => is_string($c) && trim($c) !== '')) === 4, "$label blank choices");
        $check(isset($answers[$q['correct_choice'] ?? '']), "$label answer key");
        if (isset($answers[$q['correct_choice'] ?? ''])) $answers[$q['correct_choice']]++;
        $check(strlen(trim($q['explanation'] ?? '')) >= 20, "$label explanation");
        $count++;
    }
}
$check($count === 600, "Expected 600 questions; found $count");
foreach ($answers as $letter => $n) $check($n >= 100 && $n <= 200, "Answer $letter distribution: $n");
if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "600 question records validated, including choices, keys, topics, explanations, and answer distribution.\n";
