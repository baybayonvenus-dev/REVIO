<?php
// Self-check for HTTPS mode (placeholders, statement modes, errors) and dates in src/app.php. Run: php tests/sql_bind_test.php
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
// How the bridge must run each kind of statement.
$modes = [
    ['select 1', 'rows'],
    ["-- note\nwith a as (select 1) select * from a", 'rows'],
    ['insert into t (a) values (?) returning id', 'cte'],
    ['update t set a = ?', 'exec'],
    ['with s as (insert into t (a) values (1) returning a) update u set b = s.a from s', 'exec'],
];
foreach ($modes as [$sql, $want]) {
    $got = https_mode($sql);
    echo ($got === $want ? 'ok   ' : 'FAIL ') . "mode $want: " . strtok($sql, "\n") . PHP_EOL;
    if ($got !== $want) { $failed++; echo "     got: $got\n"; }
}

// An unreachable Supabase must say why. Port 1 refuses connections.
$_ENV['SUPABASE_URL'] = 'http://127.0.0.1:1';
$_ENV['SUPABASE_SERVICE_KEY'] = 'test';
try {
    https_query('select 1');
    $reason = '';
} catch (PDOException $e) {
    $reason = $e->getMessage();
}
$ok = (bool)preg_match('/^Cannot reach Supabase over HTTPS: \S/', $reason);
echo ($ok ? 'ok   ' : 'FAIL ') . "connection error names its reason: $reason\n";
if (!$ok) $failed++;

foreach (['2026-02-28' => true, '2028-02-29' => true, '2026-02-31' => false, '0000-01-01' => false, '2026-2-3' => false, '' => false, "2026-02-28\n" => false] as $date => $want) {
    $ok = valid_date((string)$date) === $want;
    echo ($ok ? 'ok   ' : 'FAIL ') . 'valid_date ' . json_encode($date) . PHP_EOL;
    if (!$ok) $failed++;
}
echo $failed ? "\n$failed check(s) failed\n" : "\nAll checks passed\n";
exit($failed ? 1 : 0);
