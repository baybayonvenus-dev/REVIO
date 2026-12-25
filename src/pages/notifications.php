<?php
// Notifications: reminders from the examinee's progress, plus announcements.
$title = 'Notifications';
$items = notifications($user);
// Opening this page marks announcements as read: the badge only counts ones newer than this visit.
// shortcut: cookie is per browser, not per account; move to a users column if read state must sync across devices.
$_COOKIE['revio_notif_seen'] = (string)time();
setcookie('revio_notif_seen', $_COOKIE['revio_notif_seen'], cookie_opts(time() + 365 * 86400));
?>
<?= heading('bell', 'Notifications', count($items) . ' items') ?>
<?= cover('blue', 'fox-wave', $items ? count($items) . ' notification' . (count($items) === 1 ? '' : 's') : 'All caught up', 'Reminders and announcements for you.') ?>
<div class="notif-list">
  <?php foreach ($items as $n): ?>
    <<?= $n[3] ? 'a href="' . e($n[3]) . '"' : 'div' ?> class="notif">
      <?= tone_tile($n[1], $n[0] === 'gray' ? 'blue' : $n[0], 20) ?>
      <div><strong><?= e($n[2]) ?></strong><?= !empty($n[5]) ? '<p>' . e($n[5]) . '</p>' : '' ?></div>
      <small><?= isset($n[4]) ? e(ago($n[4])) : 'Today' ?></small>
    </<?= $n[3] ? 'a' : 'div' ?>>
  <?php endforeach; ?>
</div>
