<?php
// Examination level, mock exam, and diagnostic configuration: items, time limit, passing score per level.
$title = 'Exam settings';
$kinds = ['diagnostic' => 'Diagnostic test', 'mock' => 'Mock exam'];
$errors = [];
$warnings = is_post() ? post('exam_warnings') : setting('exam_warnings', '2');
if (is_post()) {
    if (!preg_match('/^\d+$/', $warnings) || (int)$warnings > 10) $errors[] = 'Warnings must be 0 to 10.';
    $rowsIn = is_array($_POST['cfg'] ?? null) ? $_POST['cfg'] : [];
    $save = [];
    foreach ($kinds as $kind => $kname) {
        foreach (LEVELS as $level => $lname) {
            $in = is_array($rowsIn[$kind][$level] ?? null) ? $rowsIn[$kind][$level] : [];
            $count = (int)($in['question_count'] ?? 0);
            $time = trim((string)($in['time_limit_minutes'] ?? ''));
            $pass = (int)($in['passing_score'] ?? 0);
            if ($count < 1 || $count > 300) $errors[] = "$kname ($lname): items must be 1 to 300.";
            if ($time !== '' && ((int)$time < 1 || (int)$time > 600)) $errors[] = "$kname ($lname): time must be 1 to 600 minutes, or blank for no limit.";
            if ($pass < 1 || $pass > 100) $errors[] = "$kname ($lname): passing score must be 1 to 100.";
            $save[] = [$kind, $level, $count, $time === '' ? null : (int)$time, $pass];
        }
    }
    if (!$errors) {
        foreach ($save as $s) {
            q('insert into exam_configs (kind, level, question_count, time_limit_minutes, passing_score) values (?, ?, ?, ?, ?)
               on conflict (kind, level) do update set question_count = excluded.question_count,
               time_limit_minutes = excluded.time_limit_minutes, passing_score = excluded.passing_score', $s);
        }
        q("insert into settings (key, value) values ('exam_warnings', ?) on conflict (key) do update set value = excluded.value", [$warnings]);
        audit('Updated exam settings');
        flash('Exam settings saved.');
        redirect('/admin/exam-settings');
    }
}
$cfg = [];
foreach (rows('select * from exam_configs') as $c) $cfg[$c['kind']][$c['level']] = $c;
$coverage = [];
foreach (array_keys(LEVELS) as $lv) $coverage[$lv] = level_categories($lv);
$pool = ['professional' => 0, 'subprofessional' => 0];
foreach (rows('select c.for_professional, c.for_subprofessional, count(q.id) as n from questions q join topics t on t.id = q.topic_id
    join categories c on c.id = t.category_id where q.is_active group by 1, 2') as $a) {
    if (truthy($a['for_professional'])) $pool['professional'] += (int)$a['n'];
    if (truthy($a['for_subprofessional'])) $pool['subprofessional'] += (int)$a['n'];
}
?>
<?= heading('sliders', 'Exam settings', 'Items, time limits, and passing scores per level') ?>
<?= cover('blue', 'fox-clock', 'Exam settings', 'Items, time limits, and passing scores per level.', stat_row(array_map(fn($k) => ['layers', LEVELS[$k], number_format((int)$pool[$k]) . ' questions'], array_keys(LEVELS)))) ?>
<?php if ($errors): ?><div class="errors"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="grid">
  <?php foreach (LEVELS as $level => $lname): ?>
    <section class="card">
      <h2><?= icon('layers') ?><?= e($lname) ?></h2>
      <p style="margin-bottom:16px"><small>Covers: <?= e(implode(', ', array_column($coverage[$level], 'name'))) ?>. Change coverage in <a href="/admin/categories">Categories</a>.</small></p>
      <?php foreach ($kinds as $kind => $kname): $c = $cfg[$kind][$level] ?? []; ?>
        <h3 style="margin-bottom:8px"><?= e($kname) ?></h3>
        <div class="form-grid three">
          <label>Items<input type="number" min="1" max="300" name="cfg[<?= $kind ?>][<?= $level ?>][question_count]" value="<?= e($c['question_count'] ?? 20) ?>" required></label>
          <label>Minutes<input type="number" min="1" max="600" name="cfg[<?= $kind ?>][<?= $level ?>][time_limit_minutes]" value="<?= e($c['time_limit_minutes'] ?? '') ?>" placeholder="No limit"></label>
          <label>Pass (%)<input type="number" min="1" max="100" name="cfg[<?= $kind ?>][<?= $level ?>][passing_score]" value="<?= e($c['passing_score'] ?? 80) ?>" required></label>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  </div>
  <section class="card" style="margin-top:16px">
    <h2><?= icon('lock') ?>Leaving an exam</h2>
    <div class="form-grid"><label>Warnings before the exam resets<input type="number" min="0" max="10" name="exam_warnings" value="<?= e($warnings) ?>" required></label></div>
    <p><small>Switching tabs, going back, or refreshing uses one warning, and answers stay safe. The next time clears the answers and gives new questions. With 0, the first time already resets the exam.</small></p>
  </section>
  <p style="margin:16px 0"><small>Items are spread evenly across the level's categories. The diagnostic uses questions marked "Use in diagnostic test" first.</small></p>
  <button class="button button-save"><?= icon('check') ?>Save exam settings</button>
</form>
