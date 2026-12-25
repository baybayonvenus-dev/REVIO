<?php
// Front controller. Vercel routes every request here (see vercel.json).
// Local: php -S localhost:8000 api/index.php
declare(strict_types=1);

require __DIR__ . '/../src/app.php';
require __DIR__ . '/../src/layout.php';

// path => [page file under src/pages, access, extra]. Access: public | guest | examinee | admin | user.
const ROUTES = [
    '/' => ['home', 'public'],
    '/features' => ['site/features', 'public'],
    '/how-it-works' => ['site/how', 'public'],
    '/about' => ['site/about', 'public'],
    '/privacy' => ['site/privacy', 'public'],
    '/terms' => ['site/terms', 'public'],
    '/register' => ['register', 'guest'],
    '/login' => ['login', 'guest'],
    '/admin/login' => ['login', 'guest'],
    '/admin/code' => ['admin/code', 'guest'],   // second step of the admin sign-in
    '/google' => ['google', 'guest'],
    '/google/callback' => ['google', 'guest'],
    '/logout' => ['logout', 'user'],
    '/verify' => ['verify', 'examinee'],
    '/forgot' => ['forgot', 'guest'],
    '/reset' => ['reset', 'guest'],
    '/ping' => ['ping', 'public'],   // called by Vercel on a schedule (vercel.json)
    '/chat' => ['chat', 'public'],   // Revi chatbot (JSON)
    // Examinee portal
    '/level' => ['level', 'examinee'],
    '/location' => ['location', 'examinee'],
    '/payment' => ['payment', 'examinee'],
    '/dashboard' => ['dashboard', 'examinee'],
    '/profile' => ['profile', 'examinee'],
    '/exams' => ['exams', 'examinee'],
    '/mock' => ['mock', 'examinee'],
    '/logic' => ['logic', 'examinee'],
    '/start' => ['start', 'examinee'],
    '/exam' => ['exam', 'examinee'],
    '/result' => ['result', 'user'],
    '/materials' => ['materials', 'examinee'],
    '/material' => ['material', 'examinee'],
    '/analytics' => ['analytics', 'examinee'],
    '/readiness' => ['readiness', 'examinee'],
    '/history' => ['history', 'examinee'],
    '/study-plan' => ['study_plan', 'examinee'],
    '/mistakes' => ['mistakes', 'examinee'],
    '/bookmarks' => ['bookmarks', 'examinee'],
    '/bookmark' => ['bookmark', 'examinee'],
    '/notifications' => ['notifications', 'examinee'],
    '/achievements' => ['achievements', 'examinee'],
    '/feedback' => ['feedback', 'examinee'],
    // Admin portal
    '/admin' => ['admin/dashboard', 'admin'],
    '/admin/users' => ['admin/users', 'admin'],
    '/admin/user' => ['admin/user', 'admin'],
    '/admin/map' => ['admin/map', 'admin'],
    '/admin/payments' => ['admin/payments', 'admin'],
    '/admin/account' => ['admin/account', 'admin'],
    '/admin/categories' => ['admin/crud', 'admin', 'categories'],
    '/admin/topics' => ['admin/crud', 'admin', 'topics'],
    '/admin/questions' => ['admin/crud', 'admin', 'questions'],
    '/admin/materials' => ['admin/crud', 'admin', 'materials'],
    '/admin/announcements' => ['admin/crud', 'admin', 'announcements'],
    '/admin/achievements' => ['admin/crud', 'admin', 'achievements'],
    '/admin/mascot' => ['admin/crud', 'admin', 'mascot_messages'],
    '/admin/exam-settings' => ['admin/exam_settings', 'admin'],
    '/admin/rules' => ['admin/settings', 'admin', 'rules'],
    '/admin/settings' => ['admin/settings', 'admin', 'system'],
    '/admin/payment-setup' => ['admin/settings', 'admin', 'payment'],
    '/admin/attempts' => ['admin/attempts', 'admin'],
    '/admin/feedback' => ['admin/feedback', 'admin'],
    '/admin/reports' => ['admin/reports', 'admin'],
    '/admin/export' => ['admin/export', 'admin'],
    '/admin/audit' => ['admin/audit', 'admin'],
    '/admin/backup' => ['admin/backup', 'admin'],
];

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
if (str_starts_with($path, '/assets/')) serve_asset($path);
if (PHP_SAPI === 'cli-server') set_time_limit(300);   // local server: slow networks need more than 30 s for a busy page
ob_start();

header('Cache-Control: no-store');   // pages hold session data and CSRF tokens: never cache
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . csp_nonce() . "'; style-src 'self' 'unsafe-inline'; "
    . "connect-src 'self' https://www.reviocse.tech; "
    . "img-src 'self' data: https:; frame-src 'self' https://drive.google.com; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

try {
    $route = ROUTES[$path] ?? null;
    if (!$route) {
        http_response_code(404);
        render_layout('auth', 'Page not found', '<h1>Page not found</h1><p class="lead">This page does not exist.</p><a class="button" href="/">Go home</a>');
        exit;
    }
    [$page, $access] = $route;
    $routeArg = $route[2] ?? null;
    $user = in_array($access, ['public', 'guest'], true) && !isset($_COOKIE['revio_session']) ? null : current_user();

    if ($access === 'guest' && $user) redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
    if (in_array($access, ['examinee', 'admin', 'user'], true) && !$user) {
        redirect(str_starts_with($path, '/admin') ? '/admin/login' : '/login');
    }
    if ($access === 'examinee' && $user['role'] !== 'examinee') redirect('/admin');
    if ($access === 'admin' && $user['role'] !== 'admin') redirect('/dashboard');
    // New examinees confirm their email with the 6-digit code, then pick their exam level.
    if ($access === 'examinee' && !$user['email_verified_at'] && $path !== '/verify') redirect('/verify');
    if ($access === 'examinee' && $user['email_verified_at'] && !$user['level'] && !in_array($path, ['/level', '/verify'], true)) redirect('/level');
    if ($access === 'examinee' && $user['email_verified_at'] && $user['level']) {
        // Ask once for the city. Only when a page is opened: a form being sent, such as an exam, must never be lost.
        if (!is_post() && array_key_exists('location_at', $user) && $user['location_at'] === null && !in_array($path, ['/location', '/level', '/exam'], true)) redirect('/location');
        // While payment is on, new sets and lessons need access. A set that already started can still be finished.
        if (in_array($path, ['/start', '/material'], true) && !has_access($user)) redirect('/payment');
    }

    if (is_post()) check_csrf();

    $title = '';
    $layout = 'portal';
    ob_start();
    require ROOT . "/src/pages/$page.php";
    $content = ob_get_clean();
    render_layout($layout, $title, $content);
} catch (Throwable $e) {
    while (ob_get_level() > 1) ob_end_clean();
    ob_clean();
    error_log((string)$e);
    http_response_code(500);
    $detail = env('APP_DEBUG') === '1' ? '<pre style="white-space:pre-wrap;font-size:12px">' . e($e) . '</pre>' : '';
    render_layout('auth', 'Error', '<h1>Something went wrong</h1><p class="lead">Please try again in a moment.</p>' . $detail . '<a class="button" href="/">Go home</a>');
}
