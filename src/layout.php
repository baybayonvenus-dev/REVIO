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
/** Tabs per section: path => [label, icon, short label for phones, where every tab must fit without scrolling]. */
function subnav_groups(): array
{
    return [
        '/exams' => ['/exams' => ['Practice Tests', 'target', 'Practice'], '/mock' => ['Mock Exam', 'monitor', 'Mock'], '/logic' => ['Abstract Reasoning', 'grid', 'Abstract'], '/mistakes' => ['Mistakes', 'x-circle'], '/bookmarks' => ['Saved', 'bookmark']],
        '/analytics' => ['/analytics' => ['Analytics', 'chart'], '/readiness' => ['Readiness', 'shield'], '/history' => ['History', 'clock'], '/achievements' => ['Badges', 'award']],
        '/profile' => ['/profile' => ['Profile', 'user']] + (payment_on() ? ['/payment' => ['Payment', 'wallet']] : []) + ['/notifications' => ['Notifications', 'bell', 'Alerts'], '/feedback' => ['Feedback', 'flag']],
        '/admin/users' => ['/admin/users' => ['Users', 'users'], '/admin/map' => ['Map', 'map'], '/admin/attempts' => ['Exam records', 'clock', 'Records'], '/admin/payments' => ['Payments', 'wallet']],
        '/admin/reports' => ['/admin/reports' => ['Reports', 'chart'], '/admin/feedback' => ['Feedback', 'flag'], '/admin/audit' => ['Audit logs', 'list', 'Audit']],
        '/admin/questions' => ['/admin/questions' => ['Questions', 'help'], '/admin/categories' => ['Categories', 'layers'], '/admin/topics' => ['Topics', 'tag']],
        '/admin/materials' => ['/admin/materials' => ['Materials', 'book'], '/admin/announcements' => ['Announcements', 'megaphone', 'News'], '/admin/achievements' => ['Badges', 'award'], '/admin/mascot' => ['Mascot', 'smile']],
        '/admin/exam-settings' => ['/admin/exam-settings' => ['Exam settings', 'sliders', 'Exams'], '/admin/rules' => ['Smart rules', 'cpu', 'Rules']],
        '/admin/settings' => ['/admin/settings' => ['Settings', 'settings'], '/admin/payment-setup' => ['Payment setup', 'wallet', 'Payment'], '/admin/account' => ['My account', 'user', 'Account'], '/admin/backup' => ['Backup', 'database']],
    ];
}

/** Sidebar path that owns $path (itself, a tab in its group, or a detail page). */
function nav_owner(string $path): string
{
    foreach (subnav_groups() as $owner => $tabs) if (isset($tabs[$path])) return $owner;
    return ['/material' => '/materials', '/exam' => '/exams', '/result' => '/exams', '/admin/user' => '/admin/users', '/level' => '/dashboard', '/location' => '/profile', '/payment' => '/profile'][$path] ?? $path;
}

function subnav(string $path, array $badge = []): string
{
    $tabs = subnav_groups()[nav_owner($path)] ?? null;
    if (!$tabs || !isset($tabs[$path])) return '';
    unset($badge[nav_owner($path)]);   // that number is the total for the menu; the tab it belongs to shows it
    $out = '<nav class="subnav" aria-label="Section">';
    foreach ($tabs as $href => $tab) {
        [$label, $ic] = $tab;
        $out .= '<a href="' . $href . '" class="' . ($href === $path ? 'active" aria-current="page' : '') . '">' . icon($ic, 18)
            . (isset($tab[2]) ? '<span class="tab-long">' . e($label) . '</span><span class="tab-short">' . e($tab[2]) . '</span>' : '<span>' . e($label) . '</span>')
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

const DIFFICULTIES = ['easy' => ['Easy', 'green'], 'moderate' => ['Medium', 'amber'], 'difficult' => ['Hard', 'red']];

/** All, Easy, Medium, Hard. The picked chip decides which by_difficulty() part of the same form shows (app.css). */
function difficulty_chips(): string
{
    $html = '';
    foreach (['' => ['All', '']] + DIFFICULTIES as $value => [$label, $tone]) {
        $html .= '<label class="chip"><input type="radio" name="difficulty" value="' . $value . '"' . ($value === '' ? ' checked' : '') . '>' . ($tone ? '<i class="dot-' . $tone . '"></i>' : '') . $label . '</label>';
    }
    return '<div class="chips" role="radiogroup" aria-label="Difficulty">' . $html . '</div>';
}

/** One HTML part for each difficulty; the key 'all' shows while no difficulty is picked. */
function by_difficulty(array $parts): string
{
    return implode('', array_map(fn($k, $html) => "<span class=\"by-diff by-$k\">$html</span>", array_keys($parts), $parts));
}

/** "60 questions" for every difficulty, from [difficulty => count]. */
function difficulty_counts(array $n): array
{
    $n = ['all' => array_sum($n)] + array_merge(array_fill_keys(array_keys(DIFFICULTIES), 0), $n);
    return array_map(fn($count) => $count . ' questions', $n);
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
    return ['diagnostic' => 'Diagnostic test', 'practice' => 'Practice test', 'mock' => 'Mock examination', 'adaptive' => 'Adaptive set', 'mistakes' => 'Mistake review', 'bookmarks' => 'Saved questions', 'logic' => 'Abstract reasoning test', 'charts' => 'Chart exam', 'assumptions' => 'Assumptions exam'][$kind] ?? ucfirst($kind);
}

function kind_style(string $kind): array
{
    return ['diagnostic' => ['target', 'violet'], 'practice' => ['clipboard', 'red'], 'mock' => ['clock', 'amber'], 'adaptive' => ['zap', 'orange'], 'mistakes' => ['x-circle', 'red'], 'bookmarks' => ['bookmark', 'blue'], 'logic' => ['grid', 'violet'], 'charts' => ['chart', 'blue'], 'assumptions' => ['help', 'green']][$kind] ?? ['clipboard', 'blue'];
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
        str_contains($n, 'abstract') => ['grid', 'violet'],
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

/** Landing hero artwork: faded student photo, flag ribbon, and Revi under the Philippine sun. Used by the landing and sign-in pages. */
function hero_art(): string
{
    $ribbon = '';
    foreach ([[150, '#1f5af0', 42], [192, '#ffffff', 30], [228, '#e8394a', 34], [256, '#ffc933', 8]] as [$y, $color, $w]) {
        $ribbon .= '<path d="M0 ' . $y . 'C260 ' . ($y - 110) . ' 520 ' . ($y + 100) . ' 1080 ' . ($y - 60) . '" stroke="' . $color . '" stroke-width="' . $w . '" fill="none" vector-effect="non-scaling-stroke"/>';
    }
    return '<div class="lh-art" aria-hidden="true"><div class="lh-bg" style="background-image:url(' . asset('img/hero-student.webp') . ')"></div>'
        . '<svg class="lh-ribbon" viewBox="0 0 1000 300" preserveAspectRatio="none">' . $ribbon . '</svg>'
        . '<div class="lh-fox"><img src="' . asset('img/fox-coach.webp') . '" width="480" height="480" alt="" fetchpriority="high"></div></div>';
}

/** Strip of subjects and features that slides across the page. The list is printed twice so the loop has no gap. */
function marquee(): string
{
    $row = '';
    foreach (['Verbal Ability', 'Numerical Ability', 'Analytical Ability', 'Clerical Ability', 'General Information', 'Abstract Reasoning', 'Charts and Tables', 'Mock Exams'] as $t) $row .= '<span>' . icon('star', 18) . $t . '</span>';
    return '<div class="marquee" aria-hidden="true"><div class="marquee-row">' . $row . $row . '</div></div>';
}

/** One colour card per exam subject, with its topics and exam levels. */
function subject_cards(): string
{
    $html = '';
    foreach ([
        ['Verbal Ability', 'sub-verbal', ['Vocabulary', 'Grammar', 'Reading comprehension'], ['Professional', 'Subprofessional']],
        ['Numerical Ability', 'sub-numerical', ['Basic operations', 'Word problems', 'Number series'], ['Professional', 'Subprofessional']],
        ['Analytical Ability', 'sub-analytical', ['Logic and analogies', 'Assumptions', 'Charts and data'], ['Professional']],
        ['Clerical Ability', 'sub-clerical', ['Filing', 'Spelling', 'Office procedures'], ['Subprofessional']],
        ['General Information', 'sub-general', ['Constitution and RA 6713', 'Human rights', 'Environment'], ['Professional', 'Subprofessional']],
    ] as [$name, $img, $topics, $levels]) {
        $html .= '<article class="pop hue-' . cat_style($name)[1] . ' rise">' . art($img, '', 200) . '<h3>' . $name . '</h3><ul class="checks">';
        foreach ($topics as $t) $html .= '<li>' . icon('check', 18) . $t . '</li>';
        $html .= '</ul><div class="tags"><span>' . implode('</span><span>', $levels) . '</span></div></article>';
    }
    return '<div class="pops pops-5">' . $html . '</div>';
}

/** Row of small numbers on a coloured page cover: [icon, label, value, optional link]. */
function stat_row(array $items): string
{
    $html = '';
    foreach ($items as $it) {
        [$ic, $label, $value] = $it;
        $tag = isset($it[3]) ? 'a' : 'div';
        $html .= "<$tag" . (isset($it[3]) ? ' href="' . e($it[3]) . '"' : '') . '><span>' . icon($ic, 16) . e($label) . '</span><strong>' . e((string)$value) . "</strong></$tag>";
    }
    return '<div class="dash-stats" style="--n:' . count($items) . '">' . $html . '</div>';
}

/** Coloured cover at the top of a student page: title, one line, Revi, then $more (buttons, numbers, filters). $more and $top are HTML. */
function cover(string $hue, string $fox, string $title, string $text, string $more = '', string $top = ''): string
{
    return '<section class="cover hue-' . $hue . '"><div class="cover-copy">' . $top . '<h2>' . e($title) . '</h2><p>' . e($text) . '</p></div>'
        . mascot_img($fox, 200, 'cover-fox', true) . ($more !== '' ? '<div class="cover-more">' . $more . '</div>' : '') . '</section>';
}

/** Back link shown inside a cover. */
function cover_back(string $href, string $label): string
{
    return '<a class="cover-back" href="' . e($href) . '">' . icon('back', 18) . e($label) . '</a>';
}

/** 3D picture of an exam subject. */
function subject_art(string $name): string
{
    return art('sub-' . (['amber' => 'verbal', 'red' => 'numerical', 'violet' => 'analytical', 'green' => 'clerical'][cat_style($name)[1]] ?? 'general'), '', 120);
}

/** Colour button for one exam subject, placed inside a /start practice form. $pct is the mastery, null when not practised yet. */
function subject_button(int $id, string $name, ?float $pct, string|array $note): string
{
    return '<button class="learn hue-' . cat_style($name)[1] . '" name="category_id" value="' . $id . '">' . subject_body($name, $pct, $note, '<span class="learn-go">' . icon('play', 18) . '</span>') . '</button>';
}

/** The same card without the button, for progress pages: the corner shows the mastery level. */
function subject_card(string $name, ?float $pct, string $note): string
{
    $r = rules();
    return '<div class="learn hue-' . cat_style($name)[1] . '">' . subject_body($name, $pct, $note, '<span class="learn-band">' . e($pct === null ? 'New' : mastery_label($pct, $r['weak'], $r['strong'])) . '</span>') . '</div>';
}

function subject_body(string $name, ?float $pct, string|array $note, string $corner): string
{
    return subject_art($name) . $corner . '<strong>' . e($name) . '</strong><small>' . (is_array($note) ? by_difficulty(array_map('e', $note)) : e($note)) . '</small>'
        . '<span class="learn-score"><span class="bar"><span style="width:' . (int)$pct . '%"></span></span><b>' . ($pct === null ? 'New' : round($pct) . '%') . '</b></span>';
}

/** Award medal with ribbon tails. A locked one is see-through and carries a small lock. */
function medal(string $icon, bool $got): string
{
    return '<span class="medal' . ($got ? ' got' : '') . '"><svg viewBox="0 0 100 116" aria-hidden="true"><path class="medal-tail" d="M30 74 18 112l16-6 9 10 11-32z"/><path class="medal-tail" d="M70 74l12 38-16-6-9 10-11-32z"/>'
        . '<circle class="medal-edge" cx="50" cy="48" r="39"/><circle class="medal-disc" cx="50" cy="48" r="39"/><circle class="medal-ring" cx="50" cy="48" r="31"/></svg>'
        . icon($icon, 34) . ($got ? '' : '<i class="medal-lock">' . icon('lock', 15) . '</i>') . '</span>';
}

/** Up to two letters for the round avatar. */
function initials(string $name): string
{
    return mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($name)), 0, 2))));
}

/** Avatar, name, and a small second line: the first cell of every admin table about a person. */
function person(string $name, string $sub = ''): string
{
    return '<span class="person"><span class="avatar">' . e(initials($name)) . '</span><span><strong>' . e($name) . '</strong>' . ($sub !== '' ? '<span class="cell-sub">' . e($sub) . '</span>' : '') . '</span></span>';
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

/** Revi's round face: the fox-wave artwork cropped to the head. */
function fox_face(int $size, string $class = ''): string
{
    return '<span class="fox-face ' . $class . '" style="width:' . $size . 'px;height:' . $size . 'px">' . mascot_img('fox-wave', $size * 2) . '</span>';
}

/** Revi chatbot: floating button and chat panel on the public pages and in the examinee portal (see app.js, src/chat.php). */
function chat_widget(?array $user): string
{
    $me = $user && $user['role'] === 'examinee' && $user['level'] ? $user : null;
    $first = $me ? explode(' ', trim($me['full_name']))[0] : '';
    $hello = $me ? "I'm Revi, your review coach. Ask how you're doing, what to improve, or any exam topic. I can show your progress as a chart!"
        : "I'm Revi, REVIO's review buddy. Ask me anything about REVIO or the Civil Service Exam.";
    $chips = $me ? ['chart' => 'How am I doing so far?', 'target' => 'What should I improve?', 'calendar' => 'Plan my study week', 'sparkle' => 'Tip for my weakest subject']
        : ['help' => 'What is REVIO?', 'award' => 'Is REVIO free?', 'book' => 'What subjects are in the exam?', 'play' => 'How do I get started?'];
    $chipHtml = '';
    foreach ($chips as $ic => $text) $chipHtml .= '<button type="button">' . icon($ic, 18) . '<span>' . e($text) . '</span></button>';
    return '<div class="chat" id="chat" data-csrf="' . csrf_token() . '" data-key="' . ($me ? 'u' . (int)$me['id'] : 'guest') . '" data-avatar="' . e(fox_face(32, 'chat-av')) . '">'
        . '<section class="chat-panel" id="chat-panel" role="dialog" aria-label="Chat with Revi" hidden>'
        . '<header class="chat-head">' . fox_face(46, 'chat-head-face') . '<div class="chat-title"><strong>Revi <em>AI</em></strong><small><i></i>' . ($me ? 'Your review coach · Online' : 'REVIO helper · Online') . '</small></div>'
        . '<button type="button" class="chat-icon" data-chat-clear aria-label="Start a new chat" title="New chat">' . icon('edit', 18) . '</button>'
        . '<button type="button" class="chat-icon" data-chat-close aria-label="Close chat" title="Close">' . icon('chevron', 20) . '</button></header>'
        . '<div class="chat-log" aria-live="polite"></div>'
        // Welcome card at the top of every chat (cloned by app.js).
        . '<template id="chat-welcome"><div class="chat-welcome">' . fox_face(76, 'chat-welcome-face') . '<h3>Hi' . ($first !== '' ? ' ' . e($first) : '') . '!</h3><p>' . e($hello) . '</p>'
        . '<div class="chat-chips">' . $chipHtml . '</div></div></template>'
        . '<form class="chat-form"><div class="chat-input"><textarea name="message" rows="1" maxlength="1000" placeholder="Ask Revi anything…" aria-label="Message Revi" enterkeyhint="send"></textarea>'
        . '<button class="chat-send" aria-label="Send">' . icon('arrow-right', 20) . '</button></div></form>'
        . '<p class="chat-note">' . icon('sparkle', 12) . ' Revi is AI and can make mistakes.</p></section>'
        . '<button type="button" class="chat-launch" aria-expanded="false" aria-controls="chat-panel" aria-label="Chat with Revi">'
        . '<span class="chat-tip" aria-hidden="true">Hi! Ask me anything</span>' . fox_face(62) . '<b class="chat-dot"></b></button></div>';
}

/** Input with a leading icon (sign-in style). Password inputs get a show/hide button. */
function field(string $type, string $name, string $label, string $ic, string $value = '', string $attrs = '', string $error = ''): string
{
    return '<label class="field"><span class="sr-only">' . e($label) . '</span><span class="field-box">' . icon($ic, 18)
        . '<input type="' . $type . '" name="' . $name . '" value="' . e($value) . '" placeholder="' . e($label) . '" ' . $attrs . '>'
        . ($type === 'password' ? '<button type="button" class="pw-toggle" aria-label="Show password">' . icon('eye', 18) . '</button>' : '')
        . '</span>' . ($error !== '' ? '<span class="field-error">' . e($error) . '</span>' : '') . '</label>';
}

/** "Continue with Google" is offered only when the Google keys are set (see README). */
function google_on(): bool { return env('GOOGLE_CLIENT_ID') !== '' && env('GOOGLE_CLIENT_SECRET') !== ''; }
/** Google first, then the email form. Empty when Google is off, so the page is only the form. */
function google_first(): string { return google_on() ? google_button() . '<div class="or">or use email</div>' : ''; }
function legal_note(): string { return '<p class="legal-note">By continuing, you agree to the <a href="/terms">Terms</a> and <a href="/privacy">Privacy Policy</a>.</p>'; }
function google_button(string $class = ''): string
{
    if (!google_on()) return '';
    return '<a class="button button-google ' . $class . '" href="/google"><svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true">'
        . '<path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>'
        . '<path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>'
        . '<path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24s.92 7.54 2.56 10.78l7.97-6.19z"/>'
        . '<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>Continue with Google</a>';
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
    $logo = '<img src="' . asset('img/logo.webp') . '" width="220" height="85" alt="' . e($site) . '">';
    // Only anonymous entry pages can move between origins. Session cookies stay on their original host.
    $entry = !$user && http_response_code() === 200
        && in_array($path, ['/', '/features', '/how-it-works', '/about', '/privacy', '/terms', '/login', '/register', '/forgot'], true);
    if ($entry && $_SERVER['REQUEST_METHOD'] === 'HEAD' && $_SERVER['HTTP_HOST'] === 'www.reviocse.tech') {
        header('Access-Control-Allow-Origin: https://revio-brown-nu.vercel.app');
        header('Access-Control-Expose-Headers: X-Revio-Ready');
        header('X-Revio-Ready: 1');
    }
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<?php if ($entry && $_SERVER['REQUEST_METHOD'] === 'GET' && $_SERVER['HTTP_HOST'] === 'revio-brown-nu.vercel.app'): ?>
<script nonce="<?= csp_nonce() ?>"><?php readfile(ROOT . '/assets/prefer-domain.js'); ?></script>
<?php endif; ?>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ? "$title · $site" : $site) ?></title>
<meta name="description" content="An adaptive web-based Civil Service Examination review and self-assessment platform.">
<meta name="theme-color" content="#1f5af0">
<meta name="appbuildersph-verification" content="5vfyh7dqshlklw451gnwi5mtrmfxkxla">
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
<link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
<link rel="preload" href="<?= asset('fonts/nunito-latin-wght-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
<style>@font-face{font-family:Nunito;font-style:normal;font-weight:400 900;font-display:swap;src:url(<?= asset('fonts/nunito-latin-wght-normal.woff2') ?>) format("woff2")}</style>
<link rel="stylesheet" href="<?= asset('app.css') ?>">
</head>
<body class="layout-<?= e($layout) ?>">
<?php if ($layout === 'portal' && $user):
        $isAdmin = $user['role'] === 'admin';
        $nav = portal_nav($user['role']);
        $flat = array_merge(...array_values($nav));
        $badge = [];
        try {
            if ($isAdmin) {
                $n = row("select (select count(*) from feedback where status = 'open') as feedback, (select count(*) from payments where status = 'pending') as payments");
                $badge['/admin/feedback'] = $badge['/admin/reports'] = (int)$n['feedback'];
                $badge['/admin/payments'] = $badge['/admin/users'] = (int)$n['payments'];
            }
            else $badge['/notifications'] = $badge['/profile'] = count(array_filter(cached('announcements', 120, fn() => rows('select title, body, created_at from announcements where is_published order by created_at desc limit 10')), fn($a) => strtotime($a['created_at']) > max(time() - 7 * 86400, (int)($_COOKIE['revio_notif_seen'] ?? 0))));
        } catch (Throwable) {}
        $owner = nav_owner($path);
        $bell = $isAdmin ? '/admin/feedback' : '/notifications';
        $initials = initials($user['full_name']);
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
    <?php if (!$isAdmin): ?><button type="button" class="icon-button chat-top" data-chat-open aria-label="Chat with Revi"><?= fox_face(36) ?></button><?php endif; ?>
    <a class="icon-button bell" href="<?= $bell ?>" aria-label="Notifications"><?= icon('bell', 22) ?><?= !empty($badge[$bell]) ? '<b class="dot-badge">' . $badge[$bell] . '</b>' : '' ?></a>
    <a class="icon-button help-link" href="<?= $isAdmin ? '/admin/settings' : '/feedback' ?>" aria-label="Help"><?= icon('help', 22) ?></a>
    <details class="menu">
      <summary class="user-pill"><span class="avatar"><?= e($initials) ?></span><span class="user-name"><strong><?= e($user['full_name']) ?></strong><small><?= $isAdmin ? 'Administrator' : e(LEVELS[$user['level']] ?? 'Examinee') ?></small></span><?= icon('chevron', 18) ?></summary>
      <div class="menu-panel">
        <?php if (!$isAdmin): ?><a href="/profile"><?= icon('user', 18) ?>My Account</a><a href="/achievements"><?= icon('award', 18) ?>Badges</a><a href="/notifications"><?= icon('bell', 18) ?>Notifications</a><a href="/feedback"><?= icon('flag', 18) ?>Feedback</a><?php else: ?><a href="/admin/account"><?= icon('user', 18) ?>My account</a><a href="/admin/settings"><?= icon('settings', 18) ?>System</a><a href="/admin/feedback"><?= icon('flag', 18) ?>Feedback</a><?php endif; ?>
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
      <a href="<?= $href ?>" class="sheet-item <?= $path === $href ? 'on' : '' ?>"><?= tone_tile($ic, $tones[$i++ % 6], 22) ?><span><?= e($label) ?></span><?= !empty($badge[$href]) && !isset(subnav_groups()[$href]) ? '<b class="count">' . $badge[$href] . '</b>' : '' ?></a>
    <?php endforeach; ?>
  </div>
  <form method="post" action="/logout" data-confirm="Log out of REVIO?"><?= csrf_field() ?><button class="button button-secondary button-block sheet-logout"><?= icon('logout', 18) ?>Log out</button></form>
</section>
<?= $isAdmin ? '' : chat_widget($user) ?>
<?php elseif ($layout === 'focus'): ?>
<header class="focusbar"><a class="appbar-logo" href="/exams"><?= $logo ?></a><a class="button button-secondary button-small" href="/exams"><?= icon('back', 18) ?>Exit</a></header>
<main class="focus"><?= $content ?></main>
<?php elseif ($layout === 'auth'): ?>
<?= site_nav($path, 'light') ?>
<main class="auth">
  <?= hero_art() ?>
  <div class="auth-card">
    <a class="auth-logo" href="/"><?= $logo ?></a>
    <?php if ($flash && $flash[0] === 'error'): ?><div class="errors" role="alert"><?= e($flash[1]) ?></div><?php $flash = null; endif;   // stays on screen: a toast is easy to miss here ?>
    <?= $content ?>
  </div>
</main>
<?php else: ?>
<?= site_nav($path, 'light') ?>
<main class="public"><?= $content ?></main>
<footer class="public-foot"><?= flag_waves('flag-waves foot-waves', false, true) ?><div class="foot-inner"><img src="<?= asset('img/logo.webp') ?>" width="160" height="62" alt="REVIO"><p>An Adaptive Web-Based Civil Service Examination Review and Self-Assessment Platform</p><nav class="foot-links"><a href="/">Home</a><a href="/features">Features</a><a href="/how-it-works">How It Works</a><a href="/about">About</a><a href="/login">Login</a><a href="/register">Create Account</a><a href="/privacy">Privacy</a><a href="/terms">Terms</a></nav><small>© <?= date('Y') ?> <?= e($site) ?></small></div></footer>
<nav class="tabbar" aria-label="Quick">
  <?php foreach (['/' => ['Home', 'home'], '/features' => ['Features', 'grid'], '/how-it-works' => ['Steps', 'target'], '/about' => ['About', 'help'], '/register' => ['Sign up', 'users']] as $href => [$label, $ic]): ?>
    <a href="<?= $href ?>"<?= $href === $path ? ' class="active" aria-current="page"' : '' ?>><?= tab_icon($ic) ?><span><?= $label ?></span></a>
  <?php endforeach; ?>
</nav>
<?= chat_widget($user) ?>
<?php endif; ?>
<?php if ($flash): ?>
<div class="toast toast-<?= e($flash[0]) ?>" role="status"><?= icon($flash[0] === 'error' ? 'alert' : 'check') ?><span><?= e($flash[1]) ?></span><button class="toast-close" aria-label="Close">×</button></div>
<?php endif; ?>
<dialog id="confirm-dialog" class="confirm"><p></p><div class="actions"><button class="button button-secondary" value="cancel">Cancel</button><button class="button button-danger" value="ok">Confirm</button></div></dialog>
<script src="<?= asset('app.js') ?>" defer></script>
</body>
</html>
<?php
}
