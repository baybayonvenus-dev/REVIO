<?php
// Published lessons and reference files available to the examinee's level.
$level = level_column($user['level']);
$m = row("select m.*, c.name as category, t.name as topic from materials m
    left join categories c on c.id = m.category_id left join topics t on t.id = m.topic_id
    where m.id = ? and m.is_published and (m.category_id is null or $level)", [(int)get('id')]);
if (!$m) redirect('/materials');
$title = $m['title'];
$meta = $m['file_url'] ? reviewer_metadata($m['file_url']) : null;
$kind = match ($meta['kind'] ?? null) {
    'practice' => 'Practice reviewer',
    'guide' => 'Guide',
    'archive' => 'Archive notice',
    default => $m['file_url'] ? 'Reference' : 'Lesson',
};
$isPdf = ($meta['format'] ?? null) === 'pdf';
$sourceUrl = $meta['source_url'] ?? '';
$fileAction = match (true) {
    $isPdf => 'Open PDF',
    $sourceUrl === $m['file_url'] => 'Open publisher source',
    $meta !== null => 'Open resource',
    default => 'Open attached file',
};
$summary = $meta['summary'] ?? $m['body'];
$back = '<a class="button button-secondary" href="/materials">' . icon('back') . 'All materials</a>';

// Original REVIO reviewers are read in the app from the same questions the PDF is built from.
$bank = $m['file_url'] ? reviewer_bank($m['file_url']) : [];
if ($bank) {
    $start = [];   // first question number of each subject, so numbers match the PDF
    $n = 1;
    foreach ($bank as $slug => $qs) { $start[$slug] = $n; $n += count($qs); }
    $mine = array_column(level_categories($user['level']), 'name');
    $bank = array_filter($bank, fn($qs) => in_array($qs[0]['category'], $mine, true)) ?: $bank;
    $slug = array_key_exists(get('s'), $bank) ? get('s') : array_key_first($bank);
    $questions = $bank[$slug];
    $topics = array_count_values(array_column($questions, 'topic'));
    [$subjectIcon] = cat_style($questions[0]['category']);
}
?>
<?php if ($bank): ?>
<?= heading('book', $m['title'], $questions[0]['category'] . ' · ' . count($questions) . ' questions', $back) ?>
<section class="reader-hero">
  <?= mascot_img('fox-study', 96, 'reader-fox') ?>
  <div>
    <h2><?= e($m['title']) ?></h2>
    <p><?= e($summary) ?></p>
    <div class="reader-stats">
      <span><?= icon($subjectIcon, 16) ?><?= e($questions[0]['category']) ?></span>
      <span><?= icon('list', 16) ?><?= count($questions) ?> questions</span>
      <span><?= icon('layers', 16) ?><?= count($topics) ?> topics</span>
      <span><?= icon('check', 16) ?>Answers explained</span>
    </div>
  </div>
  <?php if (count($bank) > 1): ?>
  <nav class="chips" aria-label="Subjects">
    <?php foreach ($bank as $s => $qs): ?><a class="chip <?= $s === $slug ? 'on' : '' ?>" href="/material?id=<?= (int)$m['id'] ?>&amp;s=<?= $s ?>"<?= $s === $slug ? ' aria-current="page"' : '' ?>><?= e($qs[0]['category']) ?> <b><?= count($qs) ?></b></a><?php endforeach; ?>
  </nav>
  <?php endif; ?>
  <div class="actions">
    <form method="post" action="/start">
      <?= csrf_field() ?><input type="hidden" name="kind" value="practice"><input type="hidden" name="count" value="20">
      <input type="hidden" name="category_id" value="<?= $m['category_id'] ? (int)$m['category_id'] : '' ?>">
      <button class="button button-yellow"><?= icon('play') ?>Practice 20 items</button>
    </form>
    <a class="button button-secondary" href="<?= e($m['file_url']) ?>" download><?= icon('download') ?>Save PDF</a>
  </div>
</section>
<div class="reader">
  <div class="reader-bar">
    <nav class="reader-topics" aria-label="Topics">
      <?php $i = 0; foreach ($topics as $topic => $count): ?><a href="#t-<?= $i++ ?>"><?= e($topic) ?> <b><?= $count ?></b></a><?php endforeach; ?>
    </nav>
    <label class="reader-switch"><input type="checkbox" id="reveal-all"><span>Show answers</span></label>
  </div>
  <p class="reader-tip"><?= icon('sparkle', 16) ?>Tap a choice to check your answer.</p>
  <div class="reader-list">
  <?php $last = null; $t = 0; foreach ($questions as $i => $q):
      $no = $start[$slug] + $i;
      $correct = $q['correct_choice'];
      if ($q['topic'] !== $last): $last = $q['topic']; ?>
    <h3 class="reader-topic" id="t-<?= $t++ ?>"><?= icon('bookmark', 18) ?><?= e($q['topic']) ?><small><?= $topics[$q['topic']] ?> questions</small></h3>
  <?php endif; ?>
    <article class="rq" id="q-<?= $no ?>">
      <div class="rq-top"><span class="qnum"><?= $no ?></span><?= pill(ucfirst($q['difficulty']), ['easy' => 'green', 'moderate' => 'amber', 'difficult' => 'red'][$q['difficulty']] ?? 'gray') ?></div>
      <p class="question-stem"><?= e($q['stem']) ?></p>
      <div class="rq-choices">
        <?php foreach ($q['choices'] as $letter => $choice): ?><button type="button" class="rq-choice"<?= $letter === $correct ? ' data-correct' : '' ?>><b><?= e($letter) ?></b><span><?= e($choice) ?></span></button><?php endforeach; ?>
      </div>
      <details class="why"><summary><?= icon('eye', 16) ?>Answer and explanation</summary><p><b>Answer: <?= e($correct) ?>. <?= e($q['choices'][$correct]) ?></b>
<?= e($q['explanation']) ?></p></details>
    </article>
  <?php endforeach; ?>
  </div>
  <a class="button button-secondary reader-top" href="#t-0"><?= icon('back', 18) ?>Back to first topic</a>
</div>
<?php elseif (!$m['file_url']):
    $blocks = lesson_blocks((string)$m['body']);
    [$ic, $tone] = cat_style((string)$m['category']);
    $minutes = max(1, (int)round(str_word_count((string)$m['body']) / 180));
    $practice = csrf_field() . '<input type="hidden" name="kind" value="practice"><input type="hidden" name="count" value="10">'
        . '<input type="hidden" name="category_id" value="' . ($m['category_id'] ? (int)$m['category_id'] : '') . '">'
        . '<input type="hidden" name="topic_id" value="' . ($m['topic_id'] ? (int)$m['topic_id'] : '') . '">';
    $no = 0;
?>
<?= heading('book', $m['title'], ($m['category'] ?? 'All subjects') . ($m['topic'] ? ' · ' . $m['topic'] : ''), $back) ?>
<section class="reader-hero lesson-hero">
  <?= tone_tile($ic, $tone, 34) ?>
  <div>
    <h2><?= e($m['title']) ?></h2>
    <div class="reader-stats">
      <span><?= icon($ic, 16) ?><?= e($m['category'] ?? 'All subjects') ?></span>
      <?php if ($m['topic']): ?><span><?= icon('tag', 16) ?><?= e($m['topic']) ?></span><?php endif; ?>
      <span><?= icon('clock', 16) ?><?= $minutes ?> min read</span>
      <span><?= icon('list', 16) ?><?= count(array_filter($blocks, fn($b) => $b['type'] !== 'tip')) ?> key points</span>
    </div>
  </div>
  <form class="actions" method="post" action="/start"><?= $practice ?><button class="button button-yellow"><?= icon('play') ?>Practice 10 items</button></form>
</section>
<div class="lesson-flow">
<?php foreach ($blocks as $b): ?>
  <?php if ($b['type'] === 'tip'): ?>
  <aside class="lesson-tip"><?= mascot_img('fox-tip', 72, 'lesson-tip-fox') ?><div><strong><?= icon('sparkle', 18) ?><?= e($b['title']) ?></strong><p><?= e($b['text']) ?></p></div></aside>
  <?php else: ?>
  <article class="lesson-point">
    <span class="lesson-no tone-<?= $tone ?>"><?= ++$no ?></span>
    <div class="lesson-point-body">
      <?php if ($b['title'] !== ''): ?><h3><?= e($b['title']) ?></h3><?php endif; ?>
      <?php if ($b['type'] === 'list'): ?>
        <ol class="lesson-steps"><?php foreach ($b['items'] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ol>
      <?php else: ?>
        <?php if ($b['text'] !== ''): ?><p><?= e($b['text']) ?></p><?php endif; ?>
        <?php if ($b['examples']): ?><div class="lesson-example"><small><?= icon('zap', 14) ?>Example</small><?php foreach ($b['examples'] as $ex): ?><p><?= e($ex) ?></p><?php endforeach; ?></div><?php endif; ?>
      <?php endif; ?>
    </div>
  </article>
  <?php endif; ?>
<?php endforeach; ?>
</div>
<form method="post" action="/start" class="card lesson-cta">
  <?= $practice ?>
  <?= mascot_img('fox-cheer', 88, 'lesson-cta-fox') ?>
  <div>
    <h2><?= icon('target') ?>Check what you learned</h2>
    <p>Answer 10 questions on this <?= $m['topic_id'] ? 'topic' : 'category' ?>.</p>
  </div>
  <button class="button"><?= icon('play') ?>Start 10-item practice</button>
</form>
<?php else: ?>
<?= heading('book', $m['title'], ($m['category'] ?? 'All subjects') . ($m['topic'] ? ' · ' . $m['topic'] : ''), $back) ?>
<article class="card library-detail">
  <div class="library-detail-heading">
    <div class="lesson-tags"><?= pill($kind, $meta ? 'amber' : 'gray') ?><?= $isPdf ? pill('PDF', 'gray') : '' ?></div>
    <h2><?= e($m['title']) ?></h2>
  </div>
  <?php if ($summary): ?><div class="material-body"><?= e($summary) ?></div><?php endif; ?>
  <?php if ($meta): ?>
    <dl class="library-facts">
      <div><dt>Publisher</dt><dd><?= e($meta['publisher']) ?></dd></div>
      <div><dt>Source year</dt><dd><?= e($meta['year'] === null ? 'Undated' : (string)$meta['year']) ?></dd></div>
      <div><dt>Answers</dt><dd><?= e($meta['answer_status']) ?></dd></div>
    </dl>
  <?php endif; ?>
  <?php if ($m['file_url']): ?>
    <div class="actions library-detail-actions">
      <a class="button" href="<?= e($m['file_url']) ?>" target="_blank" rel="noopener"><?= icon($isPdf ? 'download' : 'file') ?><?= e($fileAction) ?></a>
      <?php if ($sourceUrl && $sourceUrl !== $m['file_url']): ?><a class="button button-secondary" href="<?= e($sourceUrl) ?>" target="_blank" rel="noopener"><?= icon('arrow-right', 18) ?><?= $meta['publisher'] === 'REVIO' ? 'Open online practice' : 'View publisher source' ?></a><?php endif; ?>
    </div>
  <?php endif; ?>
</article>
<?php if ($m['file_url'] && ($embed = reviewer_embed_url($m['file_url']))): ?>
<section class="card reader-frame">
  <h2><?= icon('eye') ?>Read here</h2>
  <iframe src="<?= e($embed) ?>" title="<?= e($m['title']) ?>" loading="lazy"></iframe>
</section>
<?php endif; ?>
<?php endif; ?>
