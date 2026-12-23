<?php
// Checks data/bank/logic.json (built by scripts/bank/logic3d.py) and src/figures.php.
// Every answer is solved again here from the picture data alone, with code that shares nothing with the generator.
declare(strict_types=1);
$root = dirname(__DIR__);
set_error_handler(fn($no, $text, $file, $line) => throw new ErrorException($text, 0, $no, $file, $line));   // a warning is a failure
const CHOICES = ['A', 'B', 'C', 'D'];
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
require "$root/src/figures.php";

$failures = [];
$check = function (bool $ok, string $message) use (&$failures): void { if (!$ok && count($failures) < 30) $failures[] = $message; };

/** Sorted cube list moved to the origin, so equal solids give equal strings. */
function place(array $cubes): string
{
    $min = array_map(fn($i) => min(array_column($cubes, $i)), [0, 1, 2]);
    $out = array_map(fn($c) => ($c[0] - $min[0]) . ',' . ($c[1] - $min[1]) . ',' . ($c[2] - $min[2]) . (isset($c[3]) ? $c[3] : ''), $cubes);
    sort($out);
    return implode(' ', $out);
}
$turnX = fn(array $c) => [$c[0], -$c[2], $c[1]];
$turnZ = fn(array $c) => [-$c[1], $c[0], $c[2]];
/** All positions a solid can be turned to, found by repeating two quarter turns. */
$poses = function (array $cubes) use ($turnX, $turnZ): array {
    $seen = [place($cubes) => $cubes];
    for ($queue = [$cubes]; $queue;) {
        $s = array_pop($queue);
        foreach ([$turnX, $turnZ] as $turn) {
            $next = array_map($turn, $s);
            if (!isset($seen[place($next)])) { $seen[place($next)] = $next; $queue[] = $next; }
        }
    }
    return $seen;
};
/** Folds a net by rolling a cube over it: each square prints its picture on the face that lands there. */
$fold = function (array $cells): array {
    $at = [];
    foreach ($cells as [$x, $y, $s]) $at["$x,$y"] = $s;
    [$x, $y] = $cells[0];
    $faces = [];
    // $die = which cube face is at [bottom, top, left, right, up, down] while the cube stands on square x,y.
    $roll = function (int $x, int $y, array $die) use (&$roll, &$faces, &$at): void {
        if (!isset($at["$x,$y"])) return;
        $faces[$die[0]] = $at["$x,$y"];
        unset($at["$x,$y"]);
        [$b, $t, $l, $r, $u, $d] = $die;
        $roll($x + 1, $y, [$r, $l, $b, $t, $u, $d]);
        $roll($x - 1, $y, [$l, $r, $t, $b, $u, $d]);
        $roll($x, $y - 1, [$u, $d, $l, $r, $t, $b]);
        $roll($x, $y + 1, [$d, $u, $l, $r, $b, $t]);
    };
    $roll($x, $y, [0, 1, 2, 3, 4, 5]);
    ksort($faces);
    return $faces;   // 0-1, 2-3 and 4-5 are opposite
};
/** Corner views [top, front, right] a cube can show. The net's printed side faces the viewer, so square 0 = front, 4 = top, 3 = right. */
$corners = function (array $f): array {
    [$front, $back, $left, $right, $top, $bottom] = $f;
    $out = [];
    foreach ([[$top, $front, $right], [$top, $right, $back], [$top, $back, $left], [$top, $left, $front],
              [$bottom, $right, $front], [$bottom, $back, $right], [$bottom, $left, $back], [$bottom, $front, $left]] as [$a, $b, $c]) {
        array_push($out, "$a $b $c", "$b $c $a", "$c $a $b");
    }
    return $out;
};
$heights = function (array $cubes): array {
    $h = [];
    foreach ($cubes as $c) $h[$c[0]][$c[1]] = max($h[$c[0]][$c[1]] ?? 0, $c[2] + 1);
    return $h;
};
/** A view without its empty edges. */
$trim = function (array $g): string {
    while ($g && !str_contains($g[0], '1')) array_shift($g);
    while ($g && !str_contains(end($g), '1')) array_pop($g);
    while ($g && !array_filter($g, fn($r) => $r[0] === '1')) $g = array_map(fn($r) => substr($r, 1), $g);
    while ($g && !array_filter($g, fn($r) => $r[-1] === '1')) $g = array_map(fn($r) => substr($r, 0, -1), $g);
    return implode('/', $g);
};
/** Every value the 9th cell could have under a rule that fits the 8 shown cells. */
$ninth = function (array $v): array {
    $can = [];
    if ($v[0] === $v[1] && $v[1] === $v[2] && $v[3] === $v[4] && $v[4] === $v[5] && $v[6] === $v[7]) $can[] = $v[7];
    if ($v[0] === $v[3] && $v[3] === $v[6] && $v[1] === $v[4] && $v[4] === $v[7] && $v[2] === $v[5]) $can[] = $v[5];
    $set = array_slice($v, 0, 3);
    $left = array_values(array_diff($set, [$v[6], $v[7]]));
    if (count(array_unique($set)) === 3 && !array_diff($set, array_slice($v, 3, 3)) && count($left) === 1 && !array_diff([$v[6], $v[7]], $set)
        && count(array_unique([$v[0], $v[3], $v[6]])) === 3 && count(array_unique([$v[1], $v[4], $v[7]])) === 3 && $v[2] !== $v[5]) $can[] = $left[0];
    if (is_int($v[0]) && $v[0] + $v[1] === $v[2] && $v[3] + $v[4] === $v[5]) $can[] = $v[6] + $v[7];
    return array_values(array_unique($can));
};

/** Name of the flat shape where a plane [normal, distance] meets a solid, measured on the faces that the picture is drawn from. */
$section = function (array $faces, array $p): string {
    $n = array_slice($p, 0, 3);
    $dot = fn($a, $b) => $a[0] * $b[0] + $a[1] * $b[1] + $a[2] * $b[2];
    $u = abs($n[2]) > 0.99 ? [1, 0, 0] : [-$n[1], $n[0], 0];
    $u = array_map(fn($v) => $v / sqrt($dot($u, $u)), $u);
    $v = [$n[1] * $u[2] - $n[2] * $u[1], $n[2] * $u[0] - $n[0] * $u[2], $n[0] * $u[1] - $n[1] * $u[0]];
    $pts = [];
    foreach ($faces as [$face]) foreach ($face as $i => $a) {
        $b = $face[($i + 1) % count($face)];
        [$da, $db] = [$dot($a, $n) - $p[3], $dot($b, $n) - $p[3]];
        if (abs($da) < 1e-9) $pts[] = [$dot($a, $u), $dot($a, $v)];
        if ($da * $db < -1e-12) {
            $c = array_map(fn($i) => $a[$i] + ($b[$i] - $a[$i]) * $da / ($da - $db), [0, 1, 2]);
            $pts[] = [$dot($c, $u), $dot($c, $v)];
        }
    }
    if (count($pts) < 3) return 'none';
    // Corners of the shape, in order: walk around the middle and leave out points on a straight side.
    $m = [(max(array_column($pts, 0)) + min(array_column($pts, 0))) / 2, (max(array_column($pts, 1)) + min(array_column($pts, 1))) / 2];
    usort($pts, fn($a, $b) => atan2($a[1] - $m[1], $a[0] - $m[0]) <=> atan2($b[1] - $m[1], $b[0] - $m[0]));
    $around = [];
    foreach ($pts as $q) if (!array_filter($around, fn($o) => hypot($o[0] - $q[0], $o[1] - $q[1]) < 1e-6)) $around[] = $q;
    $k = count($around);
    $corner = [];
    foreach ($around as $i => $q) {
        [$a, $b] = [$around[($i + $k - 1) % $k], $around[($i + 1) % $k]];
        if (abs(($q[0] - $a[0]) * ($b[1] - $q[1]) - ($q[1] - $a[1]) * ($b[0] - $q[0])) > 1e-4) $corner[] = $q;
    }
    $k = count($corner);
    $side = array_map(fn($i) => hypot($corner[$i][0] - $corner[($i + 1) % $k][0], $corner[$i][1] - $corner[($i + 1) % $k][1]), array_keys($corner));
    if ($k === 3) return 'triangle';
    if ($k === 4) {
        $square = abs(hypot($corner[0][0] - $corner[2][0], $corner[0][1] - $corner[2][1]) - hypot($corner[1][0] - $corner[3][0], $corner[1][1] - $corner[3][1])) < 0.01;
        return !$square ? 'other' : (max($side) - min($side) < 0.02 ? 'square' : 'rectangle');
    }
    if ($k === 6) return 'hexagon';
    if ($k < 12) return 'other';
    if (max($side) > 1.5) return 'half circle';
    $r = array_map(fn($q) => hypot($q[0] - $m[0], $q[1] - $m[1]), $corner);
    return max($r) / min($r) < 1.03 ? 'circle' : 'oval';
};

$bank = json_decode((string)file_get_contents("$root/data/bank/logic.json"), true, 512, JSON_THROW_ON_ERROR);
$perTopic = array_count_values(array_column($bank, 'topic'));
$expected = ['Cube Counting', 'Mental Rotation', 'Odd One Out', 'Cube Nets', 'Dice Logic', 'Views of a Solid', '3D Pattern Series', '3D Matrix Patterns',
    'Missing Piece', 'Painted Block', 'Paper Folding', 'Cut the Solid'];
$check(!array_diff($expected, array_keys($perTopic)) && count($perTopic) === 12, 'topics: ' . implode(', ', array_keys($perTopic)));
$check(count($bank) >= 300, 'the bank needs at least 300 questions so that each random 100 differs, found ' . count($bank));
$seen = [];
$slots = [];
$solved = 0;
foreach ($bank as $i => $q) {
    $label = 'logic #' . ($i + 1) . " ({$q['topic']})";
    $fig = json_decode($q['figure'], true, 512, JSON_THROW_ON_ERROR);
    $check(!isset($seen[$q['stem'] . $q['figure']]), "$label repeats another question");
    $seen[$q['stem'] . $q['figure']] = true;
    $slots[$q['correct_choice']] = ($slots[$q['correct_choice']] ?? 0) + 1;
    $visual = isset($fig['A']);
    if ($visual) {
        $check($q['choices'] === ['A' => 'Figure A', 'B' => 'Figure B', 'C' => 'Figure C', 'D' => 'Figure D'], "$label choice texts");
        $check(count(array_unique(array_map('json_encode', array_intersect_key($fig, $q['choices'])))) === 4, "$label has two equal pictures");
    }
    // $right = letters that a correct solver could pick; it must be exactly the answer key.
    $text = fn(string $answer) => array_keys($q['choices'], $answer, true);
    $pics = fn(callable $ok) => array_values(array_filter(['A', 'B', 'C', 'D'], fn($c) => $ok($fig[$c])));
    $right = [];
    switch ($q['topic']) {
        case 'Cube Counting':
            $n = count($fig['q']['c']);
            if (str_contains($q['stem'], 'How many cubes are in this stack')) $right = $text((string)$n);
            elseif (preg_match('/solid block (\d) wide, (\d) deep and (\d) high/', $q['stem'], $m)) $right = $text((string)($m[1] * $m[2] * $m[3] - $n));
            elseif (str_contains($q['stem'], 'cannot be seen')) {
                // A cube is out of sight when cubes cover all three faces that point to the viewer. Unit-cube stacks that only step
                // down toward the viewer need nothing more, and the generator promises that shape for these questions.
                $has = array_flip(array_map(fn($c) => implode(',', array_slice($c, 0, 3)), $fig['q']['c']));
                $h = $heights($fig['q']['c']);
                foreach ($h as $x => $col) foreach ($col as $y => $z) {
                    $check(($h[$x + 1][$y] ?? 0) <= $z && ($h[$x][$y + 1] ?? 0) <= $z, "$label steps up toward the viewer");
                }
                $hidden = array_filter($fig['q']['c'], fn($c) => isset($has[($c[0] + 1) . ",$c[1],$c[2]"], $has["$c[0]," . ($c[1] + 1) . ",$c[2]"], $has["$c[0],$c[1]," . ($c[2] + 1)]));
                $right = $text((string)count($hidden));
            }
            break;
        case 'Mental Rotation':
            $all = $poses($fig['q']['c']);
            $right = $pics(fn($p) => isset($all[place($p['c'])]));
            break;
        case 'Odd One Out':
            foreach (['A', 'B', 'C', 'D'] as $c) {
                $all = $poses($fig[$c]['c']);
                if (count($pics(fn($p) => isset($all[place($p['c'])]))) === 1) $right[] = $c;
            }
            break;
        case 'Cube Nets':
            $f = $fold($fig['q']['c']);
            $check(count($f) === 6, "$label net does not fold into a cube");
            if (preg_match('/opposite the (.+?)\?/', $q['stem'], $m)) {
                $pos = array_search(strtolower($m[1]), array_map(fn($s) => strtolower(SYMBOLS[$s][0]), $f), true);
                $right = $text(SYMBOLS[$f[$pos ^ 1]][0]);
            } else {
                $ok = $corners($f);
                $right = $pics(fn($p) => in_array(implode(' ', $p['s']), $ok, true));
            }
            break;
        case 'Dice Logic':
            preg_match('/opposite the (.+?)\?/', $q['stem'], $m);
            $views = array_map(fn($v) => implode(' ', $v['s']), $fig['q']['i']);
            $names = array_values(array_unique(array_merge(...array_column($fig['q']['i'], 's'))));
            $check(count($names) === 6, "$label does not show all six pictures");
            $found = [];
            // Try every way to put six pictures on a cube.
            $try = function (array $f, array $rest) use (&$try, &$found, $views, $corners, $m): void {
                if (!$rest) {
                    if (array_diff($views, $corners($f))) return;
                    $pos = array_search(strtolower($m[1]), array_map(fn($s) => strtolower(SYMBOLS[$s][0]), $f), true);
                    $found[SYMBOLS[$f[$pos ^ 1]][0]] = true;
                    return;
                }
                foreach ($rest as $k => $s) $try([...$f, $s], array_diff_key($rest, [$k => 1]));
            };
            $try([$names[0]], array_slice($names, 1));   // the first picture may sit on face 0: turning the cube changes nothing
            foreach (array_keys($found) as $name) array_push($right, ...$text($name));
            break;
        case 'Views of a Solid':
            $h = $heights($fig['q']['c']);
            [$w, $d] = $fig['q']['f'];
            $top = max(array_map('max', $h));
            $grid = [];
            if (str_contains($q['stem'], 'TOP')) {
                for ($y = 0; $y < $d; $y++) { $r = ''; for ($x = 0; $x < $w; $x++) $r .= isset($h[$x][$y]) ? '1' : '0'; $grid[] = $r; }
            } else {
                $front = str_contains($q['stem'], 'FRONT?');
                $check($front || str_contains($q['stem'], 'RIGHT'), "$label asks for an unknown side");
                for ($z = $top; $z >= 1; $z--) {
                    $r = '';
                    if ($front) for ($x = 0; $x < $w; $x++) $r .= max($h[$x] ?? [0]) >= $z ? '1' : '0';
                    else for ($y = $d - 1; $y >= 0; $y--) $r .= max(array_map(fn($col) => $col[$y] ?? 0, $h)) >= $z ? '1' : '0';
                    $grid[] = $r;
                }
            }
            $right = $pics(fn($p) => $trim($p['g']) === $trim($grid));
            break;
        case '3D Pattern Series':
            $steps = array_column($fig['q']['i'], 'c');
            if (preg_match('/How many cubes will step (\d) have/', $q['stem'], $m)) {
                $n = array_map('count', $steps);
                // Differences of these patterns end in a constant row after at most three levels, which the answer must continue.
                $rules = ['stairs' => fn($k) => $k * ($k + 1) / 2, 'stairs2' => fn($k) => $k * ($k + 1), 'widestairs' => fn($k) => $k * $k * ($k + 1) / 2,
                    'pile' => fn($k) => $k * ($k + 1) * ($k + 2) / 6, 'pyramid' => fn($k) => $k * ($k + 1) * (2 * $k + 1) / 6, 'block' => fn($k) => $k ** 3,
                    'flat' => fn($k) => $k * $k, 'slab' => fn($k) => 2 * $k * $k];
                for ($a = 1; $a <= 9; $a++) for ($b = 1; $b <= 9; $b++) $rules["$a+$b"] = fn($k) => $a + $b * ($k - 1);
                $can = [];
                foreach ($rules as $rule) if ($n === [(int)$rule(1), (int)$rule(2), (int)$rule(3)]) $can[(int)$rule((int)$m[1])] = true;
                foreach (array_keys($can) as $v) array_push($right, ...$text((string)$v));
                $check(count($can) === 1, "$label growth rule is not clear");
            } elseif (str_contains($q['stem'], 'turns')) {
                $turn = place(array_map($turnZ, $steps[0])) === place($steps[1]) ? 1 : 3;
                $next = $steps[2];
                for ($k = 0; $k < $turn; $k++) $next = array_map($turnZ, $next);
                $before = $steps[0];
                for ($k = 0; $k < 2 * $turn; $k++) $before = array_map($turnZ, $before);
                $check(place($before) === place($steps[2]), "$label does not turn evenly");
                $right = $pics(fn($p) => place($p['c']) === place($next));
            } else {
                $ring = ['0,0', '1,0', '2,0', '2,1', '2,2', '1,2', '0,2', '0,1'];
                $where = function (array $cubes) use ($ring): array {
                    $at = [];
                    foreach ($cubes as $c) if ($c[2] === 1) $at[$c[3] ?? ''] = array_search("$c[0],$c[1]", $ring, true);
                    ksort($at);
                    return $at;
                };
                [$a, $b, $c] = array_map($where, $steps);
                $want = [];
                foreach ($a as $k => $p) {
                    $check(($b[$k] - $p + 8) % 8 === ($c[$k] - $b[$k] + 8) % 8, "$label does not move evenly");
                    $want[$k] = ($c[$k] + $c[$k] - $b[$k] + 8) % 8;
                }
                $right = $pics(fn($p) => $where($p['c']) === $want);
            }
            break;
        case '3D Matrix Patterns':
            $cells = $fig['q']['i'];
            $want = [];
            foreach (['s', 'k', 'n'] as $part) {
                $can = $ninth(array_column($cells, $part));
                $check(count($can) === 1, "$label rule for $part is not clear");
                $want[$part] = $can[0] ?? null;
            }
            $right = $pics(fn($p) => $p['s'] === $want['s'] && $p['k'] === $want['k'] && $p['n'] === $want['n']);
            break;
        case 'Missing Piece':
            $check((bool)preg_match('/full block (\d) wide, (\d) deep and (\d) high/', $q['stem'], $m), "$label size of the block");
            $check($fig['q']['f'] === [(int)$m[1], (int)$m[2]] && $fig['q']['b'] === (int)$m[3], "$label outline differs from the text");
            $has = array_flip(array_map(fn($c) => implode(',', $c), $fig['q']['c']));
            $gap = [];
            for ($x = 0; $x < $m[1]; $x++) for ($y = 0; $y < $m[2]; $y++) for ($z = 0; $z < $m[3]; $z++) {
                if (!isset($has["$x,$y,$z"])) $gap[] = [$x, $y, $z];
                else $check($z === 0 || isset($has["$x,$y," . ($z - 1)]), "$label has a hole under a cube");
            }
            $all = $poses($gap);
            $right = $pics(fn($p) => isset($all[place($p['c'])]));
            break;
        case 'Painted Block':
            $has = array_flip(array_map(fn($c) => implode(',', $c), $fig['q']['c']));
            $k = preg_match('/exactly (\d) painted/', $q['stem'], $m) ? (int)$m[1] : 0;
            $check($k > 0 || str_contains($q['stem'], 'no painted face'), "$label asks for an unknown number of faces");
            $check(str_contains($q['stem'], 'made of ' . count($has) . ' small cubes'), "$label number of small cubes");
            $sides = [[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, -1, 0], [0, 0, 1]];
            if (!str_contains($q['stem'], 'not on the bottom')) $sides[] = [0, 0, -1];
            $n = 0;
            foreach ($fig['q']['c'] as $c) $n += count(array_filter($sides, fn($s) => !isset($has[($c[0] + $s[0]) . ',' . ($c[1] + $s[1]) . ',' . ($c[2] + $s[2])]))) === $k ? 1 : 0;
            $right = $text((string)$n);
            break;
        case 'Cut the Solid':
            $z = 0;
            $want = [];
            foreach ($fig['q']['s'] as $s) {
                $faces = solid_faces($s, $z);
                $shape = $section($faces, $fig['q']['p']);
                if ($shape !== 'none') $want[] = $shape;
                $z = max(array_map(fn($f) => max(array_column($f[0], 2)), $faces));
            }
            $right = $pics(fn($p) => $p['s'] === $want);
            break;
        case 'Paper Folding':
            // Follows every small square of the sheet through the folds and looks for a hole where it lands.
            $steps = $fig['q']['i'];
            $punch = end($steps);
            $open = [];
            for ($x0 = 0; $x0 < 4; $x0++) for ($y0 = 0; $y0 < 4; $y0++) {
                [$x, $y, $l, $t, $r, $b] = [$x0, $y0, 0, 0, 3, 3];   // place of the square; first and last column and row of the folded sheet
                foreach (str_split($punch['d']) as $code) {
                    $midX = ($l + $r) / 2;
                    $midY = ($t + $b) / 2;
                    if ($code === 'R') { if ($x < $midX) $x = $l + $r - $x; $l = (int)ceil($midX); }
                    if ($code === 'L') { if ($x > $midX) $x = $l + $r - $x; $r = (int)floor($midX); }
                    if ($code === 'D') { if ($y < $midY) $y = $t + $b - $y; $t = (int)ceil($midY); }
                    if ($code === 'U') { if ($y > $midY) $y = $t + $b - $y; $b = (int)floor($midY); }
                    if ($code === 'X' && ($x - $l) + ($y - $t) < $r - $l) [$x, $y] = [$r - ($y - $t), $b - ($x - $l)];
                }
                if (in_array([$x, $y], $punch['h'], true)) $open[] = [$x0, $y0];
            }
            $check(count($steps) === strlen($punch['d']) + 1 && count($open) >= count($punch['h']) * 2, "$label punch goes through one layer only");
            $right = $pics(fn($p) => $p['h'] === $open);
            break;
    }
    $check($right === [$q['correct_choice']], "$label key {$q['correct_choice']}, solved " . (implode('/', $right) ?: 'none'));
    if ($right === [$q['correct_choice']]) $solved++;
    // Pictures: valid XML, no broken numbers, described for screen readers.
    $row = ['figure' => $q['figure'], 'choice_a' => $q['choices']['A'], 'choice_b' => $q['choices']['B'], 'choice_c' => $q['choices']['C'], 'choice_d' => $q['choices']['D']];
    $svgs = [question_figure($row), ...array_map(fn($c) => choice_html($row, $c), ['A', 'B', 'C', 'D'])];
    foreach ($svgs as $k => $svg) {
        $isPicture = $k === 0 ? isset($fig['q']) : $visual;
        $check($isPicture === str_contains($svg, '<svg'), "$label picture $k missing or not expected");
        if ($isPicture) $check(simplexml_load_string($svg, options: LIBXML_NOERROR | LIBXML_NOWARNING) !== false && !preg_match('/NAN|INF/', $svg) && preg_match('/aria-label="[^"]{5,}"/', $svg), "$label picture $k is broken");
    }
}
foreach ($slots as $letter => $n) $check(abs($n / count($bank) - 0.25) < 0.03, "answer $letter is used $n times");

// Questions without a picture keep their plain text, and text from the database is escaped.
$plain = ['figure' => null, 'choice_a' => '5 < 6'];
$check(question_figure($plain) === '' && choice_html($plain, 'A') === '5 &lt; 6', 'text questions changed');
$check(question_figure([]) === '' && question_figure(['figure' => 'not json']) === '' && question_figure(['figure' => '{"q":{"t":"<script>"}}']) === '', 'bad picture data must show nothing');

if ($failures) { fwrite(STDERR, implode("\n", $failures) . "\n"); exit(1); }
echo "$solved picture questions solved again from the picture data: every answer key is right and only one choice fits.\n";
