<?php
// Score, category breakdown, and answer review with explanations. Admins may view any examinee's result.
$attempt = row('select a.*, u.full_name from attempts a join users u on u.id = a.user_id where a.id = ?', [(int)get('id')]);
if (!$attempt || ($user['role'] !== 'admin' && (int)$attempt['user_id'] !== (int)$user['id'])) redirect('/history');
if (!$attempt['submitted_at']) redirect('/exam?id=' . $attempt['id']);

$title = kind_label($attempt['kind']) . ' result';
$r = rules();
$pct = (float)$attempt['percent'];
$pass = in_array($attempt['kind'], ['diagnostic', 'mock'], true) ? (int)exam_config($attempt['kind'], $attempt['level'])['passing_score'] : $r['strong'];
// Questions, this attempt's answers, and the viewer's bookmarks in one query.
$byId = [];
foreach (rows('select q.*, t.name as topic, c.name as category, c.id as category_id, an.chosen, an.is_correct, (b.question_id is not null) as bookmarked
        from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
        left join answers an on an.attempt_id = :a and an.question_id = q.id
        left join bookmarks b on b.user_id = :u and b.question_id = q.id
        where q.id = any(:ids::bigint[])', ['a' => $attempt['id'], 'u' => $user['id'], 'ids' => $attempt['question_ids']]) as $row) {
    $byId[$row['id']] = $row;
}
$questions = array_values(array_filter(array_map(fn($id) => $byId[$id] ?? null, pg_ids($attempt['question_ids']))));
$answers = array_column(array_map(fn($q) => ['question_id' => $q['id'], 'chosen' => $q['chosen'], 'is_correct' => $q['is_correct']], $questions), null, 'question_id');
$marked = array_flip(array_column(array_filter($questions, fn($q) => truthy($q['bookmarked'])), 'id'));

// A special exam has one category, so its score is split another way.
[$group, $groupTitle] = ['logic' => ['topic', 'By question type'], 'charts' => ['difficulty', 'By difficulty'], 'assumptions' => ['difficulty', 'By difficulty']][$attempt['kind']] ?? ['category', 'By category'];
$byCat = [];
foreach ($questions as $q) {
    $byCat[$q[$group]] ??= [0, 0];
    $byCat[$q[$group]][1]++;
    if (truthy($answers[$q['id']]['is_correct'] ?? false)) $byCat[$q[$group]][0]++;
}
$wrongOnly = get('wrong') === '1';
$minutes = (int)round((strtotime($attempt['submitted_at']) - strtotime($attempt['started_at'])) / 60);
$back = '/result?id=' . (int)$attempt['id'] . ($wrongOnly ? '&wrong=1' : '');
?>
<?= heading('award', $title, ($user['role'] === 'admin' ? $attempt['full_name'] . ' · ' : '') . fmt_date($attempt['submitted_at'], 'M j, Y g:i A')) ?>
<?php $backTo = $user['role'] === 'admin' ? ['/admin/attempts', 'Back to Exam records'] : ($attempt['kind'] === 'mock' ? ['/mock', 'Back to Mock Exam'] : ($attempt['kind'] === 'mistakes' ? ['/mistakes', 'Back to Mistakes'] : ['/exams', 'Back to Practice'])); ?>
<div class="result-top">
  <a class="button button-secondary" href="<?= $backTo[0] ?>"><?= icon('back', 20) ?><?= e($backTo[1]) ?></a>
  <?php if ($user['role'] !== 'admin'): ?><a class="button" href="/exams"><?= icon('play', 20) ?>Practice again</a><?php endif; ?>
</div>
<?php if ($user['role'] === 'examinee'): ?><?php $ctx = $pct < $r['weak'] ? 'low_score' : ($pct >= $r['strong'] ? 'high_score' : 'tip'); ?><?= mascot_card(mascot($ctx), $ctx) ?><?php endif; ?>
<div class="grid">
  <section class="card score-card hue-<?= $pct >= $pass ? 'green' : 'navy' ?>">
    <h2><?= icon('target') ?>Score</h2>
    <div class="actions" style="gap:16px;margin-bottom:16px"><span class="big-number"><?= number_format($pct, 1) ?>%</span><?= $pct >= $pass ? pill("Passed ($pass%)", 'green') : pill("Below $pass%", 'red') ?></div>
    <div class="facts">
      <div><span>Correct</span><strong><?= (int)$attempt['score'] ?> / <?= (int)$attempt['total'] ?></strong></div>
      <div><span>Time used</span><strong><?= $minutes ?> min</strong></div>
      <div><span>Level</span><strong><?= e(LEVELS[$attempt['level']] ?? '') ?></strong></div>
    </div>
  </section>
  <section class="card">
    <h2><?= icon('chart') ?><?= $groupTitle ?></h2>
    <?php foreach ($byCat as $name => [$ok, $n]): ?><?= bar(ucfirst($name), $n ? 100 * $ok / $n : null) ?><?php endforeach; ?>
  </section>
</div>
<section class="card">
  <div class="toolbar" style="justify-content:space-between"><h2 style="margin:0"><?= icon('list') ?>Answer review</h2>
    <div class="actions"><a class="button button-small <?= $wrongOnly ? 'button-secondary' : '' ?>" href="?id=<?= (int)$attempt['id'] ?>">All</a><a class="button button-small <?= $wrongOnly ? '' : 'button-secondary' ?>" href="?id=<?= (int)$attempt['id'] ?>&wrong=1">Wrong only</a></div></div>
  <?php foreach ($questions as $i => $q):
      $ans = $answers[$q['id']] ?? ['chosen' => null, 'is_correct' => false];
      if ($wrongOnly && truthy($ans['is_correct'])) continue; ?>
  <article class="question">
    <div class="question-meta"><?= pill('No. ' . ($i + 1), 'blue') ?><?= pill($q['category'] . ' · ' . $q['topic'], 'gray') ?><?= truthy($ans['is_correct']) ? pill('Correct', 'green') : pill($ans['chosen'] ? 'Wrong' : 'No answer', 'red') ?></div>
    <p class="question-stem"><?= e($q['stem']) ?></p>
    <?= question_figure($q, true) ?>
    <div class="choices">
    <?php foreach (CHOICES as $c):
        $cls = $c === $q['correct_choice'] ? 'choice-correct' : ($c === $ans['chosen'] ? 'choice-wrong' : ''); ?>
      <div class="choice <?= $cls ?>"><span><b><?= $c ?>.</b> <?= choice_html($q, $c, true) ?></span></div>
    <?php endforeach; ?>
    </div>
    <?php if ($q['explanation']): ?><div class="explanation"><strong>Explanation:</strong> <?= e($q['explanation']) ?></div><?php endif; ?>
    <?php if ($user['role'] === 'examinee'): ?>
    <div class="actions" style="margin-top:12px">
      <form method="post" action="/bookmark"><?= csrf_field() ?><input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
        <button class="button button-secondary button-small"><?= icon('bookmark', 18) ?><?= isset($marked[$q['id']]) ? 'Saved' : 'Bookmark' ?></button></form>
      <a class="button button-secondary button-small" href="/feedback?question_id=<?= (int)$q['id'] ?>"><?= icon('flag', 18) ?>Report</a>
    </div>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
</section>
<script src="<?= asset('turn.js') ?>" defer></script>
