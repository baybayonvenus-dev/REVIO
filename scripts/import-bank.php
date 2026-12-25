<?php
// Usage: php scripts/import-bank.php [file]   (set DB_MODE=https on networks that block database ports)
// Example: php scripts/import-bank.php logic   adds only the abstract reasoning questions.
// Imports data/bank/*.json, built by: python scripts/build-question-bank.py. Safe to re-run.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit("Command line only.\n");
require __DIR__ . '/../src/app.php';
try {
    $added = import_question_bank(basename($argv[1] ?? '*', '.json'));
    echo "Added $added questions. Database now has " . val('select count(*) from questions where is_active') . " active questions.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Question bank import failed: ' . preg_replace('#://[^@\s]*@#', '://****@', $e->getMessage()) . "\n");
    exit(1);
}
