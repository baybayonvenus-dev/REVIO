<?php
// Validates the generated bank in data/bank (built by scripts/build-question-bank.py) before it is imported.
declare(strict_types=1);
$root = dirname(__DIR__);
$topics = [
    'verbal' => ['Verbal Ability', ['Vocabulary', 'Grammar and Correct Usage', 'Reading Comprehension']],
    'numerical' => ['Numerical Ability', ['Basic Operations', 'Fractions and Percent', 'Word Problems']],
    'analytical' => ['Analytical Ability', ['Number and Letter Series', 'Logical Reasoning', 'Data Interpretation']],
    'clerical' => ['Clerical Ability', ['Alphabetical Filing', 'Spelling', 'Clerical Checking']],
    'logic' => ['3D Logic', ['Cube Counting', 'Mental Rotation', 'Odd One Out', 'Cube Nets', 'Dice Logic', 'Views of a Solid', '3D Pattern Series', '3D Matrix Patterns',
        'Missing Piece', 'Painted Block', 'Paper Folding', 'Cut the Solid']],
    'charts' => ['Analytical Ability', ['Data Interpretation']],
    'assumptions' => ['Analytical Ability', ['Assumptions and Conclusions']],
    'general' => ['General Information', ['Philippine Constitution', 'RA 6713 (Code of Conduct)', 'Peace and Human Rights', 'Environmental Management']],
];
$failures = [];
$check = function (bool $ok, string $message) use (&$failures): void { if (!$ok && count($failures) < 30) $failures[] = $message; };
$keys = [];
$total = 0;
foreach ($topics as $file => [$category, $allowed]) {
    $bank = json_decode((string)file_get_contents("$root/data/bank/$file.json"), true, 512, JSON_THROW_ON_ERROR);
    $answers = array_fill_keys(['A', 'B', 'C', 'D'], 0);
    $seenTopics = [];
    foreach ($bank as $i => $q) {
        $label = "$file #" . ($i + 1);
        $check($q['category'] === $category && in_array($q['topic'], $allowed, true), "$label category or topic");
        $check(in_array($q['difficulty'], ['easy', 'moderate', 'difficult'], true), "$label difficulty");
        $check(array_keys($q['choices']) === ['A', 'B', 'C', 'D'], "$label choice keys");
        $norm = array_map(fn($c) => mb_strtolower(trim((string)$c)), $q['choices']);
        $check(count(array_unique($norm)) === 4 && !in_array('', $norm, true), "$label blank or repeated choices");
        $check(isset($answers[$q['correct_choice']]), "$label answer key");
        $answers[$q['correct_choice']] = ($answers[$q['correct_choice']] ?? 0) + 1;
        $check(strlen(trim($q['stem'])) >= 10 && strlen(trim($q['explanation'])) >= 20, "$label stem or explanation too short");
        sort($norm);
        $key = mb_strtolower(trim($q['stem'])) . '|' . implode('|', $norm) . ($q['figure'] ?? '');
        $check(!isset($keys[$key]), "$label duplicates another question");
        $keys[$key] = true;
        $seenTopics[$q['topic']] = true;
        $total++;
    }
    $check(count($seenTopics) === count($allowed), "$file is missing a topic");
    $n = max(1, count($bank));
    foreach ($answers as $letter => $c) $check(abs($c / $n - 0.25) < 0.03, "$file answer $letter is used in " . round($c / $n * 100) . '% of items');
}
if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "$total generated questions validated: topics, unique choices, balanced answer keys, no duplicates.\n";
