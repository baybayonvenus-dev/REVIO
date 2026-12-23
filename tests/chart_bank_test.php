<?php
// Checks data/bank/charts.json (built by scripts/bank/charts.py) and the chart drawings in src/figures.php.
// Every answer is worked out again here from the chart data and the question text.
declare(strict_types=1);
$root = dirname(__DIR__);
set_error_handler(fn($no, $text, $file, $line) => throw new ErrorException($text, 0, $no, $file, $line));   // a warning is a failure
const CHOICES = ['A', 'B', 'C', 'D'];
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
require "$root/src/figures.php";

$failures = [];
$check = function (bool $ok, string $message) use (&$failures): void { if (!$ok && count($failures) < 30) $failures[] = $message; };
$bank = json_decode((string)file_get_contents("$root/data/bank/charts.json"), true, 512, JSON_THROW_ON_ERROR);
$check(count($bank) >= 200, 'the chart bank has only ' . count($bank) . ' questions');
/** Name that alone has the largest (or smallest) value; '' when two names share it. */
$best = function (array $values, bool $largest = true): string {
    $v = $largest ? max($values) : min($values);
    $names = array_keys($values, $v, true);
    return count($names) === 1 ? $names[0] : '';
};
$whole = fn(int $a, int $b) => $b !== 0 && $a % $b === 0 ? intdiv($a, $b) : 'not a whole number';
$gcd = function (int $a, int $b) use (&$gcd): int { return $b ? $gcd($b, $a % $b) : $a; };
$solved = $kinds = $forms = $slots = [];
foreach ($bank as $i => $q) {
    $f = json_decode($q['figure'], true, 512, JSON_THROW_ON_ERROR)['q'];
    $label = 'charts #' . ($i + 1) . " ({$f['t']}) " . $q['stem'];
    $check($q['category'] === 'Analytical Ability' && $q['topic'] === 'Data Interpretation', "$label: category or topic");
    $slots[$q['correct_choice']] = ($slots[$q['correct_choice']] ?? 0) + 1;
    $kinds[$f['t']] = ($kinds[$f['t']] ?? 0) + 1;
    $s = $q['stem'];
    // Labels on the axis are short (Jan); the text uses the full name (January).
    $long = fn(string $x) => date_create_from_format('!M', $x) && strlen($x) === 3 ? date_create_from_format('!M', $x)->format('F')
        : (['Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday'][$x] ?? $x);
    $answer = null;
    if ($f['t'] === 'pie') {
        $v = array_combine($f['x'], $f['v']);
        $check(array_sum($v) === 100, "$label: slices make " . array_sum($v) . '%');
        $n = fn(string $t) => (int)preg_replace('/\D/', '', $t);
        $say = fn(int|string $x, string $like) => str_contains($like, '₱') ? '₱' . number_format($x) : number_format($x) . strstr($like, ' ');
        if (preg_match('/^The whole circle is (.+?)\. How much is the share of (.+)\?$/', $s, $m)) $answer = $say($whole($n($m[1]) * $v[$m[2]], 100), $m[1]);
        elseif (preg_match('/^The whole circle is (.+?)\. How much larger is the share of (.+) than the share of (.+)\?$/', $s, $m)) $answer = $say($whole($n($m[1]) * ($v[$m[2]] - $v[$m[3]]), 100), $m[1]);
        elseif (preg_match('/^What percent of the whole do (.+) and (.+) take together\?$/', $s, $m)) $answer = $v[$m[1]] + $v[$m[2]] . '%';
        elseif (preg_match('/^The share of (.+) is (.+?)\. How much is the whole circle\?$/', $s, $m)) $answer = $say($whole($n($m[2]) * 100, $v[$m[1]]), $m[2]);
        elseif (preg_match('/^How many degrees is the angle of the (.+) slice\?$/', $s, $m)) $answer = $whole($v[$m[1]] * 360, 100) . '°';
    } elseif ($f['t'] === 'table') {
        $cols = array_map($long, array_slice($f['h'], 1));
        $rows = [];
        foreach ($f['r'] as $r) $rows[$r[0]] = array_combine($cols, array_slice($r, 1));
        $byCol = array_combine($cols, array_map(fn($c) => array_sum(array_column($rows, $c)), $cols));
        $byRow = array_map('array_sum', $rows);
        if (preg_match('/^Which \w+ had the (highest|lowest) total\?$/', $s, $m)) $answer = $best(in_array($q['choices']['A'], $cols, true) ? $byCol : $byRow, $m[1] === 'highest');
        elseif (preg_match('/^What is the total number of .+ (?:in|on) (\S+)\?$/', $s, $m)) $answer = number_format($byCol[$m[1]]);
        elseif (preg_match('/^What is the average number of .+ per \w+ for (.+)\?$/', $s, $m)) $answer = (string)$whole($byRow[$m[1]], count($cols));
        elseif (preg_match('/^By how much did the total number of .+ (rise|fall) from (\S+) to (\S+)\?$/', $s, $m)) $answer = number_format(($byCol[$m[3]] - $byCol[$m[2]]) * ($m[1] === 'rise' ? 1 : -1));
        elseif (preg_match('/^What percent of all .+ in the table came from (.+)\?$/', $s, $m)) $answer = $whole($byRow[$m[1]] * 100, array_sum($byRow)) . '%';
    } else {
        $names = array_map($long, $f['x']);
        $sets = [];
        foreach ($f['s'] as [$name, $values]) {
            $check(count($values) === count($names), "$label: values and labels differ");
            foreach ($values as $v) $check($v % $f['g'] === 0 && $v > 0 && $v <= $f['m'], "$label: $v is not on a grid line");
            $sets[$name] = array_combine($names, $values);
        }
        $v = reset($sets);
        if (count($sets) === 1) {
            if (preg_match('/^Which \w+ had the (most|fewest) /', $s, $m)) $answer = $best($v, $m[1] === 'most');
            elseif (preg_match('/^How many more .+ did (.+) have than (.+)\?$/', $s, $m)) $answer = number_format($v[$m[1]] - $v[$m[2]]);
            elseif (preg_match('/^What is the total number of .+ for the (\d) \w+\?$/', $s, $m)) $answer = (int)$m[1] === count($v) ? number_format(array_sum($v)) : null;
            elseif (preg_match('/^What is the average number of .+ per \w+\?$/', $s)) $answer = number_format($whole(array_sum($v), count($v)));
            elseif (preg_match('/^By what percent did the number of .+ (increase|decrease) from (\S+) to (\S+)\?$/', $s, $m)) $answer = $whole(($v[$m[3]] - $v[$m[2]]) * ($m[1] === 'increase' ? 100 : -100), $v[$m[2]]) . '%';
            elseif (preg_match('/^What is the ratio of the .+ of (.+) to the .+ of (.+)\?$/', $s, $m)) { $g = $gcd($v[$m[1]], $v[$m[2]]); $answer = $v[$m[1]] / $g . ':' . $v[$m[2]] / $g; }
            elseif (preg_match('/^How many \w+ had more than ([\d,]+) /', $s, $m)) $answer = (string)count(array_filter($v, fn($x) => $x > (int)str_replace(',', '', $m[1])));
            elseif (preg_match('/^Between which two \w+ in a row did the number of .+ (rise|fall) the most\?$/', $s, $m)) {
                $change = [];
                for ($k = 1; $k < count($names); $k++) $change[$names[$k - 1] . ' to ' . $names[$k]] = ($v[$names[$k]] - $v[$names[$k - 1]]) * ($m[1] === 'rise' ? 1 : -1);
                $answer = max($change) > 0 ? $best($change) : null;
            }
        } else {
            [$s1, $s2] = array_keys($sets);
            if (preg_match('/^Which \w+ had the largest difference between (.+) and (.+)\?$/', $s, $m)) $answer = $best(array_combine($names, array_map(fn($x) => abs($sets[$m[1]][$x] - $sets[$m[2]][$x]), $names)));
            elseif (preg_match('/^How many .+ did (.+) and (.+) have together (?:in|on) (\S+)\?$/', $s, $m)) $answer = [$m[1], $m[2]] === [$s1, $s2] ? number_format($sets[$s1][$m[3]] + $sets[$s2][$m[3]]) : null;
            elseif (preg_match('/^What is the total number of .+ of (.+) for the \d \w+\?$/', $s, $m)) $answer = number_format(array_sum($sets[$m[1]]));
            elseif (preg_match('/^(?:In|On) how many \w+ did (.+) have more .+ than (.+)\?$/', $s, $m)) $answer = (string)count(array_filter($names, fn($x) => $sets[$m[1]][$x] > $sets[$m[2]][$x]));
            elseif (preg_match('/^What percent of all .+ (?:in|on) (\S+) came from (.+)\?$/', $s, $m)) $answer = $whole($sets[$m[2]][$m[1]] * 100, $sets[$s1][$m[1]] + $sets[$s2][$m[1]]) . '%';
        }
    }
    $forms[$f['t'] . ' ' . preg_replace('/\s.*/', '', $s)] = true;
    $right = $answer === null || $answer === '' ? [] : array_keys($q['choices'], $answer, true);
    $check($right === [$q['correct_choice']], "$label: key {$q['correct_choice']} ({$q['choices'][$q['correct_choice']]}), solved " . var_export($answer, true));
    if ($right === [$q['correct_choice']]) $solved[] = $i;
    $html = question_figure(['figure' => $q['figure']]);
    $check(simplexml_load_string($html, options: LIBXML_NOERROR | LIBXML_NOWARNING) !== false && !preg_match('/NAN|INF/', $html), "$label: the picture is broken");
    foreach ($f['t'] === 'table' ? array_column($f['r'], 0) : $f['x'] as $x) $check(str_contains($html, e($x)), "$label: $x is not in the picture");
}
foreach (['bar', 'line', 'pie', 'table'] as $kind) $check(($kinds[$kind] ?? 0) >= 40, "only " . ($kinds[$kind] ?? 0) . " $kind questions");
foreach ($slots as $letter => $n) $check(abs($n / count($bank) - 0.25) < 0.03, "answer $letter is used $n times");
// Names in a chart come from the database, so they are escaped.
$bad = ['t' => 'bar', 'c' => '<b>', 'x' => ['<i>'], 's' => [['', [10]]], 'm' => 10, 'g' => 10];
$check(!preg_match('/<[bi]>/', question_figure(['figure' => json_encode(['q' => $bad])]) . question_figure(['figure' => json_encode(['q' => ['t' => 'table', 'c' => '<b>', 'h' => ['<i>', 'x'], 'r' => [['<b>', '<i>']]]])])), 'chart text is not escaped');
if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo count($solved) . ' chart questions worked out again from the chart data: every answer key is right (' . implode(', ', array_map(fn($k, $n) => "$n $k", array_keys($kinds), $kinds)) . ").\n";
