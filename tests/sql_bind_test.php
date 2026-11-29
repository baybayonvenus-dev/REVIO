<?php
// Self-check for the HTTPS-mode placeholder binding in src/app.php. Run: php tests/sql_bind_test.php
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

$cases = [
    ['select ?, ?', [5, null], "select '5', NULL"],
    ['x = :a and y = :a::int', ['a' => "o'k"], "x = 'o''k' and y = 'o''k'::int"],
    ["s = 'don''t ? :no' and v = ?", ['7'], "s = 'don''t ? :no' and v = '7'"],
    ['id = any(?::bigint[])', ['{1,2}'], "id = any('{1,2}'::bigint[])"],
    ["created_at > now() - interval '15 minutes' and email = ?", ['a@b.c'], "created_at > now() - interval '15 minutes' and email = 'a@b.c'"],
    ['no params here :: ?', [], 'no params here :: ?'],
];
$failed = 0;
foreach ($cases as [$sql, $params, $want]) {
    $got = sql_bind($sql, $params);
    echo ($got === $want ? 'ok   ' : 'FAIL ') . $sql . PHP_EOL;
    if ($got !== $want) { $failed++; echo "     got:  $got\n     want: $want\n"; }
}
try {
    sql_bind('a = ? and b = ?', [1]);
    echo "FAIL missing parameter not detected\n";
    $failed++;
} catch (InvalidArgumentException) {
    echo "ok   missing parameter detected\n";
}
echo $failed ? "\n$failed check(s) failed\n" : "\nAll checks passed\n";
exit($failed ? 1 : 0);
