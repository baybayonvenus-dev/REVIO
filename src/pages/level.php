<?php
// Exam level wizard. New examinees must pick a level (no way to skip); others can change it here too.
$title = 'Choose your exam level';
$firstTime = !$user['level'];
if (is_post()) {
    $level = post('level');
    if (!isset(LEVELS[$level])) {
        flash('Please choose Professional or Subprofessional.', 'error');
        redirect('/level');
    }
    // The dashboard level switch posts only the level, so keep the saved exam date then.
    $date = !isset($_POST['exam_date']) ? $user['exam_date'] : (valid_date(post('exam_date')) ? post('exam_date') : null);
    q('update users set level = ?, exam_date = ? where id = ?', [$level, $date, $user['id']]);
    flash('Level saved: ' . LEVELS[$level] . '. Let\'s start reviewing!');
    redirect(!isset($_POST['exam_date']) || has_diagnostic((int)$user['id']) ? '/dashboard' : '/exams');
}
$covers = [];
foreach (array_keys(LEVELS) as $lv) $covers[$lv] = array_column(level_categories($lv), 'name');
$info = [
    'professional' => ['briefcase', 'blue', 'For first- and second-level government jobs, such as administrative and technical work.'],
    'subprofessional' => ['clipboard', 'green', 'For first-level government jobs, such as clerical, trades, and custodial work.'],
];
$first = explode(' ', trim($user['full_name']))[0];
?>
<div class="wizard-backdrop">
  <form method="post" class="wizard" id="level-wizard" role="dialog" aria-modal="true" aria-labelledby="wizard-title">
    <?= csrf_field() ?>
    <div class="wizard-head hue-navy">
      <?= mascot_img('fox-wave', 120, 'wizard-fox', true) ?>
      <div class="wizard-bubble">
        <span class="wizard-steps"><b class="on" data-dot="1">1</b><i></i><b data-dot="2">2</b></span>
        <h2 id="wizard-title">Hi <?= e($first) ?>! Which exam are you taking?</h2>
        <p>Pick one so I can prepare the right subjects for you.</p>
      </div>
      <?php if (!$firstTime): ?><a class="wizard-close" href="/dashboard" aria-label="Close"><?= icon('x-circle', 24) ?></a><?php endif; ?>
    </div>

    <section class="wizard-step" data-step="1">
      <div class="level-cards">
        <?php foreach (LEVELS as $lv => $name): [$ic, $tone, $desc] = $info[$lv]; ?>
          <label class="level-card hue-<?= $tone ?>">
            <input type="radio" name="level" value="<?= $lv ?>" required <?= $user['level'] === $lv ? 'checked' : '' ?>>
            <span class="level-check"><?= icon('check', 18) ?></span>
            <span class="level-icon"><?= icon($ic, 26) ?></span>
            <strong><?= e($name) ?></strong>
            <small><?= e($desc) ?></small>
            <span class="level-subjects"><?php foreach ($covers[$lv] as $c): ?><em><?= e(strtok($c, ' ')) ?></em><?php endforeach; ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <div class="wizard-actions"><button type="button" class="button button-lg" data-next disabled><?= icon('arrow-right', 20) ?>Continue</button></div>
    </section>

    <section class="wizard-step" data-step="2">
      <div class="wizard-date hue-amber">
        <span class="level-icon"><?= icon('calendar', 26) ?></span>
        <div>
          <strong>When is your exam?</strong>
          <small>Optional. With a date, your study plan counts down to exam day.</small>
          <input type="date" name="exam_date" value="<?= e($user['exam_date'] ?? '') ?>" min="<?= date('Y-m-d') ?>" aria-label="Exam date">
        </div>
      </div>
      <div class="wizard-actions"><button type="button" class="button button-secondary button-lg" data-back><?= icon('back', 20) ?>Back</button><button class="button button-yellow button-lg"><?= icon('check', 20) ?>Start reviewing</button></div>
    </section>
  </form>
</div>
