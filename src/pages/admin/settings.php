<?php
// Key-value settings forms: smart rules (adaptive learning + readiness) and system settings.
$groups = [
    'rules' => ['Smart rules', 'cpu', 'Adaptive learning and readiness criteria', [
        'Mastery' => [
            'weak_threshold' => ['Weak below (%)', 'number', 1, 99],
            'strong_threshold' => ['Strong from (%)', 'number', 1, 100],
            'mastery_window' => ['Answers counted per topic', 'number', 5, 200],
        ],
        'Adaptive learning' => [
            'adaptive_size' => ['Items per adaptive set', 'number', 5, 100],
            'adaptive_weak_share' => ['Share from weak topics (%)', 'number', 0, 100],
            'adaptive_mistake_share' => ['Share from past mistakes (%)', 'number', 0, 100],
        ],
        'Readiness' => [
            'ready_mock_avg' => ['Ready: mock average (%)', 'number', 1, 100],
            'almost_mock_avg' => ['Almost ready: average (%)', 'number', 1, 100],
            'min_mocks' => ['Minimum mock exams', 'number', 0, 20],
            'max_score_sd' => ['Max score spread (points)', 'number', 0, 50],
            'min_category' => ['Minimum per subject (%)', 'number', 1, 100],
        ],
    ]],
    'system' => ['System settings', 'settings', 'Platform name, registration, and security', [
        'General' => [
            'site_name' => ['Platform name', 'text', 1, 40],
            'registration_open' => ['Registration open', 'bool', 0, 1],
        ],
        'Security' => [
            'session_hours' => ['Sign-in lasts (hours)', 'number', 1, 168],
            'max_login_attempts' => ['Failed sign-ins before 15-min lock', 'number', 3, 20],
        ],
    ]],
];
[$title, $ic, $sub, $sections] = $groups[$routeArg];
$keys = array_merge(...array_values($sections));
$errors = [];
if (is_post()) {
    $vals = [];
    foreach ($keys as $k => [$label, $type, $min, $max]) {
        $v = $type === 'bool' ? (post($k) === '1' ? '1' : '0') : post($k);
        if ($type === 'number' && (!preg_match('/^\d+$/', $v) || (int)$v < $min || (int)$v > $max)) $errors[$k] = "Use $min to $max.";
        if ($type === 'text' && (mb_strlen($v) < $min || mb_strlen($v) > $max)) $errors[$k] = "Use $min to $max characters.";
        $vals[$k] = $v;
    }
    if (isset($vals['weak_threshold'], $vals['strong_threshold']) && (int)$vals['weak_threshold'] >= (int)$vals['strong_threshold']) $errors['strong_threshold'] = 'Must be higher than the weak threshold.';
    if (isset($vals['adaptive_weak_share'], $vals['adaptive_mistake_share']) && (int)$vals['adaptive_mistake_share'] > 50) $errors['adaptive_mistake_share'] = 'Keep at 50% or less so new questions still appear.';
    if (!$errors) {
        foreach ($vals as $k => $v) q('insert into settings (key, value) values (?, ?) on conflict (key) do update set value = excluded.value', [$k, $v]);
        audit('Updated ' . strtolower($title), implode(', ', array_map(fn($k, $v) => "$k=$v", array_keys($vals), $vals)));
        flash("$title saved.");
        redirect($path);
    }
}
?>
<?= heading($ic, $title, $sub) ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="grid">
  <?php foreach ($sections as $name => $items): ?>
    <section class="card"><h2><?= icon($ic) ?><?= e($name) ?></h2>
    <?php foreach ($items as $k => [$label, $type, $min, $max]): $v = is_post() ? post($k) : setting($k); $err = isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : ''; ?>
      <?php if ($type === 'bool'): ?><label class="check"><input type="checkbox" name="<?= $k ?>" value="1" <?= $v === '1' ? 'checked' : '' ?>><?= e($label) ?></label>
      <?php else: ?><label><?= e($label) ?><input type="<?= $type ?>" name="<?= $k ?>" value="<?= e($v) ?>" <?= $type === 'number' ? "min=\"$min\" max=\"$max\"" : "maxlength=\"$max\"" ?> required><?= $err ?></label><?php endif; ?>
    <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  </div>
  <p style="margin-top:16px"><button class="button"><?= icon('check') ?>Save</button></p>
</form>
