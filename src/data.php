<?php
// Database queries shared by pages: mastery, question selection, attempts, achievements, notifications.
declare(strict_types=1);

// Tables in foreign-key order. Used by Admin > Backup and scripts/restore.php.
const BACKUP_TABLES = ['users', 'payments', 'categories', 'topics', 'questions', 'materials', 'exam_configs', 'settings',
    'attempts', 'answers', 'bookmarks', 'feedback', 'announcements', 'achievements', 'user_achievements',
    'mascot_messages', 'audit_logs'];

// The abstract reasoning test. Its category belongs to no exam level, so its questions stay out of mock exams, mastery, and readiness.
const LOGIC_CATEGORY = 'Abstract Reasoning';
const LOGIC_ITEMS = 100;
// Special exams: attempt kind => the category (logic) or topic (the others) its questions come from.
const SPECIAL = ['logic' => LOGIC_CATEGORY, 'charts' => 'Data Interpretation', 'assumptions' => 'Assumptions and Conclusions'];

function level_column(string $level): string
{
    return $level === 'subprofessional' ? 'c.for_subprofessional' : 'c.for_professional';
}

function level_categories(string $level): array
{
    return cached("cats-$level", 300, fn() => rows('select c.* from categories c where ' . level_column($level) . ' order by c.sort_order, c.name'));
}

function rules(): array
{
    return [
        'weak' => setting_int('weak_threshold', 60),
        'strong' => setting_int('strong_threshold', 80),
    ];
}

/** Accuracy per topic over the user's newest N answers in that topic (N = mastery_window). */
function topic_mastery(int $userId, string $level): array
{
    $rows = rows('select t.id, t.name, c.id as category_id, c.name as category,
            count(x.is_correct) as answered, round(avg(x.is_correct::int) * 100, 1) as pct
        from topics t
        join categories c on c.id = t.category_id
        left join lateral (
            select a.is_correct from answers a join questions q on q.id = a.question_id
            where a.user_id = :u and q.topic_id = t.id
            order by a.answered_at desc, a.id desc limit :n
        ) x on true
        where ' . level_column($level) . '
        group by t.id, t.name, c.id, c.name, c.sort_order
        order by c.sort_order, c.name, t.name', ['u' => $userId, 'n' => setting_int('mastery_window', 20)]);
    foreach ($rows as &$r) {
        $r['answered'] = (int)$r['answered'];
        $r['pct'] = $r['pct'] === null ? null : (float)$r['pct'];
    }
    return $rows;
}

function readiness_for(array $user, ?array $mocks = null): array
{
    $mocks = array_map('floatval', $mocks ?? array_column(rows("select percent from attempts where user_id = ? and kind = 'mock'
        and submitted_at is not null order by submitted_at desc limit 10", [$user['id']]), 'percent'));
    $subjects = category_rollup(topic_mastery((int)$user['id'], (string)$user['level']));
    return readiness($mocks, array_column($subjects, 'pct', 'name'), [
        'ready' => setting_int('ready_mock_avg', 80),
        'almost' => setting_int('almost_mock_avg', 70),
        'min_mocks' => setting_int('min_mocks', 2),
        'max_sd' => setting_int('max_score_sd', 10),
        'min_category' => setting_int('min_category', 70),
    ]) + ['subjects' => $subjects];
}

// ---------- Question selection ----------

/** Both mixed and subject practice always respect the examinee's examination level. */
function practice_filter(string $level, int $categoryId, int $topicId, string $difficulty): array
{
    if ($categoryId < 0 || $topicId < 0) {
        throw new InvalidArgumentException('Choose a valid category and topic for practice.');
    }
    $where = level_column($level);
    $params = [];
    if ($categoryId > 0) { $where .= ' and c.id = :cat'; $params['cat'] = $categoryId; }
    if ($topicId > 0) { $where .= ' and t.id = :topic'; $params['topic'] = $topicId; }
    if (in_array($difficulty, ['easy', 'moderate', 'difficult'], true)) {
        $where .= ' and q.difficulty = :diff';
        $params['diff'] = $difficulty;
    }
    return [$where, $params];
}

/** Random active question ids matching $where (columns: q = questions, t = topics, c = categories). */
function pick(string $where, array $params, int $limit, array $exclude = [], string $order = 'random()'): array
{
    if ($limit <= 0) return [];
    // Among equally ranked questions, ones this examinee has not answered recently come first.
    $order = preg_replace('/random\(\)$/', 'q.id = any(:seen::bigint[]), random()', $order);
    $sql = "select q.id from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
        where q.is_active and $where and not (q.id = any(:ex::bigint[])) order by $order limit :lim";
    $params += ['ex' => pg_array($exclude), 'lim' => $limit];
    if (str_contains($order, ':seen')) $params['seen'] = pg_array(recent_question_ids());
    return array_map('intval', array_column(rows($sql, $params), 'id'));
}

/** The signed-in examinee's last 3,000 answered questions (empty outside a request). */
function recent_question_ids(): array
{
    static $ids;
    if ($ids === null) {
        $user = current_user();
        $ids = $user ? array_map('intval', array_column(rows('select question_id from answers where user_id = ? order by answered_at desc limit 3000', [$user['id']]), 'question_id')) : [];
    }
    return $ids;
}

function exam_config(string $kind, string $level): array
{
    return cached("cfg-$kind-$level", 300, fn() => row('select * from exam_configs where kind = ? and level = ?', [$kind, $level]))
        ?? ['question_count' => 20, 'time_limit_minutes' => null, 'passing_score' => 80];
}

/** Diagnostic and mock: count spread evenly over the level's categories. Diagnostic prefers flagged questions. */
function pick_by_category(string $level, int $count, bool $diagnostic): array
{
    $ids = [];
    $cats = array_column(level_categories($level), 'id');
    foreach (spread($cats, $count) as $catId => $n) {
        $order = $diagnostic ? 'q.in_diagnostic desc, random()' : 'random()';
        $ids = array_merge($ids, pick('c.id = :cat', ['cat' => $catId], $n, $ids, $order));
    }
    return $ids;
}

/** SQL condition for the questions of a special exam. The chart exam uses only questions with a drawn chart. */
function special_filter(string $kind, string $level): string
{
    return match ($kind) {
        'logic' => 'c.name = :name',
        'charts' => level_column($level) . ' and t.name = :name and q.figure is not null',
        'assumptions' => level_column($level) . ' and t.name = :name',
    };
}

/** Special exam: random questions, spread evenly over the question types and difficulties; ones this examinee has not answered recently come first. The abstract reasoning test runs from easy to difficult. */
function pick_special(string $kind, string $level, int $n, int $topicId = 0, string $difficulty = ''): array
{
    $picked = rows('select id, difficulty from (
            select id, difficulty, row_number() over (partition by topic_id order by seen, k, random()) as turn from (
            select q.id, q.topic_id, q.difficulty, q.id = any(:seen::bigint[]) as seen,
                row_number() over (partition by q.topic_id, q.difficulty order by q.id = any(:seen::bigint[]), random()) as k
            from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
            where q.is_active and ' . special_filter($kind, $level) . " and :topic::bigint in (0, t.id) and :diff::text in ('', q.difficulty)
        ) y) x order by turn, random() limit :lim", ['seen' => pg_array(recent_question_ids()), 'name' => SPECIAL[$kind], 'topic' => $topicId, 'diff' => $difficulty, 'lim' => $n]);
    shuffle($picked);
    if ($kind === 'logic') usort($picked, fn($a, $b) => array_search($a['difficulty'], ['easy', 'moderate', 'difficult']) <=> array_search($b['difficulty'], ['easy', 'moderate', 'difficult']));
    return array_map('intval', array_column($picked, 'id'));
}

/**
 * Adaptive set: previous mistakes first (adaptive_mistake_share %), then questions allocated to topics
 * by mastery (weak topics get adaptive_weak_share %), at a difficulty matched to each topic's mastery.
 * Tops up from any topic in the level when a topic runs out of questions.
 */
function pick_adaptive(array $user): array
{
    $n = setting_int('adaptive_size', 20);
    $r = rules();
    $ids = array_slice(wrong_question_ids((int)$user['id'], 200), 0, (int)round($n * setting_int('adaptive_mistake_share', 20) / 100));
    $topics = topic_mastery((int)$user['id'], (string)$user['level']);
    $pct = array_column($topics, 'pct', 'id');
    foreach (allocate($pct, $n - count($ids), setting_int('adaptive_weak_share', 70), $r['weak']) as $topicId => $k) {
        $diff = adaptive_difficulty($pct[$topicId], $r['weak'], $r['strong']);
        $ids = array_merge($ids, pick('t.id = :t', ['t' => $topicId, 'd' => $diff], $k, $ids, '(q.difficulty = :d) desc, random()'));
    }
    $ids = array_merge($ids, pick(level_column((string)$user['level']), [], $n - count($ids), $ids));
    shuffle($ids);
    return $ids;
}

/** Questions whose latest answer by this user is wrong (or blank), newest first. */
function wrong_question_ids(int $userId, int $limit): array
{
    return array_map('intval', array_column(rows('select question_id from (
            select distinct on (a.question_id) a.question_id, a.is_correct, a.answered_at
            from answers a join questions q on q.id = a.question_id
            where a.user_id = ? and q.is_active
            order by a.question_id, a.answered_at desc, a.id desc
        ) latest where not is_correct order by answered_at desc limit ?', [$userId, $limit]), 'question_id'));
}

// ---------- Attempts ----------

function create_attempt(array $user, string $kind, array $ids, ?int $minutes = null, ?int $categoryId = null): int
{
    return (int)val('insert into attempts (user_id, kind, level, category_id, question_ids, time_limit_minutes)
        values (?, ?, ?, ?, ?::bigint[], ?) returning id',
        [$user['id'], $kind, $user['level'], $categoryId, pg_array($ids), $minutes]);
}

/** Questions of an attempt in served order, with topic and category names. */
function attempt_questions(array $attempt): array
{
    $ids = pg_ids($attempt['question_ids']);
    $byId = [];
    foreach (rows('select q.*, t.name as topic, c.name as category, c.id as category_id
            from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
            where q.id = any(?::bigint[])', [pg_array($ids)]) as $q) {
        $byId[$q['id']] = $q;
    }
    return array_values(array_filter(array_map(fn($id) => $byId[$id] ?? null, $ids)));
}

/**
 * Scores an attempt and marks it submitted in one statement, so a lost connection saves all of it or nothing,
 * also in HTTPS mode. Safe to repeat: a finished attempt stays as it is.
 */
function submit_attempt(array $attempt, array $choices): void
{
    $picked = [];
    foreach ($choices as $qid => $c) {
        if (ctype_digit((string)$qid) && in_array($c, CHOICES, true)) $picked[(string)$qid] = $c;
    }
    // "for update" makes a double submit wait and then find the attempt finished.
    // "on conflict" repairs attempts whose answers were saved without a score (before this was one statement).
    q("with unfinished as (
            select id, user_id, question_ids from attempts where id = :id and submitted_at is null for update
        ), saved as (
            insert into answers (attempt_id, user_id, question_id, chosen, is_correct)
            select a.id, a.user_id, q.id, p.value, coalesce(p.value = q.correct_choice, false)
            from unfinished a
            cross join unnest(a.question_ids) as served(id)
            join questions q on q.id = served.id
            left join json_each_text(:picked::json) p on p.key::bigint = q.id
            on conflict (attempt_id, question_id) do update set chosen = excluded.chosen, is_correct = excluded.is_correct, answered_at = now()
            returning is_correct
        ), s as (
            select count(*) as total, count(*) filter (where is_correct) as score from saved
        )
        update attempts set submitted_at = now(), score = s.score, total = s.total, percent = round(100.0 * s.score / s.total, 2)
        from s where attempts.id = :id and s.total > 0", ['picked' => json_encode((object)$picked), 'id' => $attempt['id']]);
}

/** SQL for the numbers behind every badge, as one JSON value for the examinee :u. The streak is added in PHP. See badge_progress(). */
const BADGE_STATS = "((select json_build_object('attempts', count(*), 'mocks', count(*) filter (where kind = 'mock'), 'diagnostic', count(*) filter (where kind = 'diagnostic'),
        'mock_score', coalesce(max(percent) filter (where kind = 'mock'), 0), 'perfect', count(*) filter (where percent = 100 and total >= 10))
        from attempts where user_id = :u and submitted_at is not null)::jsonb
    || (select jsonb_build_object('correct', count(*) filter (where ever), 'fixed', count(*) filter (where latest and missed)) from (
        select bool_or(is_correct) as ever, bool_or(not is_correct) as missed, (array_agg(is_correct order by answered_at desc, id desc))[1] as latest
        from answers where user_id = :u group by question_id) seen)
    || (select jsonb_build_object('subjects', coalesce(jsonb_object_agg(name, jsonb_build_array(ok, n, pct, is_category)), '{}')) from (
        select name, is_category, count(distinct question_id) filter (where is_correct) as ok, count(*) as n, avg(is_correct::int) filter (where k <= 100) * 100 as pct from (
            select v.name, v.is_category, a.question_id, a.is_correct, row_number() over (partition by v.name order by a.answered_at desc, a.id desc) as k
            from answers a join questions q on q.id = a.question_id join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
            cross join lateral (values (c.name, true), (t.name, false)) v(name, is_category) where a.user_id = :u) newest
        group by name, is_category) subjects))";

/** Saves the open badges an examinee now qualifies for and returns them. */
function award_badges(int $userId, array $open, array $stats): array
{
    $new = earned_achievements($open, $stats);
    if ($new) {
        q('insert into user_achievements (user_id, achievement_id) values ' . implode(',', array_fill(0, count($new), '(?, ?)')) . ' on conflict do nothing',
            array_merge(...array_map(fn($a) => [$userId, $a['id']], $new)));
    }
    return $new;
}

/** After any finished attempt: update the streak and read the badge numbers in one statement, then save new badges. */
function after_activity(array $user): array
{
    $today = date('Y-m-d');
    $streak = next_streak($user['last_active_date'], $today, (int)$user['streak_days']);
    $d = row('update users set streak_days = :s, last_active_date = :today where id = :u returning ' . BADGE_STATS . " as stats,
        (select coalesce(json_agg(a order by a.id), '[]') from achievements a where a.is_active and not exists (
            select 1 from user_achievements ua where ua.achievement_id = a.id and ua.user_id = :u)) as open",
        ['s' => $streak, 'today' => $today, 'u' => $user['id']]);
    return array_column(award_badges((int)$user['id'], jsonv($d['open']), jsonv($d['stats']) + ['streak' => $streak]), 'name');
}

/** New questions for a reset exam (same kind, size, and practice choices); falls back to the same questions in a new order. */
function reshuffled_ids(array $attempt, array $user): array
{
    $old = pg_ids($attempt['question_ids']);
    $n = count($old);
    if ($attempt['kind'] === 'practice' || isset(SPECIAL[$attempt['kind']])) {
        // The attempt stores only the category. A topic or difficulty shared by all its questions is the one that was chosen.
        $same = row('select case when count(distinct topic_id) = 1 then min(topic_id) end as topic,
            case when count(distinct difficulty) = 1 then min(difficulty) end as difficulty from questions where id = any(?::bigint[])', [pg_array($old)]);
        if ($attempt['kind'] === 'practice') [$where, $params] = practice_filter($attempt['level'], (int)$attempt['category_id'], (int)$same['topic'], (string)$same['difficulty']);
    }
    $new = match ($attempt['kind']) {
        'diagnostic', 'mock' => pick_by_category($attempt['level'], $n, $attempt['kind'] === 'diagnostic'),
        'adaptive' => pick_adaptive($user),
        'practice' => pick($where, $params, $n),
        'logic', 'charts', 'assumptions' => pick_special($attempt['kind'], $attempt['level'], $n, (int)$same['topic'], (string)$same['difficulty']),
        default => [],
    };
    if (count($new) < $n) $new = $old;
    shuffle($new);
    return $new;
}

function has_diagnostic(int $userId): bool
{
    return (bool)val("select 1 from attempts where user_id = ? and kind = 'diagnostic' and submitted_at is not null limit 1", [$userId]);
}

// ---------- Reports (shared by Admin > Reports and CSV export) ----------

/** Returns [headers, rows] for a report. Dates are Y-m-d in Manila time; $to is inclusive. */
function report_data(string $type, string $from, string $to): array
{
    $in = fn(string $col) => "$col >= (:from::date::timestamp at time zone 'Asia/Manila') and $col < ((:to::date + 1)::timestamp at time zone 'Asia/Manila')";
    $range = ['from' => $from, 'to' => $to];
    return match ($type) {
        'users' => [['Name', 'Email', 'Level', 'Joined', 'Active', 'Streak', 'Finished sets'], rows("select u.full_name, u.email, coalesce(u.level, '') as level,
            to_char(u.created_at at time zone 'Asia/Manila', 'YYYY-MM-DD') as joined, case when u.is_active then 'yes' else 'no' end as active,
            case when u.last_active_date >= (now() at time zone 'Asia/Manila')::date - 1 then u.streak_days else 0 end as streak_days,
            (select count(*) from attempts a where a.user_id = u.id and a.submitted_at is not null) as sets
            from users u where u.role = 'examinee' order by u.full_name")],
        'attempts' => [['Date', 'Examinee', 'Email', 'Type', 'Level', 'Score', 'Items', 'Percent'], rows("select
            to_char(a.submitted_at at time zone 'Asia/Manila', 'YYYY-MM-DD HH24:MI') as date, u.full_name, u.email, a.kind, a.level, a.score, a.total, a.percent
            from attempts a join users u on u.id = a.user_id where a.submitted_at is not null and {$in('a.submitted_at')} order by a.submitted_at desc", $range)],
        'kinds' => [['Type', 'Sets', 'Average %', 'At or above 80%'], rows("select kind, count(*) as sets, round(avg(percent), 1) as average, count(*) filter (where percent >= 80) as passed
            from attempts where submitted_at is not null and {$in('submitted_at')} group by kind order by kind", $range)],
        'categories' => [['Category', 'Answers', 'Accuracy %'], rows("select c.name, count(*) as answers, round(avg(a.is_correct::int) * 100, 1) as accuracy
            from answers a join questions q on q.id = a.question_id join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
            where {$in('a.answered_at')} group by c.id, c.name, c.sort_order order by c.sort_order", $range)],
        'questions' => [['ID', 'Category', 'Topic', 'Difficulty', 'Answers', 'Accuracy %', 'Question'], rows("select q.id, c.name as category, t.name as topic, q.difficulty, count(*) as answers,
            round(avg(a.is_correct::int) * 100, 1) as accuracy, q.stem
            from answers a join questions q on q.id = a.question_id join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
            where {$in('a.answered_at')} group by q.id, c.name, t.name having count(*) >= 3 order by accuracy, count(*) desc limit 200", $range)],
        default => throw new InvalidArgumentException('Unknown report.'),
    };
}

// ---------- Email (PHPMailer over SMTP) and 6-digit codes ----------

function send_mail(string $to, string $name, string $subject, string $html, string $text): void
{
    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) throw new RuntimeException('PHPMailer is not installed. Run: composer install');
    if (env('SMTP_USER') === '' || env('SMTP_PASS') === '') throw new RuntimeException('Email is not set up (SMTP_USER, SMTP_PASS).');
    $m = new \PHPMailer\PHPMailer\PHPMailer(true);
    $m->isSMTP();
    $m->Host = env('SMTP_HOST', 'smtp.gmail.com');
    $m->Port = (int)env('SMTP_PORT', '587');
    $m->SMTPAuth = true;
    $m->Username = env('SMTP_USER');
    $m->Password = env('SMTP_PASS');
    $m->SMTPSecure = $m->Port === 465 ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $m->Timeout = 20;
    $m->CharSet = 'UTF-8';
    $m->setFrom(env('SMTP_USER'), env('SMTP_FROM_NAME', 'REVIO'));
    $m->addAddress($to, $name);
    $m->addEmbeddedImage(ROOT . '/assets/img/email-logo.png', 'revio-logo', 'revio.png');   // 3 KB, keeps the email small on slow uploads
    $m->isHTML(true);
    $m->Subject = $subject;
    $m->Body = $html;
    $m->AltBody = $text;
    $m->send();
}

/** Branded HTML email with a large 6-digit code. Inline styles only, for email clients. */
function code_email(string $name, string $code, string $purpose): string
{
    [$title, $line] = [
        'reset' => ['Reset your password', 'Use this code to set a new password for your REVIO account.'],
        'verify' => ['Verify your email', 'Welcome to REVIO! Enter this code to activate your account and start reviewing.'],
        'admin' => ['Admin sign-in', 'Someone entered your admin password. If it was you, enter this code to finish signing in. If not, change your password now.'],
    ][$purpose];
    $digits = implode('', array_map(fn($d) => '<td style="width:44px;height:56px;border-radius:12px;background:#ebf1ff;border:2px solid #d4e0ff;color:#0d1f5c;font:900 30px Arial,sans-serif;text-align:center">' . $d . '</td><td style="width:8px"></td>', str_split($code)));
    return '<!doctype html><html><body style="margin:0;background:#f3f7fe;font-family:Arial,sans-serif">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f7fe;padding:32px 12px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:24px;overflow:hidden;border:1px solid #e3e9f6">'
        . '<tr><td style="background:#1f5af0;padding:24px;text-align:center"><img src="cid:revio-logo" width="72" height="72" alt="REVIO" style="border-radius:16px"><div style="color:#ffffff;font:900 22px Arial,sans-serif;margin-top:8px;letter-spacing:2px">REVIO</div></td></tr>'
        . '<tr><td style="padding:32px 32px 8px;text-align:center"><h1 style="margin:0;color:#0d1f5c;font:800 24px Arial,sans-serif">' . $title . '</h1>'
        . '<p style="margin:12px 0 24px;color:#43507a;font:15px/1.6 Arial,sans-serif">Hi ' . e($name) . ', ' . $line . '</p>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" align="center"><tr>' . $digits . '</tr></table>'
        . '<p style="margin:24px 0 0;color:#7a86a8;font:13px/1.6 Arial,sans-serif">This code expires in 10 minutes. If you did not request it, you can ignore this email.</p></td></tr>'
        . '<tr><td style="padding:24px;text-align:center;color:#7a86a8;font:12px Arial,sans-serif;border-top:1px solid #e3e9f6;margin-top:24px">REVIO · Adaptive Civil Service Examination Review</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/**
 * Creates and emails a fresh 6-digit code. Returns 'sent', 'cooldown' (asked again within 60 s), 'limit' (too many codes), or 'failed'.
 * Only an HMAC of the code is stored; it expires in 10 minutes and allows 5 tries.
 */
function send_code(array $user, string $purpose): string
{
    if (val("select 1 from email_codes where user_id = ? and purpose = ? and created_at > now() - interval '60 seconds'", [$user['id'], $purpose])) return 'cooldown';
    // 5 codes an hour per account slows down guessing (5 tries each). Admin codes need the password first, so 20 is safe there.
    // 100 a day per network protects the mailbox's daily sending limit.
    if (!within_limit("code:$purpose:{$user['id']}", $purpose === 'admin' ? 20 : 5, '1 hour') || !within_limit('mail:ip:' . client_ip(), 100, '1 day')) return 'limit';
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    q('delete from email_codes where user_id = ? and purpose = ?', [$user['id'], $purpose]);
    q("insert into email_codes (user_id, purpose, code_hash, expires_at) values (?, ?, ?, now() + interval '10 minutes')", [$user['id'], $purpose, sign("code:$purpose:$code")]);
    $subject = 'Your REVIO ' . ['reset' => 'password reset', 'verify' => 'verification', 'admin' => 'admin sign-in'][$purpose] . " code: $code";
    // Gmail sometimes drops the first connection on a cold or slow network, so try twice.
    for ($try = 1; $try <= 2; $try++) {
        try {
            send_mail($user['email'], $user['full_name'], $subject, code_email($user['full_name'], $code, $purpose), "Your REVIO code is $code. It expires in 10 minutes.");
            return 'sent';
        } catch (Throwable $e) {
            error_log("Email attempt $try failed: " . $e->getMessage());
            if (stripos($e->getMessage(), 'authenticate') !== false) break;   // wrong SMTP password: retrying will not help
            if ($try === 1) sleep(1);
        }
    }
    if (env('APP_DEBUG') === '1') {
        // Local testing without email: keep the code and show it.
        flash("Email failed (debug): {$e->getMessage()} Code: $code", 'error');
        return 'failed';
    }
    // Remove the unsent code so "Resend code" works right away instead of hitting the 60-second cooldown.
    q('delete from email_codes where user_id = ? and purpose = ?', [$user['id'], $purpose]);
    return 'failed';
}

/** Checks a code. Returns 'ok', 'wrong', 'expired', or 'locked'. A correct code is used up. */
function check_code(int $userId, string $purpose, string $code): string
{
    // The try is counted in the same statement that checks the limit, so parallel guesses cannot get extra tries.
    $row = row('update email_codes set attempts = attempts + 1 where attempts < 5 and expires_at > now()
        and id = (select id from email_codes where user_id = ? and purpose = ? order by created_at desc limit 1) returning code_hash', [$userId, $purpose]);
    if (!$row) return val('select 1 from email_codes where user_id = ? and purpose = ? and expires_at > now()', [$userId, $purpose]) ? 'locked' : 'expired';
    if (!preg_match('/^\d{6}$/', $code) || !hash_equals($row['code_hash'], sign("code:$purpose:$code"))) return 'wrong';
    q('delete from email_codes where user_id = ? and purpose = ?', [$userId, $purpose]);
    return 'ok';
}

/** Saves a new password from the account forms. Returns field errors; [] means changed, and other devices are signed out. */
function change_password(array $user): array
{
    if (!within_limit("password:{$user['id']}", 10, '1 hour')) return ['current_password' => 'Too many tries. Please try again in an hour.'];
    $errors = [];
    $new = (string)($_POST['new_password'] ?? '');
    if (!password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash'])) $errors['current_password'] = 'Current password is wrong.';
    if (strlen($new) < 8 || strlen($new) > 72) $errors['new_password'] = 'Use 8 to 72 characters.';
    if ($new !== ($_POST['new_password_confirm'] ?? '')) $errors['new_password_confirm'] = 'Passwords do not match.';
    // Bumping session_version signs out every other device.
    if (!$errors) login_user(row('update users set password_hash = ?, session_version = session_version + 1 where id = ? returning *', [password_hash($new, PASSWORD_DEFAULT), $user['id']]));
    return $errors;
}

// ---------- Location ----------

/** province => [city => [latitude, longitude]] (built by scripts/build-places.py). */
function ph_places(): array
{
    return json_decode((string)file_get_contents(ROOT . '/assets/ph-places.json'), true, 512, JSON_THROW_ON_ERROR);
}

// ---------- Payment (GCash or Maya, checked by an admin). Off until Admin > System > Payment setup turns it on ----------

function payment_on(): bool { return setting('payment_on', '0') === '1'; }

/** Accounts to pay to: method => [label, account name, number, QR image URL]. Only the ones an admin filled in. */
function payment_methods(): array
{
    $all = [];
    foreach (['gcash' => 'GCash', 'maya' => 'Maya'] as $k => $label) $all[$k] = [$label, setting("{$k}_name"), setting("{$k}_number"), setting("{$k}_qr")];
    return array_filter($all, fn($m) => $m[2] !== '' || $m[3] !== '');
}

function price_note(): string
{
    if (!payment_on()) return "It's free.";
    $free = setting_int('payment_free_days', 0);
    return ($free ? "$free free day" . ($free === 1 ? '' : 's') . ', then ' : '') . '₱' . setting('payment_price') . ' for ' . setting('payment_days') . ' days.';
}

/** When the examinee's free days or paid days end, whichever is later (Unix time). */
function access_until(array $user): int
{
    return max(strtotime($user['created_at']) + 86400 * setting_int('payment_free_days', 0), strtotime($user['paid_until'] ?? '') ?: 0);
}

function has_access(array $user): bool { return !payment_on() || access_until($user) > time(); }

/** [text, tone] for the access pill shown to admins and on the payment page. */
function access_label(array $user): array
{
    $until = access_until($user);
    if ($until <= time()) return ['Access ended', 'red'];
    $paid = $until === (strtotime($user['paid_until'] ?? '') ?: 0);
    return [($paid ? 'Paid' : 'Free') . ' until ' . date('M j, Y', $until), $paid ? 'green' : 'blue'];
}

/** Approves or rejects a waiting payment. One statement, so a double click or two admins cannot add the days twice. */
function review_payment(int $id, string $status, string $note, int $adminId): void
{
    q("with p as (
            update payments set status = :status, note = :note, reviewed_at = now(), reviewed_by = :admin
            where id = :id and status = 'pending' returning user_id, days, status
        )
        update users u set paid_until = greatest(u.paid_until, now()) + p.days * interval '1 day'
        from p where u.id = p.user_id and p.status = 'approved'", ['status' => $status, 'note' => $note ?: null, 'admin' => $adminId, 'id' => $id]);
}

// ---------- File storage ----------

/** Upload a review-material file (or, with $imageOnly, a picture) to Supabase Storage and return its public URL. */
function storage_upload(array $file, bool $imageOnly = false): string
{
    $allowed = ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    if ($file['size'] > 4 * 1024 * 1024) throw new RuntimeException('File is larger than 4 MB.');  // Vercel body limit is 4.5 MB
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || ($imageOnly && $mime === 'application/pdf')) throw new RuntimeException('Only ' . ($imageOnly ? '' : 'PDF, ') . 'PNG, JPG, or WEBP files are allowed.');
    $base = rtrim(env('SUPABASE_URL'), '/');
    $key = env('SUPABASE_SERVICE_KEY');
    $bucket = env('SUPABASE_BUCKET', 'materials');
    if ($base === '' || $key === '') throw new RuntimeException('File storage is not set up (SUPABASE_URL, SUPABASE_SERVICE_KEY).');
    $name = date('Y/m/') . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $ch = curl_init("$base/storage/v1/object/$bucket/$name");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => file_get_contents($file['tmp_name']),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $key", "apikey: $key", "Content-Type: $mime"],
    ]);
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($code !== 200) throw new RuntimeException("Upload to storage failed (HTTP $code).");
    return "$base/storage/v1/object/public/$bucket/$name";
}

// ---------- Engagement ----------

function mascot(string $context): string
{
    $all = cached('mascot', 300, fn() => rows('select context, message from mascot_messages where is_active'));
    $pick = array_column(array_filter($all, fn($m) => $m['context'] === $context), 'message')
        ?: array_column(array_filter($all, fn($m) => $m['context'] === 'tip'), 'message');
    return $pick ? $pick[array_rand($pick)] : 'Small steps every day add up. Let us review!';
}

/** Reminders built from the user's state, then published announcements. Each item: [tone, icon, text, link]. */
function notifications(array $user, ?bool $hasDiag = null): array
{
    $items = [];
    if (!($hasDiag ?? has_diagnostic((int)$user['id']))) $items[] = ['amber', 'target', 'Take the diagnostic test to unlock your study plan.', '/exams'];
    if ($user['exam_date']) {
        $days = (int)(new DateTimeImmutable(date('Y-m-d')))->diff(new DateTimeImmutable($user['exam_date']))->format('%r%a');
        if ($days >= 0) $items[] = [$days <= 7 ? 'red' : 'blue', 'calendar', $days === 0 ? 'Your exam is today. Good luck!' : "Your exam is in $days day" . ($days === 1 ? '' : 's') . '.', '/study-plan'];
    } else {
        $items[] = ['blue', 'calendar', 'Set your exam date to get a day-by-day plan.', '/profile'];
    }
    if ($user['last_active_date'] === date('Y-m-d', strtotime('-1 day'))) {
        $items[] = ['amber', 'flame', "Keep your {$user['streak_days']}-day streak. Practice today.", '/exams'];
    }
    foreach (cached('announcements', 120, fn() => rows('select title, body, created_at from announcements where is_published order by created_at desc limit 10')) as $a) {
        $items[] = ['violet', 'megaphone', $a['title'], null, $a['created_at'], $a['body']];
    }
    return $items;
}
