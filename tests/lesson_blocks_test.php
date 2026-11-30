<?php
declare(strict_types=1);
require __DIR__ . '/../src/reviewers.php';
$errors = [];
$check = function (bool $ok, string $message) use (&$errors): void { if (!$ok) $errors[] = $message; };

$b = lesson_blocks("Order of operations: multiply first. Work inside parentheses first.\n\nPercent of a number: change it to a decimal. 15% of 840 = 0.15 × 840 = 126.\n\nPercent increase = (new − old) ÷ old × 100. From 120 to 150: 30 ÷ 120 × 100 = 25%.");
$check($b[0] === ['type' => 'point', 'title' => 'Order of operations', 'text' => 'multiply first. Work inside parentheses first.', 'examples' => []], 'Label paragraph becomes a titled point');
$check($b[1]['title'] === 'Percent of a number' && $b[1]['examples'] === ['15% of 840 = 0.15 × 840 = 126.'], 'Worked calculation becomes an example');
$check($b[2]['title'] === 'Percent increase' && count($b[2]['examples']) === 2 && $b[2]['text'] === '', 'Formula paragraph takes its title from the formula');

$b = lesson_blocks("Section 4 lists norms:\n1. Commitment\n2. Professionalism\n\nTip: Find the real subject first.");
$check($b[0] === ['type' => 'list', 'title' => 'Section 4 lists norms', 'items' => ['Commitment', 'Professionalism']], 'Numbered lines become a list');
$check($b[1] === ['type' => 'tip', 'title' => 'Tip', 'text' => 'Find the real subject first.'], 'Tip paragraph becomes a tip');

$b = lesson_blocks("Step 1: Check differences.\nStep 2: Check ratios (×2, ×3).");
$check($b[0]['type'] === 'list' && $b[0]['items'] === ['Check differences.', 'Check ratios (×2, ×3).'] && $b[0]['title'] === '', 'Step lines become a list');

$b = lesson_blocks('For letters, change each letter to its position (A = 1, B = 2, ... Z = 26) and use the same steps.');
$check($b[0]['examples'] === [] && str_contains($b[0]['text'], 'Z = 26'), 'Text with numbers but no rule stays text and is not split at "..."');
$check(lesson_blocks('') === [] && lesson_blocks("Plain sentence.")[0]['text'] === 'Plain sentence.', 'Empty and plain lessons');

if ($errors) { fwrite(STDERR, implode("\n", $errors) . "\n"); exit(1); }
echo "Lesson block parsing checks passed.\n";
