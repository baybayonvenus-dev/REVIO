<?php
// Examination level selection (onboarding and later changes).
$title = 'Choose your level';
if (is_post()) {
    $level = post('level');
    if (!isset(LEVELS[$level])) {
        flash('Choose Professional or Subprofessional.', 'error');
        redirect('/level');
    }
    // The dashboard level switch posts only the level, so keep the saved exam date then.
    $date = !isset($_POST['exam_date']) ? $user['exam_date'] : (DateTimeImmutable::createFromFormat('!Y-m-d', post('exam_date')) ? post('exam_date') : null);
    q('update users set level = ?, exam_date = ? where id = ?', [$level, $date, $user['id']]);
    flash('Level saved: ' . LEVELS[$level] . '.');
    redirect(!isset($_POST['exam_date']) || has_diagnostic((int)$user['id']) ? '/dashboard' : '/exams');
}
$covers = [];
foreach (array_keys(LEVELS) as $lv) $covers[$lv] = implode(', ', array_column(level_categories($lv), 'name'));
?>
<?= heading('layers', 'Choose your exam level', 'You can change this later in Profile.') ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="option-cards">
  <?php foreach (LEVELS as $lv => $name): ?>
    <label class="option-card"><input type="radio" name="level" value="<?= $lv ?>" <?= ($user['level'] ?? 'professional') === $lv ? 'checked' : '' ?>>
      <h2><?= e($name) ?></h2><small><?= e($covers[$lv]) ?></small></label>
  <?php endforeach; ?>
  </div>
  <label style="max-width:320px">Exam date (optional)<input type="date" name="exam_date" value="<?= e($user['exam_date'] ?? '') ?>" min="<?= date('Y-m-d') ?>"></label>
  <button class="button"><?= icon('check') ?>Save and continue</button>
</form>
