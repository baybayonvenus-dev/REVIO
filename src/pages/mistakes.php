<?php
// Mistake review: questions whose latest answer was wrong, with the right answer and explanation.
$title = 'Mistakes';
$ids = wrong_question_ids((int)$user['id'], 50);
$list = $ids ? attempt_questions(['question_ids' => pg_array($ids)]) : [];
$chosen = $ids ? array_column(rows('select distinct on (question_id) question_id, chosen from answers
    where user_id = ? and question_id = any(?::bigint[]) order by question_id, answered_at desc, id desc', [$user['id'], pg_array($ids)]), 'chosen', 'question_id') : [];
$startBtn = $ids ? '<form method="post" action="/start">' . csrf_field() . '<input type="hidden" name="kind" value="mistakes"><button class="button">' . icon('play') . 'Practice these</button></form>' : '';
?>
<?= heading('x-circle', 'Mistake review', count($ids) . ' questions to fix', $startBtn) ?>
<?php if (!$list): ?><div class="card"><?= empty_state('check', 'No mistakes to review. Nice!') ?></div><?php endif; ?>
<?php foreach ($list as $q): ?>
<article class="question">
  <div class="question-meta"><?= pill($q['category'] . ' · ' . $q['topic'], 'gray') ?><?= pill(($chosen[$q['id']] ?? null) ? 'You chose ' . $chosen[$q['id']] : 'No answer', 'red') ?></div>
  <p class="question-stem"><?= e($q['stem']) ?></p>
  <?php foreach (CHOICES as $c): ?>
    <div class="choice <?= $c === $q['correct_choice'] ? 'choice-correct' : (($chosen[$q['id']] ?? null) === $c ? 'choice-wrong' : '') ?>"><span><b><?= $c ?>.</b> <?= e($q['choice_' . strtolower($c)]) ?></span></div>
  <?php endforeach; ?>
  <?php if ($q['explanation']): ?><div class="explanation"><strong>Explanation:</strong> <?= e($q['explanation']) ?></div><?php endif; ?>
</article>
<?php endforeach; ?>
