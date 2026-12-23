<?php
// 3D pictures and charts for questions, drawn as SVG on the server (no image files, no JavaScript).
// questions.figure holds JSON: {"q": picture of the question, "A".."D": picture of each choice}. All parts are optional.
// Pictures by "t": cubes, dice, net, view, solids, cut (a solid and a flat sheet through it), flat (shape of a cut), paper and sheet (paper folding),
// row (steps or views side by side), grid (3 x 3 pattern with a missing cell), bar, line, pie, table (charts).
// scripts/bank/logic3d.py and charts.py write this data. The camera in logic3d.py must stay equal to figure_xy() here, and in assets/turn.js.
declare(strict_types=1);

// Pictures on cube faces. All of them look the same after a quarter turn, so only their place matters. [name, color, drawing in a 1 x 1 square]
const SYMBOLS = [
    'circle' => ['Circle', '#e8394a', '<circle cx=".5" cy=".5" r=".29"/>'],
    'ring' => ['Ring', '#7048e8', '<circle cx=".5" cy=".5" r=".23" fill="none" stroke="#7048e8" stroke-width=".13"/>'],
    'square' => ['Square', '#1f5af0', '<path d="M.23.23h.54v.54h-.54z"/>'],
    'diamond' => ['Diamond', '#0f8a50', '<path d="M.5.13.87.5.5.87.13.5z"/>'],
    'plus' => ['Plus sign', '#d9620a', '<path d="M.41.18h.18v.23h.23v.18h-.23v.23h-.18v-.23h-.23v-.18h.23z"/>'],
    'cross' => ['X mark', '#0d1f5c', '<path d="M.25.25.75.75M.75.25.25.75" fill="none" stroke="#0d1f5c" stroke-width=".17"/>'],
    'star' => ['Star', '#a87400', '<path d="M.5.08.6.4.92.5.6.6.5.92.4.6.08.5.4.4z"/>'],
    'dots' => ['Four dots', '#0a7f8f', '<circle cx=".3" cy=".3" r=".11"/><circle cx=".7" cy=".3" r=".11"/><circle cx=".3" cy=".7" r=".11"/><circle cx=".7" cy=".7" r=".11"/>'],
];
// Paint for solids: [top, front, right side, edge, name]. The three differ in lightness too, for color-blind readers.
const PAINTS = [
    'b' => ['#8db0ff', '#3f72ee', '#2450bd', '#16307d', 'blue'],
    'o' => ['#ffd19b', '#f9993f', '#d56f17', '#7c3c05', 'orange'],
    'w' => ['#ffffff', '#e6ecf9', '#bac6e0', '#43507a', 'white'],
];
const CUBE_EDGE = 34;
// Chart colors, in fixed order. Checked for color-blind readers; every slice and series also has a text label.
const CHART_COLORS = ['#2a5fe0', '#eb6834', '#1baf7a', '#8b5cf6', '#eda100'];

/** Screen position of a point: x runs right, y runs toward the front, z runs up. Seen from 35 degrees to the right and 28 degrees above. */
function figure_xy(float $x, float $y, float $z, float $edge = CUBE_EDGE): array
{
    return [round($edge * (0.8192 * $x - 0.5736 * $y), 1), round($edge * (0.4695 * (0.5736 * $x + 0.8192 * $y) - 0.8829 * $z), 1)];
}

function figure_polygon(array $points, string $fill, string $edge): string
{
    return '<path d="M' . implode('L', array_map(fn($p) => "$p[0] $p[1]", $points)) . 'z" fill="' . $fill . '" stroke="' . $edge . '"/>';
}

/** Corner points of a solid that stands at height $z0, face by face: [points, is the face part of a round side]. */
function solid_faces(string $name, float $z0 = 0): array
{
    $ring = fn(int $n, float $z, float $r = 1, float $turn = 0) => array_map(fn($i) => [$r * cos(deg2rad($turn + 360 * $i / $n)), $r * sin(deg2rad($turn + 360 * $i / $n)), $z0 + $z], range(0, $n - 1));
    $flat = fn(float $x, float $y, float $z) => [[$x, $y, $z0 + $z], [-$x, $y, $z0 + $z], [-$x, -$y, $z0 + $z], [$x, -$y, $z0 + $z]];
    $prism = function (array $low, array $high, bool $round = false): array {
        $faces = [[$low, false], [$high, false]];
        foreach ($low as $i => $p) {
            $j = ($i + 1) % count($low);
            $faces[] = [[$p, $low[$j], $high[$j], $high[$i]], $round];
        }
        return $faces;
    };
    $point = function (array $low, float $z, bool $round = false) use ($z0): array {
        $faces = [[$low, false]];
        foreach ($low as $i => $p) $faces[] = [[$p, $low[($i + 1) % count($low)], [0, 0, $z0 + $z]], $round];
        return $faces;
    };
    $ball = function (int $from, float $middle) use ($ring): array {   // bands of 15 degrees up to the top
        $faces = [];
        for ($a = $from; $a < 90; $a += 15) {
            [$low, $high] = array_map(fn($a) => $ring(36, $middle + sin(deg2rad($a)), cos(deg2rad($a))), [$a, $a + 15]);
            foreach ($low as $i => $p) $faces[] = [[$p, $low[($i + 1) % 36], $high[($i + 1) % 36], $high[$i]], true];
        }
        return $faces;
    };
    return match ($name) {
        'cube' => $prism($flat(1, 1, 0), $flat(1, 1, 2)),
        'box' => $prism($flat(1.5, 0.9, 0), $flat(1.5, 0.9, 1.4)),
        'cylinder' => $prism($ring(48, 0), $ring(48, 2.8), true),
        'cone' => $point($ring(48, 0), 2.2, true),
        'pyramid' => $point($flat(1, 1, 0), 2),
        'ball' => $ball(-90, 1),
        'dome' => [[$ring(36, 0), false], ...$ball(0, 0)],
        'prism3' => $prism($ring(3, 0, 1, 90), $ring(3, 2.4, 1, 90)),
        'prism6' => $prism($ring(6, 0), $ring(6, 2.2)),
        'tent' => [[$flat(1.5, 1, 0), false], ...array_map(fn($p) => [$p, false], [
            [[-1.5, 1, $z0], [1.5, 1, $z0], [1.5, 0, $z0 + 1.8], [-1.5, 0, $z0 + 1.8]], [[-1.5, -1, $z0], [1.5, -1, $z0], [1.5, 0, $z0 + 1.8], [-1.5, 0, $z0 + 1.8]],
            [[1.5, 1, $z0], [1.5, -1, $z0], [1.5, 0, $z0 + 1.8]], [[-1.5, 1, $z0], [-1.5, -1, $z0], [-1.5, 0, $z0 + 1.8]]])],
    };
}

/** Outline around flat points, in order. */
function figure_hull(array $points): array
{
    usort($points, fn($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
    $half = function (array $points): array {
        $out = [];
        foreach ($points as $p) {
            while (($n = count($out)) > 1 && ($out[$n - 1][0] - $out[$n - 2][0]) * ($p[1] - $out[$n - 2][1]) - ($out[$n - 1][1] - $out[$n - 2][1]) * ($p[0] - $out[$n - 2][0]) <= 0) array_pop($out);
            $out[] = $p;
        }
        array_pop($out);
        return $out;
    };
    return [...$half($points), ...$half(array_reverse($points))];
}

/** Solids on top of each other with a flat sheet through them: [svg, points]. $open leaves out the front part and paints the cut face. */
function figure_cut(array $solids, array $plane, bool $open): array
{
    [$nx, $ny, $nz, $far] = $plane;
    $side = fn(array $p) => $p[0] * $nx + $p[1] * $ny + $p[2] * $nz - $far;
    $flat = fn(array $points) => array_map(fn($p) => figure_xy($p[0], $p[1], $p[2], 46), $points);
    [$top, $front, $right, $edge] = array_map(fn($c) => sscanf($c, '#%2x%2x%2x'), array_slice(PAINTS['b'], 0, 4));
    $line = PAINTS['b'][3];
    $behind = $before = '';
    $all = $met = [];
    $z = 0;
    foreach ($solids as $name) {
        $faces = solid_faces($name, $z);
        $corners = array_merge(...array_column($faces, 0));
        $middle = array_map(fn($i) => array_sum(array_column($corners, $i)) / count($corners), [0, 1, 2]);
        $z = max(array_column($corners, 2));
        foreach ([-1 => &$behind, 1 => &$before] as $keep => &$svg) {
            $drawn = $red = '';
            $kept = $cut = [];
            foreach ($faces as [$face, $round]) {
                $part = $edgeOfCut = [];
                foreach ($face as $i => $a) {
                    $b = $face[($i + 1) % count($face)];
                    [$da, $db] = [$side($a) * $keep, $side($b) * $keep];
                    if ($da >= 0) $part[] = $a;
                    if ($da * $db < 0) $part[] = $edgeOfCut[] = array_map(fn($k) => $a[$k] + ($b[$k] - $a[$k]) * $da / ($da - $db), [0, 1, 2]);
                    elseif ($da == 0) $edgeOfCut[] = $a;
                }
                if (count($part) < 3) continue;
                array_push($kept, ...$part);
                array_push($cut, ...$edgeOfCut);
                $n = [0, 0, 0];
                foreach ($face as $i => $a) {
                    $b = $face[($i + 1) % count($face)];
                    $n = [$n[0] + ($a[1] - $b[1]) * ($a[2] + $b[2]), $n[1] + ($a[2] - $b[2]) * ($a[0] + $b[0]), $n[2] + ($a[0] - $b[0]) * ($a[1] + $b[1])];
                }
                $size = sqrt($n[0] ** 2 + $n[1] ** 2 + $n[2] ** 2);
                $out = array_sum(array_map(fn($k) => $n[$k] * ($face[0][$k] - $middle[$k]), [0, 1, 2])) < 0 ? -1 : 1;
                $n = array_map(fn($v) => $v * $out / $size, $n);
                if ($n[0] * 0.5064 + $n[1] * 0.7233 + $n[2] * 0.4695 <= 0.001) continue;   // turned away from the viewer
                // The left side is a little lighter than the front, so round sides look round.
                $mix = fn($k) => (int)round($n[0] ** 2 * ($n[0] > 0 ? $right[$k] : ($front[$k] + $top[$k]) / 2) + $n[1] ** 2 * ($n[1] > 0 ? $front[$k] : $right[$k]) + $n[2] ** 2 * ($n[2] > 0 ? $top[$k] : $edge[$k]));
                $fill = sprintf('#%02x%02x%02x', $mix(0), $mix(1), $mix(2));
                $drawn .= figure_polygon($flat($part), $fill, $round ? $fill : $line);
                if ($keep === 1 && count($edgeOfCut) === 2) $red .= 'M' . implode('L', array_map(fn($p) => implode(' ', $p), $flat($edgeOfCut)));
            }
            if (count($kept) < 3) continue;
            $svg .= $drawn . figure_polygon(figure_hull($flat($kept)), 'none', $line);
            if ($open && $keep === -1 && count($cut) > 2) $svg .= figure_polygon(figure_hull($flat($cut)), '#ff9aa5', '#c81e30');
            if ($red) $svg .= "<path d=\"$red\" fill=\"none\" stroke=\"#e8394a\" stroke-width=\"3\"/>";   // where the sheet meets the outside
            array_push($all, ...$flat($kept));
            array_push($met, ...$cut);
        }
        unset($svg);
    }
    // The sheet: a rectangle in the plane, a little larger than the cut.
    $u = $nz > 0.99 ? [1, 0, 0] : [-$ny / hypot($nx, $ny), $nx / hypot($nx, $ny), 0];
    $v = [$ny * $u[2] - $nz * $u[1], $nz * $u[0] - $nx * $u[2], $nx * $u[1] - $ny * $u[0]];
    $along = fn(array $d) => array_map(fn($p) => $p[0] * $d[0] + $p[1] * $d[1] + $p[2] * $d[2], $met);
    [$u1, $u2, $v1, $v2] = [min($along($u)) - 0.45, max($along($u)) + 0.45, min($along($v)) - 0.45, max($along($v)) + 0.45];
    $sheet = $flat(array_map(fn($c) => array_map(fn($k) => $c[0] * $u[$k] + $c[1] * $v[$k] + $far * [$nx, $ny, $nz][$k], [0, 1, 2]), [[$u1, $v1], [$u2, $v1], [$u2, $v2], [$u1, $v2]]));
    $svg = $open ? $behind : $behind . '<g opacity=".5">' . figure_polygon($sheet, '#ff9aa5', '#c81e30') . '</g>' . $before;
    return [$svg, $open ? $all : [...$all, ...$sheet]];
}

/** Bar, line or pie chart in a 400 x 260 box: [svg, description]. The description holds all the numbers, for screen readers. */
function figure_chart(array $f): array
{
    $text = fn(float $x, float $y, string $t, string $anchor = 'middle', string $more = 'fill="#43507a"') => '<text x="' . round($x, 1) . '" y="' . round($y, 1) . "\" text-anchor=\"$anchor\" stroke=\"none\" font-size=\"14\" $more>" . e($t) . '</text>';
    $svg = $text(200, 16, $f['c'], 'middle', 'fill="#0d1f5c" font-weight="800"');
    if ($f['t'] === 'pie') {
        $say = [];
        $at = 0;
        foreach ($f['v'] as $i => $v) {
            [$a, $b] = [deg2rad($at * 3.6 - 90), deg2rad(($at + $v) * 3.6 - 90)];
            $m = ($a + $b) / 2;
            $at += $v;
            $xy = fn(float $angle, float $r) => round(200 + $r * cos($angle), 1) . ' ' . round(148 + $r * sin($angle), 1);
            $svg .= '<path d="M200 148L' . $xy($a, 88) . 'A88 88 0 ' . ($v > 50 ? 1 : 0) . ' 1 ' . $xy($b, 88) . 'z" fill="' . CHART_COLORS[$i] . '" stroke="#fff" stroke-width="2"/>';
            $x = 200 + 102 * cos($m);
            $y = 148 + 102 * sin($m);
            $anchor = abs(cos($m)) < 0.25 ? 'middle' : (cos($m) > 0 ? 'start' : 'end');
            $svg .= $text($x, $y - 2, $f['x'][$i], $anchor) . $text($x, $y + 14, "$v%", $anchor, 'fill="#0d1f5c" font-weight="800"');
            $say[] = $f['x'][$i] . " $v%";
        }
        return [$svg, 'Pie chart. ' . $f['c'] . ': ' . implode(', ', $say)];
    }
    $many = count($f['s']) > 1;
    [$left, $right, $low, $high] = [52, 396, 230, $many ? 52 : 34];
    $y = fn(float $v) => round($low - $v / $f['m'] * ($low - $high), 1);
    for ($v = 0; $v <= $f['m']; $v += $f['g']) $svg .= '<path d="M' . $left . ' ' . $y($v) . 'H' . $right . '" stroke="' . ($v ? '#dfe6f4' : '#8a97b8') . '" stroke-width="1"/>' . $text($left - 8, $y($v) + 5, number_format($v), 'end');
    $step = ($right - $left) / count($f['x']);
    foreach ($f['x'] as $i => $name) $svg .= $text($left + $step * ($i + 0.5), 249, $name);
    $say = [];
    foreach ($f['s'] as $k => [$name, $values]) {
        $color = CHART_COLORS[$k];
        if ($many) $svg .= '<rect x="' . (110 + $k * 110) . '" y="27" width="12" height="12" rx="3" fill="' . $color . '" stroke="none"/>' . $text(127 + $k * 110, 38, $name, 'start');
        $points = [];
        foreach ($values as $i => $v) {
            $x = $left + $step * ($i + 0.5);
            $points[] = round($x, 1) . ' ' . $y($v);
            if ($f['t'] === 'bar') {
                $w = $many ? 20 : 26;
                $x = round($many ? $x + ($k ? 1 : -1 - $w) : $x - $w / 2, 1);
                $svg .= "<path d=\"M$x {$low}V" . ($y($v) + 4) . 'q0-4 4-4h' . ($w - 8) . "q4 0 4 4V{$low}z\" fill=\"$color\" stroke=\"none\"/>";
            }
        }
        if ($f['t'] === 'line') $svg .= '<path d="M' . implode('L', $points) . "\" fill=\"none\" stroke=\"$color\" stroke-width=\"2\"/>"
            . implode('', array_map(fn($p) => '<circle cx="' . strtok($p, ' ') . '" cy="' . strtok(' ') . "\" r=\"5\" fill=\"$color\" stroke=\"#fff\" stroke-width=\"2\"/>", $points));
        $say[] = ($many ? "$name: " : '') . implode(', ', array_map(fn($x, $v) => "$x " . number_format($v), $f['x'], $values));
    }
    return [$svg, ucfirst($f['t']) . ' chart. ' . $f['c'] . '. ' . implode('; ', $say)];
}

/** Table of a question as HTML. */
function figure_table(array $f): string
{
    $row = fn(array $cells, string $tag) => '<tr>' . implode('', array_map(fn($c, $i) => $i ? "<$tag>" . e(is_int($c) ? number_format($c) : $c) . "</$tag>" : '<th scope="' . ($tag === 'td' ? 'row' : 'col') . '">' . e($c) . '</th>', $cells, array_keys($cells))) . '</tr>';
    return '<table class="figure-table"><caption>' . e($f['c']) . '</caption><thead>' . $row($f['h'], 'th') . '</thead><tbody>' . implode('', array_map(fn($r) => $row($r, 'td'), $f['r'])) . '</tbody></table>';
}

/** One picture as [svg markup, left, top, width, height, description], or null when the data is not a known picture. $review = drawn after the test, so it may show more. */
function figure_draw(mixed $f, bool $review = false): ?array
{
    if (!is_array($f)) return null;
    $box = fn(array $xs, array $ys, float $pad = 2) => [min($xs) - $pad, min($ys) - $pad, max($xs) - min($xs) + 2 * $pad, max($ys) - min($ys) + 2 * $pad];
    switch ($f['t'] ?? '') {
        case 'cubes':
            $svg = '';
            $points = [];
            $add = function (array $corners, string $fill, string $edge) use (&$svg, &$points): void {
                $p = array_map(fn($c) => figure_xy(...$c), $corners);
                array_push($points, ...$p);
                $svg .= figure_polygon($p, $fill, $edge);
            };
            [$w, $d] = $f['f'] ?? [0, 0];
            for ($x = 0; $x < $w; $x++) for ($y = 0; $y < $d; $y++) $add([[$x, $y, 0], [$x + 1, $y, 0], [$x + 1, $y + 1, 0], [$x, $y + 1, 0]], '#f1f5fd', '#c3cfe8');
            $cubes = $f['c'];
            $has = [];
            foreach ($cubes as $c) $has["$c[0],$c[1],$c[2]"] = true;
            usort($cubes, fn($a, $b) => $a[0] + $a[1] + $a[2] <=> $b[0] + $b[1] + $b[2]);   // far to near
            foreach ($cubes as $c) {
                [$x, $y, $z] = $c;
                [$top, $front, $side, $edge] = PAINTS[$c[3] ?? $f['k'] ?? 'b'];
                if (!isset($has["$x," . ($y + 1) . ",$z"])) $add([[$x, $y + 1, $z], [$x + 1, $y + 1, $z], [$x + 1, $y + 1, $z + 1], [$x, $y + 1, $z + 1]], $front, $edge);
                if (!isset($has[($x + 1) . ",$y,$z"])) $add([[$x + 1, $y, $z], [$x + 1, $y + 1, $z], [$x + 1, $y + 1, $z + 1], [$x + 1, $y, $z + 1]], $side, $edge);
                if (!isset($has["$x,$y," . ($z + 1)])) $add([[$x, $y, $z + 1], [$x + 1, $y, $z + 1], [$x + 1, $y + 1, $z + 1], [$x, $y + 1, $z + 1]], $top, $edge);
            }
            if (!empty($f['b'])) {   // dashed outline of the full block
                foreach ([[[0, $d, $f['b']], [0, $d, 0], [$w, $d, 0], [$w, 0, 0], [$w, 0, $f['b']], [0, 0, $f['b']], [0, $d, $f['b']], [$w, $d, $f['b']], [$w, 0, $f['b']]], [[$w, $d, $f['b']], [$w, $d, 0]]] as $path) {
                    $p = array_map(fn($c) => figure_xy(...$c), $path);
                    array_push($points, ...$p);
                    $svg .= '<path d="M' . implode('L', array_map(fn($c) => "$c[0] $c[1]", $p)) . '" fill="none" stroke="#e8394a" stroke-width="2" stroke-dasharray="6 5"/>';
                }
            }
            if (!empty($f['l'])) {   // arrow that points at the front side
                [$ax, $ay] = figure_xy($w / 2, $d + 1.05, 0);
                [$bx, $by] = figure_xy($w / 2, $d + 0.2, 0);
                [$lx, $ly] = figure_xy($w / 2 - 0.22, $d + 0.55, 0);
                [$rx, $ry] = figure_xy($w / 2 + 0.22, $d + 0.55, 0);
                $svg .= "<path d=\"M$ax {$ay}L$bx {$by}M$lx {$ly}L$bx {$by}L$rx $ry\" fill=\"none\" stroke=\"#e8394a\" stroke-width=\"3.5\"/>"
                    . '<text x="' . $ax . '" y="' . ($ay + 15) . '" text-anchor="middle" font-size="13" font-weight="800" fill="#c81e30" stroke="none">FRONT</text>';
                array_push($points, [$ax - 26, $ay], [$ax + 26, $ay + 18]);
            }
            return [$svg, ...$box(array_column($points, 0), array_column($points, 1)), 'Solid made of cubes'];
        case 'dice':
            $e = 62;
            $face = function (array $o, array $u, array $v, string $s, string $fill) use ($e): string {
                [$ox, $oy] = figure_xy(...[...$o, $e]);
                [$ux, $uy] = figure_xy(...[...$u, $e]);
                [$vx, $vy] = figure_xy(...[...$v, $e]);
                $m = implode(' ', array_map(fn($n) => round($n, 2), [$ux - $ox, $uy - $oy, $vx - $ox, $vy - $oy, $ox, $oy]));
                return '<g transform="matrix(' . $m . ')" stroke="none"><path d="M0 0h1v1H0z" fill="' . $fill . '" stroke="#43507a" stroke-width=".025"/><g fill="' . SYMBOLS[$s][1] . '">' . SYMBOLS[$s][2] . '</g></g>';
            };
            [$top, $front, $side] = $f['s'];
            $svg = $face([0, 1, 1], [1, 1, 1], [0, 1, 0], $front, '#eef2fb') . $face([1, 1, 1], [1, 0, 1], [1, 1, 0], $side, '#d5deef') . $face([0, 0, 1], [1, 0, 1], [0, 1, 1], $top, '#ffffff');
            $p = array_map(fn($c) => figure_xy(...[...$c, $e]), [[0, 0, 1], [1, 0, 1], [0, 1, 1], [0, 1, 0], [1, 1, 0], [1, 0, 0]]);
            return [$svg, ...$box(array_column($p, 0), array_column($p, 1)), sprintf('Cube with %s on top, %s in front, %s on the right side', ...array_map(fn($s) => strtolower(SYMBOLS[$s][0]), [$top, $front, $side]))];
        case 'net':
            $e = 46;
            $svg = '';
            $rows = [];
            foreach ($f['c'] as [$x, $y, $s]) {
                $svg .= '<g transform="translate(' . $x * $e . ' ' . $y * $e . ') scale(' . $e . ')" stroke="none"><path d="M0 0h1v1H0z" fill="#fff" stroke="#43507a" stroke-width=".04"/><g fill="' . SYMBOLS[$s][1] . '">' . SYMBOLS[$s][2] . '</g></g>';
                $rows[$y][$x] = strtolower(SYMBOLS[$s][0]) . ' in column ' . ($x + 1);
            }
            ksort($rows);
            array_walk($rows, function (&$r, $y) { ksort($r); $r = 'row ' . ($y + 1) . ': ' . implode(', ', $r); });
            $xs = array_column($f['c'], 0);
            $ys = array_column($f['c'], 1);
            return [$svg, ...$box([min($xs) * $e, (max($xs) + 1) * $e], [min($ys) * $e, (max($ys) + 1) * $e]), 'Flat net of a cube, ' . implode('; ', $rows)];
        case 'view':
            $e = 32;
            $svg = '';
            foreach ($f['g'] as $y => $r) foreach (str_split($r) as $x => $on) {
                if ($on === '1') $svg .= '<path d="M' . $x * $e . ' ' . $y * $e . "h{$e}v{$e}h-{$e}z\" fill=\"#8db0ff\" stroke=\"#16307d\"/>";
            }
            return [$svg, ...$box([0, strlen($f['g'][0]) * $e], [0, count($f['g']) * $e]), 'Flat view, squares from top to bottom: ' . implode(', ', array_map(fn($r) => implode(' ', array_map(fn($c) => $c === '1' ? 'filled' : 'empty', str_split($r))), $f['g']))];
        case 'solids':
            [$top, $front, $side, $edge, $color] = PAINTS[$f['k']];
            // Each solid is drawn in a 40 x 44 box.
            $one = match ($f['s']) {
                'cube' => "<path d=\"M3 13 23 18V41L3 36z\" fill=\"$front\"/><path d=\"M23 18 37 11V34L23 41z\" fill=\"$side\"/><path d=\"M3 13 17 6 37 11 23 18z\" fill=\"$top\"/>",
                'cylinder' => "<path d=\"M6 10V36A14 5.5 0 0 0 34 36V10z\" fill=\"$front\"/><path d=\"M25 11V41.4A14 5.5 0 0 0 34 36V10z\" fill=\"$side\" stroke=\"none\"/><path d=\"M6 10V36A14 5.5 0 0 0 34 36V10\" fill=\"none\"/><ellipse cx=\"20\" cy=\"10\" rx=\"14\" ry=\"5.5\" fill=\"$top\"/>",
                'cone' => "<path d=\"M20 3 5 36A15 5.5 0 0 0 35 36z\" fill=\"$front\"/><path d=\"M20 3 24 41.2A15 5.5 0 0 0 35 36z\" fill=\"$side\" stroke=\"none\"/><path d=\"M20 3 12 40 5 36z\" fill=\"$top\" stroke=\"none\"/><path d=\"M20 3 5 36A15 5.5 0 0 0 35 36z\" fill=\"none\"/>",
                'pyramid' => "<path d=\"M20 3 3 34 24 41z\" fill=\"$front\"/><path d=\"M20 3 24 41 37 31z\" fill=\"$side\"/>",
                'ball' => "<circle cx=\"20\" cy=\"24\" r=\"17\" fill=\"$front\"/><path d=\"M32 12A17 17 0 1 1 8 36 20 20 0 0 0 32 12z\" fill=\"$side\" stroke=\"none\"/><circle cx=\"20\" cy=\"24\" r=\"17\" fill=\"none\"/><ellipse cx=\"14\" cy=\"16\" rx=\"5\" ry=\"3.4\" transform=\"rotate(-35 14 16)\" fill=\"$top\" stroke=\"none\"/>",
            };
            $spots = [1 => [[26, 24]], [[4, 24], [48, 24]], [[26, 0], [4, 48], [48, 48]], [[4, 0], [48, 0], [4, 48], [48, 48]]][$f['n']];
            $svg = implode('', array_map(fn($s) => "<g transform=\"translate($s[0] $s[1])\">$one</g>", $spots));
            return ["<g stroke=\"$edge\">$svg</g>", 0, 0, 92, 92, "$f[n] $color $f[s]" . ($f['n'] > 1 ? 's' : '')];
        case 'cut':
            [$svg, $points] = figure_cut($f['s'], $f['p'], $review);
            return [$svg, ...$box(array_column($points, 0), array_column($points, 1)), implode(' with something on top: ', array_map(fn($s) => ['prism3' => 'triangle prism', 'prism6' => 'six-sided prism', 'dome' => 'half ball'][$s] ?? $s, $f['s']))
                . ($review ? ', opened at the cut' : ', cut by a flat sheet ' . ($f['p'][2] == 1 ? 'level with the floor' : ($f['p'][2] == 0 ? 'straight down' : 'at a slant')))];
        case 'flat':
            $svg = '';
            $y = 0;
            $one = count($f['s']) === 1;
            foreach ($f['s'] as $s) {   // from the bottom up, every shape 64 wide in a pile
                [$h, $draw] = match ($s) {
                    'circle' => [64, '<circle cx="0" cy="-32" r="32"/>'],
                    'oval' => [44, '<ellipse cx="0" cy="-22" rx="38" ry="22"/>'],
                    'square' => [64, '<path d="M-32 0v-64h64V0z"/>'],
                    'rectangle' => $one ? [52, '<path d="M-44 0v-52h88V0z"/>'] : [84, '<path d="M-32 0v-84h64V0z"/>'],
                    'triangle' => [58, '<path d="M-32 0h64L0-58z"/>'],
                    'hexagon' => [60, '<path d="M-17.3 0h34.6L34.6-30 17.3-60h-34.6L-34.6-30z"/>'],
                    'half circle' => [32, '<path d="M-32 0A32 32 0 0 1 32 0z"/>'],
                };
                $svg .= '<g transform="translate(0 ' . $y . ')" fill="#ffc2c8" stroke="#c81e30" stroke-width="2">' . $draw . '</g>';
                $y -= $h;
            }
            return [$svg, ...$box([-44, 44], [$y, 0]), implode(' on top of ', array_reverse($f['s']))];
        case 'sheet':
        case 'paper':
            // A sheet of 4 x 4 squares. d = folds so far (R L D U: that way; X: over the diagonal), h = holes.
            $e = 24;
            [$l, $t, $r, $b] = [0, 0, 4, 4];
            $dashed = $arrow = '';
            $shape = fn(int $l, int $t, int $r, int $b) => 'M' . $l * $e . ' ' . $t * $e . 'H' . $r * $e . 'V' . $b * $e . 'H' . $l * $e . 'z';
            $area = $shape(0, 0, 4, 4);
            $say = [];
            foreach (str_split($f['d'] ?? '') as $code) {
                $dashed = "<path d=\"$area\" fill=\"none\" stroke=\"#8a97b8\" stroke-dasharray=\"5 4\"/>";
                [$x, $y] = [($l + $r) / 2, ($t + $b) / 2];
                [$dx, $dy] = [($r - $l) / 4, ($b - $t) / 4];
                [$a, $z] = match ($code) { 'R' => [[-$dx, 0], [$dx, 0]], 'L' => [[$dx, 0], [-$dx, 0]], 'D' => [[0, -$dy], [0, $dy]], 'U' => [[0, $dy], [0, -$dy]], 'X' => [[-$dx, -$dy], [$dx * 0.8, $dy * 0.8]] };
                if ($code === 'R') $l = (int)$x; elseif ($code === 'L') $r = (int)$x; elseif ($code === 'D') $t = (int)$y; elseif ($code === 'U') $b = (int)$y;
                $area = $code === 'X' ? 'M' . $r * $e . ' ' . $t * $e . 'V' . $b * $e . 'H' . $l * $e . 'z' : $shape($l, $t, $r, $b);
                [$x1, $y1, $x2, $y2] = array_map(fn($v) => round($v * $e, 1), [$x + $a[0], $y + $a[1], $x + $z[0], $y + $z[1]]);
                $turn = round(rad2deg(atan2($y2 - $y1, $x2 - $x1)));
                $arrow = "<path d=\"M$x1 {$y1}L$x2 $y2\" fill=\"none\" stroke=\"#e8394a\" stroke-width=\"3\"/><path d=\"M-8-6 0 0-8 6\" transform=\"translate($x2 $y2) rotate($turn)\" fill=\"none\" stroke=\"#e8394a\" stroke-width=\"3\"/>";
                $say[] = ['R' => 'left half folded to the right', 'L' => 'right half folded to the left', 'D' => 'top half folded down', 'U' => 'bottom half folded up', 'X' => 'top left corner folded to the bottom right corner'][$code];
            }
            $svg = '<path d="' . $shape(0, 0, 4, 4) . '" fill="none" stroke="#d4def2"/>' . $dashed . "<path d=\"$area\" fill=\"" . ($say ? '#b9cdff' : '#fff') . '" stroke="#43507a"/>';
            $lines = '';
            $half = str_ends_with($f['d'] ?? '', 'X');   // a triangle: the lines start at its long side
            for ($i = 1; $i < 4; $i++) {
                if ($i > $l && $i < $r) $lines .= 'M' . $i * $e . ' ' . ($half ? $t + $r - $i : $t) * $e . 'V' . $b * $e;
                if ($i > $t && $i < $b) $lines .= 'M' . ($half ? $l + $b - $i : $l) * $e . ' ' . $i * $e . 'H' . $r * $e;
            }
            $svg .= "<path d=\"$lines\" fill=\"none\" stroke=\"" . ($say ? '#9db6f2' : '#d4def2') . '" stroke-width="1"/>' . (isset($f['h']) ? '' : $arrow);
            foreach ($f['h'] ?? [] as [$x, $y]) $svg .= '<circle cx="' . ($x + 0.5) * $e . '" cy="' . ($y + 0.5) * $e . '" r="7" fill="' . ($say ? '#fff' : '#43507a') . '" stroke="#43507a"/>';
            $holes = implode(', ', array_map(fn($h) => 'row ' . ($h[1] + 1) . ' column ' . ($h[0] + 1), $f['h'] ?? []));
            return [$svg, ...$box([0, 4 * $e], [0, 4 * $e]), ($say ? (isset($f['h']) ? 'folded sheet' : end($say)) : 'open sheet') . ($holes ? ', holes at ' . $holes : '')];
        case 'bar':
        case 'line':
        case 'pie':
            [$svg, $say] = figure_chart($f);
            return [$svg, 0, 0, 400, 260, $say];
        case 'row':
        case 'grid':
            $items = array_map('figure_draw', $f['i']);
            if (!$items || in_array(null, $items, true)) return null;
            $grid = $f['t'] === 'grid';
            $next = $grid || !empty($f['n']);   // a last cell with a question mark; n = its step number
            $w = max(array_column($items, 3)) + 16;
            $h = max(array_column($items, 4)) + 16;
            $svg = '';
            $say = [];
            $name = fn(int $k) => $f['w'][$k] ?? ($next ? 'Step ' . ($k === count($items) ? $f['n'] : $k + 1) : 'View ' . ($k + 1));
            $cols = $grid ? 3 : count($items) + ($next ? 1 : 0);
            for ($k = 0; $k < count($items) + ($next ? 1 : 0); $k++) {
                $x = ($k % $cols) * ($w + 10);
                $y = intdiv($k, $cols) * ($h + 10);
                $ask = $k === count($items);
                $svg .= "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"12\" fill=\"" . ($ask ? '#ebf1ff' : '#fbfcff') . '" stroke="' . ($ask ? '#1f5af0" stroke-dasharray="6 5' : '#d4def2') . '"/>';
                if ($ask) $svg .= '<text x="' . ($x + $w / 2) . '" y="' . ($y + $h / 2 + 14) . '" text-anchor="middle" font-size="40" font-weight="900" fill="#1f5af0" stroke="none">?</text>';
                else $svg .= '<g transform="translate(' . round($x + ($w - $items[$k][3]) / 2 - $items[$k][1], 1) . ' ' . round($y + ($h - $items[$k][4]) / 2 - $items[$k][2], 1) . ')">' . $items[$k][0] . '</g>';
                if (!$grid) $svg .= '<text x="' . ($x + $w / 2) . '" y="' . ($h + 20) . '" text-anchor="middle" font-size="14" font-weight="800" fill="#43507a" stroke="none">' . e($name($k)) . '</text>';
                $say[] = ($grid ? 'Cell ' . ($k + 1) : $name($k)) . ': ' . ($ask ? 'missing' : $items[$k][5]);
            }
            $lines = intdiv(count($items) + ($next ? 1 : 0) - 1, $cols) + 1;
            return [$svg, -2, -2, $cols * ($w + 10) - 6, $lines * ($h + 10) - 6 + ($grid ? 0 : 20), implode('. ', $say)];
    }
    return null;
}

/** <svg> tag for a drawn picture. $min = smallest width and height of the frame, so choices of one question share one scale. $data = extra attributes. */
function figure_svg(array $d, string $label, array $min = [0, 0], string $data = ''): string
{
    [$inner, $x, $y, $w, $h] = $d;
    $fw = max($w, $min[0]);
    $fh = max($h, $min[1]);
    $n = fn(float $v) => (string)round($v, 1);
    return '<svg xmlns="http://www.w3.org/2000/svg" class="figure" viewBox="' . $n($x - ($fw - $w) / 2) . ' ' . $n($y - ($fh - $h) / 2) . ' ' . $n($fw) . ' ' . $n($fh) . '" width="' . $n($fw) . '" height="' . $n($fh)
        . '" role="img" aria-label="' . e($label) . '" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round"' . $data . '>' . $inner . '</svg>';
}

/** Attribute that lets assets/turn.js turn a solid made of cubes. Only for pages shown after the test. */
function figure_solid(array $f, bool $review): string
{
    return $review && $f['t'] === 'cubes' ? ' data-solid="' . e(json_encode($f)) . '"' : '';
}

/** Picture of the question, or '' when it has none. $review = shown after the test: solids can be turned, and a cut solid is also shown open. */
function question_figure(array $q, bool $review = false): string
{
    $f = json_decode((string)($q['figure'] ?? ''), true)['q'] ?? null;
    if (($f['t'] ?? '') === 'table') return '<div class="question-figure">' . figure_table($f) . '</div>';
    $d = figure_draw($f);
    if (!$d) return '';
    $svg = figure_svg($d, $d[5], [0, 0], figure_solid($f, $review));
    if ($review && $f['t'] === 'cut') $svg .= figure_svg($d = figure_draw($f, true), $d[5]);
    return '<div class="question-figure' . (in_array($f['t'], ['bar', 'line', 'pie'], true) ? ' chart' : '') . '">' . $svg . '</div>';
}

/** A choice as safe HTML: its picture, or its text when it has none. */
function choice_html(array $q, string $letter, bool $review = false): string
{
    $text = (string)($q['choice_' . strtolower($letter)] ?? '');
    $figure = json_decode((string)($q['figure'] ?? ''), true);
    if (!isset($figure[$letter])) return e($text);
    $all = array_filter(array_map(fn($c) => figure_draw($figure[$c] ?? null), array_combine(CHOICES, CHOICES)));
    return isset($all[$letter]) ? figure_svg($all[$letter], $text . ': ' . $all[$letter][5], [max(array_column($all, 3)), max(array_column($all, 4))], figure_solid($figure[$letter], $review)) : e($text);
}
