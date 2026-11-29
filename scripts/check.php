<?php
// Startup check used by start.bat. Exit code: 0 = ready, 1 = tables missing (run setup), 2 = cannot start.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit("Command line only.\n");
require __DIR__ . '/../src/app.php';

function ok(string $m): void { echo "  [OK] $m\n"; }
function warn(string $m): void { echo "  [!!] $m\n"; }

echo "\n  REVIO startup check\n  -------------------\n";
foreach (['pdo_pgsql', 'curl', 'mbstring', 'openssl', 'fileinfo'] as $ext) {
    if (!extension_loaded($ext)) {
        warn("PHP extension \"$ext\" is off. Remove the ; before extension=$ext in php.ini (" . php_ini_loaded_file() . ").");
        exit(2);
    }
}
ok('PHP ' . PHP_VERSION);
if (strlen(env('APP_SECRET')) < 32) { warn('APP_SECRET is missing in .env. Generate one: php -r "echo bin2hex(random_bytes(32));"'); exit(2); }
$url = env('DATABASE_URL');
if ($url === '' || str_contains($url, 'YOUR-')) { warn('DATABASE_URL is missing in .env. Copy it from Supabase > Connect > Transaction pooler.'); exit(2); }
is_file(ROOT . '/vendor/autoload.php') ? ok('PHPMailer installed') : warn('PHPMailer missing: run "composer install". Email codes will not send.');
env('SMTP_USER') !== '' && env('SMTP_PASS') !== '' ? ok('Email sender: ' . env('SMTP_USER')) : warn('SMTP_USER / SMTP_PASS not set: verification emails will not send.');

echo "  ...  Connecting to Supabase (" . parse_url($url, PHP_URL_HOST) . ")\n";
try {
    $t = microtime(true);
    val('select 1');
    ok('Connected to Supabase in ' . round((microtime(true) - $t) * 1000) . ' ms');
} catch (Throwable $e) {
    $msg = $e->getMessage();
    warn('Cannot reach the database: ' . preg_replace('#://[^@]*@#', '://****@', strtok($msg, "\n")));
    if (str_contains($msg, 'timeout')) echo "       Your network may block database ports 5432/6543. Try a phone hotspot or another Wi-Fi.\n";
    if (str_contains($msg, 'password authentication failed')) echo "       The password in DATABASE_URL is wrong. Reset it in Supabase > Project Settings > Database.\n";
    exit(2);
}
$found = (int)val("select count(*) from information_schema.tables where table_schema = 'public' and table_name in ('users', 'categories', 'questions', 'email_codes')");
if ($found < 4) { warn('REVIO tables not found. First-time setup is needed.'); exit(1); }
ok('Database ready: ' . val('select count(*) from questions') . ' questions, ' . val("select count(*) from users where role = 'admin'") . ' admin account(s)');
exit(0);
