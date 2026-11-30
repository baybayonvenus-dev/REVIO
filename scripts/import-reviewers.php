<?php
// Usage: php scripts/import-reviewers.php (DB_MODE=https is supported by the existing bridge).
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit("Command line only.\n");
require __DIR__ . '/../src/app.php';
try {
    $seed = file_get_contents(ROOT . '/supabase/seed.sql');
    $pos = strpos($seed, '-- BEGIN REVIO REVIEWER EXPANSION');
    if ($pos === false) throw new RuntimeException('Build the reviewer seed first: php scripts/build-reviewer-seed.php');
    $before = row('select (select count(*) from questions) as questions, (select count(*) from materials) as materials');
    db()->exec(substr($seed, $pos));
    cache_clear();
    $after = row('select (select count(*) from questions) as questions, (select count(*) from materials) as materials');
    echo 'Added ' . ((int)$after['questions'] - (int)$before['questions']) . ' questions and '
        . ((int)$after['materials'] - (int)$before['materials']) . " materials.\n";
    echo 'Database now has ' . $after['questions'] . ' questions and ' . $after['materials'] . " materials.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Reviewer import failed: ' . preg_replace('#://[^@\s]*@#', '://****@', $e->getMessage()) . "\n");
    exit(1);
}
