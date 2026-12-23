<?php
// Creates the REVIO tables and starter data in the database named by DATABASE_URL (.env). Safe to re-run.
// Usage:  php scripts/setup-db.php
//         php scripts/setup-db.php admin@example.com "StrongPassword"   (also creates or resets an admin account)
//         php scripts/setup-db.php --ask                                 (asks for the admin account; used by start.bat)
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit("Command line only.\n");
require __DIR__ . '/../src/app.php';

[$email, $pass] = [$argv[1] ?? null, $argv[2] ?? null];
if ($email === '--ask') {
    [$email, $pass] = [null, null];
    while (true) {
        echo '  Admin email, a real one because sign-in codes go there (leave blank to skip): ';
        $e = trim((string)fgets(STDIN));
        if ($e === '') break;
        if (!filter_var($e, FILTER_VALIDATE_EMAIL)) { echo "  That is not a valid email.
"; continue; }
        echo '  Admin password (8+ characters): ';
        $p = trim((string)fgets(STDIN));
        if (strlen($p) < 8) { echo "  Use at least 8 characters.
"; continue; }
        [$email, $pass] = [$e, $p];
        break;
    }
}

try {
    foreach (['schema.sql', 'seed.sql'] as $f) {
        db()->exec(file_get_contents(ROOT . "/supabase/$f"));
        echo "Ran supabase/$f\n";
    }
    echo 'Question bank: added ' . import_question_bank() . " questions
";
    cache_clear();
    foreach (['categories', 'topics', 'questions', 'materials', 'settings', 'exam_configs', 'achievements', 'mascot_messages'] as $t) {
        echo str_pad($t, 17) . val("select count(*) from $t") . "\n";
    }
    if ($email !== null && $pass !== null) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            fwrite(STDERR, "Admin needs a valid email and a password of 8+ characters.\n");
            exit(1);
        }
        q("insert into users (full_name, email, password_hash, role, email_verified_at) values ('Administrator', ?, ?, 'admin', now())
           on conflict (email) do update set role = 'admin', password_hash = excluded.password_hash, session_version = users.session_version + 1,
           email_verified_at = coalesce(users.email_verified_at, now())",
            [strtolower($email), password_hash($pass, PASSWORD_DEFAULT)]);
        echo "  Admin ready: $email (sign in at /admin/login)\n";
    }
} catch (PDOException $e) {
    fwrite(STDERR, 'Database error: ' . $e->getMessage() . "\n");
    exit(1);
}
