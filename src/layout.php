<?php
// Page shells (public, auth, portal, focus), shared UI helpers, inline CSS and JS.
// CSS and JS are inlined (no extra requests); images and the font are served from /assets.
declare(strict_types=1);

function portal_nav(string $role): array
{
    // group => [path => [label, tab label, icon]]. The first 4 items form the phone tab bar.
    // Related pages share one sidebar item and appear as tabs at the top of the page (see subnav_groups).
    return $role === 'admin' ? [
        'Overview' => [
            '/admin' => ['Dashboard', 'Home', 'grid'],
            '/admin/users' => ['Users', 'Users', 'users'],
            '/admin/reports' => ['Reports', 'Reports', 'chart'],
            '/admin/questions' => ['Question Bank', 'Questions', 'help'],
        ],
        'Manage' => [
            '/admin/materials' => ['Content', 'Content', 'book'],
            '/admin/exam-settings' => ['Exams', 'Exams', 'sliders'],
            '/admin/settings' => ['System', 'System', 'settings'],
        ],
    ] : [
        'Menu' => [
            '/dashboard' => ['Dashboard', 'Home', 'home'],
            '/materials' => ['Review Materials', 'Materials', 'book'],
            '/exams' => ['Practice & Exams', 'Practice', 'target'],
            '/analytics' => ['My Progress', 'Progress', 'chart'],
            '/study-plan' => ['Study Plan', 'Plan', 'calendar'],
        ],
        'Account' => [
            '/profile' => ['My Account', 'Account', 'user'],
        ],
    ];
}

/** Pages grouped under one sidebar item, shown as tabs at the top of each page. Key = sidebar path. */
function subnav_groups(): array
{
    return [
        '/exams' => ['/exams' => ['Practice Tests', 'target'], '/mock' => ['Mock Exam', 'monitor'], '/mistakes' => ['Mistakes', 'x-circle'], '/bookmarks' => ['Saved', 'bookmark']],
        '/analytics' => ['/analytics' => ['Analytics', 'chart'], '/readiness' => ['Readiness', 'shield'], '/history' => ['History', 'clock'], '/achievements' => ['Badges', 'award']],
        '/profile' => ['/profile' => ['Profile', 'user'], '/notifications' => ['Notifications', 'bell'], '/feedback' => ['Feedback', 'flag']],
        '/admin/users' => ['/admin/users' => ['Users', 'users'], '/admin/attempts' => ['Exam records', 'clock']],
        '/admin/reports' => ['/admin/reports' => ['Reports', 'chart'], '/admin/feedback' => ['Feedback', 'flag'], '/admin/audit' => ['Audit logs', 'list']],
        '/admin/questions' => ['/admin/questions' => ['Questions', 'help'], '/admin/categories' => ['Categories', 'layers'], '/admin/topics' => ['Topics', 'tag']],
        '/admin/materials' => ['/admin/materials' => ['Materials', 'book'], '/admin/announcements' => ['Announcements', 'megaphone'], '/admin/achievements' => ['Badges', 'award'], '/admin/mascot' => ['Mascot', 'smile']],
        '/admin/exam-settings' => ['/admin/exam-settings' => ['Exam settings', 'sliders'], '/admin/rules' => ['Smart rules', 'cpu']],
        '/admin/settings' => ['/admin/settings' => ['Settings', 'settings'], '/admin/backup' => ['Backup', 'database']],
    ];
}

/** Sidebar path that owns $path (itself, a tab in its group, or a detail page). */
function nav_owner(string $path): string
{
    foreach (subnav_groups() as $owner => $tabs) if (isset($tabs[$path])) return $owner;
    return ['/material' => '/materials', '/exam' => '/exams', '/result' => '/exams', '/admin/user' => '/admin/users', '/level' => '/dashboard'][$path] ?? $path;
}

function subnav(string $path, array $badge = []): string
{
    $tabs = subnav_groups()[nav_owner($path)] ?? null;
    if (!$tabs || !isset($tabs[$path])) return '';
    $out = '<nav class="subnav" aria-label="Section">';
    foreach ($tabs as $href => [$label, $ic]) {
        $out .= '<a href="' . $href . '" class="' . ($href === $path ? 'active' : '') . '">' . icon($ic, 18) . e($label)
            . (!empty($badge[$href]) ? '<b class="count">' . $badge[$href] . '</b>' : '') . '</a>';
    }
    return $out . '</nav>';
}

/** Rounded app-style icons for the phone tab bar and the More sheet. */
function tab_icon(string $name): string
{
    static $p = [
        'home' => '<path d="M3.5 10.6 12 3.5l8.5 7.1V19a2 2 0 0 1-2 2h-3.5v-5.5h-6V21H5.5a2 2 0 0 1-2-2z"/>',
        'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19a1 1 0 0 1 1 1v14.5H6.5A2.5 2.5 0 0 0 4 21z"/><path class="tab-line" d="M4 21a2.5 2.5 0 0 1 2.5-2.5H20V21z"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle class="tab-cut" cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="1.6"/>',
        'chart' => '<rect x="3.5" y="12" width="4.5" height="9" rx="1.6"/><rect x="9.75" y="7" width="4.5" height="14" rx="1.6"/><rect x="16" y="3" width="4.5" height="18" rx="1.6"/>',
        'more' => '<rect x="3.5" y="3.5" width="7.5" height="7.5" rx="2.2"/><rect x="13" y="3.5" width="7.5" height="7.5" rx="2.2"/><rect x="3.5" y="13" width="7.5" height="7.5" rx="2.2"/><circle cx="16.75" cy="16.75" r="3.75"/>',
        'grid' => '<rect x="3.5" y="3.5" width="7.5" height="7.5" rx="2.2"/><rect x="13" y="3.5" width="7.5" height="7.5" rx="2.2"/><rect x="3.5" y="13" width="7.5" height="7.5" rx="2.2"/><rect x="13" y="13" width="7.5" height="7.5" rx="2.2"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 20.5a7 7 0 0 1 14 0z"/><path class="tab-line" d="M16 4.2a4 4 0 0 1 0 7.6M22 20.5a7 7 0 0 0-4-6.3"/>',
        'help' => '<path d="M5 3h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2h-5l-4 3.5V18H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/>',
    ];
    return '<svg class="tab-ico" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true">' . ($p[$name] ?? $p['grid']) . '</svg>';
}

// ---------- UI helpers ----------

/** Page title. On desktop the portal shows it in the top bar; on phones (and other layouts) it stays in the page. */
function heading(string $icon, string $title, string $sub = '', string $action = ''): string
{
    $GLOBALS['revio_heading'] = [$icon, $title, $sub];
    return '<header class="page-heading' . ($action !== '' ? ' has-action' : '') . '"><span class="heading-icon">' . icon($icon, 26) . '</span><div><h1>' . e($title) . '</h1>'
        . ($sub !== '' ? '<p>' . e($sub) . '</p>' : '') . '</div>' . $action . '</header>';
}

/** Status pill. $tone: green | amber | red | violet | blue | gray */
function pill(string $text, string $tone = 'gray'): string
{
    return '<span class="status status-' . $tone . '">' . e($text) . '</span>';
}

function band_tone(string $label): string
{
    return ['Weak' => 'red', 'Developing' => 'amber', 'Strong' => 'green', 'Ready' => 'green', 'Almost Ready' => 'amber', 'Not Ready' => 'red'][$label] ?? 'gray';
}

/** Mastery bar with band pill. */
function bar(string $label, ?float $pct, int $answered = -1): string
{
    $r = rules();
    $band = mastery_label($pct, $r['weak'], $r['strong']);
    $w = $pct === null ? 0 : max(2, min(100, $pct));
    return '<div class="bar-row"><div class="bar-head"><span>' . e($label) . '</span><span>'
        . ($pct === null ? '—' : e(rtrim(rtrim(number_format($pct, 1), '0'), '.')) . '%')
        . ($answered >= 0 ? ' <small>' . $answered . ' ans.</small>' : '') . ' ' . pill($band, band_tone($band)) . '</span></div>'
        . '<div class="bar"><span class="bar-' . band_tone($band) . '" style="width:' . $w . '%"></span></div></div>';
}

/** Circular progress ring (readiness, averages). */
function ring(int $pct, string $label, string $tone = 'blue', int $size = 132): string
{
    $pct = max(0, min(100, $pct));
    return '<div class="ring ring-' . $tone . '" style="--p:' . $pct . ';--s:' . $size . 'px" role="img" aria-label="' . $pct . '% ' . e($label) . '"><div><strong>' . $pct . '%</strong><span>' . e($label) . '</span></div></div>';
}

function empty_state(string $icon, string $text, string $button = ''): string
{
    return '<div class="empty">' . mascot_img('fox-study', 96) . '<p>' . e($text) . '</p>' . $button . '</div>';
}

/** Pagination links. Hidden when there is one page. */
function pager(int $total, int $page, int $per): string
{
    $pages = (int)ceil($total / $per);
    if ($pages <= 1) return '';
    $link = fn($p) => '?' . e(http_build_query(array_merge($_GET, ['page' => $p])));
    return '<nav class="pager">' . ($page > 1 ? '<a class="button button-secondary" href="' . $link($page - 1) . '">Prev</a>' : '')
        . '<span>Page ' . $page . ' of ' . $pages . '</span>'
        . ($page < $pages ? '<a class="button button-secondary" href="' . $link($page + 1) . '">Next</a>' : '') . '</nav>';
}

function page_num(): int { return max(1, (int)get('page', '1')); }

/** "2 hours ago", "Yesterday, 8:15 PM", or a date. */
function ago(?string $ts): string
{
    if (!$ts) return '—';
    $t = strtotime($ts);
    $d = time() - $t;
    if ($d < 60) return 'Just now';
    if ($d < 3600) return intdiv($d, 60) . ' min ago';
    if (date('Y-m-d', $t) === date('Y-m-d')) return intdiv($d, 3600) . ' hour' . ($d < 7200 ? '' : 's') . ' ago';
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) return 'Yesterday, ' . date('g:i A', $t);
    return date('M j, g:i A', $t);
}

function kind_label(string $kind): string
{
    return ['diagnostic' => 'Diagnostic test', 'practice' => 'Practice test', 'mock' => 'Mock examination', 'adaptive' => 'Adaptive set', 'mistakes' => 'Mistake review', 'bookmarks' => 'Saved questions'][$kind] ?? ucfirst($kind);
}

function kind_style(string $kind): array
{
    return ['diagnostic' => ['target', 'violet'], 'practice' => ['clipboard', 'red'], 'mock' => ['clock', 'amber'], 'adaptive' => ['zap', 'orange'], 'mistakes' => ['x-circle', 'red'], 'bookmarks' => ['bookmark', 'blue']][$kind] ?? ['clipboard', 'blue'];
}

/** Icon and color for a subject category, by name. */
function cat_style(string $name): array
{
    $n = strtolower($name);
    return match (true) {
        str_contains($n, 'general') => ['briefcase', 'blue'],
        str_contains($n, 'verbal') => ['book', 'amber'],
        str_contains($n, 'numer') => ['calculator', 'red'],
        str_contains($n, 'analyt') => ['cube', 'violet'],
        str_contains($n, 'cleric') => ['users', 'green'],
        default => ['layers', 'blue'],
    };
}

function tone_tile(string $icon, string $tone, int $size = 22): string
{
    return '<span class="tone-tile tone-' . $tone . '">' . icon($icon, $size) . '</span>';
}

/** Fox mascot artwork. Falls back to the logo icon until the artwork file exists. */
/** $eager: load with the page even while hidden (pop-ups that appear later, such as the time-up screen). */
function mascot_img(string $name, int $size = 160, string $class = 'mascot-img', bool $eager = false): string
{
    $file = is_file(ROOT . "/assets/img/$name.webp") ? "img/$name.webp" : 'img/icon.webp';
    return '<img class="' . $class . '" src="' . asset($file) . '" width="' . $size . '" height="' . $size . '" alt=""'
        . ($eager ? ' fetchpriority="low"' : ' loading="lazy" decoding="async"') . '>';
}

/** Generated artwork (3D icon) from assets/img, falling back to a fox pose until the file exists. */
function art(string $name, string $alt = '', int $size = 120): string
{
    return is_file(ROOT . "/assets/img/$name.webp")
        ? '<img src="' . asset("img/$name.webp") . '" width="' . $size . '" height="' . $size . '" alt="' . e($alt) . '" loading="lazy" decoding="async">'
        : mascot_img('fox-tip', $size);
}

/** Closing sign-up banner shared by the public pages. */
function cta_band(): string
{
    return '<section class="cta-band">' . mascot_img('fox-cheer', 180) . '<div><h2>Ready to start your review?</h2><p>Create a free account and get your personalized study plan today.</p>'
        . '<a class="button button-yellow button-lg" href="/register">' . icon('play', 22) . 'Start Reviewing</a></div></section>';
}

/** Photo URL from assets/img, or a fallback photo until the generated one exists. */
function photo(string $name, string $fallback = 'hero-student'): string
{
    return asset('img/' . (is_file(ROOT . "/assets/img/$name.webp") ? $name : $fallback) . '.webp');
}

function mascot_for(string $context): string
{
    return ['dashboard' => 'fox-wave', 'low_score' => 'fox-study', 'high_score' => 'fox-cheer', 'streak' => 'fox-coach', 'tip' => 'fox-tip'][$context] ?? 'fox-coach';
}

function mascot_card(string $message, string $context = 'tip'): string
{
    return '<div class="coach">' . mascot_img(mascot_for($context), 112) . '<div class="coach-bubble"><strong>' . icon('sparkle', 18) . ' Revi says</strong><p>' . e($message) . '</p></div></div>';
}

/** Decorative Philippine sun, stars, and flag waves. */
function flag_waves(string $class = 'flag-waves', bool $sun = true, bool $stretch = false): string
{
    $rays = '';
    for ($i = 0; $i < 8; $i++) $rays .= '<path d="M-4 -19 0 -36 4 -19z" transform="rotate(' . ($i * 45) . ')"/>';
    $star = fn($x, $y, $s) => '<path transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')" d="m0-10 2.4 6.9h7.1l-5.8 4.3 2.2 6.9L0 3.9l-5.9 4.2 2.2-6.9-5.8-4.3h7.1z"/>';
    return '<svg class="' . $class . '" viewBox="0 0 300 150" preserveAspectRatio="' . ($stretch ? 'none' : 'xMidYMax slice') . '" aria-hidden="true">'
        . ($sun ? '<g transform="translate(70 70)" fill="#ffc933"><circle r="15"/>' . $rays . '</g><g fill="#ffc933">' . $star(22, 30, .9) . $star(130, 34, .8) . $star(70, 8, .7) . '</g>' : '')
        . '<path d="M0 104C70 78 150 122 300 80V150H0z" fill="#fff"/><path d="M0 116C80 92 160 134 300 98V150H0z" fill="#e8394a"/><path d="M0 130C90 110 170 146 300 118V150H0z" fill="#1238b4"/></svg>';
}

/** Public header for the landing and sign-in pages. $variant: light (landing) | blue (auth pages). */
function site_nav(string $path, string $variant = 'light'): string
{
    $logo = '<img src="' . asset('img/logo.webp') . '" width="190" height="73" alt="REVIO">';
    $links = ['/' => ['Home', 'home'], '/features' => ['Features', 'grid'], '/how-it-works' => ['How It Works', 'list'], '/about' => ['About', 'help']];
    $nav = '';
    foreach ($links as $href => [$label, $ic]) {
        $nav .= '<a href="' . $href . '" class="' . ($href === $path ? 'active' : '') . '">' . icon($ic, 18) . e($label) . '</a>';
    }
    $cta = $path === '/login' || $path === '/admin/login'
        ? '<a class="button button-outline" href="/register">' . icon('user-plus', 18) . 'Create Account</a>'
        : '<a class="button button-outline" href="/login">' . icon('user', 18) . 'Login</a>';
    return '<header class="site-nav site-nav-' . $variant . '"><a class="site-logo" href="/">' . $logo . '</a><nav class="site-links" aria-label="Site">' . $nav . '</nav>'
        . '<div class="site-cta">' . $cta . '</div>'
        . '<details class="menu site-menu"><summary class="icon-button" aria-label="Menu">' . icon('menu', 24) . '</summary><div class="menu-panel">' . $nav
        . '<a href="/login">' . icon('log-in', 18) . 'Login</a><a href="/register">' . icon('user-plus', 18) . 'Create Account</a></div></details></header>';
}

/** Input with a leading icon (sign-in style). Password inputs get a show/hide button. */
function field(string $type, string $name, string $label, string $ic, string $value = '', string $attrs = '', string $error = ''): string
{
    return '<label class="field"><span class="sr-only">' . e($label) . '</span><span class="field-box">' . icon($ic, 18)
        . '<input type="' . $type . '" name="' . $name . '" value="' . e($value) . '" placeholder="' . e($label) . '" ' . $attrs . '>'
        . ($type === 'password' ? '<button type="button" class="pw-toggle" aria-label="Show password">' . icon('eye', 18) . '</button>' : '')
        . '</span>' . ($error !== '' ? '<span class="field-error">' . e($error) . '</span>' : '') . '</label>';
}

// ---------- Shell ----------

function render_layout(string $layout, string $title, string $content): void
{
    $flash = take_flash();
    $site = 'REVIO';
    try { $site = setting('site_name', 'REVIO'); } catch (Throwable) {}
    $user = null;
    try { $user = current_user(); } catch (Throwable) {}
    $path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
    $nonce = csp_nonce();
    $logo = '<img src="' . asset('img/logo.webp') . '" width="220" height="85" alt="' . e($site) . '">';
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ? "$title · $site" : $site) ?></title>
<meta name="description" content="An adaptive web-based Civil Service Examination review and self-assessment platform.">
<meta name="theme-color" content="#1f5af0">
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
<link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
<link rel="preload" href="<?= asset('fonts/nunito-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
<style>@font-face{font-family:Nunito;font-style:normal;font-weight:400 900;font-display:swap;src:url(<?= asset('fonts/nunito-latin-wght-normal.woff2') ?>) format("woff2")}<?= app_css() ?></style>
</head>
<body class="layout-<?= e($layout) ?>">
<?php if ($layout === 'portal' && $user):
        $isAdmin = $user['role'] === 'admin';
        $nav = portal_nav($user['role']);
        $flat = array_merge(...array_values($nav));
        $badge = [];
        try {
            if ($isAdmin) $badge['/admin/feedback'] = $badge['/admin/reports'] = (int)val("select count(*) from feedback where status = 'open'");
            else $badge['/notifications'] = $badge['/profile'] = count(array_filter(cached('announcements', 120, fn() => rows('select title, body, created_at from announcements where is_published order by created_at desc limit 10')), fn($a) => strtotime($a['created_at']) > time() - 7 * 86400));
        } catch (Throwable) {}
        $owner = nav_owner($path);
        $bell = $isAdmin ? '/admin/feedback' : '/notifications';
        $initials = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($user['full_name'])), 0, 2))));
        $home = $isAdmin ? '/admin' : '/dashboard';
        ?>
<input type="checkbox" id="nav-toggle" class="nav-toggle sr-only" aria-hidden="true" tabindex="-1">
<aside class="sidebar" aria-label="Main menu">
  <a class="sidebar-logo" href="<?= $home ?>"><?= $logo ?></a>
  <?php if ($isAdmin): ?><span class="sidebar-role"><?= icon('shield', 16) ?> Admin portal</span><?php endif; ?>
  <nav class="sidebar-nav">
  <?php foreach ($nav as $group => $items): ?>
    <p class="sidebar-label"><?= e($group) ?></p>
    <?php foreach ($items as $href => [$label, , $ic]): ?>
      <a href="<?= $href ?>" class="<?= $owner === $href ? 'active' : '' ?>"><?= icon($ic) ?><span><?= e($label) ?></span><?= !empty($badge[$href]) ? '<b class="count">' . $badge[$href] . '</b>' : '' ?></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  </nav>
  <form method="post" action="/logout" data-confirm="Log out of REVIO?" class="sidebar-logout"><?= csrf_field() ?><button><?= icon('logout') ?><span>Log out</span></button></form>
  <?php
        $firstName = explode(' ', trim($user['full_name']))[0];
        $streak = (int)($user['streak_days'] ?? 0);
        $foxMsgs = $isAdmin
            ? ["Hi, $firstName!", 'Welcome back!', 'All systems go!', 'Check feedback!', 'New questions?', 'Reports ready!', 'Great work today!', 'Keep it tidy!', 'Back up weekly!', 'Users need you!',
               'Add a lesson!', 'Review reports!', 'Post an update!', 'Nice dashboard!', 'Stay awesome!', 'Thanks, admin!', 'Keep it fresh!', 'Smart rules set?', 'Coffee break?', 'You rock!']
            : ["Hi, $firstName!", 'You got this!', 'Keep going!', 'Study time!', 'One more set?', 'Stay sharp!', 'Almost there!', 'I believe in you!', 'Small steps win!', 'Practice daily!',
               'Proud of you!', 'Aim for 80%!', "Let's review!", 'Mistakes teach!', 'Breathe & focus!', 'Read, then try!', 'Future passer!', 'Keep it up!', $streak > 1 ? "$streak-day streak!" : 'Start a streak!', "Go, $firstName!"];
        ?>
  <a class="sidebar-fox" href="<?= $isAdmin ? '/admin' : '/exams' ?>"><span class="sidebar-bubble" data-msgs="<?= e(json_encode($foxMsgs)) ?>"><span class="bubble-text"><?= e($foxMsgs[0]) ?></span></span><?= mascot_img('fox-wave', 190) ?></a>
</aside>
<label for="nav-toggle" class="nav-overlay" aria-hidden="true"></label>
<div class="shell">
  <header class="appbar">
    <label for="nav-toggle" class="icon-button menu-button" aria-label="Open menu"><?= icon('menu', 24) ?></label>
    <a class="appbar-logo" href="<?= $home ?>"><?= $logo ?></a>
    <?php if ($h = $GLOBALS['revio_heading'] ?? null): ?>
    <div class="appbar-title"><span class="heading-icon"><?= icon($h[0], 26) ?></span><div><strong><?= e($h[1]) ?></strong><?= $h[2] !== '' ? '<small>' . e($h[2]) . '</small>' : '' ?></div></div>
    <?php else: ?><span class="appbar-title"></span><?php endif; ?>
    <a class="icon-button bell" href="<?= $bell ?>" aria-label="Notifications"><?= icon('bell', 22) ?><?= !empty($badge[$bell]) ? '<b class="dot-badge">' . $badge[$bell] . '</b>' : '' ?></a>
    <a class="icon-button help-link" href="<?= $isAdmin ? '/admin/settings' : '/feedback' ?>" aria-label="Help"><?= icon('help', 22) ?></a>
    <details class="menu">
      <summary class="user-pill"><span class="avatar"><?= e($initials) ?></span><span class="user-name"><strong><?= e($user['full_name']) ?></strong><small><?= $isAdmin ? 'Administrator' : e(LEVELS[$user['level']] ?? 'Examinee') ?></small></span><?= icon('chevron', 18) ?></summary>
      <div class="menu-panel">
        <?php if (!$isAdmin): ?><a href="/profile"><?= icon('user', 18) ?>My Account</a><a href="/achievements"><?= icon('award', 18) ?>Badges</a><a href="/notifications"><?= icon('bell', 18) ?>Notifications</a><a href="/feedback"><?= icon('flag', 18) ?>Feedback</a><?php else: ?><a href="/admin/settings"><?= icon('settings', 18) ?>System</a><a href="/admin/feedback"><?= icon('flag', 18) ?>Feedback</a><?php endif; ?>
        <form method="post" action="/logout" data-confirm="Log out of REVIO?"><?= csrf_field() ?><button class="menu-logout"><?= icon('logout', 18) ?>Log out</button></form>
      </div>
    </details>
  </header>
  <main class="app"><?= subnav($path, $badge) . $content ?></main>
</div>
<nav class="tabbar" aria-label="Quick">
  <?php $tabIco = ['/dashboard' => 'home', '/materials' => 'book', '/exams' => 'target', '/analytics' => 'chart', '/admin' => 'grid', '/admin/users' => 'users', '/admin/reports' => 'chart', '/admin/questions' => 'help']; ?>
  <?php foreach (array_slice($flat, 0, 4, true) as $href => [, $short, $ic]): ?>
    <a href="<?= $href ?>" class="<?= $owner === $href ? 'active' : '' ?>"><?= tab_icon($tabIco[$href] ?? 'grid') ?><span><?= e($short) ?></span></a>
  <?php endforeach; ?>
  <label for="more-toggle" class="<?= in_array($owner, array_slice(array_keys($flat), 4), true) ? 'active' : '' ?>"><?= tab_icon('more') ?><span>More</span></label>
</nav>
<input type="checkbox" id="more-toggle" class="sr-only" aria-hidden="true" tabindex="-1">
<label for="more-toggle" class="sheet-overlay" aria-hidden="true"></label>
<section class="more-sheet" aria-label="More">
  <span class="sheet-grab"></span>
  <div class="sheet-user"><span class="avatar"><?= e($initials) ?></span><div><strong><?= e($user['full_name']) ?></strong><small><?= $isAdmin ? 'Administrator' : e(LEVELS[$user['level']] ?? '') ?></small></div></div>
  <div class="sheet-grid">
    <?php
    $sheet = [];
    foreach (array_slice($flat, 4, null, true) as $href => [$label, $short, $ic]) $sheet[$href] = [$short, $ic];
    foreach (subnav_groups() as $ownerHref => $tabs) {
        foreach ($tabs as $href => [$label, $ic]) if (!isset($sheet[$href]) && !isset($flat[$href]) && (!$isAdmin) === !str_starts_with($href, '/admin')) $sheet[$href] = [$label, $ic];
    }
    $tones = ['blue', 'violet', 'green', 'amber', 'red', 'orange'];
    $i = 0;
    foreach ($sheet as $href => [$label, $ic]): ?>
      <a href="<?= $href ?>" class="sheet-item <?= $path === $href ? 'on' : '' ?>"><?= tone_tile($ic, $tones[$i++ % 6], 22) ?><span><?= e($label) ?></span><?= !empty($badge[$href]) ? '<b class="count">' . $badge[$href] . '</b>' : '' ?></a>
    <?php endforeach; ?>
  </div>
  <form method="post" action="/logout" data-confirm="Log out of REVIO?"><?= csrf_field() ?><button class="button button-secondary button-block sheet-logout"><?= icon('logout', 18) ?>Log out</button></form>
</section>
<?php elseif ($layout === 'focus'): ?>
<header class="focusbar"><a class="appbar-logo" href="/exams"><?= $logo ?></a><a class="button button-secondary button-small" href="/exams"><?= icon('back', 18) ?>Exit</a></header>
<main class="focus"><?= $content ?></main>
<?php elseif ($layout === 'auth'): ?>
<?= site_nav($path, 'light') ?>
<main class="auth">
  <section class="auth-hero" style="background-image:url(<?= asset('img/login-student.webp') ?>)">
    <div class="auth-hero-text">
      <h1>Your Partner in <span>Civil Service</span> Exam Preparation</h1>
      <ul class="hero-pills"><li><?= icon('book') ?>Comprehensive Review</li><li><?= icon('target') ?>Realistic Practice Tests</li><li><?= icon('chart') ?>Track Your Progress</li></ul>
    </div>
    <?= flag_waves('flag-waves auth-hero-waves') ?>
  </section>
  <section class="auth-panel">
    <div class="auth-card">
      <a class="auth-logo" href="/"><?= $logo ?></a>
      <?= mascot_img('fox-coach', 140, 'auth-fox-mobile') ?>
      <?= $content ?>
      <div class="auth-cheer"><?= mascot_img('fox-coach', 104) ?><span>Ready to<br>review?</span></div>
    </div>
  </section>
</main>
<?php else: ?>
<?= site_nav($path, 'light') ?>
<main class="public"><?= $content ?></main>
<footer class="public-foot"><?= flag_waves('flag-waves foot-waves', false, true) ?><div class="foot-inner"><img src="<?= asset('img/logo.webp') ?>" width="160" height="62" alt="REVIO"><p>An Adaptive Web-Based Civil Service Examination Review and Self-Assessment Platform</p><nav class="foot-links"><a href="/">Home</a><a href="/features">Features</a><a href="/how-it-works">How It Works</a><a href="/about">About</a><a href="/login">Login</a><a href="/register">Create Account</a></nav><small>© <?= date('Y') ?> <?= e($site) ?></small></div></footer>
<?php endif; ?>
<?php if ($flash): ?>
<div class="toast toast-<?= e($flash[0]) ?>" role="status"><?= icon($flash[0] === 'error' ? 'alert' : 'check') ?><span><?= e($flash[1]) ?></span><button class="toast-close" aria-label="Close">×</button></div>
<?php endif; ?>
<dialog id="confirm-dialog" class="confirm"><p></p><div class="actions"><button class="button button-secondary" value="cancel">Cancel</button><button class="button button-danger" value="ok">Confirm</button></div></dialog>
<script nonce="<?= $nonce ?>"><?= app_js() ?></script>
</body>
</html>
<?php
}

function app_css(): string
{
    return <<<'CSS'
:root{--primary:#1f5af0;--primary-strong:#1442c2;--primary-soft:#ebf1ff;--primary-line:#d4e0ff;--navy:#0d1f5c;--text:#43507a;--muted:#7a86a8;--line:#e3e9f6;--canvas:#f3f7fe;--card:#fff;
--green:#12a15e;--green-soft:#e4f8ee;--amber:#d98a00;--amber-soft:#fff4dc;--red:#e8394a;--red-soft:#ffe9ec;--violet:#7048e8;--violet-soft:#f0ebff;--blue:#1f5af0;--blue-soft:#ebf1ff;--gray:#5b6474;--gray-soft:#eef1f6;--orange:#f7761f;--orange-soft:#fff0e4;--yellow:#ffc933;
--radius-lg:22px;--radius:16px;--radius-sm:12px;--shadow-soft:0 1px 2px rgba(16,24,64,.05),0 10px 28px -14px rgba(31,90,240,.28);--shadow:0 2px 4px rgba(16,24,64,.06),0 24px 48px -20px rgba(31,90,240,.35);
--sans:Nunito,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--canvas);color:var(--text);font:500 15.5px/1.6 var(--sans)}
h1,h2,h3{color:var(--navy);letter-spacing:-.01em;line-height:1.2;margin:0;font-weight:800}
h1{font-size:28px}h2{font-size:18px}h3{font-size:16px}
p{margin:0}
a{color:var(--primary);text-decoration:none;font-weight:700}
a:hover{text-decoration:underline}
small{color:var(--muted)}
img{max-width:100%}
.icon{flex:none}
.sr-only{position:absolute;width:1px!important;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
code{padding:2px 6px;border-radius:6px;background:var(--gray-soft);font-size:13px}
/* Cards and layout */
.card{position:relative;padding:22px;border:1px solid var(--line);border-radius:var(--radius-lg);background:var(--card);box-shadow:var(--shadow-soft)}
.app>*+*,.public>*+*{margin-top:16px}
.card h2{display:flex;align-items:center;gap:8px;margin-bottom:16px}
.card h2 .icon{color:var(--primary)}
.card-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px}
.card-head h2{margin:0}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}
.grid-wide{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}
.grid-split{grid-template-columns:minmax(0,.9fr) minmax(0,1.4fr)}
.stack{display:grid;gap:16px;align-content:start}
.icon-tile{display:grid;place-items:center;flex:none;width:44px;height:44px;border-radius:var(--radius-sm);background:var(--primary-soft);color:var(--primary)}
.tone-tile{display:grid;place-items:center;flex:none;width:48px;height:48px;border-radius:14px;color:#fff;box-shadow:inset 0 -3px 0 rgba(0,0,0,.12),0 6px 14px -6px currentColor}
.tone-tile .icon{color:#fff}
.tone-blue{background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#1f5af0}.tone-red{background:linear-gradient(160deg,#ff6b7a,#e8394a);color:#e8394a}
.tone-amber{background:linear-gradient(160deg,#ffd257,#f5a400);color:#f5a400}.tone-violet{background:linear-gradient(160deg,#9b7bff,#7048e8);color:#7048e8}
.tone-green{background:linear-gradient(160deg,#3fd38b,#12a15e);color:#12a15e}.tone-orange{background:linear-gradient(160deg,#ffa155,#f7761f);color:#f7761f}
.button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 20px;border:0;border-radius:999px;background:linear-gradient(180deg,#3a74ff,#1f5af0);color:#fff;font:800 15px var(--sans);cursor:pointer;white-space:nowrap;box-shadow:0 6px 16px -8px rgba(31,90,240,.8)}
.button:hover{background:var(--primary-strong);text-decoration:none}
.button-secondary{background:#fff;color:var(--primary);box-shadow:inset 0 0 0 1.5px var(--primary-line)}
.button-secondary:hover{background:var(--primary-soft)}
.button-yellow{background:linear-gradient(180deg,#ffd64d,#ffb800);color:var(--navy);box-shadow:0 6px 16px -8px rgba(245,164,0,.9)}
.button-yellow:hover{background:#ffc21a}
.button-danger{background:var(--red);box-shadow:none}
.button-danger:hover{background:#c92536}
.button-small{min-height:36px;padding:0 14px;font-size:14px}
.button-block{width:100%}
.icon-button{position:relative;display:grid;place-items:center;width:42px;height:42px;border:0;border-radius:var(--radius-sm);background:transparent;color:var(--navy);cursor:pointer}
.icon-button:hover{background:var(--primary-soft);text-decoration:none}
.actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.actions>div{min-width:0}
/* Status pills */
.status{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;font-size:12.5px;font-weight:800;white-space:nowrap}
.status::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.status-green{background:var(--green-soft);color:var(--green)}.status-amber{background:var(--amber-soft);color:var(--amber)}.status-red{background:var(--red-soft);color:var(--red)}
.status-violet{background:var(--violet-soft);color:var(--violet)}.status-blue{background:var(--blue-soft);color:var(--blue)}.status-gray{background:var(--gray-soft);color:var(--gray)}.status-orange{background:var(--orange-soft);color:var(--orange)}
.count{margin-left:auto;padding:0 8px;border-radius:999px;background:var(--red);color:#fff;font-size:12px;line-height:20px}
.dot-badge{position:absolute;top:4px;right:4px;min-width:18px;padding:0 4px;border:2px solid #fff;border-radius:999px;background:var(--red);color:#fff;font-size:10px;line-height:14px;text-align:center}
/* Page heading */
.page-heading{display:flex;align-items:center;gap:12px;margin-bottom:24px}
.page-heading>div{flex:1;min-width:0}
.page-heading h1{font-size:28px}
.page-heading p{color:var(--muted);font-weight:600}
.heading-icon{display:grid;place-items:center;color:var(--primary)}
/* Stat cards */
.metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.stat{position:relative;display:flex;flex-direction:column;gap:4px;overflow:hidden;padding:18px;border-radius:20px;color:#fff;box-shadow:var(--shadow-soft)}
.stat:hover{text-decoration:none}
.stat::before{content:"";position:absolute;top:-28px;right:-28px;width:104px;height:104px;border-radius:50%;background:rgba(255,255,255,.16)}
.stat-icon{display:grid;place-items:center;width:40px;height:40px;margin-bottom:8px;border-radius:12px;background:rgba(255,255,255,.22)}
.stat strong{font-size:30px;font-weight:900;line-height:1}
.stat>span:last-child{font-size:11.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.stat-blue{background:linear-gradient(150deg,#4d86ff,#1f5af0)}.stat-green{background:linear-gradient(150deg,#3fd38b,#12a15e)}.stat-violet{background:linear-gradient(150deg,#9b7bff,#7048e8)}
.stat-navy{background:linear-gradient(150deg,#ffa155,#f7761f)}.stat-red{background:linear-gradient(150deg,#ff6b7a,#e8394a)}
/* Shell: sidebar, appbar, tab bar */
.sidebar{position:fixed;inset:0 auto 0 0;z-index:60;display:flex;flex-direction:column;width:264px;padding:16px 12px 0;overflow-y:auto;overflow-x:hidden;background:linear-gradient(180deg,#2b66ff 0%,#1f5af0 40%,#1238b4 100%);color:#fff}
.sidebar-logo{display:block;padding:4px 8px 8px}
.sidebar-logo img{display:block;width:200px;height:auto;filter:drop-shadow(0 4px 8px rgba(0,0,0,.18))}
.sidebar-role{display:inline-flex;align-items:center;gap:6px;margin:0 12px 4px;padding:4px 12px;width:max-content;border-radius:999px;background:rgba(255,255,255,.16);font-size:12px;font-weight:800}
.sidebar-label{margin:16px 12px 4px;color:rgba(255,255,255,.62);font-size:10.5px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
.sidebar-nav a,.sidebar-logout button{display:flex;align-items:center;gap:12px;width:100%;padding:9px 12px;border:0;border-radius:14px;background:none;color:rgba(255,255,255,.9);font:700 15px var(--sans);cursor:pointer;text-align:left}
.sidebar-nav a:hover,.sidebar-logout button:hover{background:rgba(255,255,255,.14);color:#fff;text-decoration:none}
.sidebar-nav a.active{background:#fff;color:var(--primary);box-shadow:0 8px 18px -10px rgba(0,0,0,.45)}
.sidebar-logout{margin-top:8px}
.flag-waves{display:block;width:100%;height:auto}
.sidebar .flag-waves{flex:none;width:calc(100% + 24px);margin:16px -12px 0}
.shell{margin-left:264px;min-width:0}
.appbar{position:sticky;top:0;z-index:40;display:flex;align-items:center;gap:8px;padding:12px 32px;border-bottom:1px solid var(--line);background:rgba(255,255,255,.92);backdrop-filter:blur(8px)}
.appbar-logo img{display:block;width:150px;height:auto}
.appbar .appbar-logo,.menu-button{display:none}
.appbar-search{max-width:520px;margin-right:auto}
.app{padding:28px 32px 48px;max-width:1480px}
.tabbar,.nav-overlay{display:none}
.menu{position:relative}
.user-pill{display:flex;align-items:center;gap:8px;padding:4px 12px 4px 4px;border:1.5px solid var(--line);border-radius:999px;background:#fff;color:var(--navy);cursor:pointer;list-style:none}
.user-pill::-webkit-details-marker{display:none}
.user-name{display:grid;line-height:1.2}
.user-name strong{font-size:14px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.user-name small{font-size:12px;font-weight:700}
.avatar{display:grid;place-items:center;flex:none;width:36px;height:36px;border-radius:50%;background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#fff;font-weight:900;font-size:13px}
.menu-panel{position:absolute;right:0;top:52px;z-index:60;width:220px;padding:8px;border:1px solid var(--line);border-radius:var(--radius);background:#fff;box-shadow:var(--shadow)}
.menu-panel a,.menu-logout{display:flex;align-items:center;gap:12px;width:100%;padding:8px 12px;border:0;border-radius:12px;background:none;color:var(--navy);font:700 15px var(--sans);cursor:pointer}
.menu-panel a:hover{background:var(--primary-soft);text-decoration:none}
.menu-logout{color:var(--red)}
/* Forms */
label{display:block;margin-bottom:16px;color:var(--navy);font-weight:700;font-size:14px}
input,select,textarea{display:block;width:100%;margin-top:4px;padding:11px 16px;border:1.5px solid var(--line);border-radius:var(--radius-sm);background:#fff;color:var(--navy);font:600 15.5px var(--sans)}
input:focus,select:focus,textarea:focus{outline:3px solid var(--primary-line);border-color:var(--primary)}
input[type=checkbox],input[type=radio]{display:inline-block;width:auto;margin:0 8px 0 0;accent-color:var(--primary)}
textarea{min-height:120px;resize:vertical}
.check{display:flex;align-items:center;font-weight:700}
.field-error{display:block;margin-top:4px;color:var(--red);font-size:13px;font-weight:700}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 16px}
.form-grid .full{grid-column:1/-1}
.pw{position:relative}
.pw input{padding-right:48px}
.pw-toggle{position:absolute;right:4px;top:26px;width:40px;height:40px;border:0;background:none;color:var(--muted);cursor:pointer}
.search{position:relative;flex:1;min-width:200px}
.search .icon{position:absolute;left:16px;top:50%;transform:translateY(-50%);color:var(--muted)}
.search input{margin:0;padding-left:44px;border-radius:999px;background:var(--canvas)}
.toolbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:16px}
.toolbar select{width:auto;margin:0;border-radius:999px}
.errors{margin-bottom:16px;padding:12px 16px;border-radius:var(--radius-sm);background:var(--red-soft);color:var(--red);font-weight:700;font-size:14px}
/* Chips and segmented control */
.chips{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.chip{position:relative;display:inline-flex;align-items:center;gap:8px;margin:0;padding:6px 14px;border:1.5px solid var(--line);border-radius:999px;background:#fff;color:var(--navy);font-size:14px;font-weight:800;cursor:pointer}
.chip input{position:absolute;opacity:0;pointer-events:none}
.chip i{width:9px;height:9px;border-radius:50%;background:var(--muted)}
.chip:has(input:checked){border-color:var(--primary);background:var(--primary);color:#fff}
.chip:has(input:checked) i{background:#fff}
.dot-green{background:var(--green)!important}.dot-amber{background:var(--amber)!important}.dot-red{background:var(--red)!important}
.segmented{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.segmented button{display:flex;align-items:center;justify-content:center;gap:8px;min-height:44px;border:1.5px solid var(--line);border-radius:12px;background:#fff;color:var(--navy);font:800 15px var(--sans);cursor:pointer}
.segmented button.on{border-color:var(--primary);background:linear-gradient(180deg,#3a74ff,#1f5af0);color:#fff}
/* Tables */
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:15px}
th{padding:12px;border-bottom:1px solid var(--line);color:var(--muted);font-size:12px;font-weight:800;letter-spacing:.06em;text-align:left;text-transform:uppercase}
td{padding:12px;border-bottom:1px solid var(--line);vertical-align:middle;color:var(--navy);font-weight:600}
tr:last-child td{border-bottom:0}
.cell-sub{display:block;color:var(--muted);font-size:13px;font-weight:600}
.truncate{display:block;max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
/* Bars, rings, trend */
.bar-row+.bar-row{margin-top:16px}
.bar-head{display:flex;justify-content:space-between;gap:12px;margin-bottom:4px;color:var(--navy);font-weight:700;font-size:14px}
.bar{height:10px;border-radius:999px;background:var(--gray-soft);overflow:hidden}
.bar span{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#4d86ff,#1f5af0)}
.bar .bar-red{background:linear-gradient(90deg,#ff7d8a,#e8394a)}.bar .bar-amber{background:linear-gradient(90deg,#ffd257,#f5a400)}.bar .bar-green{background:linear-gradient(90deg,#3fd38b,#12a15e)}.bar .bar-blue{background:linear-gradient(90deg,#4d86ff,#1f5af0)}
.ring{--c:var(--primary);display:grid;place-items:center;flex:none;width:var(--s);height:var(--s);border-radius:50%;background:conic-gradient(var(--c) calc(var(--p)*1%),#e6ecf8 0)}
.ring>div{display:grid;place-items:center;align-content:center;width:calc(var(--s) - 26px);height:calc(var(--s) - 26px);border-radius:50%;background:#fff;box-shadow:inset 0 2px 6px rgba(13,31,92,.08)}
.ring strong{color:var(--navy);font-size:calc(var(--s)*.22);font-weight:900;line-height:1}
.ring span{color:var(--muted);font-size:13px;font-weight:800}
.ring-green{--c:var(--green)}.ring-amber{--c:#f5a400}.ring-red{--c:var(--red)}
.trend{display:flex;align-items:flex-end;gap:8px;height:170px;padding-top:8px}
.trend div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;gap:4px;font-size:12px;font-weight:800;color:var(--muted)}
.trend span{width:100%;max-width:40px;border-radius:10px 10px 4px 4px;background:linear-gradient(180deg,#4d86ff,#1f5af0)}
/* Banner, coach, tiles */
.banner{position:relative;overflow:hidden;min-height:190px;padding:28px 260px 28px 28px;border-radius:var(--radius-lg);background:linear-gradient(120deg,#3b78ff 0%,#1f5af0 45%,#1238b4 100%);color:#fff;box-shadow:var(--shadow)}
.banner h1,.banner h2{color:#fff;font-size:30px;font-weight:900}
.banner p{max-width:440px;margin-top:8px;color:rgba(255,255,255,.92);font-weight:600}
.banner .banner-fox{position:absolute;right:28px;bottom:-8px;z-index:2;width:220px;height:auto}
.banner .flag-waves{position:absolute;right:0;bottom:0;width:340px;opacity:.95}
.banner::after{content:"";position:absolute;top:-60px;right:180px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,.08)}
.banner .actions{margin-top:16px}
.coach{display:flex;align-items:center;gap:16px;margin:0;padding:16px 20px;border-radius:var(--radius-lg);background:linear-gradient(120deg,#3b78ff,#1f5af0 60%,#1442c2);color:#fff;box-shadow:var(--shadow-soft)}
.coach .mascot-img{width:96px;height:96px;object-fit:contain;filter:drop-shadow(0 6px 10px rgba(0,0,0,.2))}
.coach-bubble{position:relative;flex:1;padding:12px 16px;border-radius:16px;background:#fff;color:var(--navy);font-weight:700}
.coach-bubble::before{content:"";position:absolute;left:-8px;top:50%;width:16px;height:16px;background:#fff;transform:translateY(-50%) rotate(45deg)}
.coach-bubble strong{display:flex;align-items:center;gap:4px;color:var(--primary);font-size:14px}
.coach-bubble strong .icon{color:#f5a400}
.tiles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.tile{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;width:100%;min-height:128px;margin:0;padding:16px 12px;overflow:hidden;border:0;border-radius:18px;color:#fff;font:800 15px/1.25 var(--sans);text-align:center;cursor:pointer;box-shadow:inset 0 -4px 0 rgba(0,0,0,.14),0 12px 22px -14px rgba(13,31,92,.7)}
.tile::before{content:"";position:absolute;inset:0 0 50% 0;background:rgba(255,255,255,.14);border-radius:18px 18px 40% 40%}
.tile:hover{transform:translateY(-2px);text-decoration:none}
.tile .icon{margin-bottom:4px}
.tile small{color:rgba(255,255,255,.9);font-size:12.5px;font-weight:700}
.tile-blue{background:linear-gradient(160deg,#4d86ff,#1f5af0)}.tile-red{background:linear-gradient(160deg,#ff6b7a,#e8394a)}
.tile-amber{background:linear-gradient(160deg,#ffcf4a,#f5a000)}.tile-orange{background:linear-gradient(160deg,#ffa155,#f7761f)}
.tile-violet{background:linear-gradient(160deg,#9b7bff,#7048e8)}.tile-green{background:linear-gradient(160deg,#3fd38b,#12a15e)}
.tile form,.tile-form{display:contents}
/* Category cards */
.cat-card{display:flex;align-items:center;gap:12px;padding:16px;border:1px solid var(--line);border-radius:var(--radius);background:#fff;color:inherit;box-shadow:var(--shadow-soft)}
.cat-card:hover{border-color:var(--primary-line);text-decoration:none}
.cat-card>div{flex:1;min-width:0}
.cat-card strong{display:block;color:var(--navy);font-size:15px}
.cat-card small{display:block;font-weight:700}
.cat-card .icon-arrow{color:var(--muted)}
.practice-card{display:grid;gap:12px;padding:18px;border:1px solid var(--line);border-radius:var(--radius);background:#fff;box-shadow:var(--shadow-soft)}
.practice-card header{display:flex;align-items:center;gap:12px}
.practice-card header strong{display:block;color:var(--navy)}
/* Lists */
.list{margin:0;padding:0;list-style:none}
.list li{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--line)}
.list li:last-child{border-bottom:0}
.list li>div{flex:1;min-width:0}
.timeline li .tone-tile{width:36px;height:36px;border-radius:50%}
.dots li{gap:12px}
.dots li::before{content:"";flex:none;width:9px;height:9px;border-radius:50%;background:var(--primary)}
.dots li.d-amber::before{background:#f5a400}.dots li.d-red::before{background:var(--red)}.dots li.d-violet::before{background:var(--violet)}.dots li.d-blue::before{background:var(--primary)}.dots li.d-green::before{background:var(--green)}
.steps{display:grid;gap:12px;margin:0;padding:0;list-style:none;counter-reset:step}
.steps li{display:flex;gap:12px;align-items:flex-start;color:var(--navy);font-weight:700;counter-increment:step}
.steps li::before{content:counter(step);display:grid;place-items:center;flex:none;width:28px;height:28px;border-radius:50%;background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#fff;font-size:14px;font-weight:900}
.checks{display:grid;gap:8px;margin:0;padding:0;list-style:none}
.checks li{display:flex;gap:8px;align-items:flex-start;color:var(--navy);font-weight:700}
.checks .icon{color:var(--green);margin-top:2px}
.kv{display:grid;gap:0}
.kv div{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--line)}
.kv div:last-child{border-bottom:0}
.kv span{display:flex;align-items:center;gap:8px;width:46%;color:var(--muted);font-weight:700}
.kv strong{color:var(--navy)}
.empty{display:grid;justify-items:center;gap:12px;padding:24px 16px;text-align:center;font-weight:700}
.empty .mascot-img{width:96px;height:96px;object-fit:contain}
.big-number{color:var(--navy);font-size:48px;font-weight:900;line-height:1}
.facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:16px}
.facts span{display:block;color:var(--muted);font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
.facts strong{color:var(--navy);font-size:20px}
.option-cards{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:24px}
.option-card{position:relative;display:block;margin:0;padding:24px;border:2px solid var(--line);border-radius:var(--radius-lg);background:#fff;cursor:pointer}
.option-card:has(input:checked){border-color:var(--primary);background:var(--primary-soft)}
.option-card input{position:absolute;top:24px;right:24px}
.option-card small{display:block;font-weight:600;margin-top:4px}
.help-card{display:flex;align-items:center;gap:12px;padding:16px;border-radius:var(--radius-lg);background:linear-gradient(120deg,#eaf1ff,#dfe9ff);border:1px solid var(--primary-line)}
.help-card .mascot-img{width:96px;height:96px;object-fit:contain}
.help-card strong{display:block;color:var(--navy);font-size:17px}
.status-card{position:relative;overflow:hidden;padding:22px;border-radius:var(--radius-lg);background:linear-gradient(150deg,#2b66ff,#1238b4);color:#fff;box-shadow:var(--shadow);text-align:center}
.status-card h2{justify-content:center;color:#fff}.status-card h2 .icon{color:var(--yellow)}
.countdown{display:flex;justify-content:center;gap:8px;margin:12px 0 16px;padding:14px;border:2px solid rgba(255,255,255,.35);border-radius:16px;background:rgba(0,0,0,.14)}
.countdown div{display:grid;min-width:64px}
.countdown strong{font-size:36px;font-weight:900;line-height:1;font-variant-numeric:tabular-nums}
.countdown span{font-size:10.5px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;opacity:.85}
.donut{--s:150px}
.legend{display:grid;gap:8px;margin:0;padding:0;list-style:none}
.legend li{display:flex;align-items:center;gap:8px;color:var(--navy);font-weight:700;font-size:14px}
.legend i{width:12px;height:12px;border-radius:4px}
/* Questions and exam */
.question{padding:22px;border:1px solid var(--line);border-radius:var(--radius-lg);background:#fff;box-shadow:var(--shadow-soft)}
.question+.question{margin-top:16px}
fieldset.question{min-width:0;margin-left:0;margin-right:0}
.question-meta{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px}
.question-stem{margin-bottom:16px;color:var(--navy);font-weight:800;font-size:16.5px;white-space:pre-line}
.qnum{display:inline-grid;place-items:center;width:32px;height:32px;border-radius:10px;background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#fff;font-weight:900}
.choice{display:flex;align-items:flex-start;gap:12px;margin:0 0 8px;padding:12px 16px;border:1.5px solid var(--line);border-radius:var(--radius-sm);color:var(--navy);font-weight:600;cursor:pointer}
.choice:hover{border-color:var(--primary-line)}
.choice:has(input:checked){border-color:var(--primary);background:var(--primary-soft)}
.choice input{margin-top:5px}
.choice-correct{border-color:var(--green);background:var(--green-soft)}
.choice-wrong{border-color:var(--red);background:var(--red-soft)}
.explanation{margin-top:12px;padding:12px 16px;border-left:4px solid var(--primary);border-radius:var(--radius-sm);background:var(--canvas);font-size:15px;color:var(--navy)}
.exam-layout{display:grid;grid-template-columns:minmax(0,1fr) 260px;gap:16px;align-items:start}
.exam-side{position:sticky;top:16px;display:grid;gap:16px}
.exam-bar{position:sticky;top:0;z-index:30;display:flex;justify-content:space-between;align-items:center;gap:16px;margin:0 0 16px;padding:12px 16px;border:1px solid var(--line);border-radius:var(--radius);background:rgba(255,255,255,.96);box-shadow:var(--shadow-soft)}
.timer{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:12px;background:linear-gradient(160deg,#ff6b7a,#e8394a);color:#fff;font-weight:900;font-variant-numeric:tabular-nums}
.timer.low{animation:pulse 1s infinite}
@keyframes pulse{50%{opacity:.7}}
.qnav{display:grid;grid-template-columns:repeat(5,1fr);gap:6px}
.qnav a{display:grid;place-items:center;height:36px;border:1.5px solid var(--line);border-radius:10px;background:#fff;color:var(--navy);font-size:13px;font-weight:800}
.qnav a:hover{border-color:var(--primary);text-decoration:none}
.qnav a.done{border-color:var(--green);background:linear-gradient(160deg,#3fd38b,#12a15e);color:#fff}
.material-body{max-width:75ch;color:var(--navy);white-space:pre-line;font-size:16px;font-weight:600;line-height:1.7}
/* Public site header */
.site-nav{position:sticky;top:0;z-index:50;display:flex;align-items:center;gap:24px;padding:12px max(24px,calc((100% - 1240px)/2));background:rgba(255,255,255,.94);backdrop-filter:blur(8px);border-bottom:1px solid var(--line)}
.site-logo img{display:block;width:170px;height:auto}
.site-links{display:flex;gap:4px;margin-left:16px;padding-left:24px;border-left:2px solid var(--line)}
.site-links a{display:flex;align-items:center;gap:8px;padding:8px 18px;border-radius:999px;color:var(--navy);font-weight:800}
.site-links a .icon{display:none}
.site-links a:hover{background:var(--primary-soft);text-decoration:none}
.site-links a.active{background:linear-gradient(180deg,#3a74ff,#1f5af0);color:#fff;box-shadow:0 6px 16px -8px rgba(31,90,240,.8)}
.site-cta{margin-left:auto}
.site-menu{display:none}
.site-menu .menu-panel a .icon{display:block}
.site-nav-blue{background:linear-gradient(90deg,#1f5af0,#1442c2);border-bottom:0}
.site-nav-blue .site-links{border-color:rgba(255,255,255,.25)}
.site-nav-blue .site-links a{color:#fff}
.site-nav-blue .site-links a .icon{display:block}
.site-nav-blue .site-links a.active,.site-nav-blue .site-links a:hover{background:rgba(255,255,255,.16);box-shadow:none}
.site-nav-blue .site-menu summary{color:#fff}
.site-nav-blue .site-menu summary:hover{background:rgba(255,255,255,.16)}
.button-outline{background:#fff;color:var(--primary);box-shadow:inset 0 0 0 2px var(--primary)}
.button-outline:hover{background:var(--primary-soft)}
.button-lg{min-height:56px;padding:0 28px;font-size:18px}
/* Auth pages */
.auth{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);min-height:calc(100vh - 77px)}
.auth-hero{position:relative;overflow:hidden;display:flex;align-items:flex-start;padding:64px 48px 64px max(48px,calc((100vw - 1240px)/2 + 24px));background:#1238b4 65% 70%/cover no-repeat}
.auth-hero::before{content:"";position:absolute;inset:0;background:linear-gradient(100deg,rgba(13,31,92,.72) 0%,rgba(13,31,92,.35) 45%,rgba(13,31,92,0) 75%)}
.auth-hero-text{position:relative;z-index:2;max-width:440px}
.auth-hero h1{color:#fff;font-size:44px;font-weight:900;line-height:1.1;text-shadow:0 2px 12px rgba(0,0,0,.25)}
.auth-hero h1 span{color:var(--yellow)}
.hero-pills{display:grid;gap:12px;margin:28px 0 0;padding:0;list-style:none}
.hero-pills li{display:flex;align-items:center;gap:12px;width:max-content;padding:10px 20px;border:1.5px solid rgba(255,255,255,.5);border-radius:999px;background:rgba(255,255,255,.14);backdrop-filter:blur(6px);color:#fff;font-weight:800}
.auth-hero-waves{position:absolute;left:0;right:0;bottom:0;z-index:1;height:150px}
.auth-panel{display:grid;place-items:center;padding:32px 24px;background:radial-gradient(circle at 80% 0,#e3ecff 0,transparent 45%),var(--canvas)}
.auth-card{width:100%;max-width:460px;padding:32px 32px 0;overflow:hidden;border:1px solid var(--line);border-radius:28px;background:#fff;box-shadow:var(--shadow)}
.auth-logo{display:block;margin:0 auto 12px;width:max-content}
.auth-logo img{display:block;width:210px;height:auto}
.auth-fox-mobile{display:none}
.auth-card h1{font-size:26px;text-align:center}
.auth-card .lead{margin:6px 0 24px;color:var(--muted);text-align:center;font-weight:600}
.brand-text{color:var(--primary)}.brand-text b{color:#f7a21b;font-weight:900}
.auth-card form .button{width:100%}
.auth-card form .button+.button,.auth-card form+.button,.auth-card .or+.button{margin-top:12px}
.field{margin-bottom:12px}
.field-box{position:relative;display:block}
.field-box>.icon{position:absolute;left:16px;top:50%;transform:translateY(-50%);color:var(--muted)}
.field-box input{margin:0;padding-left:46px;border-radius:999px;background:#fff}
.field-box .pw-toggle{top:50%;transform:translateY(-50%)}
.form-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:4px 0 16px;font-size:14px}
.form-row label{margin:0;font-weight:700}
.or{display:flex;align-items:center;gap:12px;margin:16px 0;color:var(--muted);font-size:14px;font-weight:700}
.or::before,.or::after{content:"";flex:1;height:1px;background:var(--line)}
.auth-links{display:flex;justify-content:center;gap:16px;margin-top:16px;font-size:14px}
.auth-links a{display:inline-flex;align-items:center;gap:4px}
.code-input{text-align:center;font:900 32px/1 ui-monospace,Consolas,monospace!important;letter-spacing:.5em;padding:14px 0 14px .5em!important;border-radius:16px!important}
.auth-cheer{display:flex;align-items:flex-end;justify-content:center;gap:4px;margin:24px -32px 0;padding:12px 24px 0;background:linear-gradient(180deg,#fff8e1,#ffe9a8)}
.auth-cheer .mascot-img{width:104px;height:104px;object-fit:contain;margin-bottom:-4px}
.auth-cheer span{margin-bottom:28px;padding:10px 18px;border-radius:20px 20px 20px 4px;background:#fff;color:var(--navy);font:900 20px/1.1 var(--sans);font-style:italic;transform:rotate(-4deg);box-shadow:var(--shadow-soft)}
/* Landing */
.public{max-width:1240px;margin:0 auto;padding:0 24px 64px}
.landing-hero{position:relative;overflow-x:clip;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);align-items:center;gap:24px;min-height:560px;padding:32px 0}
.landing-copy{position:relative;z-index:3}
.landing-copy h1{display:grid;font-size:64px;font-weight:900;font-style:italic;line-height:1.02;letter-spacing:-.02em}
.landing-copy h1 .t-navy{color:#0f2a7a}.landing-copy h1 .t-red{color:#e3202f}
.swoosh{display:block;width:280px;height:22px;margin:8px 0 16px 120px}
.landing-copy p{max-width:520px;margin-bottom:28px;color:var(--navy);font-size:20px;font-weight:600}
.landing-art{position:relative;height:520px}
.landing-photo{position:absolute;right:-8%;top:0;width:110%;height:100%;object-fit:cover;object-position:70% center;border-radius:48% 0 0 48% / 60% 0 0 60%;box-shadow:var(--shadow)}
.landing-art .sun{position:absolute;left:4%;top:4%;width:300px;height:300px;z-index:1}
.landing-fox{position:absolute;left:-6%;bottom:-2%;z-index:2;width:400px;height:auto;filter:drop-shadow(0 18px 24px rgba(13,31,92,.25))}
.landing-waves{position:absolute;left:-30%;right:-8%;bottom:-6%;z-index:1;height:160px}
.feature-cards{position:relative;z-index:4;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;margin-top:-24px}
.feature-card{position:relative;display:flex;align-items:center;gap:16px;min-height:170px;padding:20px 24px;overflow:hidden;border:1px solid var(--line);border-radius:24px;background:#fff;color:inherit;box-shadow:var(--shadow)}
.feature-card:hover{transform:translateY(-3px);text-decoration:none}
.feature-card img{position:relative;z-index:1;flex:none;width:120px;height:120px;object-fit:contain}
.feature-card h3{position:relative;z-index:1;font-size:26px;font-weight:900;line-height:1.1}
.feature-card h3::after{content:"";display:block;width:56px;height:5px;margin-top:12px;border-radius:999px;background:var(--yellow)}
.feature-card::after{content:"";position:absolute;right:-50px;bottom:-80px;width:240px;height:120px;border-radius:50%;transform:rotate(-18deg);background:var(--c,#1f5af0);opacity:.9}
.landing-section{padding:72px 0 0;scroll-margin-top:90px}
.section-head{max-width:640px;margin:0 auto 32px;text-align:center}
.section-head h2{font-size:38px;font-weight:900}
.section-head p{margin-top:8px;font-size:18px;font-weight:600}
.eyebrow{display:inline-block;margin-bottom:8px;padding:4px 14px;border-radius:999px;background:var(--primary-soft);color:var(--primary);font-size:13px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
.feature-grid .card{display:grid;gap:12px;align-content:start}
.feature-grid h3{font-size:19px}
.step-num{display:grid;place-items:center;width:44px;height:44px;border-radius:14px;background:linear-gradient(160deg,#ffd257,#f5a400);color:var(--navy);font-size:20px;font-weight:900}
.about-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:24px;align-items:center}
.about-grid>*{min-width:0}
.cta-band{position:relative;display:flex;align-items:center;gap:24px;margin-top:72px;padding:32px 40px;overflow:hidden;border-radius:32px;background:linear-gradient(120deg,#3b78ff,#1f5af0 50%,#1238b4);color:#fff;box-shadow:var(--shadow)}
.cta-band h2{color:#fff;font-size:32px;font-weight:900}
.cta-band p{color:rgba(255,255,255,.9);font-weight:600;margin:6px 0 16px}
.cta-band .mascot-img{width:180px;height:180px;object-fit:contain;flex:none}
.public-foot{position:relative;margin-top:72px;color:#fff;text-align:center}
.foot-waves{display:block;height:90px;width:100%}
.foot-inner{display:grid;justify-items:center;gap:8px;padding:8px 16px 32px;background:#1238b4}
.foot-inner p{font-weight:700}.foot-inner small{color:rgba(255,255,255,.75)}
.focusbar{display:flex;justify-content:space-between;align-items:center;max-width:1240px;margin:0 auto;padding:16px 24px}
.focus{max-width:1240px;margin:0 auto;padding:0 16px 96px}
/* Dialogs and toasts */
.modal-backdrop{position:fixed;inset:0;z-index:70;background:rgba(13,31,92,.45)}
.modal{position:fixed;inset:0;z-index:80;width:min(680px,calc(100% - 32px));max-height:calc(100vh - 48px);margin:auto;padding:24px;overflow:auto;border:0;border-radius:var(--radius-lg);background:#fff;box-shadow:var(--shadow)}
.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
.confirm{width:min(400px,calc(100% - 32px));padding:24px;border:0;border-radius:var(--radius-lg);box-shadow:var(--shadow)}
.confirm::backdrop{background:rgba(13,31,92,.45)}
.confirm p{margin-bottom:24px;color:var(--navy);font-weight:800}
.confirm .actions{justify-content:flex-end}
.toast{position:fixed;right:24px;bottom:24px;z-index:90;display:flex;align-items:center;gap:12px;max-width:min(420px,calc(100% - 32px));padding:12px 16px;border-radius:var(--radius);background:var(--navy);color:#fff;box-shadow:var(--shadow);font-weight:800}
.toast-success .icon{color:#6ee7a8}.toast-error{background:var(--red)}
.toast-close{border:0;background:none;color:#fff;font-size:20px;cursor:pointer}
.pager{display:flex;justify-content:center;align-items:center;gap:16px;margin-top:16px;font-size:14px;font-weight:700}
/* Responsive */
@media (max-width:1280px){.tiles{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:1180px){.metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.grid-3{grid-template-columns:repeat(2,minmax(0,1fr))}.grid-wide,.grid-split{grid-template-columns:1fr}.exam-layout{grid-template-columns:1fr}.exam-side{position:static}}
@media (max-width:1023px){
.sidebar{transform:translateX(-100%);transition:transform .2s ease;box-shadow:var(--shadow)}
.nav-toggle:checked~.sidebar{transform:none}
.nav-toggle:checked~.nav-overlay{display:block;position:fixed;inset:0;z-index:55;background:rgba(13,31,92,.45)}
.shell{margin-left:0}
.appbar{padding:8px 12px}
.appbar .appbar-logo,.menu-button{display:grid}
.appbar-logo img{width:120px}
.appbar-search,.help-link,.user-name,.user-pill .icon{display:none}
.appbar .appbar-logo{margin-right:auto}
.user-pill{padding:2px;border:0}
.app{padding:20px 16px 104px}
.tabbar{position:fixed;inset:auto 0 0 0;z-index:45;display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:4px;padding:6px 8px calc(6px + env(safe-area-inset-bottom));border-top:1px solid var(--line);background:rgba(255,255,255,.97);box-shadow:0 -8px 24px -16px rgba(13,31,92,.4)}
.tabbar a,.tabbar label{display:grid;justify-items:center;gap:2px;margin:0;padding:6px 0;border-radius:14px;color:var(--muted);font-size:11px;font-weight:800;cursor:pointer}
.tabbar a:hover{text-decoration:none}
.tabbar a.active{background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#fff}
.toast{bottom:96px;right:16px}
.banner{padding:24px 160px 24px 20px;min-height:170px}.banner h1,.banner h2{font-size:24px}.banner .banner-fox{width:150px;right:8px}.banner .flag-waves{width:240px}}
@media (max-width:1100px){.site-links,.site-cta{display:none}.site-menu{display:block;margin-left:auto}.landing-copy h1{font-size:52px}.landing-fox{width:320px}.feature-card h3{font-size:21px}.feature-card img{width:96px;height:96px}}
@media (max-width:900px){
.grid,.grid-3,.option-cards,.form-grid,.feature-cards,.feature-grid,.about-grid{grid-template-columns:1fr}
.auth{grid-template-columns:1fr;min-height:0}.auth-hero{display:none}.auth-panel{padding:16px 16px 48px}.auth-fox-mobile{display:block;width:140px;height:auto;margin:-4px auto 8px}.auth-cheer{display:none}.auth-card{padding:24px 20px 28px}
.landing-hero{grid-template-columns:1fr;min-height:0;padding-top:16px}.landing-copy h1{font-size:44px}.swoosh{margin-left:60px;width:220px}.landing-art{height:380px;margin:0 -24px}.landing-photo{right:0;width:80%;border-radius:200px 0 0 200px}.landing-fox{left:0;width:240px}.landing-art .sun{width:200px;height:200px}.feature-cards{margin-top:16px}
.cta-band{flex-direction:column;text-align:center;padding:28px 20px}
.hero-art{order:-1}.hero-art img{width:260px}.hero h1{font-size:34px}
.auth-fox{display:none}
.responsive-table thead{display:none}
.responsive-table,.responsive-table tbody,.responsive-table tr,.responsive-table td{display:block}
.responsive-table tr{margin-bottom:12px;padding:12px 16px;border:1px solid var(--line);border-radius:var(--radius)}
.responsive-table td{display:flex;justify-content:space-between;gap:16px;padding:4px 0;border:0;text-align:right}
.responsive-table td::before{content:attr(data-label);color:var(--muted);font-size:12px;font-weight:800;text-transform:uppercase;text-align:left}
.truncate{max-width:200px}}
@media (max-width:720px){h1,.page-heading h1{font-size:23px}.page-heading{flex-wrap:wrap}.page-heading>.button,.page-heading>form{width:100%}.page-heading>form .button{width:100%}.card{padding:18px}.public{padding:16px 16px 48px}.public-top .button-secondary{display:none}
.banner{padding:20px 20px 150px}.banner .banner-fox{width:140px}.coach{flex-direction:column;text-align:center}.coach-bubble::before{display:none}.tiles{gap:8px}.tile{min-height:104px;font-size:13.5px}}
@media (max-width:400px){.metrics{grid-template-columns:1fr}.auth-card{padding:24px 16px}.appbar-logo img{width:104px}}
/* Landing hero grid: copy + actions left, art right (mobile: copy, art, actions) */
.landing-hero{grid-template-areas:"copy art" "actions art";grid-template-rows:auto auto;align-content:center;column-gap:24px;row-gap:0}
.landing-copy{grid-area:copy;align-self:end}
.landing-art{grid-area:art}
.landing-actions{grid-area:actions;align-self:start;position:relative;z-index:3}
.feature-go{display:none}
/* Subpage hero */
.page-hero{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);gap:48px;align-items:center;padding:40px 0 16px}
.page-hero h1{font-size:52px;font-weight:900;line-height:1.05;letter-spacing:-.02em}
.page-hero h1 em{font-style:italic;color:#e3202f}
.lead-lg{margin:16px 0 24px;color:var(--navy);font-size:19px;font-weight:600}
.hero-img{position:relative;padding:0 0 24px 24px}
.hero-img>img:first-child{display:block;width:100%;aspect-ratio:3/2;object-fit:cover;border-radius:32px 32px 32px 160px;box-shadow:var(--shadow)}
.hero-img .flag-waves{position:absolute;left:0;right:-24px;bottom:0;z-index:-1;height:120px}
.hero-img .mascot-img{position:absolute;left:-24px;bottom:-8px;width:180px;height:auto;filter:drop-shadow(0 14px 20px rgba(13,31,92,.25))}
/* Alternating feature sections */
.split{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:56px;align-items:center;padding:64px 0 0;scroll-margin-top:90px}
.split.reverse>.split-art{order:2}
.split-art{position:relative;display:grid;place-items:center;min-height:320px;padding:32px;overflow:hidden;border-radius:36px;background:linear-gradient(160deg,#eef3ff,#d9e5ff)}
.split-art::after{content:"";position:absolute;right:-60px;bottom:-90px;width:300px;height:160px;border-radius:50%;transform:rotate(-16deg);background:var(--c,#1f5af0);opacity:.85}
.split-art img{position:relative;z-index:1;width:min(270px,72%);height:auto;filter:drop-shadow(0 18px 24px rgba(13,31,92,.2))}
.split h2{font-size:34px;font-weight:900;margin:8px 0 12px}
.split p{font-size:17px;font-weight:600}
.split .checks{margin-top:20px}
.split .checks li{font-size:16px}
/* Steps timeline */
.steps-line{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px;position:relative}
.steps-line::before{content:"";position:absolute;left:12%;right:12%;top:64px;height:4px;border-radius:4px;background:repeating-linear-gradient(90deg,#c9d8ff 0 12px,transparent 12px 22px)}
.step-card{position:relative;display:grid;justify-items:center;gap:8px;padding:24px 20px;text-align:center;border:1px solid var(--line);border-radius:28px;background:#fff;box-shadow:var(--shadow-soft)}
.step-card img{width:110px;height:110px;object-fit:contain}
.step-card .step-num{position:absolute;top:16px;left:16px}
.step-card h3{font-size:19px}
/* Bands, FAQ, facts */
.band-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
.band-card{padding:24px;border-radius:24px;color:#fff;box-shadow:var(--shadow-soft)}
.band-card h3{color:#fff;font-size:22px}.band-card strong{display:block;margin:4px 0 8px;font-size:30px;font-weight:900}
.band-red{background:linear-gradient(150deg,#ff6b7a,#e8394a)}.band-amber{background:linear-gradient(150deg,#ffcf4a,#f5a000)}.band-green{background:linear-gradient(150deg,#3fd38b,#12a15e)}
.faq{max-width:840px;margin:0 auto}
.faq details{margin-bottom:12px;padding:0 20px;border:1px solid var(--line);border-radius:18px;background:#fff;box-shadow:var(--shadow-soft)}
.faq summary{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:18px 0;color:var(--navy);font-size:17px;font-weight:800;cursor:pointer;list-style:none}
.faq summary::-webkit-details-marker{display:none}
.faq summary .icon{color:var(--primary);transition:transform .2s}
.faq details[open] summary .icon{transform:rotate(180deg)}
.faq details p{padding:0 0 18px;font-size:16px;font-weight:600}
.facts-band{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;margin-top:48px;padding:28px;border-radius:28px;background:linear-gradient(120deg,#3b78ff,#1f5af0 55%,#1238b4);color:#fff;text-align:center;box-shadow:var(--shadow)}
.facts-band strong{display:block;font-size:40px;font-weight:900;line-height:1}
.facts-band span{font-weight:700;opacity:.9}
.foot-links{display:flex;flex-wrap:wrap;justify-content:center;gap:8px 24px;margin:4px 0}
.foot-links a{color:#fff;font-weight:700}
@media (max-width:1100px){.site-cta{display:block;margin-left:auto}.site-menu{margin-left:0}.site-cta .button{min-height:40px;padding:0 16px;font-size:14px}.steps-line{grid-template-columns:repeat(2,minmax(0,1fr))}.steps-line::before{display:none}.page-hero h1{font-size:44px}}
@media (max-width:900px){
.landing-hero{grid-template-columns:1fr;grid-template-areas:"copy" "art" "actions";row-gap:20px;padding:8px 0 0}
.landing-copy h1{font-size:40px}.swoosh{margin:4px 0 12px 48px;width:210px}.landing-copy p{font-size:17px;margin-bottom:0}
.landing-art{height:auto;aspect-ratio:1/0.82;margin:0}
.landing-photo{inset:0 0 auto auto;right:0;width:84%;height:86%;border-radius:28px 28px 28px 120px}
.landing-art .sun{left:0;top:2%;width:46%;height:auto}
.landing-fox{left:-2%;bottom:0;width:50%}
.landing-waves{left:-16px;right:-16px;bottom:6%;height:90px}
.landing-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.landing-actions .button{min-height:52px;padding:0 10px;font-size:15px}
.feature-cards{gap:12px}
.feature-card{min-height:0;padding:14px 16px;border-radius:20px}
.feature-card img{width:72px;height:72px}
.feature-card h3{flex:1;font-size:19px}.feature-card h3 br{display:none}.feature-card h3::after{width:40px;height:4px;margin-top:8px}
.feature-card::after{width:130px;height:70px;right:-40px;bottom:-50px}
.feature-go{position:relative;z-index:1;display:grid;place-items:center;width:36px;height:36px;border-radius:50%;background:var(--primary-soft);color:var(--primary)}
.page-hero,.split,.band-cards{grid-template-columns:1fr}.page-hero{gap:24px;padding-top:16px}.page-hero h1{font-size:36px}
.split{gap:24px;padding-top:48px}.split.reverse>.split-art{order:0}.split-art{min-height:220px}.split h2{font-size:28px}
.hero-img{padding:0 0 16px 12px}.hero-img .mascot-img{width:120px;left:-8px}.hero-img>img:first-child{border-radius:24px 24px 24px 90px}
.facts-band{grid-template-columns:repeat(2,minmax(0,1fr));padding:20px}.facts-band strong{font-size:32px}
.section-head h2{font-size:30px}}
@media (max-width:600px){.steps-line{grid-template-columns:1fr}.landing-copy h1{font-size:36px}}
@media (max-width:400px){.landing-actions{grid-template-columns:1fr}.site-cta .button{padding:0 12px}.site-logo img{width:130px}}
/* Full-width public pages: hero sections bleed to the right edge, content stays in a container */
.public{max-width:none;margin:0;padding:0 0 64px;overflow-x:clip}
.container{max-width:1240px;margin:0 auto;padding:0 24px}
.site-nav{padding-left:max(24px,calc((100% - 1240px)/2 + 24px));padding-right:max(24px,calc((100% - 1240px)/2 + 24px))}
.landing-hero{min-height:calc(100vh - 77px);padding:24px 0 72px max(24px,calc((100% - 1240px)/2 + 24px))}
.landing-art{height:min(660px,calc(100vh - 150px))}
.landing-photo{right:0;width:100%;border-radius:50% 0 0 50% / 64% 0 0 64%}
.landing-waves{right:0;width:auto;height:120px;bottom:2%}
.feature-cards{margin-top:-64px}
.page-hero{min-height:min(620px,calc(100vh - 77px));padding:32px 0 32px max(24px,calc((100% - 1240px)/2 + 24px))}
.page-hero .hero-img{padding:0 0 28px 28px}
.page-hero .hero-img>img:first-child{aspect-ratio:auto;height:min(520px,calc(100vh - 160px));object-position:65% center;border-radius:48px 0 0 220px}
.page-hero .hero-img .flag-waves{right:0}
@media (max-width:900px){
.landing-hero{min-height:0;padding:20px 16px 32px}
.landing-art{height:auto}
.landing-photo{border-radius:28px 28px 28px 120px}
.feature-cards{margin-top:0}
.page-hero{min-height:0;padding:16px 16px 8px}
.page-hero .hero-img{padding:0 0 16px 12px}
.page-hero .hero-img>img:first-child{height:auto;aspect-ratio:3/2;border-radius:24px 24px 24px 90px}
.container{padding:0 16px}}
/* Landing hero v3: hero + the 3 feature cards fit in one screen; photo fades in from the right */
.lh{position:relative;display:flex;flex-direction:column;min-height:calc(100vh - 77px);padding:0 max(24px,calc((100% - 1240px)/2 + 24px));overflow:hidden;background:radial-gradient(circle at 18% 35%,#fff 0,rgba(255,255,255,0) 50%),linear-gradient(180deg,#f6f9ff,#eef3fd)}
.lh-main{flex:1;display:flex;flex-direction:column;justify-content:center;padding:clamp(16px,3vh,40px) 0}
.lh-copy,.lh-actions{position:relative;z-index:4;max-width:min(620px,48%)}
.lh-copy h1{display:grid;font-size:clamp(38px,min(3.6vw,7vh),70px);font-weight:900;font-style:italic;line-height:1.02;letter-spacing:-.02em}
.lh-copy .t-navy{color:#0f2a7a}.lh-copy .t-red{color:#e3202f}
.lh-copy .swoosh{margin:min(1vh,8px) 0 min(2vh,16px) 18%;width:clamp(180px,16vw,280px)}
.lh-copy p{max-width:540px;margin-bottom:clamp(16px,3vh,28px);color:var(--navy);font-size:clamp(16px,min(1.2vw,2.3vh),21px);font-weight:600}
.lh-actions{display:flex;flex-wrap:wrap;gap:12px}
.lh-art{position:absolute;inset:0;z-index:1;pointer-events:none}
.lh-bg{position:absolute;top:0;right:0;bottom:0;width:58%;background:right center/cover no-repeat;-webkit-mask-image:linear-gradient(90deg,transparent 0,#000 40%);mask-image:linear-gradient(90deg,transparent 0,#000 40%)}
.lh-ribbon{position:absolute;left:57%;right:0;bottom:clamp(80px,12vh,120px);width:auto;height:clamp(150px,24vh,240px)}
.lh-corner{position:absolute;left:0;bottom:clamp(110px,16vh,150px);width:clamp(200px,17vw,320px);height:auto}
.lh-fox{position:absolute;left:53%;bottom:clamp(70px,10vh,100px);width:min(23vw,42vh,460px);aspect-ratio:1}
.lh-fox>img{position:relative;z-index:3;display:block;width:100%;height:auto;filter:drop-shadow(0 20px 26px rgba(13,31,92,.28))}
.lh-sun{position:absolute;z-index:1;left:34%;top:-34%;width:62%;height:auto}
.lh-spark{position:absolute;z-index:2;left:-4%;top:-8%;width:24%;height:auto}
.lh-cards{position:relative;z-index:4;margin:0 0 clamp(16px,3vh,28px)}
.lh-cards .feature-card{min-height:0;padding:clamp(12px,1.8vh,18px) 20px;gap:14px}
.lh-cards .feature-card img{width:clamp(64px,10vh,96px);height:auto}
.lh-cards .feature-card h3{font-size:clamp(18px,min(1.5vw,2.8vh),25px)}
.lh-cards .feature-card h3::after{margin-top:8px}
@media (max-width:1100px){.lh-copy,.lh-actions{max-width:50%}.lh-fox{left:52%;width:min(30vw,40vh,340px)}.lh-ribbon{left:56%}}
@media (max-width:900px){
.lh{min-height:0;padding:0 16px 20px;background:var(--canvas)}
.lh-main{position:relative;margin:0 -16px;padding:28px 20px 290px;text-align:center}
.lh-copy,.lh-actions{max-width:none}
.lh-copy h1{font-size:40px}
.lh-copy .swoosh{margin:8px auto 14px;width:210px}
.lh-copy p{margin:0 auto 20px;font-size:17px}
.lh-actions{justify-content:center;gap:10px}
.lh-actions .button{min-height:50px;padding:0 18px;font-size:15px}
.lh-bg{width:100%;background-position:68% center;-webkit-mask-image:none;mask-image:none}
.lh-art::after{content:"";position:absolute;inset:0;z-index:0;background:linear-gradient(180deg,rgba(246,249,255,.97) 0%,rgba(246,249,255,.9) 38%,rgba(246,249,255,.35) 62%,rgba(246,249,255,0) 80%)}
.lh-corner{display:none}
.lh-ribbon{left:26%;bottom:26px;height:120px}
.lh-fox{left:4%;bottom:10px;width:min(54%,260px)}
.lh-cards{margin:16px 0 0}}
@media (max-width:400px){.lh-copy h1{font-size:34px}.lh-actions .button{padding:0 14px;font-size:14px}}
/* In-page section tabs (related pages under one sidebar item) */
.subnav{display:flex;gap:8px;margin:-4px 0 20px;padding:6px;overflow-x:auto;border:1px solid var(--line);border-radius:999px;background:#fff;box-shadow:var(--shadow-soft);width:max-content;max-width:100%;scrollbar-width:none}
.subnav::-webkit-scrollbar{display:none}
.subnav a{display:flex;align-items:center;gap:8px;flex:none;padding:8px 16px;border-radius:999px;color:var(--text);font-size:14.5px;font-weight:800;white-space:nowrap}
.subnav a:hover{background:var(--primary-soft);color:var(--primary);text-decoration:none}
.subnav a.active{background:linear-gradient(180deg,#3a74ff,#1f5af0);color:#fff;box-shadow:0 6px 14px -8px rgba(31,90,240,.8)}
.subnav .count{margin-left:2px}
.sidebar-art{flex:none;display:block;width:calc(100% + 24px);height:auto;margin:16px -12px 0}
.sidebar-nav a{padding:11px 14px;font-size:15.5px}
@media (max-width:720px){.subnav{width:auto;border-radius:16px}.subnav a{padding:8px 12px;font-size:13.5px}}
/* Dashboard banner ribbon and quick-action art */
.banner .banner-ribbon{position:absolute;right:0;bottom:0;width:62%;height:70%}
.banner .banner-spark{position:absolute;right:236px;top:28px;z-index:2;color:var(--yellow)}
.banner .banner-fox{z-index:3}
.tile .tile-art{width:clamp(44px,4vw,60px);height:auto;margin-bottom:2px;filter:drop-shadow(0 4px 6px rgba(0,0,0,.18))}
@media (max-width:1023px){.banner .banner-spark{right:150px}}
@media (max-width:720px){.banner .banner-ribbon{width:100%;height:45%}.banner .banner-spark{right:140px;top:auto;bottom:120px}}
/* Navigation: bigger tabs, clear active state, progress bar */
.nav-progress{position:fixed;top:0;left:0;z-index:200;width:0;height:3px;border-radius:0 3px 3px 0;background:linear-gradient(90deg,#ffc933,#ff8a1f,#1f5af0);box-shadow:0 0 10px rgba(31,90,240,.55);opacity:0;pointer-events:none}
.nav-progress.on{opacity:1;width:92%;transition:width 6s cubic-bezier(.08,.8,.2,1),opacity .15s}
.sidebar{width:272px;padding:20px 14px 0}
.shell{margin-left:272px}
.sidebar-logo img{width:208px}
.sidebar-label{display:none}
.sidebar-label:not(:first-child){display:block;height:1px;margin:14px 10px;font-size:0;background:rgba(255,255,255,.22)}
.sidebar-nav{display:grid;gap:6px;margin-top:12px}
.sidebar-nav a{gap:14px;padding:13px 16px;border-radius:16px;font-size:16.5px;font-weight:800;transition:background .15s,color .15s,transform .15s}
.sidebar-nav a .icon{width:23px;height:23px}
.sidebar-nav a:hover{transform:translateX(3px)}
.sidebar-nav a.active{background:#fff;color:var(--primary);box-shadow:0 10px 22px -10px rgba(0,0,0,.5),inset 4px 0 0 #ffc933}
.sidebar-nav a.active .icon{color:var(--primary)}
.sidebar-logout button{padding:13px 16px;font-size:16px}
.subnav a{padding:10px 18px;font-size:15px}
@media (max-width:1023px){.shell{margin-left:0}.tabbar{padding:8px 10px calc(8px + env(safe-area-inset-bottom))}.tabbar a,.tabbar label{gap:4px;padding:8px 0;font-size:12px}.tabbar a .icon,.tabbar label .icon{width:24px;height:24px}.tabbar a.active{box-shadow:0 8px 16px -8px rgba(31,90,240,.8)}}
/* Page title lives in the top bar on desktop (no search bar) */
.heading-icon{display:grid;place-items:center;flex:none;width:48px;height:48px;border-radius:15px;background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#fff;box-shadow:0 8px 18px -8px rgba(31,90,240,.7),inset 0 -3px 0 rgba(0,0,0,.12)}
.heading-icon .icon{color:#fff}
.appbar{min-height:84px;padding:14px 32px}
.appbar-title{display:flex;align-items:center;gap:14px;flex:1;min-width:0;margin-right:auto}
.appbar-title>div{display:grid;min-width:0;line-height:1.25}
.appbar-title strong{color:var(--navy);font-size:24px;font-weight:900;letter-spacing:-.01em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.appbar-title small{color:var(--muted);font-size:14px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
@media (min-width:1024px){.app>.page-heading{display:none}.app>.page-heading.has-action{display:flex;justify-content:flex-end;margin:-8px 0 16px}.app>.page-heading.has-action>.heading-icon,.app>.page-heading.has-action>div{display:none}}
@media (max-width:1023px){.appbar{min-height:0;padding:8px 12px}.appbar-title{display:none}.page-heading .heading-icon{width:42px;height:42px;border-radius:13px}}
/* Exam level wizard */
.wizard-backdrop{position:fixed;inset:0;z-index:120;display:grid;place-items:center;padding:72px 16px 24px;overflow:auto;background:rgba(13,31,92,.55);backdrop-filter:blur(6px)}
.wizard{position:relative;width:min(780px,100%);padding:28px;border-radius:32px;background:#fff;box-shadow:0 40px 80px -30px rgba(13,31,92,.65);animation:wizard-pop .35s cubic-bezier(.2,1.3,.4,1)}
@keyframes wizard-pop{from{transform:scale(.92);opacity:0}}
.wizard-head{display:flex;align-items:flex-end;gap:10px;margin-bottom:22px}
.wizard-fox{flex:none;width:130px;height:auto;margin:-86px -6px -10px -12px;filter:drop-shadow(0 12px 16px rgba(13,31,92,.25))}
.wizard-bubble{position:relative;flex:1;padding:16px 20px;border-radius:22px 22px 22px 6px;background:var(--primary-soft)}
.wizard-bubble h2{font-size:23px}
.wizard-bubble p{margin-top:2px;font-weight:600}
.wizard-steps{display:flex;align-items:center;gap:6px;margin-bottom:8px}
.wizard-steps b{display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:#fff;color:var(--muted);font-size:13px;font-weight:900;box-shadow:inset 0 0 0 2px var(--line)}
.wizard-steps b.on{background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#fff;box-shadow:none}
.wizard-steps i{width:32px;height:3px;border-radius:3px;background:var(--line)}
.wizard-close{position:absolute;top:16px;right:16px;color:var(--muted)}
.level-cards{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.level-card{position:relative;display:grid;gap:10px;align-content:start;margin:0;padding:22px;border:2px solid var(--line);border-radius:24px;background:#fff;cursor:pointer;transition:border-color .15s,box-shadow .15s,transform .15s}
.level-card input{position:absolute;opacity:0;pointer-events:none}
.level-card:hover{border-color:var(--primary-line);transform:translateY(-2px)}
.level-card:has(input:checked){border-color:var(--primary);background:linear-gradient(180deg,#f2f6ff,#fff);box-shadow:0 0 0 4px var(--primary-line),var(--shadow-soft)}
.level-card:has(input:focus-visible){outline:3px solid var(--primary);outline-offset:2px}
.level-check{position:absolute;top:18px;right:18px;display:grid;place-items:center;width:30px;height:30px;border-radius:50%;color:transparent;box-shadow:inset 0 0 0 2px var(--line)}
.level-card:has(input:checked) .level-check{background:var(--primary);color:#fff;box-shadow:none}
.level-card strong{color:var(--navy);font-size:23px;font-weight:900}
.level-card small{font-size:14px;font-weight:600;line-height:1.5}
.level-subjects{display:flex;flex-wrap:wrap;gap:6px}
.level-subjects em{padding:4px 10px;border-radius:999px;background:var(--gray-soft);color:var(--navy);font-size:12px;font-style:normal;font-weight:800}
.wizard-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:22px}
.wizard-date{display:flex;gap:16px;align-items:flex-start;padding:22px;border:2px solid var(--line);border-radius:24px}
.wizard-date>div{flex:1;display:grid;gap:6px}
.wizard-date strong{color:var(--navy);font-size:20px;font-weight:900}
.wizard-date small{font-size:14px;font-weight:600}
.button:disabled{opacity:.45;cursor:not-allowed;box-shadow:none}
@media (max-width:720px){.wizard{padding:20px}.level-cards{grid-template-columns:1fr}.wizard-fox{width:96px;margin:-60px -4px -8px -8px}.wizard-bubble h2{font-size:19px}.wizard-actions .button{flex:1}.wizard-backdrop{padding-top:64px}}
.busy-overlay{position:fixed;inset:0;z-index:150;display:grid;place-items:center;background:rgba(243,247,254,.92);backdrop-filter:blur(4px)}
.busy-overlay[hidden],.wizard-backdrop[hidden]{display:none}
.busy-overlay>div{display:grid;justify-items:center;gap:6px;text-align:center}
.busy-overlay .mascot-img{width:120px;height:auto;animation:busy-bob 1.2s ease-in-out infinite}
.busy-overlay strong{color:var(--navy);font-size:22px;font-weight:900}
.busy-dots{display:flex;gap:6px;margin-top:6px}.busy-dots i{width:10px;height:10px;border-radius:50%;background:var(--primary);animation:busy-dot 1s infinite}
.busy-dots i:nth-child(2){animation-delay:.15s}.busy-dots i:nth-child(3){animation-delay:.3s}
@keyframes busy-bob{50%{transform:translateY(-8px)}}@keyframes busy-dot{50%{opacity:.25;transform:scale(.7)}}
/* Mock exam page: compact hero */
.mock-hero{position:relative;display:flex;align-items:center;gap:32px;padding:28px 220px 28px 32px;overflow:hidden;border-radius:28px;background:linear-gradient(120deg,#3b78ff,#1f5af0 55%,#1238b4);color:#fff;box-shadow:var(--shadow)}
.mock-hero::after{content:"";position:absolute;right:-60px;top:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.08)}
.mock-hero-copy{flex:1;display:grid;gap:16px;min-width:0}
.mock-hero h2{color:#fff;font-size:30px;font-weight:900}
.mock-chips{display:flex;flex-wrap:wrap;gap:8px}
.mock-chips span{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:999px;background:rgba(255,255,255,.16);font-weight:800;font-size:14.5px}
.mock-hero .countdown{flex:none;margin:0}
.mock-hero .button-secondary{background:rgba(255,255,255,.14);color:#fff;box-shadow:inset 0 0 0 2px rgba(255,255,255,.5)}
.mock-fox{position:absolute;right:16px;bottom:-12px;z-index:1;width:190px;height:auto;filter:drop-shadow(0 14px 18px rgba(0,0,0,.25))}
.rule-list{display:grid;gap:12px;margin:0;padding:0;list-style:none}
.rule-list li{display:flex;align-items:center;gap:12px;color:var(--navy);font-weight:800}
.rule-list .tone-tile{width:38px;height:38px;border-radius:12px}
.mock-best{display:flex;align-items:baseline;gap:8px;margin-bottom:4px}
.mock-best span{color:var(--muted);font-weight:800}.mock-best strong{color:var(--green);font-size:30px;font-weight:900}
@media (max-width:1180px){.mock-hero{flex-wrap:wrap;padding-right:32px}.mock-fox{display:none}}
@media (max-width:720px){.mock-hero{padding:22px 18px}.mock-hero h2{font-size:24px}.mock-hero .countdown{width:100%}.mock-hero .actions .button,.mock-hero .actions form{flex:1}.mock-hero .actions form .button{width:100%}}
/* Exam clock, intro pop-up, and time-up screen */
.clock{position:relative;display:grid;place-items:center;flex:none;--p:1;--sec:0;--c:var(--primary)}
.clock svg{display:block;width:100%;height:100%}
.clock-face{fill:#fff;stroke:#e6ecf8;stroke-width:8}
.clock-ring{fill:none;stroke:var(--c);stroke-width:8;stroke-linecap:round;stroke-dasharray:100;stroke-dashoffset:calc(100 - var(--p) * 100);transform:rotate(-90deg);transform-origin:60px 60px;transition:stroke-dashoffset 1s linear,stroke .3s}
.clock-ticks line,.intro-clock .clock-ticks line{stroke:#c7d3ee;stroke-width:3;stroke-linecap:round}
.clock-hand{fill:var(--c);transform:rotate(calc(var(--sec) * 6deg));transform-origin:60px 60px}
.clock-pin{fill:var(--navy)}
.clock-text{position:absolute;inset:0;display:grid;place-items:center;align-content:center;line-height:1}
.clock-text strong{color:var(--navy);font-weight:900;font-variant-numeric:tabular-nums}
.clock-text small{color:var(--muted);font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.08em}
.clock-sm{width:64px;height:64px}.clock-sm .clock-text{opacity:0}
.clock-sm::after{content:attr(data-label)}
.exam-bar .clock-sm{width:58px;height:58px}
.exam-bar{gap:12px}
.exam-bar .clock-sm .clock-text{opacity:1}.exam-bar .clock-sm .clock-text strong{font-size:12px}.exam-bar .clock-sm .clock-text small{display:none}
.clock-lg{width:min(190px,100%);aspect-ratio:1;margin:0 auto}.clock-lg .clock-text strong{font-size:30px}
.clock-card{display:grid;place-items:center;padding:18px}
.clock.warn{--c:#f5a400}
.clock.danger{--c:var(--red);animation:clock-pulse 1s ease-in-out infinite}
@keyframes clock-pulse{50%{transform:scale(1.06)}}
.exam-layout form.locked .choice,#exam-form.locked .choice{opacity:.55;cursor:not-allowed}
.exam-intro{text-align:center}
.exam-intro h2{font-size:28px;margin-top:4px}
.intro-art{position:relative;display:flex;justify-content:center;align-items:flex-end;height:150px;margin:-78px 0 4px}
.intro-fox{position:relative;z-index:2;width:170px;height:auto;filter:drop-shadow(0 14px 18px rgba(13,31,92,.25))}
.intro-clock{position:absolute;z-index:1;left:calc(50% + 34px);top:4px;width:96px;height:96px}
.intro-clock>circle:first-child{fill:#fff;stroke:var(--primary);stroke-width:7}
.spin-min,.spin-sec{stroke-linecap:round;transform-origin:60px 60px}
.spin-min{stroke:var(--navy);stroke-width:5;animation:spin 6s linear infinite}
.spin-sec{stroke:var(--red);stroke-width:3;animation:spin 1.2s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.intro-chips{justify-content:center;margin:12px 0 18px}
.intro-chips span{background:var(--primary-soft);color:var(--primary)}
.intro-rules{max-width:420px;margin:0 auto;text-align:left}
.intro-label{margin:20px 0 10px;color:var(--navy);font-weight:900}
.time-chips{justify-content:center}
.time-chips .chip{padding:10px 18px;font-size:15px}
.intro-fixed{display:inline-flex;align-items:center;gap:8px;margin:20px 0 0;padding:10px 18px;border-radius:999px;background:var(--amber-soft);color:var(--navy);font-weight:800}
.exam-intro .wizard-actions{justify-content:center}
.timeup-card{max-width:440px;text-align:center;animation:wizard-pop .4s cubic-bezier(.2,1.3,.4,1),timeup-shake .5s .4s}
.timeup-fox{display:block;width:190px;height:auto;margin:-96px auto 0;filter:drop-shadow(0 14px 18px rgba(13,31,92,.25))}
.timeup-card h2{color:var(--red);font-size:34px;font-weight:900;margin-top:4px}
.timeup-card p{margin:6px 0 20px;font-weight:700}
@keyframes timeup-shake{20%,60%{transform:rotate(-2deg)}40%,80%{transform:rotate(2deg)}}
@media (max-width:1180px){.clock-card{display:none}}
@media (max-width:720px){.exam-intro h2{font-size:23px}.intro-art{margin-top:-64px;height:130px}.intro-fox{width:140px}.intro-clock{width:80px;height:80px;left:calc(50% + 24px)}}
/* Sidebar fox */
.sidebar-fox{position:relative;display:flex;flex-direction:column;align-items:center;margin:14px 0 0;padding-bottom:12px;text-decoration:none!important}
.sidebar-fox .mascot-img{width:190px;height:auto;filter:drop-shadow(0 14px 18px rgba(0,0,0,.3));transition:transform .2s;animation:fox-float 4s ease-in-out infinite}
@keyframes fox-float{50%{transform:translateY(-6px)}}
.sidebar-fox:hover .mascot-img{transform:translateY(-4px) rotate(-3deg)}
.sidebar-bubble{position:relative;display:grid;place-items:center;width:178px;height:44px;margin-bottom:8px;padding:0 12px;border-radius:18px;background:#fff;color:var(--primary);font-size:15.5px;font-weight:900;text-align:center;box-shadow:0 8px 18px -8px rgba(0,0,0,.4)}
.bubble-text{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%;transition:opacity .35s,transform .35s}
.bubble-text.out{opacity:0;transform:translateY(6px)}
.sidebar-bubble::after{content:"";position:absolute;left:50%;bottom:-6px;width:12px;height:12px;background:#fff;transform:translateX(-50%) rotate(45deg)}
.sidebar{scrollbar-width:none;-ms-overflow-style:none}
.sidebar::-webkit-scrollbar{display:none}
@media (max-height:820px){.sidebar-fox .mascot-img{width:150px}}
@media (max-height:700px){.sidebar-fox .mascot-img{width:115px}.sidebar-bubble{height:38px;font-size:14px}}
/* Practice page */
.tiles .tile{min-height:116px}
.resume-bar{display:flex;align-items:center;gap:12px;padding:12px 16px;border:1px solid var(--primary-line);border-radius:18px;background:#fff;box-shadow:var(--shadow-soft)}
.resume-bar>div{flex:1;display:grid;line-height:1.3}.resume-bar strong{color:var(--navy)}.resume-bar small{font-weight:700}
.mini-select{width:auto;margin:0;padding:7px 14px;border-radius:999px;font-size:14px}
.subject-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px}
.subject-card{display:grid;gap:10px;justify-items:start;padding:16px;border:1.5px solid var(--line);border-radius:20px;background:#fff;font:inherit;text-align:left;cursor:pointer;transition:border-color .15s,transform .15s,box-shadow .15s}
.subject-card:hover{border-color:var(--primary);transform:translateY(-2px);box-shadow:var(--shadow-soft)}
.subject-name{color:var(--navy);font-size:16px;font-weight:900;line-height:1.2}
.subject-card .bar{width:100%;height:8px}
.subject-meta{display:flex;justify-content:space-between;align-items:center;width:100%;font-size:14px}
.subject-meta b{color:var(--navy);font-weight:900}.subject-meta>span{display:inline-flex;align-items:center;gap:4px;color:var(--primary);font-weight:900}
.focus-card{background:linear-gradient(180deg,#fffaf0,#fff)}
.focus-list{display:grid;gap:10px}
.focus-item{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:16px;background:#fff;box-shadow:inset 0 0 0 1px var(--line)}
.focus-item>div{flex:1;display:flex;flex-wrap:wrap;align-items:center;gap:8px}.focus-item strong{color:var(--navy)}
.overview-card{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
.overview-stats{flex:1;display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center}
.overview-stats div{padding:10px 4px;border-radius:14px;background:var(--canvas)}
.overview-stats strong{display:block;color:var(--navy);font-size:24px;font-weight:900;line-height:1.1}
.overview-stats span{font-size:12px;font-weight:800;color:var(--muted)}
.overview-stats .ok strong{color:var(--green)}.overview-stats .bad strong{color:var(--red)}
/* Mistakes page */
.mistake-hero{display:flex;align-items:center;gap:20px;flex-wrap:wrap;padding:20px 24px;border-radius:24px;background:linear-gradient(120deg,#ff6b7a,#e8394a 60%,#c92536);color:#fff;box-shadow:var(--shadow)}
.mistake-count{display:grid;line-height:1;text-align:center}.mistake-count strong{font-size:44px;font-weight:900}.mistake-count span{font-weight:800;opacity:.9}
.mistake-hero .chips{flex:1}
.mistake-hero .chip,.reader-hero .chip{border-color:rgba(255,255,255,.4);background:rgba(255,255,255,.14);color:#fff;text-decoration:none}
.mistake-hero .chip b,.reader-hero .chip b{margin-left:4px;padding:0 7px;border-radius:999px;background:rgba(255,255,255,.25);font-size:12px}
.mistake-hero .chip.on{background:#fff;color:var(--red);border-color:#fff}.mistake-hero .chip.on b{background:var(--red-soft)}
.reader-hero .chip.on{background:#fff;color:var(--primary);border-color:#fff}.reader-hero .chip.on b{background:var(--primary-soft)}
.mistake-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(420px,1fr));gap:16px}
.mistake{display:grid;gap:12px;align-content:start;padding:20px;border:1px solid var(--line);border-radius:22px;background:#fff;box-shadow:var(--shadow-soft)}
.mistake-top{display:flex;align-items:center;gap:8px}
.mistake .question-stem{margin:0}
.answer-pair{display:grid;gap:8px}
.answer{display:flex;align-items:flex-start;gap:10px;padding:10px 14px;border-radius:14px;color:var(--navy);font-weight:600}
.answer span{display:block}.answer small{display:block;font-size:11px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.answer.bad{background:var(--red-soft)}.answer.bad .icon,.answer.bad small{color:var(--red)}
.answer.ok{background:var(--green-soft)}.answer.ok .icon,.answer.ok small{color:var(--green)}
.why summary{display:inline-flex;align-items:center;gap:6px;color:var(--primary);font-weight:900;cursor:pointer;list-style:none}
.why summary::-webkit-details-marker{display:none}
.why p{margin-top:8px;padding:10px 14px;border-left:4px solid var(--primary);border-radius:10px;background:var(--canvas);color:var(--navy);font-weight:600}
@media (max-width:720px){.mistake-list{grid-template-columns:1fr}.mistake-hero{padding:18px}.mistake-hero form,.mistake-hero form .button{width:100%}}
/* Exam lock */
.stay-chip{display:inline-flex;align-items:center;gap:6px;margin-left:auto;padding:6px 12px;border-radius:999px;background:var(--violet-soft);color:var(--violet);font-size:13px;font-weight:900;white-space:nowrap}
.reset-badge{display:inline-flex;align-items:center;gap:6px;margin-top:6px;padding:5px 12px;border-radius:999px;background:var(--red-soft);color:var(--red);font-size:13px;font-weight:900}
.reset-card h2{margin-top:6px}
@media (max-width:720px){.stay-chip{display:none}}
.result-top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
@media (max-width:720px){.result-top .button{flex:1}}
/* Realistic exam clock */
.rclock{width:min(230px,100%);aspect-ratio:200/230;margin:0 auto;--sdeg:0;--mdeg:0;--hdeg:0}
.rc-arc{fill:none;stroke:var(--c);stroke-width:7;stroke-linecap:round;opacity:.28;stroke-dasharray:100;stroke-dashoffset:calc(100 - var(--p) * 100);transform:rotate(-90deg);transform-origin:100px 120px;transition:stroke-dashoffset 1s linear}
.rc-tick{stroke:#8592ae;stroke-width:1.3}.rc-tick-major{stroke:#0d1f5c;stroke-width:3;stroke-linecap:round}
.rc-num{fill:#0d1f5c;font:900 13px var(--sans)}
.rc-lcd{fill:#0d1f5c;stroke:#2a3d78;stroke-width:1.5}
.rc-lcd-text{fill:#7dffb0;font:800 12.5px ui-monospace,Consolas,monospace;letter-spacing:.04em}
.rc-hour,.rc-min{fill:#0d1f5c;filter:drop-shadow(0 1px 1.5px rgba(0,0,0,.35))}
.rc-hour{transform:rotate(calc(var(--hdeg) * 1deg));transform-origin:100px 120px}
.rc-min{transform:rotate(calc(var(--mdeg) * 1deg));transform-origin:100px 120px;transition:transform .4s}
.rc-sec{stroke:var(--red);fill:var(--red);transform:rotate(calc(var(--sdeg) * 1deg));transform-origin:100px 120px;transition:transform .25s cubic-bezier(.4,2.2,.6,1)}
.rc-cap{fill:var(--red);stroke:#7a0f1c;stroke-width:1}
.rclock.warn .rc-lcd-text{fill:#ffd257}
.rclock.danger{animation:none}
.rclock.danger .rc-lcd-text{fill:#ff8a96}
.rclock.danger .rc-bells{animation:bell-ring .18s ease-in-out infinite;transform-origin:100px 50px}
@keyframes bell-ring{0%,100%{transform:rotate(-4deg)}50%{transform:rotate(4deg)}}
.clock-card{padding:16px 14px 6px}
/* Shared hero strip */
.stat-hero{position:relative;display:flex;align-items:center;gap:24px;padding:22px 200px 22px 24px;overflow:hidden;border-radius:26px;background:linear-gradient(120deg,#3b78ff,#1f5af0 55%,#1238b4);color:#fff;box-shadow:var(--shadow)}
.stat-hero .ring>div{background:#fff}
.stat-hero-grid{flex:1;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.stat-hero-grid>div{padding:12px 14px;border-radius:16px;background:rgba(255,255,255,.14)}
.stat-hero-grid span{display:flex;align-items:center;gap:6px;font-size:13px;font-weight:800;opacity:.9}
.stat-hero-grid strong{display:block;margin-top:4px;font-size:28px;font-weight:900;line-height:1.1}
.stat-hero-grid strong.sm{font-size:16px;line-height:1.25}
.stat-hero-fox{position:absolute;right:14px;bottom:-10px;width:160px;height:auto;filter:drop-shadow(0 12px 16px rgba(0,0,0,.25))}
/* Analytics */
.subject-rings{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:16px}
.subject-ring{display:grid;justify-items:center;gap:6px;padding:14px 8px;border-radius:20px;background:var(--canvas);text-align:center}
.subject-ring strong{color:var(--navy);font-size:14.5px;line-height:1.25}
.subject-ring small{font-weight:700}
.trend-chart{display:block;width:100%;height:auto}
.trend-chart .grid-line{stroke:#e6ecf8;stroke-width:1}
.trend-chart .axis{fill:#9aa6c2;font:700 15px var(--sans)}
.trend-chart .pass-line{stroke:var(--green);stroke-width:2;stroke-dasharray:6 6}
.trend-chart .pass-label{fill:var(--green);font:800 16px var(--sans)}
.trend-line{fill:none;stroke:#1f5af0;stroke-width:4;stroke-linejoin:round;stroke-linecap:round}
.trend-chart .dot{stroke:#fff;stroke-width:3}.dot-green{fill:var(--green)}.dot-amber{fill:#f5a400}.dot-red{fill:var(--red)}.dot-blue{fill:var(--primary)}
.pt-label{fill:var(--navy);font:900 17px var(--sans)}
.topic-card h2{margin-bottom:10px}
.topic-row{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--line)}
.topic-row:last-child{border-bottom:0}
.topic-row>div{flex:1;display:grid;line-height:1.3}.topic-row strong{color:var(--navy)}.topic-row small{font-weight:700}
.rank{display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:linear-gradient(160deg,#ffd257,#f5a400);color:var(--navy);font-weight:900}
.topic-row b{font-size:18px;font-weight:900}
.tone-green-text{color:var(--green)}.tone-amber-text{color:var(--amber)}.tone-red-text{color:var(--red)}.tone-blue-text{color:var(--primary)}
.muted-line{color:var(--muted);font-weight:700}
.all-topics summary{display:flex;justify-content:space-between;align-items:center;cursor:pointer;list-style:none}
.all-topics summary::-webkit-details-marker{display:none}
.all-topics summary h2{margin:0}.all-topics summary small{color:var(--muted);font-size:14px}
.all-topics[open] summary>.icon{transform:rotate(180deg)}
.topic-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;margin-top:16px}
.topic-mini{display:grid;gap:8px;padding:14px;border:1px solid var(--line);border-radius:16px}
.topic-mini strong{display:block;color:var(--navy);font-size:14.5px}.topic-mini small{font-weight:700}
.topic-mini-foot{display:flex;justify-content:space-between;align-items:center}.topic-mini-foot b{color:var(--navy)}
/* Readiness */
.ready-hero{position:relative;display:flex;align-items:center;gap:28px;padding:24px 220px 24px 28px;overflow:hidden;border-radius:26px;color:#fff;box-shadow:var(--shadow)}
.ready-green{background:linear-gradient(120deg,#3fd38b,#12a15e)}.ready-amber{background:linear-gradient(120deg,#3b78ff,#1f5af0 60%,#1238b4)}.ready-red{background:linear-gradient(120deg,#5b87ff,#1f5af0 55%,#1238b4)}
.ready-hero .ring>div{background:#fff}
.ready-copy{flex:1;display:grid;gap:8px}
.ready-label{width:max-content;padding:5px 14px;border-radius:999px;background:rgba(255,255,255,.2);font-weight:900;font-size:14px}
.ready-copy h2{color:#fff;font-size:28px;font-weight:900}
.ready-steps{display:flex;align-items:center;gap:6px}
.ready-steps i{width:38px;height:8px;border-radius:999px;background:rgba(255,255,255,.3)}.ready-steps i.on{background:var(--yellow)}
.ready-steps small{margin-left:6px;color:#fff;font-weight:800}
.ready-fox{position:absolute;right:18px;bottom:-10px;width:180px;height:auto;filter:drop-shadow(0 12px 16px rgba(0,0,0,.25))}
.criteria-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.criterion{display:grid;gap:8px;padding:18px;border:1.5px solid var(--line);border-radius:22px;background:#fff;box-shadow:var(--shadow-soft)}
.criterion.met{border-color:#bfe9d3;background:linear-gradient(180deg,#f2fcf7,#fff)}
.criterion-top{display:flex;justify-content:space-between;align-items:center}
.criterion-check{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:999px;background:var(--gray-soft);color:var(--gray);font-size:12px;font-weight:900}
.criterion.met .criterion-check{background:var(--green-soft);color:var(--green)}
.criterion strong{color:var(--navy);font-size:17px}.criterion small{font-weight:700}
.next-steps{display:grid;gap:10px;margin:0;padding:0;list-style:none;counter-reset:n}
.next-steps li{display:flex;gap:12px;align-items:center;padding:12px 14px;border-radius:14px;background:var(--canvas);color:var(--navy);font-weight:700;counter-increment:n}
.next-steps li::before{content:counter(n);display:grid;place-items:center;flex:none;width:28px;height:28px;border-radius:50%;background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#fff;font-weight:900}
.weights{display:grid;gap:12px}
.weights div{position:relative;display:flex;justify-content:space-between;padding:10px 14px;overflow:hidden;border-radius:12px;background:var(--canvas);color:var(--navy);font-weight:800}
.weights div::before{content:"";position:absolute;inset:0 auto 0 0;width:var(--w);background:var(--primary-soft)}
.weights span,.weights b{position:relative}
/* History */
.mini-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.mini-stats>div{display:flex;align-items:center;gap:12px;padding:14px 16px;border:1px solid var(--line);border-radius:20px;background:#fff;box-shadow:var(--shadow-soft)}
.mini-stats span{display:grid;line-height:1.2}.mini-stats strong{color:var(--navy);font-size:22px;font-weight:900}.mini-stats small{font-weight:800}
.filter-chips .chip{text-decoration:none}
.filter-chips .chip.on{border-color:var(--primary);background:var(--primary);color:#fff}
.history-list{display:grid;gap:10px}
.history-item{display:flex;align-items:center;gap:14px;padding:14px 16px;border:1px solid var(--line);border-radius:20px;background:#fff;color:inherit;box-shadow:var(--shadow-soft);transition:transform .15s,border-color .15s}
.history-item:hover{border-color:var(--primary-line);transform:translateX(3px);text-decoration:none}
.history-main{flex:1;display:grid;min-width:0;line-height:1.3}.history-main strong{color:var(--navy);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.history-main small{font-weight:700}
.history-score{display:grid;gap:4px;width:140px}.history-score small{font-weight:800;text-align:right}
.history-go{color:var(--muted)}
/* Badges */
.badge-hero{position:relative;display:flex;align-items:center;gap:24px;padding:22px 200px 22px 24px;overflow:hidden;border-radius:26px;background:linear-gradient(120deg,#ffa155,#f7761f 55%,#e8394a);color:#fff;box-shadow:var(--shadow)}
.streak-flame{display:grid;justify-items:center;padding:14px 22px;border-radius:22px;background:rgba(255,255,255,.18);line-height:1}
.streak-flame .icon{color:var(--yellow)}.streak-flame strong{font-size:44px;font-weight:900}.streak-flame span{font-size:13px;font-weight:800}
.badge-progress{flex:1;display:grid;gap:10px}
.badge-progress h2{color:#fff;font-size:26px;font-weight:900}
.badge-progress .bar{height:12px;background:rgba(255,255,255,.3)}
.badge-progress small{color:#fff;font-weight:700;opacity:.9}
.badge-fox{position:absolute;right:16px;bottom:-12px;width:170px;height:auto;filter:drop-shadow(0 12px 16px rgba(0,0,0,.25))}
.badge-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px}
.badge{display:grid;justify-items:center;gap:8px;padding:22px 16px;border:1px solid var(--line);border-radius:24px;background:#fff;text-align:center;box-shadow:var(--shadow-soft)}
.badge strong{color:var(--navy);font-size:16px}.badge small{font-weight:600}
.badge .bar{width:100%}
.badge-count{font-weight:900!important;color:var(--navy)}
.medal{position:relative;display:grid;place-items:center;width:84px;height:84px;border-radius:50%;color:#fff;box-shadow:inset 0 -6px 0 rgba(0,0,0,.15),0 10px 20px -10px rgba(0,0,0,.5)}
.medal::after{content:"";position:absolute;inset:7px;border:3px dashed rgba(255,255,255,.55);border-radius:50%}
.medal-blue{background:linear-gradient(160deg,#6c9cff,#1f5af0)}.medal-orange{background:linear-gradient(160deg,#ffb06a,#f7761f)}.medal-amber{background:linear-gradient(160deg,#ffe07a,#f5a400)}
.medal-violet{background:linear-gradient(160deg,#b39bff,#7048e8)}.medal-green{background:linear-gradient(160deg,#5fe0a0,#12a15e)}
.badge.locked .medal{background:linear-gradient(160deg,#d6dceb,#a9b3c9);box-shadow:inset 0 -6px 0 rgba(0,0,0,.08)}
.badge.got{border-color:#ffe2a8;background:linear-gradient(180deg,#fffaf0,#fff)}
/* Profile */
.profile-hero{display:flex;align-items:center;gap:22px;flex-wrap:wrap;padding:24px;border-radius:26px;background:linear-gradient(120deg,#3b78ff,#1f5af0 55%,#1238b4);color:#fff;box-shadow:var(--shadow)}
.profile-avatar{display:grid;place-items:center;flex:none;width:92px;height:92px;border:4px solid rgba(255,255,255,.6);border-radius:50%;background:linear-gradient(160deg,#ffd257,#f7761f);color:#fff;font-size:34px;font-weight:900;box-shadow:0 10px 24px -10px rgba(0,0,0,.5)}
.profile-id{flex:1;display:grid;gap:6px;min-width:220px}
.profile-id h2{color:#fff;font-size:26px;font-weight:900}
.profile-id p{display:flex;align-items:center;gap:6px;font-weight:700;opacity:.9}
.hero-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.18);font-size:13.5px;font-weight:800}
.profile-stats{display:flex;gap:10px}
.profile-stats div{display:grid;justify-items:center;min-width:84px;padding:12px 10px;border-radius:18px;background:rgba(255,255,255,.14);line-height:1.15}
.profile-stats .icon{color:var(--yellow)}.profile-stats strong{font-size:24px;font-weight:900}.profile-stats span{font-size:12px;font-weight:800;opacity:.9}
.form-card{display:grid;gap:4px;align-content:start}
.form-card-head{display:flex;align-items:center;gap:12px;margin-bottom:14px}
.form-card-head h2{margin:0}.form-card-head small{font-weight:700}
.field-label{display:flex;align-items:center;gap:8px;margin:6px 0 8px;color:var(--navy);font-size:14px;font-weight:800}
.days-left{padding:2px 10px;border-radius:999px;background:var(--amber-soft);color:var(--amber);font-size:12px;font-weight:900}
.level-pick{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:8px}
.level-opt{position:relative;display:flex;align-items:center;gap:10px;margin:0;padding:12px 14px;border:2px solid var(--line);border-radius:16px;background:#fff;color:var(--navy);font-weight:800;cursor:pointer}
.level-opt input{position:absolute;opacity:0}
.level-opt .icon{color:var(--muted)}
.level-opt i{display:grid;place-items:center;width:22px;height:22px;margin-left:auto;border-radius:50%;color:transparent;box-shadow:inset 0 0 0 2px var(--line)}
.level-opt:has(input:checked){border-color:var(--primary);background:var(--primary-soft)}
.level-opt:has(input:checked) .icon{color:var(--primary)}
.level-opt:has(input:checked) i{background:var(--primary);color:#fff;box-shadow:none}
.level-opt i .icon,.level-opt:has(input:checked) i .icon{color:inherit}
.form-card .button-block{margin-top:12px}
.pw-meter{display:grid;grid-template-columns:1fr auto;align-items:center;gap:10px;margin:-2px 4px 12px}
.pw-meter span{height:6px;width:0;border-radius:999px;background:var(--gray-soft);transition:width .2s,background .2s}
.pw-meter small{font-size:12px;font-weight:800}
.pw-meter.weak span{background:var(--red)}.pw-meter.fair span{background:#f5a400}.pw-meter.good span{background:#5b87ff}.pw-meter.strong span{background:var(--green)}
.pw-tips{display:flex;flex-wrap:wrap;gap:6px 14px;margin:2px 0 4px;padding:0;list-style:none;font-size:13px;font-weight:700;color:var(--muted)}
.pw-tips li{display:flex;align-items:center;gap:4px}.pw-tips .icon{color:var(--green)}
/* Notifications */
.notif-list{display:grid;gap:10px}
.notif{display:flex;align-items:flex-start;gap:14px;padding:14px 16px;border:1px solid var(--line);border-radius:20px;background:#fff;color:inherit;box-shadow:var(--shadow-soft)}
a.notif:hover{border-color:var(--primary-line);text-decoration:none}
.notif>div{flex:1;min-width:0}.notif strong{display:block;color:var(--navy)}
.notif p{margin-top:2px;font-size:14px;font-weight:600;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.notif small{flex:none;font-weight:700;white-space:nowrap}
.notif-mini>div{display:grid;gap:2px;min-width:0}
.notif-mini a,.notif-mini span{color:var(--navy);font-size:14.5px;font-weight:700;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.notif-mini small{font-size:12px;font-weight:700}
/* Mobile: no page title block, floating modern tab bar */
@media (max-width:1023px){
.app>.page-heading{display:none}
.app>.page-heading.has-action{display:flex;margin:0 0 12px}.app>.page-heading.has-action>.heading-icon,.app>.page-heading.has-action>div{display:none}
.tabbar{left:12px;right:12px;bottom:calc(10px + env(safe-area-inset-bottom));padding:6px;gap:2px;border:1px solid rgba(255,255,255,.7);border-radius:26px;background:rgba(255,255,255,.88);backdrop-filter:blur(14px);box-shadow:0 18px 40px -16px rgba(13,31,92,.45)}
.tabbar a,.tabbar label{gap:3px;padding:8px 0 6px;border-radius:20px;font-size:11px;font-weight:800;transition:background .2s,color .2s}
.tabbar a .icon,.tabbar label .icon{width:23px;height:23px;stroke-width:2}
.tabbar a.active{background:linear-gradient(160deg,#4d86ff,#1f5af0);color:#fff;box-shadow:0 10px 18px -10px rgba(31,90,240,.9)}
.app{padding-bottom:116px}
.stat-hero,.ready-hero,.badge-hero{padding-right:24px}
.stat-hero-fox,.ready-fox,.badge-fox{display:none}
.stat-hero-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.criteria-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.mini-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:720px){
.stat-hero,.ready-hero,.badge-hero{flex-direction:column;align-items:stretch;text-align:center;padding:20px}
.stat-hero .ring,.ready-hero .ring{margin:0 auto}
.ready-label{margin:0 auto}.ready-steps{justify-content:center}.ready-copy h2{font-size:22px}
.badge-progress h2{font-size:20px}
.history-score{display:none}
.criteria-grid{grid-template-columns:1fr}
.profile-hero{justify-content:center;text-align:center}.profile-id p,.profile-id .actions{justify-content:center}.profile-stats{width:100%;justify-content:center}
.level-pick{grid-template-columns:1fr}}
/* Phone: modern tab bar, More bottom sheet, no side drawer */
.tab-ico{display:block;width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linejoin:round;stroke-linecap:round;transition:transform .2s}
.tab-ico .tab-line{fill:none}
.more-sheet,.sheet-overlay,#more-toggle{display:none}
@media (max-width:1023px){
.sidebar,.menu-button,.nav-overlay{display:none!important}
.appbar .appbar-logo{margin-left:4px}
.tabbar{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));left:14px;right:14px;bottom:calc(12px + env(safe-area-inset-bottom));padding:7px;border:1px solid rgba(255,255,255,.8);border-radius:28px;background:rgba(255,255,255,.9);backdrop-filter:blur(16px)}
.tabbar a,.tabbar label{display:grid;justify-items:center;gap:4px;padding:8px 0 6px;border-radius:22px;color:#8a94ad;font-size:11px;font-weight:800;letter-spacing:.01em;box-shadow:none;background:none}
.tabbar a:active .tab-ico,.tabbar label:active .tab-ico{transform:scale(.88)}
.tabbar a.active,.tabbar label.active{background:none;color:var(--primary);box-shadow:none}
.tabbar a.active .tab-ico,.tabbar label.active .tab-ico{fill:currentColor;stroke:currentColor}
.tabbar a.active .tab-ico .tab-cut{fill:#fff}
.tabbar a.active .tab-ico .tab-line{fill:none;stroke:#fff}
.tabbar a.active span,.tabbar label.active span{color:var(--primary)}
.tabbar a.active::before,.tabbar label.active::before{content:"";position:absolute;width:42px;height:4px;margin-top:-8px;border-radius:0 0 4px 4px;background:var(--primary)}
.tabbar a,.tabbar label{position:relative}
.sheet-overlay{position:fixed;inset:0;z-index:70;background:rgba(13,31,92,.45);backdrop-filter:blur(3px)}
.more-sheet{position:fixed;left:0;right:0;bottom:0;z-index:80;display:grid;gap:14px;max-height:82vh;padding:10px 18px calc(18px + env(safe-area-inset-bottom));overflow:auto;border-radius:28px 28px 0 0;background:#fff;box-shadow:0 -20px 40px -20px rgba(13,31,92,.5);transform:translateY(105%);visibility:hidden;transition:transform .28s cubic-bezier(.2,.9,.3,1),visibility 0s .28s}
#more-toggle:checked~.sheet-overlay{display:block}
#more-toggle:checked~.more-sheet{transform:none;visibility:visible;transition:transform .28s cubic-bezier(.2,.9,.3,1)}
.more-sheet{display:grid}
.sheet-grab{justify-self:center;width:44px;height:5px;border-radius:999px;background:var(--line)}
.sheet-user{display:flex;align-items:center;gap:12px;padding:12px;border-radius:18px;background:var(--canvas)}
.sheet-user div{display:grid;line-height:1.25}.sheet-user strong{color:var(--navy)}.sheet-user small{font-weight:700}
.sheet-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.sheet-item{position:relative;display:grid;justify-items:center;gap:8px;padding:14px 6px;border:1px solid var(--line);border-radius:20px;background:#fff;color:var(--navy);font-size:12.5px;font-weight:800;text-align:center;text-decoration:none!important}
.sheet-item.on{border-color:var(--primary);background:var(--primary-soft)}
.sheet-item .tone-tile{width:44px;height:44px;border-radius:14px}
.sheet-item .count{position:absolute;top:8px;right:8px;margin:0}
.sheet-logout{color:var(--red)!important;box-shadow:inset 0 0 0 1.5px var(--red-soft)!important}}
/* Reviewer library */
.library-feature{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:16px;margin-bottom:20px;padding:16px 20px;border-color:#ffdfae;background:var(--orange-soft)}
.library-feature h2,.library-detail-heading h2{margin:0;color:var(--navy)}
.library-feature p{margin-top:3px;font-size:14px;font-weight:700}
.library-fox{display:block;object-fit:contain}
.library-filters{display:grid;grid-template-columns:minmax(200px,1.5fr) minmax(160px,1fr) minmax(142px,1fr) minmax(142px,1fr) auto;align-items:end;gap:10px;margin:0 0 22px}
.library-field{display:grid;min-width:0;gap:5px;margin:0}
.library-field>span:first-child{font-size:13px;color:var(--navy);font-weight:800}
.library-field .search,.library-field .search input,.library-field select{width:100%;min-width:0;margin:0}
.library-field .search input,.library-field select{height:46px;border-radius:13px}
.library-filters .button{min-height:46px}
.library-categories{display:flex;align-items:center;gap:8px;margin:0 0 12px}
.library-category-list{margin-bottom:16px}
.library-category-list [aria-current=true]{border-color:var(--primary-line);background:var(--primary-soft)}
.library-overview{display:grid;gap:4px;margin:0 0 14px;font-size:14px;font-weight:700}
.library-overview strong{color:var(--navy)}
.library-source-line{display:flex;flex-wrap:wrap;gap:2px 14px;color:var(--text);font-size:13px;font-weight:800;overflow-wrap:anywhere}
.library-results .lesson:focus-visible,.library-category-list a:focus-visible{outline:2px solid var(--primary);outline-offset:2px}
.library-detail{display:grid;gap:16px}
.library-detail-heading{display:grid;gap:8px}
@media (max-width:1023px){.library-detail-heading h2{display:none}}
.library-detail-heading .lesson-tags{margin:0}
.library-facts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 20px;margin:0;padding:12px 0;border-block:1px solid var(--line)}
.library-facts dt{font-size:13px;font-weight:800}
.library-facts dd{margin:2px 0 0;color:var(--navy);font-weight:800;overflow-wrap:anywhere}
.library-detail-actions{flex-wrap:wrap}
.library-practice-note{margin-bottom:16px}
@media (max-width:1100px){
  .library-filters{grid-template-columns:repeat(4,minmax(0,1fr))}
  .library-search{grid-column:1/-1}
}
@media (max-width:720px){
  .library-filters{grid-template-columns:repeat(2,minmax(0,1fr))}
  .library-feature{grid-template-columns:auto minmax(0,1fr);gap:8px 12px;padding:14px}
  .library-feature>.actions{grid-column:1/-1}.library-feature-actions .button{flex:1 1 auto}
  .library-fox{width:48px;height:48px}
  .library-facts{grid-template-columns:repeat(2,minmax(0,1fr))}
  .library-detail-actions .button{flex:1 1 auto}
}
@media (prefers-reduced-motion:reduce){.library-results .lesson{transition:none}.library-results .lesson:hover{transform:none}}
/* In-app reviewer reader */
.reader-hero{display:grid;grid-template-columns:auto minmax(0,1fr);align-items:center;gap:16px 24px;margin-bottom:16px;padding:24px;border-radius:24px;background:linear-gradient(130deg,#2b66ff,#1238b4);color:#fff;box-shadow:var(--shadow)}
.reader-fox{display:block;object-fit:contain;filter:drop-shadow(0 8px 16px rgba(0,0,0,.25))}
.reader-hero h2{margin:0;color:#fff;font-size:24px;line-height:1.25}
.reader-hero p{margin:6px 0 0;max-width:72ch;color:rgba(255,255,255,.9);font-weight:600;line-height:1.55}
.reader-stats{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
.reader-stats span{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;background:rgba(255,255,255,.16);font-size:13px;font-weight:800}
.reader-hero>.chips,.reader-hero>.actions{grid-column:1/-1}
.reader-hero>.actions{display:flex;flex-wrap:wrap;gap:12px}
.reader-hero .button-secondary{background:rgba(255,255,255,.14);color:#fff;box-shadow:inset 0 0 0 2px rgba(255,255,255,.5)}
.reader-hero .button-secondary:hover{background:rgba(255,255,255,.24)}
.reader-bar{position:sticky;top:80px;z-index:20;display:flex;align-items:center;gap:12px;margin-bottom:8px;padding:8px 8px 8px 12px;border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.96);box-shadow:var(--shadow-soft);backdrop-filter:blur(8px)}
.reader-topics{display:flex;flex:1;gap:8px;min-width:0;overflow-x:auto;scrollbar-width:none}
.reader-topics::-webkit-scrollbar{display:none}
.reader-topics a{flex:none;padding:6px 14px;border-radius:999px;background:var(--primary-soft);color:var(--primary);font-size:13.5px;font-weight:800;text-decoration:none;white-space:nowrap}
.reader-topics a:hover{background:var(--primary-line)}
.reader-topics b{margin-left:2px;opacity:.65}
.reader-switch{display:inline-flex;align-items:center;gap:8px;flex:none;margin:0;padding:4px 8px;font-size:14px;font-weight:800;cursor:pointer;white-space:nowrap}
.reader-switch input{appearance:none;position:relative;flex:none;width:44px;height:24px;margin:0;padding:0;border:0;border-radius:999px;background:#cfd8ea;cursor:pointer;transition:background .15s}
.reader-switch input::after{content:"";position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.2);transition:transform .15s}
.reader-switch input:checked{background:var(--green)}
.reader-switch input:checked::after{transform:translateX(20px)}
.reader-switch input:focus-visible{outline:3px solid var(--primary-line)}
.reader-tip{display:flex;align-items:center;gap:6px;margin:0 0 16px 4px;color:var(--muted);font-size:13.5px;font-weight:700}
.reader-tip .icon{color:var(--amber)}
.reader,.reader-hero{min-width:0}
.reader-list{display:grid;gap:16px}
.reader-topic{display:flex;align-items:center;gap:8px;margin:16px 0 0;color:var(--navy);font-size:19px;scroll-margin-top:160px}
.reader-topic:first-child{margin-top:0}
.reader-topic .icon{color:var(--primary)}
.reader-topic small{margin-left:auto;color:var(--muted);font-size:13px;font-weight:800}
.rq{display:grid;gap:12px;padding:20px;border:1px solid var(--line);border-radius:22px;background:#fff;box-shadow:var(--shadow-soft);scroll-margin-top:160px}
.rq-top{display:flex;align-items:center;gap:8px}
.rq .question-stem{margin:0;max-width:75ch;line-height:1.6}
.rq-choices{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.rq-choice{display:flex;align-items:flex-start;gap:12px;width:100%;padding:10px 12px;border:1.5px solid var(--line);border-radius:14px;background:#fff;color:var(--navy);font:600 15px/1.45 var(--sans);text-align:left;cursor:pointer;transition:border-color .15s,background .15s}
.rq-choice:hover{border-color:var(--primary-line);background:var(--primary-soft)}
.rq-choice:focus-visible{outline:3px solid var(--primary-line);outline-offset:1px}
.rq-choice b{display:grid;place-items:center;flex:none;width:26px;height:26px;border-radius:8px;background:var(--gray-soft);font-size:13px;font-weight:900}
.rq-choice span{padding-top:2px}
.rq:has(.why[open]) .rq-choice[data-picked]{border-color:var(--red);background:var(--red-soft)}
.rq:has(.why[open]) .rq-choice[data-picked] b{background:var(--red);color:#fff}
.rq:has(.why[open]) .rq-choice[data-correct]{border-color:var(--green);background:var(--green-soft)}
.rq:has(.why[open]) .rq-choice[data-correct] b{background:var(--green);color:#fff}
.rq .why p{white-space:pre-line;line-height:1.6}
.rq .why p b{color:var(--green)}
.reader-top{margin-top:24px}
.reader-frame iframe{display:block;width:100%;height:min(80vh,900px);border:1px solid var(--line);border-radius:var(--radius)}
@media (max-width:1023px){.reader-bar{top:64px}}
@media (max-width:720px){
  .reader-hero{grid-template-columns:minmax(0,1fr);padding:20px 18px}
  .reader-fox{display:none}
  .reader-hero h2{font-size:20px}
  .reader-hero p{display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;overflow:hidden}
  .reader-hero>.chips{flex-wrap:nowrap;margin:0 -18px;padding:0 18px 2px;overflow-x:auto;scrollbar-width:none}
  .reader-hero>.chips .chip{flex:none}
  .reader-hero>.actions>*,.reader-hero>.actions form .button{flex:1 1 auto;width:100%}
  .reader-bar{flex-wrap:wrap;padding:8px}
  .reader-topics{flex-basis:100%}
  .reader-switch{margin-left:auto}
  .rq{padding:16px}
  .rq-choices{grid-template-columns:1fr}
  .reader-frame iframe{height:70vh}
}
@media (prefers-reduced-motion:reduce){.rq-choice,.reader-switch input,.reader-switch input::after{transition:none}}
/* Lesson view */
.lesson-hero .tone-tile{width:72px;height:72px;border:3px solid rgba(255,255,255,.6);border-radius:20px;box-shadow:inset 0 -4px 0 rgba(0,0,0,.12),0 10px 24px -8px rgba(0,0,0,.45)}
.lesson-hero>form.actions{grid-column:1/-1;margin:0}
.lesson-flow{display:grid;gap:16px;margin-bottom:16px}
.lesson-point{display:grid;grid-template-columns:auto minmax(0,1fr);gap:16px;padding:24px;border:1px solid var(--line);border-radius:22px;background:#fff;box-shadow:var(--shadow-soft)}
.lesson-no{display:grid;place-items:center;width:40px;height:40px;border-radius:12px;color:#fff!important;font-size:18px;font-weight:900}
.lesson-point-body{display:grid;gap:12px;min-width:0;max-width:78ch}
.lesson-point h3{margin:8px 0 0;color:var(--navy);font-size:19px;line-height:1.3}
.lesson-point p{margin:0;color:var(--navy);font-size:16.5px;font-weight:600;line-height:1.7}
.lesson-point h3+p::first-letter{text-transform:uppercase}
.lesson-example{display:grid;gap:4px;padding:12px 16px;border-left:4px solid var(--primary);border-radius:12px;background:var(--primary-soft)}
.lesson-example small{display:inline-flex;align-items:center;gap:6px;color:var(--primary);font-size:12px;font-weight:900;letter-spacing:.08em;text-transform:uppercase}
.lesson-example p{font-size:17px;font-weight:800;font-variant-numeric:tabular-nums}
.lesson-steps{display:grid;gap:8px;margin:0;padding:0;list-style:none;counter-reset:step}
.lesson-steps li{position:relative;padding:12px 16px 12px 52px;border-radius:14px;background:var(--canvas);color:var(--navy);font-size:16px;font-weight:600;line-height:1.6;counter-increment:step}
.lesson-steps li::before{content:counter(step);position:absolute;top:12px;left:14px;display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:var(--primary);color:#fff;font-size:13px;font-weight:900}
.lesson-tip{display:flex;align-items:center;gap:16px;padding:16px 24px;border:1px solid #ffdfae;border-radius:22px;background:var(--amber-soft)}
.lesson-tip-fox{flex:none;object-fit:contain}
.lesson-tip strong{display:inline-flex;align-items:center;gap:6px;color:var(--amber);font-size:14px;font-weight:900;text-transform:uppercase;letter-spacing:.06em}
.lesson-tip p{margin:4px 0 0;color:var(--navy);font-size:16.5px;font-weight:700;line-height:1.6}
.lesson-cta{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:16px 20px}
.lesson-cta h2{margin:0 0 4px}
.lesson-cta p{margin:0}
.lesson-cta-fox{object-fit:contain}
@media (max-width:720px){
  .lesson-hero .tone-tile{width:56px;height:56px;border-radius:16px}
  .lesson-hero>form.actions .button{width:100%}
  .lesson-point{grid-template-columns:1fr;gap:8px;padding:18px}
  .lesson-no{width:34px;height:34px;font-size:16px}
  .lesson-point h3{margin-top:0}
  .lesson-tip{padding:16px}
  .lesson-tip-fox{width:52px;height:52px}
  .lesson-cta{grid-template-columns:auto minmax(0,1fr)}
  .lesson-cta-fox{width:64px;height:64px}
  .lesson-cta .button{grid-column:1/-1}
}
/* Lesson cards (materials) */
.lesson-list{display:grid;gap:10px}
.lesson{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:14px;padding:14px 16px;border:1px solid var(--line);border-radius:20px;background:#fff;color:inherit;text-decoration:none!important;transition:border-color .15s,transform .15s}
.lesson:hover{border-color:var(--primary-line);transform:translateY(-1px)}
.lesson-body{display:grid;gap:4px;min-width:0}
.lesson-body strong{color:var(--navy);font-size:16px;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.lesson-body p{color:var(--muted);font-size:14px;font-weight:600;line-height:1.45;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.lesson-tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:2px}
.lesson-tags .status{font-size:11.5px;padding:3px 10px}
.lesson-go{display:grid;place-items:center;width:38px;height:38px;border-radius:50%;background:var(--primary-soft);color:var(--primary)}
@media (max-width:720px){.lesson{grid-template-columns:auto minmax(0,1fr);align-items:start;padding:14px}.lesson-go{display:none}.lesson .tone-tile{width:42px;height:42px}}
@media (max-width:720px){
.desk-only{display:none!important}
.cat-scroll{display:flex!important;gap:10px;margin:0 -16px 16px!important;padding:2px 16px 6px;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none}
.cat-scroll::-webkit-scrollbar{display:none}
.cat-scroll .cat-card{flex:0 0 72%;scroll-snap-align:start}
.app{padding-top:16px}}
@media print{.sidebar,.appbar,.tabbar,.toolbar,.button,.toast,form{display:none!important}.shell{margin:0}.app{padding:0}.card{box-shadow:none;break-inside:avoid}body{background:#fff}}
CSS;
}

function app_js(): string
{
    return <<<'JS'
(()=>{
// Toast: success closes after 2 s, error after 6 s.
const t=document.querySelector('.toast');
if(t){const hide=()=>t.remove();t.querySelector('.toast-close').onclick=hide;setTimeout(hide,t.classList.contains('toast-error')?6000:2000);}
// Styled confirm dialog for forms with data-confirm.
const dlg=document.getElementById('confirm-dialog');
document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',ev=>{
  if(f.dataset.ok)return;ev.preventDefault();dlg.querySelector('p').textContent=f.dataset.confirm;dlg.showModal();
  dlg.querySelectorAll('button').forEach(b=>b.onclick=()=>{dlg.close();if(b.value==='ok'){f.dataset.ok=1;f.requestSubmit?f.requestSubmit():f.submit();}});
}));
// Slow actions (sending email): disable the button and show progress so it is not clicked twice.
document.querySelectorAll('form[data-busy]').forEach(f=>f.addEventListener('submit',e=>{if(e.defaultPrevented)return;const b=f.querySelector('button:not([type=button])');if(b){setTimeout(()=>{b.disabled=true;b.textContent=f.dataset.busy;},0);}}));
// Instant feedback when changing pages: highlight the clicked tab and show a top progress bar.
const bar=document.createElement('div');bar.className='nav-progress';document.body.appendChild(bar);
const busy=()=>bar.classList.add('on');
document.addEventListener('click',e=>{const a=e.target.closest('a[href]');
  if(!a||a.target||e.ctrlKey||e.metaKey||e.shiftKey||e.button||a.origin!==location.origin||a.hash&&a.pathname===location.pathname||a.hasAttribute('download')||a.pathname.startsWith('/admin/export'))return;
  const nav=a.closest('.sidebar-nav,.tabbar,.subnav');if(nav){nav.querySelectorAll('a.active').forEach(x=>x.classList.remove('active'));a.classList.add('active');}
  busy();});
document.addEventListener('submit',e=>{if(!e.defaultPrevented&&!e.target.closest('[data-confirm]:not([data-ok])'))busy();});
window.addEventListener('pageshow',()=>bar.classList.remove('on'));
// Exam level wizard: Continue unlocks only after a level is picked; Escape cannot close it.
const wz=document.getElementById('level-wizard');
if(wz){const steps=wz.querySelectorAll('.wizard-step'),dots=wz.querySelectorAll('[data-dot]'),next=wz.querySelector('[data-next]'),h=wz.querySelector('#wizard-title'),first=h.textContent;
  const show=n=>{steps.forEach(st=>st.hidden=st.dataset.step!=n);dots.forEach(d=>d.classList.toggle('on',+d.dataset.dot<=n));h.textContent=n==2?'Great choice! One last thing.':first;};
  const sync=()=>{next.disabled=!wz.querySelector('input[name=level]:checked');};
  wz.addEventListener('change',sync);sync();show(1);
  next.addEventListener('click',()=>show(2));wz.querySelector('[data-back]').addEventListener('click',()=>show(1));
  document.addEventListener('keydown',e=>{if(e.key==='Escape')e.preventDefault();});}
// Sidebar fox: a new short message every 10 seconds.
const bub=document.querySelector('.sidebar-bubble[data-msgs]');
if(bub){const msgs=JSON.parse(bub.dataset.msgs),t=bub.querySelector('.bubble-text');let i=0;
  setInterval(()=>{if(document.hidden)return;t.classList.add('out');setTimeout(()=>{i=(i+1+Math.floor(Math.random()*(msgs.length-1)))%msgs.length;t.textContent=msgs[i];t.classList.remove('out');},350);},10000);}
// Images: if one fails to load (busy local server, flaky Wi-Fi), retry it once.
const retryImg=img=>{if(img.dataset.retried||!img.src)return;img.dataset.retried=1;const u=new URL(img.src);u.searchParams.set('r',Date.now());setTimeout(()=>{img.src=u.href;},800);};
document.querySelectorAll('img').forEach(img=>{if(img.complete&&img.naturalWidth===0&&img.getAttribute('loading')!=='lazy')retryImg(img);});
document.addEventListener('error',e=>{if(e.target.tagName==='IMG')retryImg(e.target);},true);
// Password strength meter.
document.querySelectorAll('input[data-strength]').forEach(i=>{const m=document.querySelector('.pw-meter');if(!m)return;const bar=m.querySelector('span'),lab=m.querySelector('small');
  i.addEventListener('input',()=>{const v=i.value;let sc=0;if(v.length>=8)sc++;if(v.length>=12)sc++;if(/[a-z]/i.test(v)&&/\d/.test(v))sc++;if(/[^a-z0-9]/i.test(v))sc++;
    const lv=[['',0,'Password strength'],['weak',25,'Weak'],['fair',50,'Fair'],['good',75,'Good'],['strong',100,'Strong']][v?Math.max(1,sc):0];
    m.className='pw-meter '+lv[0];bar.style.width=lv[1]+'%';lab.textContent=lv[2];});});
// Password show/hide.
document.querySelectorAll('.pw-toggle').forEach(b=>b.addEventListener('click',()=>{const i=b.previousElementSibling;i.type=i.type==='password'?'text':'password';b.setAttribute('aria-pressed',i.type==='text');}));
// Close the menu drawer after choosing a link.
document.querySelectorAll('.sidebar a,.more-sheet a').forEach(a=>a.addEventListener('click',()=>{['nav-toggle','more-toggle'].forEach(id=>{const n=document.getElementById(id);if(n)n.checked=false;});}));
// Exam page: answered count, question navigator, saved answers, countdown with auto-submit.
const exam=document.getElementById('exam-form');
if(exam){
  const key='revio-attempt-'+exam.dataset.attempt,count=document.getElementById('answered'),saved=JSON.parse(localStorage.getItem(key)||'{}');
  const mark=i=>{const n=document.getElementById('nav-'+i.closest('fieldset').id);if(n)n.classList.add('done');};
  const update=()=>{count.textContent=exam.querySelectorAll('input[type=radio]:checked').length;};
  Object.entries(saved).forEach(([n,v])=>{const i=exam.querySelector(`input[name="${n}"][value="${v}"]`);if(i){i.checked=true;mark(i);}});
  exam.addEventListener('change',e=>{if(e.target.type==='radio'){saved[e.target.name]=e.target.value;localStorage.setItem(key,JSON.stringify(saved));mark(e.target);update();}});
  exam.addEventListener('submit',e=>{if(e.defaultPrevented)return;exam.dataset.done=1;localStorage.removeItem(key);const ov=document.getElementById('busy-overlay');if(ov)ov.hidden=false;});
  window.addEventListener('beforeunload',e=>{if(!exam.dataset.done&&Object.keys(saved).length){e.preventDefault();e.returnValue='';}});
  update();
  // Clock: ring empties, seconds hand ticks, amber under 20%, red and pulsing in the last minute.
  let left=parseInt(exam.dataset.remaining||'-1',10);
  const clocks=[...document.querySelectorAll('[data-clock]')];
  // Sound: start audio on page load (browsers allow it after the click that opened the exam),
  // and retry on any tap, click, or key, so the alarm works even if the user never tapped the page.
  let actx=null;
  const unlock=()=>{try{actx=actx||new (window.AudioContext||window.webkitAudioContext)();if(actx.state!=='running')actx.resume().catch(()=>{});}catch(_){}};
  unlock();
  ['pointerdown','touchstart','keydown','click'].forEach(t=>document.addEventListener(t,unlock,{passive:true,capture:true}));
  // Alarm: a loud wolf-pack howl (three wails that rise, hold with a wobble, then fall), pushed loud through a compressor.
  const alarm=()=>{navigator.vibrate&&navigator.vibrate([700,200,700,200,1000]);unlock();if(!actx)return;const t0=actx.currentTime+0.05;
    const comp=actx.createDynamicsCompressor(),vol=actx.createGain();comp.threshold.value=-24;comp.ratio.value=12;vol.gain.value=0.85;comp.connect(vol).connect(actx.destination);
    const howl=(at,top,len)=>{const tri=actx.createOscillator(),saw=actx.createOscillator(),grit=actx.createGain(),lfo=actx.createOscillator(),wob=actx.createGain(),lp=actx.createBiquadFilter(),env=actx.createGain();
      tri.type='triangle';saw.type='sawtooth';saw.detune.value=8;grit.gain.value=0.35;
      [tri,saw].forEach(o=>{const f=o.frequency;f.setValueAtTime(top*0.5,at);f.exponentialRampToValueAtTime(top,at+len*0.3);f.setValueAtTime(top,at+len*0.65);f.exponentialRampToValueAtTime(top*0.62,at+len);wob.connect(f);});
      lfo.frequency.value=5.5;wob.gain.value=top*0.03;lfo.connect(wob);
      lp.type='lowpass';lp.frequency.value=1700;lp.Q.value=5;   // round "ooo" vowel instead of a buzz
      env.gain.setValueAtTime(0.0001,at);env.gain.exponentialRampToValueAtTime(1,at+len*0.25);env.gain.setValueAtTime(1,at+len*0.7);env.gain.exponentialRampToValueAtTime(0.0001,at+len);
      tri.connect(lp);saw.connect(grit).connect(lp);lp.connect(env).connect(comp);
      [tri,saw,lfo].forEach(o=>{o.start(at);o.stop(at+len+0.05);});};
    howl(t0,640,2.6);howl(t0+0.9,780,2.4);howl(t0+2.9,600,2.8);};
  const finish=()=>{exam.dataset.done=1;exam.dataset.ok=1;localStorage.removeItem(key);exam.querySelectorAll('input:disabled').forEach(i=>i.disabled=false);
    const ov=document.getElementById('busy-overlay');if(ov)ov.hidden=false;exam.submit();};
  const timeUp=()=>{exam.classList.add('locked');exam.querySelectorAll('input[type=radio]').forEach(i=>i.disabled=true);alarm();
    const box=document.getElementById('timeup');box.hidden=false;let n=15;const c=document.getElementById('timeup-count');
    document.getElementById('timeup-go').onclick=finish;const cd=()=>{c.textContent='('+n+')';if(n--<=0){finish();return;}setTimeout(cd,1000);};cd();};
  // Anti-cheat: switching tabs, going back, or leaving resets the exam (new questions, fresh clock) and sounds the alarm.
  let violated=false,resetReq=null;
  const violate=()=>{if(exam.dataset.done||violated||exam.classList.contains('locked'))return;violated=true;
    localStorage.removeItem(key);Object.keys(saved).forEach(k=>delete saved[k]);
    exam.classList.add('locked');exam.querySelectorAll('input[type=radio]').forEach(i=>{i.checked=false;i.disabled=true;});
    const fd=new FormData();fd.append('_csrf',exam.querySelector('[name=_csrf]').value);fd.append('action','reset');
    resetReq=fetch(location.href,{method:'POST',body:fd,keepalive:true,credentials:'same-origin'}).catch(()=>{});
    document.getElementById('reset-box').hidden=false;
    document.getElementById('reset-go').onclick=async()=>{const b=document.getElementById('reset-go');b.disabled=true;await resetReq;exam.dataset.done=1;location.reload();};};
  document.addEventListener('visibilitychange',()=>{if(document.hidden)violate();else if(violated)alarm();});
  history.pushState({revioExam:1},'',location.href);
  window.addEventListener('popstate',()=>{history.pushState({revioExam:1},'',location.href);if(!violated){violate();alarm();}});
  if(left>=0&&clocks.length){const tick=()=>{if(violated)return;const h=Math.floor(left/3600),m=Math.floor(left%3600/60),s=left%60;
    const txt=(h?h+':'+String(m).padStart(2,'0'):String(m).padStart(2,'0'))+':'+String(s).padStart(2,'0');
    clocks.forEach(k=>{const total=+k.dataset.total||1,p=Math.max(0,left/total);k.style.setProperty('--p',p);k.style.setProperty('--sec',(60-s)%60);k.style.setProperty('--sdeg',left*6);k.style.setProperty('--mdeg',left*0.1);k.style.setProperty('--hdeg',left/120);
      k.querySelector('[data-clock-text]').textContent=txt;k.classList.toggle('warn',p<0.2&&left>60);k.classList.toggle('danger',left<=60);});
    if(left<=0){timeUp();return;}left--;setTimeout(tick,1000);};tick();}
}
// Reviewer reader: tapping a choice checks it and opens the explanation; the switch shows every answer.
document.addEventListener('click',e=>{const b=e.target.closest('.rq-choice');if(!b)return;const w=b.closest('.rq').querySelector('.why');if(w.open)return;
  b.closest('.rq').querySelectorAll('[data-picked]').forEach(x=>delete x.dataset.picked);b.dataset.picked='';w.open=true;});
const reveal=document.getElementById('reveal-all');
if(reveal)reveal.addEventListener('change',()=>document.querySelectorAll('.rq .why').forEach(d=>d.open=reveal.checked));
// Print button.
document.querySelectorAll('[data-print]').forEach(b=>b.addEventListener('click',()=>window.print()));
})();
JS;
}
