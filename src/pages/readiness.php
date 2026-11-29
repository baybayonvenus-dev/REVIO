<?php
// Exam readiness assessment with the reasons behind it.
$title = 'Readiness';
$ready = readiness_for($user);
$criteria = [
    ['Mock average', setting_int('ready_mock_avg', 80) . '% or higher', $ready['avg'] === null ? '—' : number_format($ready['avg'], 1) . '%'],
    ['Mock exams taken', 'At least ' . setting_int('min_mocks', 2), (string)(int)val("select count(*) from attempts where user_id = ? and kind = 'mock' and submitted_at is not null", [$user['id']])],
    ['Score consistency', 'Spread of ' . setting_int('max_score_sd', 10) . ' points or less', $ready['sd'] === null ? '—' : number_format($ready['sd'], 1) . ' pts'],
    ['Weakest subject', setting_int('min_category', 70) . '% or higher', $ready['weakest'] === null ? '—' : number_format($ready['weakest'], 1) . '%'],
];
?>
<?= heading('target', 'Exam readiness', 'Based on your last 3 mock exams and subject mastery') ?>
<div class="grid">
  <section class="card">
    <h2><?= icon('target') ?>Your status</h2>
    <div class="actions" style="gap:20px;flex-wrap:nowrap">
      <?= ring($ready['index'], 'Ready', ['green' => 'green', 'amber' => 'blue', 'red' => 'amber'][band_tone($ready['label'])], 150) ?>
      <div><?= pill($ready['label'], band_tone($ready['label'])) ?><p style="margin-top:8px"><small>Readiness index = 60% score level + 25% weakest subject + 15% consistency.</small></p></div>
    </div>
  </section>
  <section class="card">
    <h2><?= icon('list') ?>What to do next</h2>
    <?php if (!$ready['reasons']): ?><?= empty_state('check', 'You meet every criterion. Keep your pace with one mock exam a week.') ?>
    <?php else: ?><ul class="list"><?php foreach ($ready['reasons'] as $reason): ?><li><span class="icon-tile"><?= icon('alert', 18) ?></span><div><?= e($reason) ?></div></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
<section class="card">
  <h2><?= icon('sliders') ?>Criteria</h2>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><th>Criterion</th><th>Target</th><th>You</th></tr></thead>
    <tbody><?php foreach ($criteria as [$name, $target, $you]): ?><tr><td data-label="Criterion"><?= e($name) ?></td><td data-label="Target"><?= e($target) ?></td><td data-label="You"><strong><?= e($you) ?></strong></td></tr><?php endforeach; ?></tbody>
  </table></div>
</section>
