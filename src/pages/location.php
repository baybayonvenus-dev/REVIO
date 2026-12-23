<?php
// Asks for the examinee's province and city. Shown once after the level is chosen; later opened from the profile.
// The city is saved only with a ticked consent box (Data Privacy Act, RA 10173), and "Don't share" also removes a saved one.
$title = 'Your location';
$errors = [];
$province = is_post() ? post('province') : (string)$user['province'];
$city = is_post() ? post('city') : (string)$user['city'];
$next = has_diagnostic((int)$user['id']) ? '/dashboard' : '/exams';
if (is_post() && post('action') === 'skip') {
    q('update users set province = null, city = null, location_at = now() where id = ?', [$user['id']]);
    flash($user['city'] ? 'Your location was removed.' : 'No problem. You can add your city later in My Account.');
    redirect($next);
}
$places = ph_places();
if (is_post()) {
    if (!isset($places[$province][$city])) $errors[] = 'Choose your province and city from the lists.';
    if (post('agree') !== '1') $errors[] = 'Please tick the box if you agree to share your city, or choose "Don\'t share".';
    if (!$errors) {
        q('update users set province = ?, city = ?, location_at = now() where id = ?', [$province, $city, $user['id']]);
        flash('Location saved. Thank you!');
        redirect($next);
    }
}
?>
<div class="wizard-backdrop">
  <form method="post" class="wizard wizard-narrow" role="dialog" aria-modal="true" aria-labelledby="wizard-title">
    <?= csrf_field() ?>
    <div class="wizard-head">
      <?= mascot_img('fox-wave', 120, 'wizard-fox', true) ?>
      <div class="wizard-bubble">
        <h2 id="wizard-title">Where are you reviewing from?</h2>
        <p>Your province and city only, never your exact address.</p>
      </div>
      <?php if ($user['location_at']): ?><a class="wizard-close" href="/profile" aria-label="Close"><?= icon('x-circle', 24) ?></a><?php endif; ?>
    </div>
    <?php if ($errors): ?><div class="errors" role="alert"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
    <label>Province<select name="province" id="loc-province" data-places="<?= asset('ph-places.json') ?>" required>
      <option value="">Choose your province</option>
      <?php foreach (array_keys($places) as $p): ?><option <?= $p === $province ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
    </select></label>
    <label>City or municipality<select name="city" id="loc-city" required>
      <option value="">Choose your city</option>
      <?php foreach (array_keys($places[$province] ?? []) as $c): ?><option <?= $c === $city ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select></label>
    <div class="privacy-note"><?= tone_tile('shield', 'green', 20) ?><p>REVIO admins will see your name and city on a map, so they know where examinees review. Other examinees cannot see it. You can change or remove it any time in My Account.</p></div>
    <label class="check"><input type="checkbox" name="agree" value="1" <?= post('agree') === '1' ? 'checked' : '' ?> required><span>I agree to share my province and city with the REVIO admins.</span></label>
    <div class="wizard-actions">
      <button class="button button-secondary button-lg" name="action" value="skip" formnovalidate><?= $user['city'] ? 'Remove my location' : "Don't share" ?></button>
      <button class="button button-yellow button-lg" name="action" value="save"><?= icon('check', 20) ?>Save my city</button>
    </div>
  </form>
</div>
