<?php
// Checks data/bank/logic.json (built by scripts/bank/abstract.py) and the pattern pictures in src/figures.php.
// Every question is solved again here from the picture data alone, with code that shares nothing with the generator.
// The solver must reach the keyed answer, and no other choice may fit the same rules.
declare(strict_types=1);
$root = dirname(__DIR__);
set_error_handler(fn($no, $text, $file, $line) => throw new ErrorException($text, 0, $no, $file, $line));   // a warning is a failure
const CHOICES = ['A', 'B', 'C', 'D'];
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
require "$root/src/figures.php";

$failures = [];
$check = function (bool $ok, string $message) use (&$failures): void { if (!$ok && count($failures) < 30) $failures[] = $message; };

// A shape looks the same after this many degrees.
const REPEAT = ['circle' => 1, 'square' => 90, 'triangle' => 120, 'diamond' => 180, 'pentagon' => 72, 'hexagon' => 60, 'star' => 72, 'plus' => 90];
const AROUND = [[14, 14], [50, 14], [86, 14], [86, 50], [86, 86], [50, 86], [14, 86], [14, 50]];
$mod = fn(int $a, int $m) => (($a % $m) + $m) % $m;
/** Text that is equal for two pictures exactly when they look the same. */
$same = function (array $p) use ($mod): string {
    if ($p['t'] === 'tile') return implode('/', $p['c']);
    $s = array_map(fn($s) => "$s[0] $s[1] $s[2] $s[3] $s[5] " . $mod($s[4], REPEAT[$s[0]] ?? 360), $p['s']);
    $l = array_map(fn($l) => implode(' ', $l), $p['l'] ?? []);
    sort($s);
    sort($l);
    return implode('|', $s) . '#' . implode('|', $l);
};
/** What stands in one place of a row of values: equal, equal steps, steps that swap, or steps that grow. $m = 0: words, which may only repeat. */
$next = function (array $v, int $gap, int $m) use ($mod): mixed {
    if ($m === 0) {
        $known = array_values(array_filter($v, fn($x) => $x !== null));
        if (count(array_unique($known)) === 1) return $known[0];
        if ($gap !== 4) return null;
        if ($v[0] === $v[2] && $v[1] === $v[3]) return $v[0];
        return $v[0] === $v[3] ? $v[1] : null;
    }
    $near = fn(int $d) => ($d = $mod($d, $m)) > $m / 2 ? $d - $m : $d;
    $step = $v[1] - $v[0];
    $steady = true;
    foreach ($v as $i => $x) if ($x !== null && $mod($x - $v[0] - $step * $i, $m) !== 0) $steady = false;
    if ($steady) return $mod($v[0] + $step * $gap, $m);
    if ($gap !== 4) return null;
    [$a, $b, $c] = [$near($v[1] - $v[0]), $near($v[2] - $v[1]), $near($v[3] - $v[2])];
    if ($a === $c) return $mod($v[3] + $b, $m);
    return $b - $a === $c - $b ? $mod($v[3] + $c + $b - $a, $m) : null;
};
/** Everything one box of a series shows: [value, size of its circle of values]. */
$series = function (array $p) use ($mod): array {
    [$name, , , , $turn, $fill] = $p['s'][0];
    $out = ['shape' => $name, 'fill' => $fill, 'turn' => isset(REPEAT[$name]) ? 0 : $mod($turn, 360), 'dot' => -1, 'mark' => -1, 'count' => 0];
    foreach (array_slice($p['s'], 1) as [$n, $x, $y, $r]) {
        if ($r === 6) $out['count']++;
        else $out[$n === 'circle' ? 'dot' : 'mark'] = array_search([$x, $y], AROUND, true);
    }
    return $out;
};
/** Place of every shape of a board on the way around its edge. */
$board = function (array $p): array {
    [$n, $out] = [$p['g'], []];
    foreach ($p['s'] as [$name, $x, $y, , , $fill]) {
        [$c, $r] = [(int)($x * $n / 100), (int)($y * $n / 100)];
        $out["$name $fill"] = $r === 0 ? $c : ($c === $n - 1 ? $n - 1 + $r : ($r === $n - 1 ? 3 * ($n - 1) - $c : 4 * ($n - 1) - $r));
    }
    return $out;
};
/** Numbers a reader can count in a box of loose shapes. */
$numbers = function (array $p): array {
    $kinds = ['circle', 'square', 'triangle', 'diamond', 'star', 'plus'];
    $n = array_fill_keys($kinds, ['w' => 0, 'k' => 0]);
    foreach ($p['s'] as $s) $n[$s[0]][$s[5]]++;
    [$w, $k] = [array_sum(array_column($n, 'w')), array_sum(array_column($n, 'k'))];
    $out = ['all' => $w + $k, 'odd' => ($w + $k) % 2, 'white' => $w, 'black' => $k, 'gap' => $k - $w, 'more' => $k <=> $w];
    foreach ($kinds as $i => $a) {
        $sum = array_sum($n[$a]);
        $out += ["$a" => $sum, "any $a" => $sum > 0, "$a w" => $n[$a]['w'], "$a k" => $n[$a]['k'], "$a colors" => ($n[$a]['w'] ? 'w' : '') . ($n[$a]['k'] ? 'k' : '')];
        foreach ($kinds as $j => $b) if ($j !== $i) $out += ["$a - $b" => $sum - array_sum($n[$b]), "$a = 2 $b" => $sum === 2 * array_sum($n[$b])];
    }
    return $out;
};
$common = fn(array $boxes) => array_filter($boxes[0], fn($v, $k) => count(array_filter($boxes, fn($b) => $b[$k] === $v)) === count($boxes), ARRAY_FILTER_USE_BOTH);
$obeys = fn(array $box, array $rule) => !array_diff_assoc(array_map('json_encode', $rule), array_map('json_encode', $box));
$corners = ['circle' => 0, 'triangle' => 3, 'square' => 4, 'diamond' => 4, 'pentagon' => 5, 'hexagon' => 6, 'star' => 10, 'plus' => 12];
$look = fn(string $shape) => ['round' => $shape === 'circle', 'dented' => in_array($shape, ['star', 'plus'], true), 'odd corners' => $corners[$shape] % 2];
$quarter = fn(array $c) => array_map(fn($y) => implode('', array_map(fn($x) => $c[count($c) - 1 - $x][$y], array_keys($c))), array_keys($c));   // clockwise
$flip = fn(array $c) => array_map('strrev', $c);
$turns = fn(array $c) => [$c, $quarter($c), $quarter($quarter($c)), $quarter($quarter($quarter($c)))];

/** Letters of the choices that fit. One letter, the key, means a sound question. */
$solve = function (array $q, array $f) use ($same, $next, $series, $board, $numbers, $common, $obeys, $corners, $look, $quarter, $flip, $turns, $mod): array {
    $options = array_intersect_key($f, array_flip(CHOICES));
    $pick = fn(callable $ok) => array_keys(array_filter($options, $ok));
    $boxes = $f['q']['i'] ?? [];
    switch ($q['topic']) {
        case 'Figure Series':
            $gap = array_search(null, $boxes, true);
            $seen = array_map(fn($b) => $b ? $series($b) : null, $boxes);
            $want = [];
            foreach (['shape' => 0, 'fill' => 0, 'turn' => 360, 'dot' => 8, 'mark' => 8, 'count' => 99] as $key => $m) {
                $row = array_map(fn($s) => $s[$key] ?? null, $seen);
                $want[$key] = $next($row, $gap, max($row) === -1 ? 0 : $m);
                if ($want[$key] === null) return ["no rule for $key"];
            }
            return $pick(fn($o) => $series($o) === $want);
        case 'Moving Shapes':
            $seen = array_map($board, array_slice($boxes, 0, 4));
            $want = [];
            foreach ($seen[0] as $shape => $_) $want[$shape] = $next([...array_column($seen, $shape), null], 4, 4 * ($boxes[0]['g'] - 1));
            return $pick(fn($o) => $board($o) == $want);
        case 'Shape Groups':
            $rule = $common(array_map($numbers, $boxes));
            return $pick(fn($o) => $obeys($numbers($o), $rule));
        case 'Set A and Set B':
            $rules = array_map(fn($row) => $common(array_map($numbers, $row)), array_chunk($boxes, 3));
            [$mine, $other] = str_contains($q['stem'], 'Set A?') ? $rules : array_reverse($rules);
            $in = $pick(fn($o) => $obeys($numbers($o), $mine));
            return count($pick(fn($o) => $obeys($numbers($o), $other))) === 3 ? $in : ['a choice fits neither set'];
        case 'Odd One Out':
            if ($options['A']['t'] === 'tile') return $pick(fn($o) => count(array_filter($options, fn($p) => in_array($p['c'], $turns($o['c']), true))) === 1);
            $facts = array_map(function (array $p) use ($numbers, $look, $corners): array {
                [$big, $small] = [$p['s'][0], $p['s'][1]];
                if ($big[3] === 10) {   // when a figure holds one kind only, the kinds differ on purpose and only the numbers and colors count
                    $one = count(array_unique(array_column($p['s'], 0))) === 1;
                    return $one ? array_slice($numbers($p), 0, 6) + ['colors' => count(array_unique(array_column($p['s'], 5)))] + $look($big[0]) : $numbers($p);
                }
                $dots = count($p['s']) - 1;
                return $small[3] === 13 ? ['big' => $big[0], 'small' => $small[0], 'match' => $big[0] === $small[0], 'colors' => $big[5] . $small[5]] + $look($big[0]) + array_combine(['r', 'd', 'o'], $look($small[0]))
                    : ['dots' => $dots, 'corners' => $corners[$big[0]], 'left' => $corners[$big[0]] - $dots] + $look($big[0]);
            }, $options);
            $found = [];
            foreach (array_keys(array_intersect_key(...array_values($facts))) as $key) {
                $by = [];
                foreach ($facts as $letter => $fact) $by[json_encode($fact[$key])][] = $letter;
                if (count($by) === 2) foreach ($by as $letters) if (count($letters) === 1) $found[$letters[0]] = true;
            }
            return array_keys($found);
        case 'Matrix Patterns':
            $read = function (array $p) use ($mod): array {
                $s = $p['s'][0];
                return $s[3] === 40 ? ['big' => $s[0], 'small' => $p['s'][1][0], 'fill' => $p['s'][1][5]] : ['shape' => $s[0], 'fill' => $s[5], 'n' => count($p['s']), 'turn' => isset(REPEAT[$s[0]]) ? 0 : $mod($s[4], 360)];
            };
            $seen = array_map($read, array_slice($boxes, 0, 8));
            $want = [];
            foreach (array_keys($seen[0]) as $key) {
                $v = array_chunk(array_column($seen, $key), 3);
                $fits = [];
                if (count(array_unique($v[0])) === 1 && count(array_unique($v[1])) === 1 && $v[2][0] === $v[2][1]) $fits[] = $v[2][0];
                if (count(array_unique(array_column($v, 0))) === 1 && count(array_unique(array_column($v, 1))) === 1 && $v[0][2] === $v[1][2]) $fits[] = $v[0][2];
                $all = array_unique($v[0]);
                $once = count($all) === 3 && !array_diff($v[1], $all) && count(array_unique($v[1])) === 3;
                foreach ([0, 1] as $c) $once = $once && count(array_unique(array_column($v, $c))) === 3 && !array_diff(array_column($v, $c), $all);
                if ($once && $v[0][2] !== $v[1][2]) $fits[] = array_values(array_diff($all, $v[2]))[0];
                if ($key === 'n' && $v[0][0] + $v[0][1] === $v[0][2] && $v[1][0] + $v[1][1] === $v[1][2]) $fits[] = $v[2][0] + $v[2][1];
                if ($key === 'turn') {
                    [$across, $down] = [$v[0][1] - $v[0][0], $v[1][0] - $v[0][0]];
                    $ok = true;
                    foreach ($v as $y => $row) foreach ($row as $x => $t) $ok = $ok && $mod($t - $v[0][0] - $across * $x - $down * $y, 360) === 0;
                    if ($ok) $fits[] = $mod($v[0][0] + 2 * $across + 2 * $down, 360);
                }
                if (!$fits) return ["no rule for $key"];
                $want[$key] = array_unique($fits);
            }
            return $pick(fn($o) => !array_filter($read($o), fn($v, $k) => !in_array($v, $want[$k], true), ARRAY_FILTER_USE_BOTH));
        case 'Figure Analogy':
            $swap = ['w' => 'k', 'k' => 'w', 'g' => 'g'];
            $spots = [1 => [[50, 50]], [[29, 50], [71, 50]], [[50, 28], [27, 70], [73, 70]], [[28, 28], [72, 28], [28, 72], [72, 72]], [[24, 24], [76, 24], [50, 50], [24, 76], [76, 76]]];
            // Every way to change a figure of this kind.
            $ways = [];
            $first = $boxes[0]['s'];
            foreach ([0, 1] as $color) {
                $paint = fn(string $c) => $color ? $swap[$c] : $c;
                if ($first[0][3] === 16) {
                    $grow = fn(callable $n) => function (array $s) use ($n, $paint, $spots) {
                        $m = $n(count($s));
                        return $m < 1 || $m > 5 ? null : ['t' => 'box', 's' => array_map(fn($p) => [$s[0][0], $p[0], $p[1], 16, 0, $paint($s[0][5])], $spots[$m])];
                    };
                    for ($d = -4; $d <= 4; $d++) $ways[] = $grow(fn(int $n) => $n + $d);
                    $ways[] = $grow(fn(int $n) => $n * 2);
                    $ways[] = $grow(fn(int $n) => intdiv($n, 2));
                } elseif ($first[0][3] === 38) {
                    foreach ([0, 1] as $shapes) foreach ([0, 1] as $colors) $ways[] = function (array $s) use ($shapes, $colors, $paint) {
                        [$a, $b] = $s;
                        return ['t' => 'box', 's' => [[$shapes ? $b[0] : $a[0], 50, 52, 38, 0, $paint($colors ? $b[5] : $a[5])], [$shapes ? $a[0] : $b[0], 50, 52, 13, 0, $paint($colors ? $a[5] : $b[5])]]];
                    };
                } else foreach ([1, -1] as $side) for ($k = 0; $k < 8; $k++) $ways[] = function (array $s) use ($side, $k, $paint, $mod) {
                    $out = [[$s[0][0], 50, 50, $s[0][3], $mod($side * $s[0][4] + 45 * $k, 360), $paint($s[0][5])]];
                    if (isset($s[1])) $out[] = ['circle', ...AROUND[$mod(($side > 0 ? array_search([$s[1][1], $s[1][2]], AROUND, true) : 2 - array_search([$s[1][1], $s[1][2]], AROUND, true)) + $k, 8)], 8, 0, 'k'];
                    return ['t' => 'box', 's' => $out];
                };
            }
            $results = [];
            foreach ($ways as $way) if (($b = $way($boxes[0]['s'])) && $same($b) === $same($boxes[1]) && ($d = $way($boxes[2]['s']))) $results[] = $same($d);
            return $pick(fn($o) => in_array($same($o), $results, true));
        case 'Turns and Mirrors':
            $c = $f['q']['c'];
            $want = match (true) {
                str_contains($q['stem'], '(clockwise)') => [$quarter($c)],
                str_contains($q['stem'], '(counterclockwise)') => [$turns($c)[3]],
                str_contains($q['stem'], 'half turn') => [$turns($c)[2]],
                str_contains($q['stem'], 'right side') => [$flip($c)],
                str_contains($q['stem'], 'water') => [array_reverse($c)],
                str_contains($q['stem'], 'without flipping') => $turns($c),
            };
            return $pick(fn($o) => in_array($o['c'], $want, true));
        case 'Figure Overlay':
            $lines = fn(array $p) => array_map(fn($l) => implode(' ', $l), $p['l'] ?? []);
            $sorted = function (array $l): string { sort($l); return implode('|', $l); };
            $all = fn(array ...$sets) => array_unique(array_merge(...$sets));
            if ($f['q']['a'] === 'sum') {
                $want = [$sorted($all(...array_map($lines, array_filter($boxes))))];
            } else {
                $rules = [$all, fn($a, $b) => array_intersect($a, $b), fn($a, $b) => [...array_diff($a, $b), ...array_diff($b, $a)], fn($a, $b) => array_diff($a, $b), fn($a, $b) => array_diff($b, $a)];
                [$a, $b, $c, $d, $e] = array_map($lines, array_slice($boxes, 0, 5));
                $want = array_map(fn($rule) => $sorted($rule($d, $e)), array_filter($rules, fn($rule) => $sorted($rule($a, $b)) === $sorted($c)));
            }
            return $pick(fn($o) => in_array($sorted($lines($o)), $want, true));
        case 'Pattern Completion':
            // A rule counts when at least ten pairs of visible squares obey it and none breaks it. A choice fits when it breaks none of these rules.
            $grid = $f['q']['c'];
            $n = count($grid);
            $rules = [fn($x, $y) => [$n - 1 - $x, $y], fn($x, $y) => [$x, $n - 1 - $y], fn($x, $y) => [$n - 1 - $x, $n - 1 - $y], fn($x, $y) => [$n - 1 - $y, $x], fn($x, $y) => [$y, $x], fn($x, $y) => [$n - 1 - $y, $n - 1 - $x]];
            for ($dy = 0; $dy < 5; $dy++) for ($dx = -4; $dx < 5; $dx++) if ($dy > 0 || $dx > 0) $rules[] = fn($x, $y) => [$x + $dx, $y + $dy];
            $test = function (array $g, callable $rule) use ($n): array {
                [$good, $bad] = [0, 0];
                for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) {
                    [$u, $v] = $rule($x, $y);
                    if ($u < 0 || $v < 0 || $u >= $n || $v >= $n || [$u, $v] === [$x, $y] || $g[$y][$x] === '?' || $g[$v][$u] === '?') continue;
                    $g[$y][$x] === $g[$v][$u] ? $good++ : $bad++;
                }
                return [$good, $bad];
            };
            $rules = array_filter($rules, fn($rule) => ($t = $test($grid, $rule))[0] >= 10 && $t[1] === 0);
            $top = array_key_first(array_filter($grid, fn($line) => str_contains($line, '?')));
            $left = strpos($grid[$top], '?');
            return $pick(function ($o) use ($grid, $top, $left, $rules, $test) {
                foreach ($o['c'] as $i => $line) $grid[$top + $i] = substr_replace($grid[$top + $i], $line, $left, strlen($line));
                return !array_filter($rules, fn($rule) => $test($grid, $rule)[1] > 0);
            });
    }
    return ['unknown topic'];
};

$bank = json_decode((string)file_get_contents("$root/data/bank/logic.json"), true, 512, JSON_THROW_ON_ERROR);
$count = [];
foreach ($bank as $i => $q) {
    $f = json_decode($q['figure'], true, 512, JSON_THROW_ON_ERROR);
    $label = 'logic #' . ($i + 1) . " ({$q['topic']}, {$q['difficulty']})";
    $count[$q['topic']][$q['difficulty']] = ($count[$q['topic']][$q['difficulty']] ?? 0) + 1;
    $options = array_intersect_key($f, array_flip(CHOICES));
    $check(count($options) === 4 && count(array_unique(array_map($same, $options))) === 4, "$label two choices look the same");
    $found = $solve($q, $f);
    $check($found === [$q['correct_choice']], "$label key {$q['correct_choice']}, solver found " . (implode(', ', $found) ?: 'nothing'));
    $check(str_contains($q['explanation'], ' ' . $q['correct_choice'] . ' ') || str_contains($q['explanation'], ' ' . $q['correct_choice'] . '.'), "$label explanation does not name the answer");
    $row = ['figure' => $q['figure']];
    foreach (CHOICES as $c) $row['choice_' . strtolower($c)] = $q['choices'][$c];
    foreach ([question_figure($row), ...array_map(fn($c) => choice_html($row, $c), CHOICES)] as $k => $html) {
        if ($k === 0 && !isset($f['q'])) { $check($html === '', "$label draws a picture it does not have"); continue; }
        $check(str_contains($html, '<svg') && @simplexml_load_string($html) !== false, "$label picture $k is not a sound SVG");
    }
}
$check(count($count) === 10, 'the bank has ten kinds of questions, found ' . count($count));
foreach ($count as $topic => $levels) $check($levels === ['easy' => 100, 'moderate' => 100, 'difficult' => 100], "$topic has " . json_encode($levels));
$check(figure_draw(['t' => 'cubes']) === null && question_figure(['figure' => null]) === '', 'unknown pictures are left out');

if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo count($bank) . " abstract reasoning questions solved again: one answer each, four different choices, 100 per kind and difficulty.\n";
