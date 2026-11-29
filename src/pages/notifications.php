<?php
// Notifications: reminders from the examinee's progress, plus announcements.
$title = 'Notifications';
$items = notifications($user);
?>
<?= heading('bell', 'Notifications', count($items) . ' items') ?>
<section class="card">
  <ul class="list">
  <?php foreach ($items as $n): ?>
    <li><span class="icon-tile" style="background:var(--<?= e($n[0]) ?>-soft);color:var(--<?= e($n[0]) ?>)"><?= icon($n[1]) ?></span>
      <div><?= $n[3] ? '<a href="' . e($n[3]) . '">' . e($n[2]) . '</a>' : e($n[2]) ?><?= isset($n[4]) ? '<span class="cell-sub">' . e(fmt_date($n[4])) . '</span>' : '' ?></div></li>
  <?php endforeach; ?>
  </ul>
</section>
