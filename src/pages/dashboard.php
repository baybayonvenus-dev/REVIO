<?php
// Examinee dashboard: welcome, quick actions, subjects, readiness, progress, activity, notifications, level. Phones show it as an app home screen.
$title = 'Dashboard';
$uid = (int)$user['id'];
$r = rules();
// One round trip for everything the dashboard lists (matters on slow networks and in HTTPS mode).
$d = row("select
    (select coalesce(json_agg(x), '[]') from (select a.id, a.kind, a.percent, a.submitted_at, c.name as category from attempts a
        left join categories c on c.id = a.category_id where a.user_id = :u and a.submitted_at is not null order by a.submitted_at desc limit 4) x) as recent,
    (select coalesce(json_object_agg(kind, avg), '{}') from (select kind, round(avg(percent)) as avg from attempts
        where user_id = :u and submitted_at is not null group by kind) k) as by_kind,
    (select coalesce(json_agg(percent), '[]') from (select percent from attempts where user_id = :u and kind = 'mock'
        and submitted_at is not null order by submitted_at desc limit 10) m) as mocks,
    (select coalesce(round(avg(is_correct::int) * 100), 0) from answers where user_id = :u) as overall,
    exists(select 1 from attempts where user_id = :u and kind = 'diagnostic' and submitted_at is not null) as has_diag", ['u' => $uid]);
$recent = jsonv($d['recent']);
$byKind = jsonv($d['by_kind']);
$overall = (int)$d['overall'];
$hasDiag = truthy($d['has_diag']);
$ready = readiness_for($user, jsonv($d['mocks']));
$daysLeft = $user['exam_date'] ? (int)(new DateTimeImmutable(date('Y-m-d')))->diff(new DateTimeImmutable($user['exam_date']))->format('%r%a') : null;
$notes = array_slice(notifications($user, $hasDiag), 0, 4);
$context = !$recent ? 'dashboard' : ((float)$recent[0]['percent'] < $r['weak'] ? 'low_score' : ((float)$recent[0]['percent'] >= $r['strong'] ? 'high_score' : ((int)$user['streak_days'] >= 2 ? 'streak' : 'dashboard')));
$first = explode(' ', trim($user['full_name']))[0];
$statusText = ['Ready' => 'Exam Ready!', 'Almost Ready' => 'On Track!', 'Not Ready' => 'Keep Going!'][$ready['label']];
$examIn = match (true) { $daysLeft === null => 'Set date', $daysLeft < 0 => fmt_date($user['exam_date'], 'M j'), $daysLeft === 0 => 'Today', default => $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's') };
$streak = (int)$user['streak_days'];
?>
<?= heading('home', 'Dashboard', 'Your review overview, progress, and exam readiness at a glance.') ?>
<div class="dash">
  <section class="dash-hero">
    <svg class="dash-ribbon" viewBox="0 0 400 200" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 150C120 90 240 170 400 70" stroke="#fff" stroke-width="22" fill="none" vector-effect="non-scaling-stroke"/>
      <path d="M0 178C120 118 240 198 400 98" stroke="#e8394a" stroke-width="22" fill="none" vector-effect="non-scaling-stroke"/>
      <path d="M0 200C120 140 240 220 400 120" stroke="#ffc933" stroke-width="6" fill="none" vector-effect="non-scaling-stroke"/>
    </svg>
    <div class="dash-hi">
      <small><?= e(LEVELS[$user['level']]) ?> · <?= date('D, M j') ?></small>
      <h2>Welcome back, <?= e($first) ?>!</h2>
      <p><?= e(mascot($context)) ?></p>
    </div>
    <?= mascot_img('fox-coach', 260, 'dash-fox', true) ?>
    <form method="post" action="/start"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= $hasDiag ? 'adaptive' : 'diagnostic' ?>"><button class="button button-yellow"><?= $hasDiag ? icon('zap') . 'Continue learning' : icon('target') . 'Take diagnostic test' ?></button></form>
    <div class="dash-stats">
      <a href="/achievements"><span><?= icon('flame', 16) ?>Study streak</span><strong><?= $streak ?> day<?= $streak === 1 ? '' : 's' ?></strong></a>
      <a href="/profile"><span><?= icon('calendar', 16) ?><?= $daysLeft > 0 ? 'Exam in' : 'Exam date' ?></span><strong><?= e($examIn) ?></strong></a>
      <a href="/analytics"><span><?= icon('chart', 16) ?>Accuracy</span><strong><?= $overall ?>%</strong></a>
    </div>
  </section>

  <nav class="dash-launch" aria-label="Quick actions">
    <a href="/materials"><span class="tile-blue"><?= art('qa-review', '', 64) ?></span><strong>Review</strong><small>Read lessons</small></a>
    <a href="/exams"><span class="tile-red"><?= art('qa-practice', '', 64) ?></span><strong>Practice</strong><small>Pick a subject</small></a>
    <a href="/mock"><span class="tile-amber"><?= art('qa-mock', '', 64) ?></span><strong>Mock Exam</strong><small>Full and timed</small></a>
    <form method="post" action="/start" class="tile-form"><?= csrf_field() ?><input type="hidden" name="kind" value="adaptive"><button><span class="tile-violet"><?= art('qa-adaptive', '', 64) ?></span><strong>Adaptive</strong><small>Picked for you</small></button></form>
  </nav>

  <section class="dash-subjects rise">
    <div class="dash-head"><h2>Practice by subject</h2><a href="/exams">See all</a></div>
    <form method="post" action="/start" class="learns"><?= csrf_field() ?><input type="hidden" name="kind" value="practice"><input type="hidden" name="count" value="10">
      <?php foreach ($ready['subjects'] as $id => $c): ?><?= subject_button((int)$id, $c['name'], $c['pct'], '10 questions') ?><?php endforeach; ?>
    </form>
  </section>

  <section class="dash-ready hue-navy">
    <?= ring($ready['index'], 'Ready', ['green' => 'green', 'amber' => 'blue', 'red' => 'amber'][band_tone($ready['label'])], 128) ?>
    <div>
      <h2>Exam Readiness</h2>
      <h3><?= e($statusText) ?></h3>
      <p><?= e($ready['reasons'][0] ?? 'Every goal is met. Keep your pace.') ?></p>
      <a class="button button-yellow button-small" href="/readiness">View details<?= icon('arrow-right', 16) ?></a>
    </div>
  </section>

  <section class="card dash-third rise">
    <div class="card-head"><h2><?= icon('chart') ?>Study Progress</h2><a href="/analytics">View all</a></div>
    <div class="dash-kinds">
      <?php foreach (['diagnostic' => 'Diagnostic', 'practice' => 'Practice', 'mock' => 'Mock exam', 'adaptive' => 'Adaptive'] as $k => $label): [$ic, $tone] = kind_style($k); $avg = isset($byKind[$k]) ? (int)$byKind[$k] : null; ?>
        <div style="background:var(--<?= $tone ?>-soft)"><?= tone_tile($ic, $tone, 18) ?><strong><?= $avg === null ? '—' : $avg . '%' ?></strong><small><?= $label ?></small></div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card dash-third rise">
    <div class="card-head"><h2><?= icon('clock') ?>Recent Activity</h2><a href="/history">View all</a></div>
    <?php if (!$recent): ?><?= empty_state('clipboard', 'No activity yet. Start with the diagnostic test.') ?>
    <?php else: ?><ul class="list"><?php foreach ($recent as $a): [$ic, $tone] = kind_style($a['kind']); ?>
      <li><?= tone_tile($ic, $tone, 18) ?><div><a href="/result?id=<?= (int)$a['id'] ?>" style="color:var(--navy)"><?= e($a['category'] ?? kind_label($a['kind'])) ?></a><span class="cell-sub"><?= $a['category'] ? e(kind_label($a['kind'])) . ' · ' : '' ?><?= e(ago($a['submitted_at'])) ?></span></div>
        <?= pill(number_format((float)$a['percent'], 0) . '%', (float)$a['percent'] >= $r['strong'] ? 'green' : ((float)$a['percent'] >= $r['weak'] ? 'amber' : 'red')) ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>

  <section class="card dash-third rise">
    <div class="card-head"><h2><?= icon('bell') ?>Notifications <?= count($notes) ? '<b class="count" style="margin:0">' . count($notes) . '</b>' : '' ?></h2><a href="/notifications">View all</a></div>
    <ul class="list dots"><?php foreach ($notes as $n): ?>
      <li class="d-<?= e($n[0]) ?> notif-mini"><div><?= $n[3] ? '<a href="' . e($n[3]) . '">' . e($n[2]) . '</a>' : '<span>' . e($n[2]) . '</span>' ?><small><?= isset($n[4]) ? e(ago($n[4])) : 'Today' ?></small></div></li>
    <?php endforeach; ?></ul>
  </section>

  <section class="dash-help hue-violet rise">
    <?= mascot_img('fox-clipboard', 130) ?>
    <div><h2>Need help, <?= e($first) ?>?</h2><p>Ask Revi what to study next.</p>
      <div class="actions"><button type="button" class="button button-yellow button-small" data-chat-open><?= icon('message', 18) ?>Chat with Revi</button><a href="/feedback">Report a question</a></div></div>
  </section>

  <section class="card dash-level rise">
    <h2><?= icon('award') ?>Examination Level</h2>
    <form method="post" action="/level" class="segmented">
      <?= csrf_field() ?>
      <?php foreach (LEVELS as $k => $name): ?><button name="level" value="<?= $k ?>" class="<?= $user['level'] === $k ? 'on' : '' ?>"><?= e($name) ?><?= $user['level'] === $k ? icon('check', 18) : '' ?></button><?php endforeach; ?>
    </form>
    <p>Your level sets the subjects and questions you get.</p>
  </section>
</div>
