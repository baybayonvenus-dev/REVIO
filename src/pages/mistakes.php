<?php
// Mistake review: each question with your answer, the right answer, and a tap-to-open explanation.
$title = 'Mistakes';
$ids = wrong_question_ids((int)$user['id'], 50);
$list = $ids ? attempt_questions(['question_ids' => pg_array($ids)]) : [];
$chosen = $ids ? array_column(rows('select distinct on (question_id) question_id, chosen from answers
    where user_id = ? and question_id = any(?::bigint[]) order by question_id, answered_at desc, id desc', [$user['id'], pg_array($ids)]), 'chosen', 'question_id') : [];
$bySubject = array_count_values(array_column($list, 'category'));
$cat = get('subject');
$shown = $cat !== '' ? array_values(array_filter($list, fn($q) => $q['category'] === $cat)) : $list;
?>
<?= heading('x-circle', 'Mistakes', count($ids) . ' to fix') ?>
<?php if (!$list): ?>
<?= cover('green', 'fox-cheer', 'No mistakes to fix', 'Great job! Answer more questions to find new ones.', '<a class="button button-yellow button-lg" href="/exams">' . icon('play', 20) . 'Practice</a>') ?>
<?php else: ?>
<?= cover('red', 'fox-study', count($ids) . ' to fix', 'Retry them until you get each one right.', '<form method="post" action="/start">' . csrf_field() . '<input type="hidden" name="kind" value="mistakes"><button class="button button-yellow button-lg">' . icon('play', 20) . 'Retry all</button></form>') ?>
<nav class="chips filter-chips" aria-label="Subjects">
  <a class="chip <?= $cat === '' ? 'on' : '' ?>" href="/mistakes">All <b><?= count($list) ?></b></a>
  <?php foreach ($bySubject as $name => $n): ?><a class="chip <?= $cat === $name ? 'on' : '' ?>" href="?subject=<?= urlencode($name) ?>"><?= e($name) ?> <b><?= $n ?></b></a><?php endforeach; ?>
</nav>
<div class="mistake-list">
<?php foreach ($shown as $i => $q): $mine = $chosen[$q['id']] ?? null; [$ic, $tone] = cat_style($q['category']); ?>
  <article class="mistake">
    <div class="mistake-top"><span class="qnum"><?= $i + 1 ?></span><?= pill($q['category'], $tone === 'orange' ? 'amber' : $tone) ?></div>
    <p class="question-stem"><?= e($q['stem']) ?></p>
    <?= question_figure($q, true) ?>
    <div class="answer-pair">
      <div class="answer bad"><?= icon('x-circle', 18) ?><span><small>You</small><?= $mine ? '<b>' . $mine . '.</b> ' . choice_html($q, $mine, true) : 'No answer' ?></span></div>
      <div class="answer ok"><?= icon('check', 18) ?><span><small>Correct</small><b><?= $q['correct_choice'] ?>.</b> <?= choice_html($q, $q['correct_choice'], true) ?></span></div>
    </div>
    <?php if ($q['explanation']): ?><details class="why"><summary><?= icon('help', 16) ?>Why?</summary><p><?= e($q['explanation']) ?></p></details><?php endif; ?>
  </article>
<?php endforeach; ?>
</div>
<script src="<?= asset('turn.js') ?>" defer></script>
<?php endif; ?>
