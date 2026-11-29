<?php
// Take an attempt. Flow: intro pop-up (pick a timer) -> answer with a live clock -> alarm and lock at 00:00 -> submit.
$attempt = row('select *, extract(epoch from started_at)::bigint as started_epoch from attempts where id = ? and user_id = ?', [(int)get('id'), $user['id']]);
if (!$attempt) redirect('/exams');
if ($attempt['submitted_at']) redirect('/result?id=' . $attempt['id']);

// time_limit_minutes: null = not started yet (show the intro), 0 = no timer, n = minutes.
$isMock = $attempt['kind'] === 'mock';
$official = $isMock ? (int)(exam_config('mock', $attempt['level'])['time_limit_minutes'] ?? 0) : null;
$timerChoices = [1 => '1 min', 5 => '5 min', 20 => '20 min', 60 => '1 hour', 0 => 'No timer'];

if (is_post() && post('action') === 'begin') {
    $minutes = $isMock ? $official : (int)post('minutes');
    if (!$isMock && !array_key_exists($minutes, $timerChoices)) $minutes = 20;
    // Starts the clock once; a refresh cannot restart it.
    q('update attempts set time_limit_minutes = ?, started_at = now() where id = ? and user_id = ? and submitted_at is null and time_limit_minutes is null',
        [$minutes, $attempt['id'], $user['id']]);
    redirect('/exam?id=' . $attempt['id']);
}

$started = $attempt['time_limit_minutes'] !== null;
$limit = (int)$attempt['time_limit_minutes'];
$deadline = $started && $limit > 0 ? (int)$attempt['started_epoch'] + 60 * $limit : null;

// Leaving the page (tab switch, back, refresh) resets the exam: new questions in a new order and a fresh clock.
if (is_post() && post('action') === 'reset') {
    if ($started) {
        q('update attempts set question_ids = ?::bigint[], started_at = now() where id = ? and user_id = ? and submitted_at is null',
            [pg_array(reshuffled_ids($attempt, $user)), $attempt['id'], $user['id']]);
    }
    http_response_code(204);
    exit;
}

if (is_post()) {
    $choices = is_array($_POST['q'] ?? null) ? $_POST['q'] : [];
    if (submit_attempt($attempt, $choices)) {
        $badges = after_activity($user);
        $late = $deadline && time() > $deadline + 120;   // 2-minute grace for slow networks
        $msg = 'Submitted and scored.' . ($late ? ' Submitted after the time limit.' : '');
        if ($badges) $msg .= ' New badge: ' . implode(', ', $badges) . '!';
        flash($msg);
    }
    redirect('/result?id=' . $attempt['id']);
}

$title = kind_label($attempt['kind']);
$layout = 'focus';
$questions = attempt_questions($attempt);
$subjects = array_values(array_unique(array_column($questions, 'category')));
$remaining = $deadline ? max(0, $deadline - time()) : -1;
$submit = fn(string $class = '') => '<button class="button ' . $class . '">' . icon('check', 18) . 'Submit answers</button>';
$ticks = '';
for ($i = 0; $i < 12; $i++) $ticks .= '<line x1="60" y1="12" x2="60" y2="' . ($i % 3 ? 17 : 21) . '" transform="rotate(' . ($i * 30) . ' 60 60)"/>';
$clock = fn(string $size) => '<div class="clock clock-' . $size . '" data-clock data-total="' . ($limit * 60) . '"><svg viewBox="0 0 120 120" aria-hidden="true">'
    . '<circle class="clock-face" cx="60" cy="60" r="56"/><circle class="clock-ring" cx="60" cy="60" r="56" pathLength="100"/><g class="clock-ticks">' . $ticks . '</g>'
    . '<circle class="clock-hand" cx="60" cy="24" r="4.5"/></svg>'
    . '<div class="clock-text"><strong data-clock-text>--:--</strong><small>left</small></div></div>';
?>
<?php if (!$started): ?>
<div class="wizard-backdrop">
  <form method="post" class="wizard exam-intro" role="dialog" aria-modal="true" aria-labelledby="intro-title">
    <?= csrf_field() ?><input type="hidden" name="action" value="begin">
    <div class="intro-art">
      <svg class="intro-clock" viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="54"/><g class="clock-ticks"><?= $ticks ?></g><line class="spin-min" x1="60" y1="60" x2="60" y2="26"/><line class="spin-sec" x1="60" y1="60" x2="60" y2="18"/><circle class="clock-pin" cx="60" cy="60" r="5"/></svg>
      <?= mascot_img(is_file(ROOT . '/assets/img/fox-clock.webp') ? 'fox-clock' : 'fox-coach', 170, 'intro-fox', true) ?>
    </div>
    <h2 id="intro-title"><?= e($title) ?></h2>
    <div class="mock-chips intro-chips">
      <span><?= icon('grid', 18) ?><?= count($questions) ?> items</span>
      <span><?= icon('layers', 18) ?><?= count($subjects) ?> subject<?= count($subjects) === 1 ? '' : 's' ?></span>
      <span><?= icon('user', 18) ?><?= e(LEVELS[$attempt['level']] ?? '') ?></span>
    </div>
    <ul class="rule-list intro-rules">
      <li><?= tone_tile('lock', 'violet', 18) ?><span>Stay on this page. Switching tabs or going back resets the exam</span></li>
      <li><?= tone_tile('check', 'green', 18) ?><span>Pick one answer per item</span></li>
      <li><?= tone_tile('bell', 'amber', 18) ?><span>At 00:00 an alarm rings and answers lock</span></li>
      <li><?= tone_tile('x-circle', 'red', 18) ?><span>Blank items count as wrong</span></li>
    </ul>
    <?php if ($isMock): ?>
      <p class="intro-fixed"><?= icon('clock', 20) ?>Official time: <strong><?= $official ? intdiv($official, 60) . 'h ' . ($official % 60) . 'm' : 'No limit' ?></strong></p>
    <?php else: ?>
      <p class="intro-label">Choose your time</p>
      <div class="chips time-chips" role="radiogroup" aria-label="Timer">
        <?php $default = $attempt['kind'] === 'diagnostic' ? 60 : 20; foreach ($timerChoices as $m => $label): ?>
          <label class="chip"><input type="radio" name="minutes" value="<?= $m ?>" <?= $m === $default ? 'checked' : '' ?>><?= icon($m ? 'clock' : 'x-circle', 16) ?><?= e($label) ?></label>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <div class="wizard-actions"><a class="button button-secondary button-lg" href="/exams"><?= icon('back', 20) ?>Back</a><button class="button button-yellow button-lg"><?= icon('play', 20) ?>Start now</button></div>
  </form>
</div>
<?php else: ?>
<div class="busy-overlay" id="busy-overlay" hidden><div><?= mascot_img('fox-study', 120, 'mascot-img', true) ?><strong>Checking your answers…</strong><small>Please keep this page open.</small><span class="busy-dots"><i></i><i></i><i></i></span></div></div>
<div class="wizard-backdrop timeup" id="reset-box" hidden>
  <div class="wizard timeup-card reset-card" role="alertdialog" aria-labelledby="reset-title">
    <?= mascot_img(is_file(ROOT . '/assets/img/fox-sad.webp') ? 'fox-sad' : 'fox-study', 190, 'timeup-fox', true) ?>
    <span class="reset-badge"><?= icon('alert', 16) ?>You left the exam</span>
    <h2 id="reset-title">Exam reset!</h2>
    <p>Your answers were cleared and the questions were shuffled. Stay on this page to finish.</p>
    <button type="button" class="button button-yellow button-lg" id="reset-go"><?= icon('play', 20) ?>Start again</button>
  </div>
</div>
<div class="wizard-backdrop timeup" id="timeup" hidden>
  <div class="wizard timeup-card" role="alertdialog" aria-labelledby="timeup-title">
    <?= mascot_img(is_file(ROOT . '/assets/img/fox-sad.webp') ? 'fox-sad' : 'fox-study', 190, 'timeup-fox', true) ?>
    <h2 id="timeup-title">Time's up!</h2>
    <p>Your answers are locked. Let's see how you did.</p>
    <button type="button" class="button button-yellow button-lg" id="timeup-go"><?= icon('chart', 20) ?>See my results <span id="timeup-count">(15)</span></button>
  </div>
</div>
<form method="post" id="exam-form" data-attempt="<?= (int)$attempt['id'] ?>" data-remaining="<?= $remaining ?>" data-confirm="Submit your answers now? Unanswered items count as wrong.">
  <?= csrf_field() ?>
  <div class="exam-layout">
    <div>
      <div class="exam-bar">
        <div><strong style="color:var(--navy)"><?= e($title) ?></strong><span class="cell-sub"><?= e(LEVELS[$attempt['level']] ?? '') ?> · <span id="answered">0</span> of <?= count($questions) ?> answered</span></div>
        <span class="stay-chip"><?= icon('lock', 16) ?>Stay on this tab</span>
        <?= $deadline ? $clock('sm') : pill('No timer', 'blue') ?>
      </div>
      <?php foreach ($questions as $i => $q): [$ic, $tone] = cat_style($q['category']); ?>
      <fieldset class="question" id="q-<?= $i + 1 ?>">
        <legend class="sr-only">Question <?= $i + 1 ?></legend>
        <div class="question-meta"><span class="qnum"><?= $i + 1 ?></span><?= pill($q['category'], $tone === 'orange' ? 'amber' : $tone) ?></div>
        <p class="question-stem"><?= e($q['stem']) ?></p>
        <?php foreach (CHOICES as $c): ?>
          <label class="choice"><input type="radio" name="q[<?= (int)$q['id'] ?>]" value="<?= $c ?>"><span><b><?= $c ?>.</b> <?= e($q['choice_' . strtolower($c)]) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <?php endforeach; ?>
      <div class="actions" style="justify-content:flex-end;margin-top:24px"><?= $submit() ?></div>
    </div>
    <aside class="exam-side">
      <?php if ($deadline): ?><section class="card clock-card"><?= $clock('lg') ?></section><?php endif; ?>
      <section class="card">
        <h2><?= icon('grid') ?>Question Navigator</h2>
        <nav class="qnav" aria-label="Questions"><?php foreach ($questions as $i => $q): ?><a id="nav-q-<?= $i + 1 ?>" href="#q-<?= $i + 1 ?>"><?= $i + 1 ?></a><?php endforeach; ?></nav>
        <ul class="legend" style="display:flex;gap:16px;margin-top:12px"><li><i style="background:var(--green)"></i>Answered</li><li><i style="background:#fff;border:1.5px solid var(--line)"></i>Not yet</li></ul>
      </section>
      <?= $submit('button-block') ?>
    </aside>
  </div>
</form>
<?php endif; ?>
