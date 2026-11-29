<?php
// Notifications: reminders from the examinee's progress, plus announcements.
$title = 'Notifications';
$items = notifications($user);
?>
<?= heading('bell', 'Notifications', count($items) . ' items') ?>
<div class="notif-list">
  <?php foreach ($items as $n): ?>
    <<?= $n[3] ? 'a href="' . e($n[3]) . '"' : 'div' ?> class="notif">
      <?= tone_tile($n[1], $n[0] === 'gray' ? 'blue' : $n[0], 20) ?>
      <div><strong><?= e($n[2]) ?></strong><?= !empty($n[5]) ? '<p>' . e($n[5]) . '</p>' : '' ?></div>
      <small><?= isset($n[4]) ? e(ago($n[4])) : 'Today' ?></small>
    </<?= $n[3] ? 'a' : 'div' ?>>
  <?php endforeach; ?>
</div>
