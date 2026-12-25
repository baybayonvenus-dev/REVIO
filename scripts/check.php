<?php
// Startup check used by start.bat. Picks how to reach Supabase:
//   direct Postgres (DATABASE_URL) when the network allows it, otherwise HTTPS (supabase/https-bridge.sql).
// Exit code: 0 ready (direct), 1 setup needed (direct), 2 cannot start, 3 ready (HTTPS), 4 setup needed (HTTPS).
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit("Command line only.\n");
require __DIR__ . '/../src/app.php';

function ok(string $m): void { echo "  [OK] $m\n"; }
function warn(string $m): void { echo "  [!!] $m\n"; }

/** True if a Postgres server answers the SSL handshake within 5 seconds (some networks accept the port but drop the traffic). */
function pg_answers(string $host, int $port): bool
{
    $s = @fsockopen($host, $port, $errno, $error, 5);
    if (!$s) return false;
    stream_set_timeout($s, 5);
    fwrite($s, pack('NN', 8, 80877103));
    $reply = fread($s, 1);
    fclose($s);
    return $reply === 'S' || $reply === 'N';
}

echo "\n  REVIO startup check\n  -------------------\n";
foreach (['pdo_pgsql', 'curl', 'mbstring', 'openssl', 'fileinfo'] as $ext) {
    if (!extension_loaded($ext)) {
        warn("PHP extension \"$ext\" is off. Remove the ; before extension=$ext in php.ini (" . php_ini_loaded_file() . ').');
        exit(2);
    }
}
ok('PHP ' . PHP_VERSION);
if (strlen(env('APP_SECRET')) < 32) { warn('APP_SECRET is missing in .env. Generate one: php -r "echo bin2hex(random_bytes(32));"'); exit(2); }
is_file(ROOT . '/vendor/autoload.php') ? ok('PHPMailer installed') : warn('PHPMailer missing: run "composer install". Email codes will not send.');
env('SMTP_USER') !== '' && env('SMTP_PASS') !== '' ? ok('Email sender: ' . env('SMTP_USER')) : warn('SMTP_USER / SMTP_PASS not set: verification emails will not send.');

$url = env('DATABASE_URL');
$hasUrl = $url !== '' && !str_contains($url, 'YOUR-');
$hasKey = env('SUPABASE_URL') !== '' && env('SUPABASE_SERVICE_KEY') !== '';
$mode = db_mode();

if ($mode === 'postgres') {
    if (!$hasUrl && !$hasKey) { warn('Add DATABASE_URL (Supabase > Connect > Transaction pooler) or SUPABASE_URL + SUPABASE_SERVICE_KEY to .env.'); exit(2); }
    $u = parse_url($url) ?: [];
    if ($hasUrl && pg_answers($u['host'] ?? '', (int)($u['port'] ?? 5432))) {
        try {
            $t = microtime(true);
            val('select 1');
            ok('Connected to Supabase (direct) in ' . round((microtime(true) - $t) * 1000) . ' ms');
        } catch (Throwable $e) {
            warn('Database refused the connection: ' . preg_replace('#://[^@]*@#', '://****@', strtok($e->getMessage(), "\n")));
            if (str_contains($e->getMessage(), 'password authentication failed')) echo "       The password in DATABASE_URL is wrong. Reset it in Supabase > Project Settings > Database.\n";
            exit(2);
        }
    } else {
        echo $hasUrl ? "  ...  Database ports are blocked on this network. Trying HTTPS instead.\n" : '';
        if (!$hasKey) { warn('Add SUPABASE_URL and SUPABASE_SERVICE_KEY to .env so REVIO can connect over HTTPS.'); exit(2); }
        $mode = 'https';
        $_ENV['DB_MODE'] = 'https';
    }
}

if ($mode === 'https') {
    try {
        $t = microtime(true);
        val('select 1');
        ok('Connected to Supabase over HTTPS in ' . round((microtime(true) - $t) * 1000) . ' ms');
    } catch (Throwable $e) {
        if ($e instanceof PDOException && $e->getCode() === 'PGRST202') {
            warn('One-time step needed in Supabase:');
            echo "       1. Open your project at https://supabase.com/dashboard > SQL Editor > New query\n";
            echo "       2. Paste everything from supabase\\https-bridge.sql and click Run\n";
            echo "       3. Run start.bat again\n";
        } else {
            warn('Cannot reach Supabase over HTTPS: ' . $e->getMessage());
            if (str_contains($e->getMessage(), 'Invalid API key') || $e->getCode() === 'HTTP401') echo "       Check SUPABASE_SERVICE_KEY in .env (Supabase > Project Settings > API keys > secret key).\n";
        }
        exit(2);
    }
}

$found = (int)val("select count(*) from information_schema.tables where table_schema = 'public' and table_name in ('users', 'categories', 'questions', 'email_codes')");
if ($found < 4) { warn('REVIO tables not found. First-time setup is needed.'); exit($mode === 'https' ? 4 : 1); }
// Update of December 2026: city, payments, and admin codes. schema.sql only adds what is missing.
if (!val("select to_regclass('public.payments')::text")) {
    db()->exec(file_get_contents(ROOT . '/supabase/schema.sql'));
    ok('Database updated with the new REVIO tables');
}
// Update of 24 December 2026: the abstract reasoning test, the chart exam and the assumptions exam.
if (!val("select 1 from pg_constraint where conname = 'attempts_kind_check' and pg_get_constraintdef(oid) like '%assumptions%'")) {
    db()->exec(file_get_contents(ROOT . '/supabase/schema.sql'));
    ok('Added ' . array_sum(array_map('import_question_bank', array_keys(SPECIAL))) . ' questions for the abstract reasoning test, the chart exam and the assumptions exam');
}
ok('Database ready: ' . val('select count(*) from questions') . ' questions, ' . val("select count(*) from users where role = 'admin'") . ' admin account(s)');
exit($mode === 'https' ? 3 : 0);
