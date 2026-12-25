<?php
// Pattern pictures and charts for questions, drawn as SVG on the server (no image files, no JavaScript).
// questions.figure holds JSON: {"q": picture of the question, "A".."D": picture of each choice}. All parts are optional.
// Pictures by "t": box (shapes and lines in a frame), tile (small colored squares), cells (boxes side by side or in rows, null = the missing one),
// bar, line, pie, table (charts). scripts/bank/abstract.py and charts.py write this data.
declare(strict_types=1);

// Colors of a pattern, named by scripts/bank/abstract.py: [paint, name].
const FILLS = ['w' => ['#ffffff', 'white'], 'g' => ['#a9b7d4', 'gray'], 'k' => ['#14204a', 'black']];
const INK = '#14204a';
// Shapes around 0,0 with a radius of 1, pointing up: [drawing, name].
const SHAPES = [
    'circle' => ['<circle r="1"/>', 'circle'],
    'square' => ['<path d="M-.86-.86H.86V.86H-.86z"/>', 'square'],
    'triangle' => ['<path d="M0-1.1.95.6H-.95z"/>', 'triangle'],
    'diamond' => ['<path d="M0-1.15.75 0 0 1.15-.75 0z"/>', 'diamond'],
    'pentagon' => ['<path d="M0-1.05 1-.32.62.85H-.62L-1-.32z"/>', 'pentagon'],
    'hexagon' => ['<path d="M0-1.05.91-.52V.52L0 1.05-.91.52V-.52z"/>', 'hexagon'],
    'star' => ['<path d="M0-1.15.28-.38 1.09-.36.45.15.68.93 0 .48-.68.93-.45.15-1.09-.36-.28-.38z"/>', 'star'],
    'plus' => ['<path d="M-.34-1H.34V-.34H1V.34H.34V1H-.34V.34H-1V-.34H-.34z"/>', 'plus sign'],
    'arrow' => ['<path d="M0-1.05.8-.1H.32V1H-.32V-.1H-.8z"/>', 'arrow'],
    'half' => ['<path d="M-1 .5A1 1 0 0 1 1 .5z"/>', 'half circle'],
    'drop' => ['<path d="M0-1.15C.35-.5.78-.15.78.35A.78.78 0 0 1-.78.35C-.78-.15-.35-.5 0-1.15z"/>', 'drop'],
    'flag' => ['<path d="M-.75-1H-.45L.85-.45-.45.1V1H-.75z"/>', 'flag'],
    'ell' => ['<path d="M-.7-1H-.05V.35H.8V1H-.7z"/>', 'L shape'],
];
const CHART_COLORS = ['#2a5fe0', '#eb6834', '#1baf7a', '#8b5cf6', '#eda100'];   // fixed order, checked for color-blind readers; every slice and series also has a text label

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

/** Shapes and lines in a 100 x 100 frame: [svg, description]. g = squares per side of a board, p = show the nine dots that lines join. */
function figure_box(array $f): array
{
    $svg = '<rect x="1" y="1" width="98" height="98" rx="9" fill="#fff" stroke="#8a97b8" stroke-width="2"/>';
    if (isset($f['g'])) {
        $lines = '';
        for ($i = 1; $i < $f['g']; $i++) {
            $at = round(100 * $i / $f['g'], 1);
            $lines .= "M$at 1V99M1 {$at}H99";
        }
        $svg .= '<path d="' . $lines . '" fill="none" stroke="#c3cfe8" stroke-width="1.5"/>';
    }
    if (isset($f['p'])) foreach ([14, 50, 86] as $x) foreach ([14, 50, 86] as $y) $svg .= "<circle cx=\"$x\" cy=\"$y\" r=\"2.6\" fill=\"#a9b7d4\"/>";
    $place = fn(float $x, float $y) => ($y < 34 ? 'top' : ($y > 66 ? 'bottom' : 'middle')) . ' ' . ($x < 34 ? 'left' : ($x > 66 ? 'right' : 'center'));
    $say = [];
    foreach ($f['s'] ?? [] as [$name, $x, $y, $r, $turn, $fill]) {
        $svg .= "<g transform=\"translate($x $y)" . ($turn ? " rotate($turn)" : '') . " scale($r)\" fill=\"" . FILLS[$fill][0] . '" stroke="' . INK . '" stroke-width="' . round(($r > 9 ? 2.6 : 2) / $r, 3) . '">' . SHAPES[$name][0] . '</g>';
        $say[] = FILLS[$fill][1] . ' ' . SHAPES[$name][1] . ' ' . $place($x, $y) . ($turn ? " turned $turn degrees" : '');
    }
    foreach ($f['l'] ?? [] as [$a, $b, $c, $d]) $say[] = 'line from ' . $place($a, $b) . ' to ' . $place($c, $d);
    if (!empty($f['l'])) $svg .= '<path d="' . implode('', array_map(fn($l) => "M$l[0] $l[1]L$l[2] $l[3]", $f['l'])) . '" fill="none" stroke="' . INK . '" stroke-width="4.5"/>';
    return [$svg, implode(', ', $say)];
}

/** One picture as [svg markup, left, top, width, height, description], or null when the data is not a known picture. */
function figure_draw(mixed $f): ?array
{
    if (!is_array($f)) return null;
    switch ($f['t'] ?? '') {
        case 'box':
            [$svg, $say] = figure_box($f);
            return [$svg, 0, 0, 100, 100, $say];
        case 'tile':
            // w g k = colors, o = circle, p = plus sign, ? = the missing piece
            $e = 26;
            $size = count($f['c']) * $e;
            $svg = $gone = '';
            $names = ['w' => 'white', 'g' => 'gray', 'k' => 'black', 'o' => 'circle', 'p' => 'plus sign', '?' => 'missing'];
            foreach ($f['c'] as $y => $line) foreach (str_split($line) as $x => $c) {
                [$l, $t] = [$x * $e, $y * $e];
                if ($c === '?') $gone .= "M$l {$t}h{$e}v{$e}h-{$e}z";
                else $svg .= "<path d=\"M$l {$t}h{$e}v{$e}h-{$e}z\" fill=\"" . (FILLS[$c][0] ?? '#fff') . '" stroke="#8a97b8"/>';
                if ($c === 'o' || $c === 'p') $svg .= '<g transform="translate(' . ($l + $e / 2) . ' ' . ($t + $e / 2) . ') scale(7)" fill="' . INK . '">' . SHAPES[$c === 'o' ? 'circle' : 'plus'][0] . '</g>';
            }
            if ($gone) {
                $xs = $ys = [];
                foreach ($f['c'] as $y => $line) foreach (str_split($line) as $x => $c) if ($c === '?') { $xs[] = $x * $e; $ys[] = $y * $e; }
                [$l, $t, $w, $h] = [min($xs), min($ys), max($xs) - min($xs) + $e, max($ys) - min($ys) + $e];
                $svg .= "<path d=\"$gone\" fill=\"#ebf1ff\"/><rect x=\"" . ($l + 1) . '" y="' . ($t + 1) . '" width="' . ($w - 2) . '" height="' . ($h - 2) . '" fill="none" stroke="#1f5af0" stroke-width="2.5" stroke-dasharray="6 5"/>'
                    . '<text x="' . ($l + $w / 2) . '" y="' . ($t + $h / 2 + 11) . '" text-anchor="middle" font-size="32" font-weight="900" fill="#1f5af0">?</text>';
            }
            $svg .= "<path d=\"M0 0H{$size}V{$size}H0z\" fill=\"none\" stroke=\"" . INK . '" stroke-width="2.5"/>';
            return [$svg, -2, -2, $size + 4, $size + 4, implode('; ', array_map(fn($line, $y) => 'row ' . ($y + 1) . ': ' . implode(', ', array_map(fn($c) => $names[$c], str_split($line))), $f['c'], array_keys($f['c'])))];
        case 'cells':
            // n = boxes in a row, w = a name for each row, a = signs between the boxes: pair (A to B, C to ?), sum (A + B = ?), rule (only the =, the rule must be found)
            $svg = '';
            $say = [];
            [$gapX, $gapY, $top] = [isset($f['a']) ? 34 : 10, 12, isset($f['w']) ? 26 : 0];
            foreach ($f['i'] as $k => $item) {
                [$col, $line] = [$k % $f['n'], intdiv($k, $f['n'])];
                [$x, $y] = [$col * (100 + $gapX), $line * (100 + $gapY + $top) + $top];
                if (isset($f['w']) && $col === 0) $svg .= '<text x="2" y="' . ($y - 8) . '" font-size="17" font-weight="800" fill="#14204a">' . e($f['w'][$line]) . '</text>';
                if ($item === null) $svg .= "<rect x=\"" . ($x + 1) . '" y="' . ($y + 1) . '" width="98" height="98" rx="9" fill="#ebf1ff" stroke="#1f5af0" stroke-width="2.5" stroke-dasharray="7 6"/>'
                    . '<text x="' . ($x + 50) . '" y="' . ($y + 66) . '" text-anchor="middle" font-size="46" font-weight="900" fill="#1f5af0">?</text>';
                else {
                    [$drawn, $words] = figure_box($item);
                    $svg .= "<g transform=\"translate($x $y)\">$drawn</g>";
                }
                $say[] = (isset($f['w']) ? $f['w'][$line] . ' ' : '') . 'box ' . ((isset($f['w']) ? $col : $k) + 1) . ': ' . ($item === null ? 'missing' : $words);
                if (isset($f['a']) && $col < $f['n'] - 1) {
                    $sign = $f['a'] === 'pair' ? ($col === 1 ? ':' : '→') : ($col === $f['n'] - 2 ? '=' : ($f['a'] === 'sum' ? '+' : ''));
                    $svg .= '<text x="' . ($x + 117) . '" y="' . ($y + 59) . '" text-anchor="middle" font-size="28" font-weight="900" fill="#1f5af0">' . $sign . '</text>';
                }
            }
            $lines = intdiv(count($f['i']) - 1, $f['n']) + 1;
            return [$svg, -2, -2, $f['n'] * (100 + $gapX) - $gapX + 4, $lines * (100 + $gapY + $top) - $gapY + 4, implode('. ', $say)];
        case 'bar':
        case 'line':
        case 'pie':
            [$svg, $say] = figure_chart($f);
            return [$svg, 0, 0, 400, 260, $say];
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
    $f = json_decode((string)($q['figure'] ?? ''), true)['q'] ?? null;
    if (($f['t'] ?? '') === 'table') return '<div class="question-figure">' . figure_table($f) . '</div>';
    $d = figure_draw($f);
    return $d ? '<div class="question-figure' . (in_array($f['t'], ['bar', 'line', 'pie'], true) ? ' chart' : '') . '">' . figure_svg($d, $d[5]) . '</div>' : '';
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
