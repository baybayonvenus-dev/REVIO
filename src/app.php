<?php
// Core helpers: config, database, escaping, cookies, sign-in session, CSRF, settings, audit, icons.
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const CHOICES = ['A', 'B', 'C', 'D'];
const LEVELS = ['professional' => 'Professional', 'subprofessional' => 'Subprofessional'];
// Valid bcrypt hash used when the email is unknown, so a failed sign-in takes the same time either way.
const DUMMY_HASH = '$2y$12$eicxuvwYJ7eLHDcFFdlu0.UeBZOZgPdmMpoFnVzG9EoZy6d.XaAVi';

date_default_timezone_set('Asia/Manila');
require __DIR__ . '/engine.php';
require __DIR__ . '/figures.php';
require __DIR__ . '/data.php';
require __DIR__ . '/reviewers.php';
if (is_file(ROOT . '/vendor/autoload.php')) require ROOT . '/vendor/autoload.php';   // PHPMailer (composer)

// Local development reads .env. On Vercel, set the same keys under Project Settings > Environment Variables.
if (is_file(ROOT . '/.env')) {
    foreach (file(ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] !== '#' && str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            if (getenv(trim($k)) === false) $_ENV[trim($k)] ??= trim($v);   // real environment wins over .env
        }
    }
}

function env(string $key, string $default = ''): string
{
    $v = $_ENV[$key] ?? getenv($key);
    return ($v === false || $v === '') ? $default : (string)$v;
}

function secret(): string
{
    $s = env('APP_SECRET');
    if (strlen($s) < 32) throw new RuntimeException('APP_SECRET must be set to a random value of 32+ characters.');
    return $s;
}

// ---------- Database ----------

/**
 * 'postgres' (default): direct connection with DATABASE_URL.
 * 'https': every query goes to Supabase over HTTPS through the revio_sql function (supabase/https-bridge.sql),
 * for networks that block ports 5432/6543. start.bat switches to it automatically.
 */
function db_mode(): string { return env('DB_MODE', 'postgres') === 'https' ? 'https' : 'postgres'; }

function db(): PDO|HttpDb
{
    static $pdo;
    if ($pdo) return $pdo;
    if (db_mode() === 'https') return $pdo = new HttpDb();
    $u = parse_url(env('DATABASE_URL'));
    if (!$u || empty($u['host'])) throw new RuntimeException('DATABASE_URL is not set.');
    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s', $u['host'], $u['port'] ?? 5432,
        ltrim($u['path'] ?? '/postgres', '/'), env('DB_SSLMODE', 'require'));
    $pdo = new PDO($dsn, urldecode($u['user'] ?? ''), urldecode($u['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10,   // seconds per address; pdo_pgsql passes this to libpq as connect_timeout
        // Supabase's transaction pooler (port 6543) cannot keep server-side prepared statements.
        PDO::ATTR_EMULATE_PREPARES => true,
    ]);
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement|HttpResult
{
    if (db_mode() === 'https') return https_query($sql, $params);
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

// ---------- HTTPS mode (Supabase REST RPC) ----------

/** Same error codes as PDO (SQLSTATE), so callers can keep catching PDOException. */
final class DbHttpException extends PDOException
{
    public function __construct(string $message, string $sqlstate)
    {
        parent::__construct($message);
        $this->code = $sqlstate;
    }
}

/** Result rows with the three PDOStatement methods the app uses. */
final class HttpResult
{
    private int $i = 0;
    public function __construct(private array $rows) {}
    public function fetchAll(): array { return $this->rows; }
    public function fetch(): array|false { return $this->rows[$this->i++] ?? false; }
    public function fetchColumn(): mixed
    {
        $r = $this->rows[$this->i++] ?? null;
        return $r ? array_values($r)[0] : false;
    }
}

/**
 * Stand-in for PDO in HTTPS mode. Each query is its own transaction there, so
 * begin/commit/rollBack do nothing. shortcut: no multi-statement transactions over HTTPS; put writes that belong together
 * in one statement (see submit_attempt) or use direct mode.
 */
final class HttpDb
{
    public function beginTransaction(): bool { return true; }
    public function commit(): bool { return true; }
    public function rollBack(): bool { return true; }
    public function exec(string $sql): int { https_query($sql, [], 'exec'); return 0; }
}

/** Quote a value the way PDO's emulated prepares do: every scalar becomes a string literal. */
function sql_literal(mixed $v): string
{
    if ($v === null) return 'NULL';
    if (is_bool($v)) return $v ? "'1'" : "'0'";
    return "'" . str_replace("'", "''", (string)$v) . "'";   // standard_conforming_strings is on in Supabase
}

/** Replace ? and :name placeholders outside string literals; leaves :: casts alone. */
function sql_bind(string $sql, array $params): string
{
    if (!$params) return $sql;
    $out = '';
    $pos = 0;
    $n = strlen($sql);
    for ($i = 0; $i < $n;) {
        $c = $sql[$i];
        if ($c === "'") {
            $j = $i + 1;
            while ($j < $n && !($sql[$j] === "'" && ($sql[$j + 1] ?? '') !== "'")) $j += $sql[$j] === "'" ? 2 : 1;
            $out .= substr($sql, $i, $j - $i + 1);
            $i = $j + 1;
        } elseif ($c === ':' && ($sql[$i + 1] ?? '') === ':') {
            $out .= '::';
            $i += 2;
        } elseif ($c === ':' && preg_match('/\G:([A-Za-z_]\w*)/', $sql, $m, 0, $i)) {
            if (!array_key_exists($m[1], $params)) throw new InvalidArgumentException("Missing SQL parameter :{$m[1]}");
            $out .= sql_literal($params[$m[1]]);
            $i += strlen($m[0]);
        } elseif ($c === '?') {
            if (!array_key_exists($pos, $params)) throw new InvalidArgumentException('Missing SQL parameter #' . ($pos + 1));
            $out .= sql_literal($params[$pos++]);
            $i++;
        } else {
            $out .= $c;
            $i++;
        }
    }
    return $out;
}

/** How revio_sql must run a statement. Pass the SQL before values are bound: user text such as "returning" must not count. */
function https_mode(string $sql): string
{
    $head = strtolower(preg_split('/[\s(]+/', ltrim(preg_replace('/^(\s*--[^\n]*\n)+/', '', $sql)), 2)[0]);
    // Postgres allows a WITH that writes only at the top level, so it cannot be wrapped to return rows.
    if ($head === 'with' && preg_match('/\b(insert|update|delete)\b/i', $sql)) return 'exec';
    if (in_array($head, ['select', 'with', 'values'], true)) return 'rows';
    return preg_match('/\breturning\b/i', $sql) ? 'cte' : 'exec';
}

function https_query(string $sql, array $params = [], ?string $mode = null): HttpResult
{
    static $ch;
    $mode ??= https_mode($sql);
    $sql = rtrim(trim(sql_bind($sql, $params)), ';');
    $base = rtrim(env('SUPABASE_URL'), '/');
    $key = env('SUPABASE_SERVICE_KEY');
    if ($base === '' || $key === '') throw new DbHttpException('HTTPS mode needs SUPABASE_URL and SUPABASE_SERVICE_KEY in .env.', '08001');
    static $share;
    // PHP 8.5+: keep DNS, TLS session, and connections alive across page loads in the same PHP process.
    if (function_exists('curl_share_init_persistent')) $share ??= curl_share_init_persistent([CURL_LOCK_DATA_DNS, CURL_LOCK_DATA_CONNECT, CURL_LOCK_DATA_SSL_SESSION]);
    $ch ??= curl_init();   // one handle per request keeps the TLS connection alive between queries
    if ($share) curl_setopt($ch, CURLOPT_SHARE, $share);
    curl_setopt_array($ch, [
        CURLOPT_ENCODING => '',          // accept gzip: smaller responses on slow networks
        CURLOPT_TCP_KEEPALIVE => 1,
        CURLOPT_URL => "$base/rest/v1/rpc/revio_sql",
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_MAXAGE_CONN => 20,       // do not reuse a connection idle for 20 s+ (routers drop them silently)
        CURLOPT_TCP_KEEPIDLE => 10,
        CURLOPT_TCP_KEEPINTVL => 10,
        CURLOPT_HTTPHEADER => ["apikey: $key", 'Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['q' => $sql, 'mode' => $mode], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ]);
    $body = curl_exec($ch);
    $error = curl_error($ch);   // read it right away: the next curl_setopt clears it
    if ($body === false && $mode === 'rows') {
        // Reads are safe to repeat: retry once on a brand-new connection (a reused one may have gone stale).
        curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        curl_setopt($ch, CURLOPT_FRESH_CONNECT, false);
    }
    if ($body === false) throw new DbHttpException('Cannot reach Supabase over HTTPS: ' . $error, '08006');
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $data = json_decode((string)$body, true);
    if ($status >= 300) {
        throw new DbHttpException(trim(($data['message'] ?? "HTTP $status") . ' ' . ($data['details'] ?? '')), (string)($data['code'] ?? "HTTP$status"));
    }
    $rows = is_array($data) ? $data : [];
    foreach ($rows as &$r) {
        foreach ($r as &$v) {
            if (is_array($v) && array_is_list($v) && !array_filter($v, 'is_array')) $v = '{' . implode(',', $v) . '}';   // Postgres arrays as "{1,2}" like PDO
        }
    }
    unset($r, $v);
    return new HttpResult($rows);
}
function rows(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function row(string $sql, array $params = []): ?array { return q($sql, $params)->fetch() ?: null; }
function val(string $sql, array $params = []): mixed { return q($sql, $params)->fetchColumn(); }

/** PHP int list to a Postgres array literal, for "= any(?::bigint[])". */
function pg_array(array $ids): string { return '{' . implode(',', array_map('intval', $ids)) . '}'; }
/** Postgres array literal "{1,2}" to a PHP int list. */
function pg_ids(string $literal): array { return array_map('intval', array_filter(explode(',', trim($literal, '{}')), 'strlen')); }
/** Postgres booleans arrive as bool, or as 't'/'f' depending on driver settings. */
function truthy(mixed $v): bool { return $v === true || $v === 't' || $v === 1 || $v === '1'; }

// ---------- Request and response ----------

function e(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function post(string $key, string $default = ''): string { $v = $_POST[$key] ?? $default; return is_string($v) ? trim($v) : $default; }
function get(string $key, string $default = ''): string { $v = $_GET[$key] ?? $default; return is_string($v) ? trim($v) : $default; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function redirect(string $to): never { header('Location: ' . $to, true, 303); exit; }
/** Only allow same-site relative paths, to block open redirects. */
function safe_back(string $url, string $fallback): string { return preg_match('#^/(?!/)#', $url) ? $url : $fallback; }
function is_https(): bool { return ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; }
function client_ip(): string { return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '')[0]); }
/** A real calendar date written as Y-m-d (2026-02-31 is not). */
function valid_date(string $d): bool { return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $d, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]); }
function fmt_date(?string $ts, string $format = 'M j, Y'): string { return $ts ? date($format, strtotime($ts)) : '—'; }

function cookie_opts(int $expires): array
{
    return ['expires' => $expires, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax'];
}

/** Toast shown on the next page. $type: success | error. */
function flash(string $message, string $type = 'success'): void
{
    setcookie('revio_flash', json_encode([$type, $message]), cookie_opts(time() + 60));
}
function take_flash(): ?array
{
    if (!isset($_COOKIE['revio_flash'])) return null;
    setcookie('revio_flash', '', cookie_opts(1));
    $f = json_decode((string)$_COOKIE['revio_flash'], true);
    return is_array($f) && count($f) === 2 ? array_map('strval', $f) : null;
}

function csp_nonce(): string
{
    static $n;
    return $n ??= base64_encode(random_bytes(16));
}

// ---------- Sign-in session (stateless signed cookie; works on serverless) ----------

function b64url(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function sign(string $data): string { return hash_hmac('sha256', $data, secret()); }

/** Signed token that names a user. $use is part of it, so a token made for one use never works for another. */
function user_token(array $user, int $ttl, string $use = ''): string
{
    $payload = b64url(json_encode(['u' => (int)$user['id'], 'v' => (int)$user['session_version'], 'e' => time() + $ttl, 's' => $use]));
    return $payload . '.' . sign($payload);
}

function token_user(string $token, string $use = ''): ?array
{
    [$payload, $sig] = array_pad(explode('.', $token, 2), 2, '');
    if ($payload === '' || !hash_equals(sign($payload), $sig)) return null;
    $d = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
    if (!is_array($d) || ($d['e'] ?? 0) <= time() || ($d['s'] ?? '') !== $use) return null;
    return row('select * from users where id = ? and is_active and session_version = ?', [(int)$d['u'], (int)$d['v']]);
}

function login_user(array $user, bool $remember = false): void
{
    $ttl = $remember ? 30 * 86400 : max(1, (int)setting('session_hours', '12')) * 3600;
    setcookie('revio_session', user_token($user, $ttl), cookie_opts(time() + $ttl));
}

/** Last step of an admin sign-in. The audit log keeps the address it came from. */
function enter_admin(array $user): never
{
    login_user($user);
    setcookie('revio_admin_step', '', cookie_opts(1));
    q('insert into audit_logs (admin_id, action, details) values (?, ?, ?)', [$user['id'], 'Signed in', 'from ' . client_ip()]);
    redirect('/admin');
}

function logout_user(): void { setcookie('revio_session', '', cookie_opts(1)); }

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $user = token_user((string)($_COOKIE['revio_session'] ?? ''));
    if ($user) $user['streak_days'] = current_streak($user['last_active_date'], date('Y-m-d'), (int)$user['streak_days']);
    return $user;
}

/** Refresh the cached user after an update in the same request. */
function reload_user(): array
{
    return row('select * from users where id = ?', [current_user()['id']]);
}

// ---------- CSRF (double-submit cookie, signed) ----------

function csrf_token(): string
{
    $raw = (string)($_COOKIE['revio_csrf'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $raw)) {
        $raw = bin2hex(random_bytes(16));
        setcookie('revio_csrf', $raw, cookie_opts(0));
        $_COOKIE['revio_csrf'] = $raw;
    }
    return sign('csrf' . $raw);
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void
{
    $raw = (string)($_COOKIE['revio_csrf'] ?? '');
    if ($raw === '' || !hash_equals(sign('csrf' . $raw), post('_csrf'))) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page, and try again.');
    }
}

// ---------- Rate limits ----------

/**
 * Counts one use of $key. False when it was already used $max times in the window (up to '1 day': sign-in deletes older rows).
 * shortcut: login_attempts doubles as this log (keys have no "@", so they never match an email); give it its own table if traffic grows.
 */
function within_limit(string $key, int $max, string $window): bool
{
    // Insert first, then count: parallel requests see each other's row, so they cannot all slip under the limit.
    $id = val('insert into login_attempts (email, ip) values (?, ?) returning id', [$key, client_ip()]);
    if ((int)val('select count(*) from login_attempts where email = ? and created_at > now() - ?::interval', [$key, $window]) <= $max) return true;
    q('delete from login_attempts where id = ?', [$id]);
    return false;
}

// ---------- Settings and audit ----------

function setting(string $key, string $default = ''): string
{
    static $all;
    $all ??= cached('settings', 300, fn() => array_column(rows('select key, value from settings'), 'value', 'key'));
    return $all[$key] ?? $default;
}
function setting_int(string $key, int $default): int { return (int)setting($key, (string)$default); }

function audit(string $action, string $details = ''): void
{
    q('insert into audit_logs (admin_id, action, details) values (?, ?, ?)', [current_user()['id'] ?? null, $action, mb_substr($details, 0, 500)]);
    cache_clear();   // every admin change is audited, so cached settings and lookups refresh right away
}

// ---------- Small file cache for data that rarely changes (settings, categories, messages) ----------

function cache_file(string $key): string
{
    return sys_get_temp_dir() . '/revio-' . substr(md5(ROOT . env('DATABASE_URL') . env('SUPABASE_URL')), 0, 10) . "-$key.json";
}

function cached(string $key, int $ttl, callable $load): mixed
{
    $file = cache_file($key);
    if (is_file($file) && filemtime($file) > time() - $ttl) {
        $v = json_decode((string)@file_get_contents($file), true);
        if ($v !== null) return $v;
    }
    $v = $load();
    @file_put_contents($file, json_encode($v), LOCK_EX);
    return $v;
}

function cache_clear(): void
{
    foreach (glob(cache_file('*')) ?: [] as $f) @unlink($f);
}

/** JSON column value as an array: PDO returns a string, HTTPS mode returns decoded JSON. */
function jsonv(mixed $v): array
{
    return is_array($v) ? $v : (json_decode((string)$v, true) ?: []);
}

// ---------- Static assets (served by PHP so the same paths work locally and on Vercel) ----------

/** URL for a file in /assets with a version stamp, so it can be cached for a year. */
function asset(string $file): string
{
    // Vercel gives every deployed file the same mtime, so CSS and JS are stamped by content and other files by size.
    static $v = [];
    $path = ROOT . '/assets/' . $file;
    $v[$file] ??= substr(preg_match('/\.(css|js)$/', $file) ? (string)@md5_file($path) : md5(@filemtime($path) . '-' . @filesize($path)), 0, 8);
    return '/assets/' . $file . '?v=' . $v[$file];
}

function serve_asset(string $path): never
{
    $types = ['webp' => 'image/webp', 'png' => 'image/png', 'svg' => 'image/svg+xml', 'woff2' => 'font/woff2', 'pdf' => 'application/pdf', 'json' => 'application/json',
        'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8'];
    $base = realpath(ROOT . '/assets');
    $file = realpath(ROOT . $path);
    $ext = strtolower(pathinfo((string)$file, PATHINFO_EXTENSION));
    if (!$file || !$base || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !isset($types[$ext])) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: ' . ($ext === 'pdf' ? 'public, max-age=0, must-revalidate'
        : 'public, max-age=31536000, s-maxage=31536000, immutable'));
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
}

// ---------- Icons (one inline SVG set, stroke 1.8, currentColor) ----------

function icon(string $name, int $size = 20): string
{
    static $p = [
        'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'clipboard' => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21V5M8 7h7"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'chart' => '<path d="M3 21h18M6 17v-6M11 17V5M16 17V9M21 17v-3"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'award' => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14 7 22l5-3 5 3-1.5-8"/>',
        'x-circle' => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6M9 9l6 6"/>',
        'bookmark' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
        'bell' => '<path d="M6 16v-5a6 6 0 1 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>',
        'flag' => '<path d="M5 21V4M5 4h12l-2 4 2 4H5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6.3"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.7M12 17h.01"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        'tag' => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'megaphone' => '<path d="M3 10v4h4l8 5V5l-8 5z"/><path d="M19 9a4 4 0 0 1 0 6"/>',
        'smile' => '<circle cx="12" cy="12" r="9"/><path d="M8 14a4 4 0 0 0 8 0M9 9h.01M15 9h.01"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'cpu' => '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9 7 7M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m14 6 4 4"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'check' => '<path d="m5 12 5 5L20 7"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
        'flame' => '<path d="M12 22c4 0 7-3 7-7 0-5-5-7-5-12-3 2-4 5-4 7-1-1-2-2-2-4-2 2-3 5-3 9 0 4 3 7 7 7z"/>',
        'play' => '<circle cx="12" cy="12" r="9"/><path d="m10 8 6 4-6 4z"/>',
        'back' => '<path d="M19 12H5M11 18l-6-6 6-6"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9z"/>',
        'alert' => '<path d="M12 3 2 21h20z"/><path d="M12 10v4M12 18h.01"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'file' => '<path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/>',
        'printer' => '<path d="M7 9V3h10v6M7 17H4v-7h16v7h-3M7 14h10v7H7z"/>',
        'zap' => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
        'calculator' => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M8 6h8M8 11h.01M12 11h.01M16 11h.01M8 15h.01M12 15h.01M16 15h.01M8 19h.01M12 19h4"/>',
        'cube' => '<path d="m12 2 9 5v10l-9 5-9-5V7z"/><path d="m3 7 9 5 9-5M12 12v10"/>',
        'message' => '<path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'sparkle' => '<path d="M12 3c.6 4.2 2.8 6.4 7 7-4.2.6-6.4 2.8-7 7-.6-4.2-2.8-6.4-7-7 4.2-.6 6.4-2.8 7-7z"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'monitor' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'log-in' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'user-plus' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/>',
        'map' => '<path d="M12 21s7-6.2 7-11.5a7 7 0 1 0-14 0C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'wallet' => '<path d="M4 7a2 2 0 0 1 2-2h12v4"/><path d="M4 7v11a2 2 0 0 0 2 2h14V9H6a2 2 0 0 1-2-2zM16 14.5h.01"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3M14 9l2 2"/>',
        'swords' => '<path d="M14.5 17.5 3 6V3h3l11.5 11.5M13 19l6-6M16 16l4 4M19 21l2-2M14.5 6.5 18 3h3v3l-3.5 3.5M5 14l4 4M7 17l-3 3M3 19l2 2"/>',
        'crown' => '<path d="m3 7 4.5 4.5L12 4l4.5 7.5L21 7l-2 12H5z"/>',
        'more' => '<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>',
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? $p['help']) . '</svg>';
}
