<?php
// Payment: the examinee pays by GCash or Maya, types the reference number, and waits for an admin to approve it.
// Shows only "free" until Admin > System > Payment setup turns payment on.
$title = 'Payment';
$on = payment_on();
$methods = payment_methods();
$uid = (int)$user['id'];
$error = '';
$waiting = fn() => (bool)val("select 1 from payments where user_id = ? and status = 'pending'", [$uid]);
if (is_post() && $on) {
    $method = post('method');
    $reference = strtoupper(preg_replace('/[\s-]+/', '', post('reference')));
    if ($waiting()) {
        flash('You already have a payment waiting for approval.', 'error');
        redirect('/payment');
    }
    if (!isset($methods[$method])) $error = 'Choose where you sent the payment.';
    elseif (!preg_match('/^[A-Z0-9]{6,30}$/D', $reference)) $error = 'Enter the reference number from your receipt, using letters and numbers only.';
    elseif (!within_limit("payment:$uid", 10, '1 day')) $error = 'Too many tries today. Please try again tomorrow or send us feedback.';
    else {
        try {
            q('insert into payments (user_id, method, reference, amount, days) values (?, ?, ?, ?, ?)',
                [$uid, $method, $reference, setting_int('payment_price', 0), setting_int('payment_days', 0)]);
            flash('Payment sent. An admin will check it soon.');
            redirect('/payment');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23505') throw $e;
            if ($waiting()) redirect('/payment');   // the button was tapped twice
            $error = 'This reference number was already used. Check your receipt and try again.';
        }
    }
}
$mine = $on ? rows('select * from payments where user_id = ? order by created_at desc limit 10', [$uid]) : [];
$pending = ($mine[0]['status'] ?? '') === 'pending';
$tones = ['pending' => ['Waiting for approval', 'amber'], 'approved' => ['Approved', 'green'], 'rejected' => ['Not accepted', 'red']];
?>
<?= heading('wallet', 'Payment', $on ? price_note() : 'REVIO is free') ?>
<?= cover('blue', 'fox-wave', $on ? 'Payment' : 'REVIO is free right now', $on ? price_note() : 'You do not need to pay for anything.', $on ? '' : '<a class="button button-yellow button-lg" href="/exams">' . icon('play', 20) . 'Start practicing</a>') ?>
<?php if ($on): ?>
<section class="card pay-status">
  <?= tone_tile('wallet', has_access($user) ? 'green' : 'red', 22) ?>
  <div><strong>Your access</strong><small><?= has_access($user) ? 'You can start sets and open lessons.' : 'Pay to start new sets and open lessons. Your progress is saved.' ?></small></div>
  <?= pill(...access_label($user)) ?>
</section>
<div class="grid">
  <section class="card">
    <h2><?= icon('wallet') ?>1. Send ₱<?= e(number_format(setting_int('payment_price', 0))) ?></h2>
    <p style="margin-bottom:16px">Good for <?= setting_int('payment_days', 0) ?> days. Send the exact amount to:</p>
    <div class="pay-methods"><?php foreach ($methods as [$label, $name, $number, $qr]): ?>
      <div class="pay-method"><?= pill($label, $label === 'GCash' ? 'blue' : 'green') ?>
        <?php if ($number !== ''): ?><strong><?= e($number) ?></strong><?php endif; ?><?php if ($name !== ''): ?><small><?= e($name) ?></small><?php endif; ?>
        <?php if ($qr !== ''): ?><img src="<?= e($qr) ?>" alt="<?= e($label) ?> QR code" width="180" height="180"><?php endif; ?></div>
    <?php endforeach; ?></div>
  </section>
  <section class="card">
    <h2><?= icon('check') ?>2. Type the reference number</h2>
    <?php if ($pending): ?><?= empty_state('clock', 'Your payment is waiting for an admin to check it. You will get access as soon as it is approved.') ?>
    <?php else: ?>
    <?php if ($error): ?><div class="errors" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" data-busy="Sending…">
      <?= csrf_field() ?>
      <label>I paid with<select name="method" required><?php foreach ($methods as $k => [$label]): ?><option value="<?= $k ?>" <?= post('method') === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      <label>Reference number<input name="reference" value="<?= e(post('reference')) ?>" maxlength="40" autocomplete="off" placeholder="From your receipt" required></label>
      <button class="button button-block"><?= icon('check') ?>I have paid</button>
    </form>
    <p style="margin-top:12px"><small>REVIO never asks for your PIN, password, or one-time code.</small></p>
    <?php endif; ?>
  </section>
</div>
<?php if ($mine): ?>
<section class="card"><h2><?= icon('clock') ?>My payments</h2>
  <ul class="list"><?php foreach ($mine as $p): ?>
    <li><div><strong>₱<?= number_format((int)$p['amount']) ?> · <?= $p['method'] === 'maya' ? 'Maya' : 'GCash' ?></strong><span class="cell-sub"><?= e($p['reference']) ?> · <?= e(fmt_date($p['created_at'], 'M j, Y g:i A')) ?></span><?php if ($p['note']): ?><span class="cell-sub">Admin: <?= e($p['note']) ?></span><?php endif; ?></div><?= pill(...$tones[$p['status']]) ?></li>
  <?php endforeach; ?></ul>
</section>
<?php endif; ?>
<?php endif; ?>
