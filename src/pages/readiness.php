<?php
// Exam readiness: index ring, status, four criteria with progress, and next steps.
$title = 'Readiness';
$ready = readiness_for($user);
$mocks = (int)val("select count(*) from attempts where user_id = ? and kind = 'mock' and submitted_at is not null", [$user['id']]);
$need = ['ready' => setting_int('ready_mock_avg', 80), 'mocks' => setting_int('min_mocks', 2), 'sd' => setting_int('max_score_sd', 10), 'cat' => setting_int('min_category', 70)];
$pctOf = fn(?float $v, float $goal) => $v === null || $goal <= 0 ? 0 : (int)min(100, round(100 * $v / $goal));
$criteria = [
    ['clipboard', 'Mock exams taken', "$mocks / {$need['mocks']}", $mocks >= $need['mocks'], $pctOf($mocks, $need['mocks'])],
    ['target', 'Mock average', $ready['avg'] === null ? 'No mocks yet' : number_format($ready['avg'], 0) . "% of {$need['ready']}%", $ready['avg'] !== null && $ready['avg'] >= $need['ready'], $pctOf($ready['avg'], $need['ready'])],
    ['chart', 'Steady scores', $ready['sd'] === null ? 'Needs 2 mocks' : 'Spread ' . number_format($ready['sd'], 0) . " pts (max {$need['sd']})", $ready['sd'] !== null && $ready['sd'] <= $need['sd'],
        $ready['sd'] === null ? 0 : ($ready['sd'] <= $need['sd'] ? 100 : (int)max(0, 100 - ($ready['sd'] - $need['sd']) * 5))],
    ['layers', 'Weakest subject', $ready['weakest'] === null ? 'No answers yet' : number_format($ready['weakest'], 0) . "% of {$need['cat']}%", $ready['weakest'] !== null && $ready['weakest'] >= $need['cat'], $pctOf($ready['weakest'], $need['cat'])],
];
$met = count(array_filter(array_column($criteria, 3)));
$tone = ['Ready' => 'green', 'Almost Ready' => 'amber', 'Not Ready' => 'red'][$ready['label']];
$fox = ['Ready' => 'fox-cheer', 'Almost Ready' => 'fox-coach', 'Not Ready' => 'fox-study'][$ready['label']];
$line = ['Ready' => 'You are ready to take the exam!', 'Almost Ready' => 'Almost there. A few more steps!', 'Not Ready' => 'Keep practicing. You can do this!'][$ready['label']];
?>
<?= heading('shield', 'Exam Readiness', "$met of 4 goals met") ?>
<section class="ready-hero ready-<?= $tone ?>">
  <?= ring($ready['index'], 'Ready', $tone === 'amber' ? 'blue' : $tone, 150) ?>
  <div class="ready-copy">
    <span class="ready-label"><?= e($ready['label']) ?></span>
    <h2><?= e($line) ?></h2>
    <div class="ready-steps"><?php for ($i = 0; $i < 4; $i++): ?><i class="<?= $i < $met ? 'on' : '' ?>"></i><?php endfor; ?><small><?= $met ?>/4 goals</small></div>
  </div>
  <?= mascot_img($fox, 170, 'ready-fox') ?>
</section>

<div class="criteria-grid">
  <?php foreach ($criteria as [$ic, $name, $value, $ok, $progress]): ?>
    <section class="criterion <?= $ok ? 'met' : '' ?>">
      <div class="criterion-top"><?= tone_tile($ic, $ok ? 'green' : 'blue', 20) ?><span class="criterion-check"><?= icon($ok ? 'check' : 'clock', 16) ?><?= $ok ? 'Met' : 'Not yet' ?></span></div>
      <strong><?= e($name) ?></strong>
      <small><?= e($value) ?></small>
      <div class="bar"><span class="bar-<?= $ok ? 'green' : 'blue' ?>" style="width:<?= max(3, $progress) ?>%"></span></div>
    </section>
  <?php endforeach; ?>
</div>

<div class="grid grid-wide">
  <section class="card">
    <h2><?= icon('list') ?>Next steps</h2>
    <?php if (!$ready['reasons']): ?><div class="empty" style="padding:8px"><?= mascot_img('fox-cheer', 90) ?><p>Every goal is met. Keep your pace with one mock exam a week.</p></div>
    <?php else: ?><ol class="next-steps"><?php foreach ($ready['reasons'] as $reason): ?><li><?= e($reason) ?></li><?php endforeach; ?></ol><?php endif; ?>
  </section>
  <section class="card how-card">
    <h2><?= icon('help') ?>How it's measured</h2>
    <div class="weights">
      <div style="--w:60%"><span>Score level</span><b>60%</b></div>
      <div style="--w:25%"><span>Weakest subject</span><b>25%</b></div>
      <div style="--w:15%"><span>Consistency</span><b>15%</b></div>
    </div>
    <a class="button button-small" href="/mock" style="margin-top:16px"><?= icon('play', 16) ?>Take a mock exam</a>
  </section>
</div>
