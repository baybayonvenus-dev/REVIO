<?php
// Creates the REVIO tables and starter data in the database named by DATABASE_URL (.env). Safe to re-run.
// Usage:  php scripts/setup-db.php
//         php scripts/setup-db.php admin@example.com "StrongPassword"   (also creates or resets an admin account)
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit("Command line only.\n");
require __DIR__ . '/../src/app.php';

try {
    foreach (['schema.sql', 'seed.sql'] as $f) {
        db()->exec(file_get_contents(ROOT . "/supabase/$f"));
        echo "Ran supabase/$f\n";
    }
    foreach (['categories', 'topics', 'questions', 'materials', 'settings', 'exam_configs', 'achievements', 'mascot_messages'] as $t) {
        echo str_pad($t, 17) . val("select count(*) from $t") . "\n";
    }
    if (isset($argv[1], $argv[2])) {
        if (!filter_var($argv[1], FILTER_VALIDATE_EMAIL) || strlen($argv[2]) < 8) {
            fwrite(STDERR, "Admin needs a valid email and a password of 8+ characters.\n");
            exit(1);
        }
        q("insert into users (full_name, email, password_hash, role, email_verified_at) values ('Administrator', ?, ?, 'admin', now())
           on conflict (email) do update set role = 'admin', password_hash = excluded.password_hash, session_version = users.session_version + 1,
           email_verified_at = coalesce(users.email_verified_at, now())",
            [strtolower($argv[1]), password_hash($argv[2], PASSWORD_DEFAULT)]);
        echo "Admin ready: {$argv[1]} (sign in at /admin/login)\n";
    }
} catch (PDOException $e) {
    fwrite(STDERR, 'Database error: ' . $e->getMessage() . "\n");
    exit(1);
}
