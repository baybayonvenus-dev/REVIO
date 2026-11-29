<?php
// Take an attempt (GET) and submit it for automated scoring (POST).
$attempt = row('select *, extract(epoch from started_at)::bigint as started_epoch from attempts where id = ? and user_id = ?', [(int)get('id'), $user['id']]);
if (!$attempt) redirect('/exams');
if ($attempt['submitted_at']) redirect('/result?id=' . $attempt['id']);

$deadline = $attempt['time_limit_minutes'] ? (int)$attempt['started_epoch'] + 60 * (int)$attempt['time_limit_minutes'] : null;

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
$remaining = $deadline ? max(0, $deadline - time()) : -1;
$submit = fn(string $class = '') => '<button class="button ' . $class . '">' . icon('check', 18) . 'Submit answers</button>';
?>
<div class="busy-overlay" id="busy-overlay" hidden><div><?= mascot_img('fox-study', 120) ?><strong>Checking your answers…</strong><small>Please keep this page open.</small><span class="busy-dots"><i></i><i></i><i></i></span></div></div>
<form method="post" id="exam-form" data-attempt="<?= (int)$attempt['id'] ?>" data-remaining="<?= $remaining ?>" data-confirm="Submit your answers now? Unanswered items count as wrong.">
  <?= csrf_field() ?>
  <div class="exam-layout">
    <div>
      <div class="exam-bar">
        <div><strong style="color:var(--navy)"><?= e($title) ?></strong><span class="cell-sub"><?= e(LEVELS[$attempt['level']] ?? '') ?> · <span id="answered">0</span> of <?= count($questions) ?> answered</span></div>
        <?php if ($deadline): ?><span class="timer"><?= icon('clock', 18) ?><span id="timer-text">--:--</span></span><?php endif; ?>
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
      <section class="card">
        <h2><?= icon('grid') ?>Question Navigator</h2>
        <nav class="qnav" aria-label="Questions"><?php foreach ($questions as $i => $q): ?><a id="nav-q-<?= $i + 1 ?>" href="#q-<?= $i + 1 ?>"><?= $i + 1 ?></a><?php endforeach; ?></nav>
        <ul class="legend" style="display:flex;gap:16px;margin-top:12px"><li><i style="background:var(--green)"></i>Answered</li><li><i style="background:#fff;border:1.5px solid var(--line)"></i>Not yet</li></ul>
      </section>
      <?= $submit('button-block') ?>
    </aside>
  </div>
</form>
