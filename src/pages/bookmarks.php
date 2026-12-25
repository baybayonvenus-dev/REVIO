<?php
// Bookmarked questions with answers and explanations.
$title = 'Bookmarks';
$ids = array_map('intval', array_column(rows('select question_id from bookmarks where user_id = ? order by created_at desc', [$user['id']]), 'question_id'));
$list = $ids ? attempt_questions(['question_ids' => pg_array($ids)]) : [];
$startBtn = $ids ? '<form method="post" action="/start">' . csrf_field() . '<input type="hidden" name="kind" value="bookmarks"><button class="button button-yellow button-lg">' . icon('play', 20) . 'Practice saved</button></form>'
    : '<a class="button button-yellow button-lg" href="/history">' . icon('clock', 20) . 'Open my results</a>';
?>
<?= heading('bookmark', 'Bookmarks', count($ids) . ' saved questions') ?>
<?= cover('blue', 'fox-clipboard', $ids ? count($ids) . ' saved question' . (count($ids) === 1 ? '' : 's') : 'Nothing saved yet', $ids ? 'Practice them again any time.' : 'Tap Bookmark on a result page to keep a hard question here.', $startBtn) ?>
<?php foreach ($list as $q): ?>
<article class="question">
  <div class="question-meta"><?= pill($q['category'] . ' · ' . $q['topic'], 'gray') ?><?= pill(ucfirst($q['difficulty']), 'blue') ?></div>
  <p class="question-stem"><?= e($q['stem']) ?></p>
  <?= question_figure($q, true) ?>
  <div class="choices">
  <?php foreach (CHOICES as $c): ?>
    <div class="choice <?= $c === $q['correct_choice'] ? 'choice-correct' : '' ?>"><span><b><?= $c ?>.</b> <?= choice_html($q, $c, true) ?></span></div>
  <?php endforeach; ?>
  </div>
  <?php if ($q['explanation']): ?><div class="explanation"><strong>Explanation:</strong> <?= e($q['explanation']) ?></div><?php endif; ?>
  <form method="post" action="/bookmark" data-confirm="Remove this bookmark?" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>"><input type="hidden" name="back" value="/bookmarks">
    <button class="button button-secondary button-small"><?= icon('trash', 18) ?>Remove</button></form>
</article>
<?php endforeach; ?>
<script src="<?= asset('turn.js') ?>" defer></script>
