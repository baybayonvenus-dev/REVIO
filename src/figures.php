<?php
// 3D pictures for logic questions, drawn as SVG on the server (no image files, no JavaScript).
// questions.figure holds JSON: {"q": picture of the question, "A".."D": picture of each choice}. All parts are optional.
// Pictures by "t": cubes, dice, net, view, solids, row (steps or views side by side), grid (3 x 3 pattern with a missing cell).
// scripts/bank/logic3d.py writes this data. Its camera (figure_xy) must stay equal to the one here.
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

/** Screen position of a point: x runs right, y runs toward the front, z runs up. Seen from 35 degrees to the right and 28 degrees above. */
function figure_xy(float $x, float $y, float $z, float $edge = CUBE_EDGE): array
{
    return [round($edge * (0.8192 * $x - 0.5736 * $y), 1), round($edge * (0.4695 * (0.5736 * $x + 0.8192 * $y) - 0.8829 * $z), 1)];
}

function figure_polygon(array $points, string $fill, string $edge): string
{
    return '<path d="M' . implode('L', array_map(fn($p) => "$p[0] $p[1]", $points)) . 'z" fill="' . $fill . '" stroke="' . $edge . '"/>';
}

/** One picture as [svg markup, left, top, width, height, description], or null when the data is not a known picture. */
function figure_draw(mixed $f): ?array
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
            $cols = $grid ? 3 : count($items) + ($next ? 1 : 0);
            for ($k = 0; $k < count($items) + ($next ? 1 : 0); $k++) {
                $x = ($k % $cols) * ($w + 10);
                $y = intdiv($k, $cols) * ($h + 10);
                $ask = $k === count($items);
                $svg .= "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"12\" fill=\"" . ($ask ? '#ebf1ff' : '#fbfcff') . '" stroke="' . ($ask ? '#1f5af0" stroke-dasharray="6 5' : '#d4def2') . '"/>';
                if ($ask) $svg .= '<text x="' . ($x + $w / 2) . '" y="' . ($y + $h / 2 + 14) . '" text-anchor="middle" font-size="40" font-weight="900" fill="#1f5af0" stroke="none">?</text>';
                else $svg .= '<g transform="translate(' . round($x + ($w - $items[$k][3]) / 2 - $items[$k][1], 1) . ' ' . round($y + ($h - $items[$k][4]) / 2 - $items[$k][2], 1) . ')">' . $items[$k][0] . '</g>';
                if (!$grid) $svg .= '<text x="' . ($x + $w / 2) . '" y="' . ($h + 20) . '" text-anchor="middle" font-size="14" font-weight="800" fill="#43507a" stroke="none">' . ($next ? 'Step ' : 'View ') . ($ask ? $f['n'] : $k + 1) . '</text>';
                $say[] = ($grid ? 'Cell ' : ($next ? 'Step ' : 'View ')) . ($ask && !$grid ? $f['n'] : $k + 1) . ': ' . ($ask ? 'missing' : $items[$k][5]);
            }
            $lines = intdiv(count($items) + ($next ? 1 : 0) - 1, $cols) + 1;
            return [$svg, -2, -2, $cols * ($w + 10) - 6, $lines * ($h + 10) - 6 + ($grid ? 0 : 20), implode('. ', $say)];
    }
    return null;
}

/** <svg> tag for a drawn picture. $min = smallest width and height of the frame, so choices of one question share one scale. */
function figure_svg(array $d, string $label, array $min = [0, 0]): string
{
    [$inner, $x, $y, $w, $h] = $d;
    $fw = max($w, $min[0]);
    $fh = max($h, $min[1]);
    $n = fn(float $v) => (string)round($v, 1);
    return '<svg xmlns="http://www.w3.org/2000/svg" class="figure" viewBox="' . $n($x - ($fw - $w) / 2) . ' ' . $n($y - ($fh - $h) / 2) . ' ' . $n($fw) . ' ' . $n($fh) . '" width="' . $n($fw) . '" height="' . $n($fh)
        . '" role="img" aria-label="' . e($label) . '" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round">' . $inner . '</svg>';
}

/** Picture of the question, or '' when it has none. */
function question_figure(array $q): string
{
    $d = figure_draw(json_decode((string)($q['figure'] ?? ''), true)['q'] ?? null);
    return $d ? '<div class="question-figure">' . figure_svg($d, $d[5]) . '</div>' : '';
}

/** A choice as safe HTML: its picture, or its text when it has none. */
function choice_html(array $q, string $letter): string
{
    $text = (string)($q['choice_' . strtolower($letter)] ?? '');
    $figure = json_decode((string)($q['figure'] ?? ''), true);
    if (!isset($figure[$letter])) return e($text);
    $all = array_filter(array_map(fn($c) => figure_draw($figure[$c] ?? null), array_combine(CHOICES, CHOICES)));
    return isset($all[$letter]) ? figure_svg($all[$letter], $text . ': ' . $all[$letter][5], [max(array_column($all, 3)), max(array_column($all, 4))]) : e($text);
}
