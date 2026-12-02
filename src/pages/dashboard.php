<?php
// Examinee dashboard: welcome, level, readiness, quick actions, progress, activity, notifications.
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
// Quick-action tile art: Codex 3D icon when present, line icon otherwise.
$qa = fn(string $img, string $ic) => is_file(ROOT . "/assets/img/$img.webp")
    ? '<img class="tile-art" src="' . asset("img/$img.webp") . '" width="64" height="64" alt="">' : icon($ic, 30);
?>
<?= heading('home', 'Dashboard', 'Your review overview, progress, and exam readiness at a glance.') ?>
<div class="grid grid-wide">
  <section class="banner">
    <h2>Welcome back, <?= e($first) ?>!</h2>
    <p><?= e(mascot($context)) ?></p>
    <div class="actions">
      <?php if (!$hasDiag): ?>
        <form method="post" action="/start"><?= csrf_field() ?><input type="hidden" name="kind" value="diagnostic"><button class="button button-yellow"><?= icon('target') ?>Take diagnostic test</button></form>
      <?php else: ?>
        <form method="post" action="/start"><?= csrf_field() ?><input type="hidden" name="kind" value="adaptive"><button class="button button-yellow"><?= icon('zap') ?>Continue learning</button></form>
      <?php endif; ?>
      <?php if ($daysLeft !== null && $daysLeft >= 0): ?><span class="status status-blue" style="background:rgba(255,255,255,.18);color:#fff"><?= $daysLeft ?> days to exam</span><?php endif; ?>
    </div>
    <svg class="banner-ribbon" viewBox="0 0 400 200" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 150C120 90 240 170 400 70" stroke="#fff" stroke-width="22" fill="none" vector-effect="non-scaling-stroke"/>
      <path d="M0 178C120 118 240 198 400 98" stroke="#e8394a" stroke-width="22" fill="none" vector-effect="non-scaling-stroke"/>
      <path d="M0 200C120 140 240 220 400 120" stroke="#ffc933" stroke-width="6" fill="none" vector-effect="non-scaling-stroke"/>
    </svg>
    <span class="banner-spark" aria-hidden="true"><?= icon('sparkle', 34) ?></span>
    <?= mascot_img('fox-coach', 220, 'banner-fox') ?>
  </section>
  <section class="card">
    <h2><?= icon('award') ?>Examination Level</h2>
    <form method="post" action="/level" class="segmented">
      <?= csrf_field() ?>
      <?php foreach (LEVELS as $k => $name): ?><button name="level" value="<?= $k ?>" class="<?= $user['level'] === $k ? 'on' : '' ?>"><?= e($name) ?><?= $user['level'] === $k ? icon('check', 18) : '' ?></button><?php endforeach; ?>
    </form>
    <div class="kv" style="margin-top:12px">
      <div><span><?= icon('layers', 18) ?>Current level</span><strong><?= e(LEVELS[$user['level']]) ?></strong></div>
      <div><span><?= icon('calendar', 18) ?>Exam date</span><strong><?= $user['exam_date'] ? e(fmt_date($user['exam_date'])) : '<a href="/profile">Set date</a>' ?></strong></div>
      <div><span><?= icon('flame', 18) ?>Study streak</span><strong><?= (int)$user['streak_days'] ?> day<?= (int)$user['streak_days'] === 1 ? '' : 's' ?></strong></div>
    </div>
  </section>
</div>
<div class="grid grid-split">
  <section class="card">
    <h2><?= icon('shield') ?>Exam Readiness</h2>
    <div class="actions" style="gap:20px">
      <?= ring($ready['index'], 'Ready', band_tone($ready['label']) === 'gray' ? 'blue' : ['green' => 'green', 'amber' => 'blue', 'red' => 'amber'][band_tone($ready['label'])]) ?>
      <div style="flex:1 1 180px">
        <h3 style="font-size:20px"><?= e($statusText) ?></h3>
        <p style="margin:4px 0 12px">You're <?= $ready['index'] ?>% ready for the Civil Service Examination.</p>
        <a class="button button-secondary button-small" href="/readiness">View Readiness Details<?= icon('arrow-right', 16) ?></a>
      </div>
    </div>
  </section>
  <section class="card">
    <h2><?= icon('zap') ?>Quick Actions</h2>
    <div class="tiles">
      <a class="tile tile-blue" href="/materials"><?= $qa('qa-review', 'book') ?>Continue Review<?= icon('arrow-right', 18) ?></a>
      <a class="tile tile-red" href="/exams"><?= $qa('qa-practice', 'clipboard') ?>Take a Practice Test<?= icon('arrow-right', 18) ?></a>
      <a class="tile tile-amber" href="/mock"><?= $qa('qa-mock', 'clock') ?>Start Mock Exam<?= icon('arrow-right', 18) ?></a>
      <form method="post" action="/start" class="tile-form"><?= csrf_field() ?><input type="hidden" name="kind" value="adaptive"><button class="tile tile-orange"><?= $qa('qa-adaptive', 'cpu') ?>Adaptive Learning<?= icon('arrow-right', 18) ?></button></form>
    </div>
  </section>
</div>
<div class="grid grid-3">
  <section class="card">
    <h2><?= icon('chart') ?>Study Progress</h2>
    <div class="actions" style="justify-content:space-between"><span class="big-number" style="font-size:36px"><?= $overall ?>%</span><small>Overall accuracy</small></div>
    <div class="bar" style="margin:8px 0 16px"><span style="width:<?= max(2, $overall) ?>%"></span></div>
    <ul class="list">
      <?php foreach (['diagnostic', 'practice', 'mock', 'adaptive'] as $k): [$ic, $tone] = kind_style($k); ?>
        <li><?= tone_tile($ic, $tone, 18) ?><div><strong style="color:var(--navy)"><?= e(kind_label($k)) ?></strong></div><strong style="color:var(--navy)"><?= isset($byKind[$k]) ? (int)$byKind[$k] . '%' : '—' ?></strong></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="card">
    <div class="card-head"><h2><?= icon('clock') ?>Recent Activity</h2><a href="/history">View all</a></div>
    <?php if (!$recent): ?><?= empty_state('clipboard', 'No activity yet. Start with the diagnostic test.') ?>
    <?php else: ?><ul class="list timeline"><?php foreach ($recent as $a): [$ic, $tone] = kind_style($a['kind']); ?>
      <li><?= tone_tile($ic, $tone, 18) ?><div><a href="/result?id=<?= (int)$a['id'] ?>" style="color:var(--navy)">Completed: <?= e(kind_label($a['kind'])) ?><?= $a['category'] ? ' — ' . e($a['category']) : '' ?></a><span class="cell-sub"><?= e(ago($a['submitted_at'])) ?></span></div>
        <?= pill(number_format((float)$a['percent'], 0) . '%', (float)$a['percent'] >= $r['strong'] ? 'green' : ((float)$a['percent'] >= $r['weak'] ? 'amber' : 'red')) ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
  <div class="stack">
    <section class="card">
      <div class="card-head"><h2><?= icon('bell') ?>Notifications <?= count($notes) ? '<b class="count" style="margin:0">' . count($notes) . '</b>' : '' ?></h2><a href="/notifications">View all</a></div>
      <ul class="list dots"><?php foreach ($notes as $n): ?>
        <li class="d-<?= e($n[0]) ?> notif-mini"><div><?= $n[3] ? '<a href="' . e($n[3]) . '">' . e($n[2]) . '</a>' : '<span>' . e($n[2]) . '</span>' ?><small><?= isset($n[4]) ? e(ago($n[4])) : 'Today' ?></small></div></li>
      <?php endforeach; ?></ul>
    </section>
    <section class="help-card">
      <?= mascot_img('fox-clipboard', 96) ?>
      <div><strong>Need help, <?= e($first) ?>?</strong><p style="margin:4px 0 8px;font-size:14px">I'm Revi, your review coach. Ask me how you're doing and what to study next.</p><div class="actions"><button type="button" class="button button-small" data-chat-open><?= icon('message', 18) ?>Chat with Revi</button><a href="/feedback" style="font-size:13px">Report a question</a></div></div>
    </section>
  </div>
</div>
