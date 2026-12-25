<?php
// Personalized study plan: weak topics first, mock exam every 7th day and before the exam.
$title = 'Study plan';
$r = rules();
$topics = topic_mastery((int)$user['id'], $user['level']);
$plan = study_plan($topics, $user['exam_date'], date('Y-m-d'), $r['weak'], $r['strong'], 14);
$materialFor = array_column(rows('select distinct on (category_id) category_id, id from materials where is_published and category_id is not null order by category_id, id'), 'id', 'category_id');
$sub = $user['exam_date'] ? 'Exam on ' . fmt_date($user['exam_date']) : 'Next 14 days · set your exam date in Profile';
?>
<?= heading('calendar', 'Study plan', $sub) ?>
<?= cover('green', 'fox-coach', 'Your 14-day plan', $user['exam_date'] ? $sub . '. Weak topics come first.' : 'Weak topics come first. Add your exam date for a better plan.', '<a class="button button-yellow button-lg" href="/profile">' . icon('calendar', 20) . ($user['exam_date'] ? 'Change exam date' : 'Set exam date') . '</a>') ?>
<?php if (!$plan): ?><div class="card"><?= empty_state('calendar', 'No topics available yet.') ?></div><?php endif; ?>
<div class="grid">
<?php foreach ($plan as $i => $day): ?>
  <section class="card<?= $i === 0 ? ' plan-today' : '' ?>">
    <h2><?= icon($day['type'] === 'exam' ? 'flag' : ($day['type'] === 'mock' ? 'clock' : 'book')) ?><?= $i === 0 ? 'Today' : e(fmt_date($day['date'], 'D, M j')) ?>
      <?= pill(['study' => 'Study', 'mock' => 'Mock exam', 'exam' => 'Exam day'][$day['type']], ['study' => 'blue', 'mock' => 'violet', 'exam' => 'red'][$day['type']]) ?></h2>
    <?php if ($day['type'] === 'exam'): ?><p>Rest, review your notes lightly, and bring your requirements. Good luck!</p>
    <?php elseif ($day['type'] === 'mock'): ?><p style="margin-bottom:16px">Take a full timed mock exam to check your pace and readiness.</p><a class="button button-secondary button-small" href="/exams">Go to exams</a>
    <?php else: ?><ul class="list"><?php foreach ($day['topics'] as $t): $band = mastery_label($t['pct'], $r['weak'], $r['strong']); [$ic, $tone] = cat_style($t['category']); ?>
      <li><?= tone_tile($ic, $tone, 18) ?><div><strong style="color:var(--navy)"><?= e($t['name']) ?></strong><span class="cell-sub plan-sub"><?= e($t['category']) ?> <?= pill($band, band_tone($band)) ?></span></div>
        <?= isset($materialFor[$t['category_id']]) ? '<a class="button button-secondary button-small" href="/materials?category=' . (int)$t['category_id'] . '">Read</a>' : '' ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
<?php endforeach; ?>
</div>
