<?php
// Restore a backup from Admin > Backup into an EMPTY database built with supabase/schema.sql.
// Usage: php scripts/restore.php revio-backup-YYYYMMDD-HHMMSS.json.gz
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit("Command line only.\n");
require __DIR__ . '/../src/app.php';

$file = $argv[1] ?? '';
if (!is_file($file)) exit("Usage: php scripts/restore.php <backup.json.gz>\n");
$raw = file_get_contents($file);
$dump = json_decode(str_ends_with($file, '.gz') ? gzdecode($raw) : $raw, true);
if (($dump['app'] ?? '') !== 'revio' || !is_array($dump['tables'] ?? null)) exit("Not a REVIO backup file.\n");

$pdo = db();
$pdo->beginTransaction();
try {
    foreach (BACKUP_TABLES as $t) {
        if ((int)val("select count(*) from $t") > 0) throw new RuntimeException("Table $t is not empty. Restore needs an empty database (run schema.sql only).");
    }
    foreach (BACKUP_TABLES as $t) {
        $rowsIn = $dump['tables'][$t] ?? [];
        foreach ($rowsIn as $r) {
            $cols = array_keys($r);
            foreach ($cols as $c) if (!preg_match('/^[a-z_]+$/', $c)) throw new RuntimeException("Bad column name in $t.");
            $vals = array_map(fn($v) => is_bool($v) ? (int)$v : $v, array_values($r));
            q("insert into $t (" . implode(', ', $cols) . ') overriding system value values (' . implode(', ', array_fill(0, count($cols), '?')) . ')', $vals);
        }
        // Continue identity numbering after the restored ids.
        if ($rowsIn && array_key_exists('id', $rowsIn[0])) {
            q("select setval(pg_get_serial_sequence('$t', 'id'), (select max(id) from $t))");
        }
        echo str_pad($t, 20) . count($rowsIn) . " rows\n";
    }
    $pdo->commit();
    echo "Restore complete.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Restore failed, nothing was changed: ' . $e->getMessage() . "\n");
    exit(1);
}
