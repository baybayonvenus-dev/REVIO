<?php
// Key-value settings forms: smart rules (adaptive learning + readiness), system settings, and payment setup.
// key => [label, type, min, max, value shown while nothing is saved yet]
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
            'admin_email_code' => ['Admins confirm sign-in with an emailed code', 'bool', 0, 1, '1'],
        ],
    ]],
    'payment' => ['Payment setup', 'wallet', payment_on() ? 'Payment is on' : 'Payment is off. REVIO is free for everyone', [
        'Price' => [
            'payment_on' => ['Examinees must pay to start new sets and open lessons', 'bool', 0, 1],
            'payment_price' => ['Price (₱)', 'number', 1, 100000],
            'payment_days' => ['Days of access per payment', 'number', 1, 3650, '30'],
            'payment_free_days' => ['Free days after sign-up', 'number', 0, 365, '1'],
        ],
        'GCash' => [
            'gcash_name' => ['Account name', 'text', 0, 60],
            'gcash_number' => ['Mobile number', 'mobile', 0, 16],
            'gcash_qr' => ['QR code image', 'image', 0, 0],
        ],
        'Maya' => [
            'maya_name' => ['Account name', 'text', 0, 60],
            'maya_number' => ['Mobile number', 'mobile', 0, 16],
            'maya_qr' => ['QR code image', 'image', 0, 0],
        ],
    ]],
];
[$title, $ic, $sub, $sections] = $groups[$routeArg];
$keys = array_merge(...array_values($sections));
$errors = [];
if (is_post()) {
    $vals = [];
    foreach ($keys as $k => [$label, $type, $min, $max]) {
        if ($type === 'image') { $vals[$k] = post("{$k}_remove") === '1' ? '' : setting($k); continue; }
        $v = $type === 'bool' ? (post($k) === '1' ? '1' : '0') : post($k);
        if ($type === 'number' && (!preg_match('/^\d+$/', $v) || (int)$v < $min || (int)$v > $max)) $errors[$k] = "Use $min to $max.";
        if ($type === 'text' && (mb_strlen($v) < $min || mb_strlen($v) > $max)) $errors[$k] = "Use $min to $max characters.";
        if ($type === 'mobile' && $v !== '') {
            $v = preg_replace('/^(\+?63)/', '0', preg_replace('/[\s-]+/', '', $v));
            if (!preg_match('/^09\d{9}$/D', $v)) $errors[$k] = 'Enter an 11-digit mobile number, like 09171234567.';
        }
        $vals[$k] = $v;
    }
    if (isset($vals['weak_threshold'], $vals['strong_threshold']) && (int)$vals['weak_threshold'] >= (int)$vals['strong_threshold']) $errors['strong_threshold'] = 'Must be higher than the weak threshold.';
    if (isset($vals['adaptive_weak_share'], $vals['adaptive_mistake_share']) && (int)$vals['adaptive_mistake_share'] > 50) $errors['adaptive_mistake_share'] = 'Keep at 50% or less so new questions still appear.';
    foreach ($errors ? [] : $keys as $k => [, $type]) {   // upload only when everything else is right
        $up = $type === 'image' ? ($_FILES[$k] ?? null) : null;
        if (!$up || $up['error'] === UPLOAD_ERR_NO_FILE) continue;
        try {
            if ($up['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed. The file may be larger than 4 MB.');
            $vals[$k] = storage_upload($up, true);
        } catch (RuntimeException $ex) { $errors[$k] = $ex->getMessage(); }
    }
    if (($vals['payment_on'] ?? '0') === '1' && $vals['gcash_number'] . $vals['gcash_qr'] . $vals['maya_number'] . $vals['maya_qr'] === '') {
        $errors['payment_on'] = 'Add a GCash or Maya number or QR code first, so examinees know where to pay.';
    }
    if (!$errors) {
        foreach ($vals as $k => $v) q('insert into settings (key, value) values (?, ?) on conflict (key) do update set value = excluded.value', [$k, $v]);
        audit('Updated ' . strtolower($title), implode(', ', array_map(fn($k, $v) => "$k=$v", array_keys($vals), $vals)));
        flash("$title saved.");
        redirect($path);
    }
}
?>
<?= heading($ic, $title, $sub) ?>
<?= cover(['cpu' => 'violet', 'wallet' => 'green'][$ic] ?? 'blue', $ic === 'cpu' ? 'fox-tip' : 'fox-coach', $title, $sub) ?>
<?php if ($errors): ?><div class="errors" role="alert">Nothing was saved. Please fix the fields marked below.</div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="grid">
  <?php foreach ($sections as $name => $items): ?>
    <section class="card"><h2><?= icon($ic) ?><?= e($name) ?></h2>
    <?php foreach ($items as $k => $item): [$label, $type, $min, $max] = $item; $v = is_post() && $type !== 'image' ? post($k) : setting($k, $item[4] ?? ''); $err = isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : ''; ?>
      <?php if ($type === 'bool'): ?><label class="check"><input type="checkbox" name="<?= $k ?>" value="1" <?= $v === '1' ? 'checked' : '' ?>><?= e($label) ?></label><?= $err ?>
      <?php elseif ($type === 'image'): ?><label><?= e($label) ?><input type="file" name="<?= $k ?>" accept=".png,.jpg,.jpeg,.webp"><?= $err ?></label>
        <?php if ($v !== ''): ?><div class="qr-now"><img src="<?= e($v) ?>" alt="Current QR code" width="96" height="96"><label class="check"><input type="checkbox" name="<?= $k ?>_remove" value="1">Remove this QR code</label></div><?php endif; ?>
      <?php else: ?><label><?= e($label) ?><input type="<?= $type === 'mobile' ? 'tel' : $type ?>" name="<?= $k ?>" value="<?= e($v) ?>" <?= $type === 'number' ? "min=\"$min\" max=\"$max\"" : "maxlength=\"$max\"" ?> <?= $type === 'number' || $min > 0 ? 'required' : '' ?>><?= $err ?></label><?php endif; ?>
    <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  </div>
  <p style="margin-top:16px"><button class="button button-save"><?= icon('check') ?>Save</button></p>
</form>
