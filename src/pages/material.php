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
$back = cover_back('/materials', 'All materials');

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
    $groups = [];
    foreach ($questions as $i => $q) $groups[$q['topic']][$start[$slug] + $i] = $q;
    $hue = fn(int $t) => 'hue-' . ['blue', 'violet', 'green', 'red', 'navy', 'amber'][$t % 6];
    [$subjectIcon] = cat_style($questions[0]['category']);
    [$lead, $about] = preg_split('/(?<=\.)\s+/', (string)$summary, 2) + ['', ''];   // first sentence on the cover, the rest under the questions
}
?>
<?php if ($bank): ?>
<?= heading('book', $m['title'], $questions[0]['category'] . ' · ' . count($questions) . ' questions') ?>
<?php ob_start(); ?>
  <div class="cover-chips">
    <?php if (count($bank) > 1): ?><span><?= icon($subjectIcon, 16) ?><?= e($questions[0]['category']) ?></span><?php endif; ?>
    <span><?= icon('list', 16) ?><?= count($questions) ?> questions</span>
    <span><?= icon('layers', 16) ?><?= count($topics) ?> topics</span>
    <span class="wide-only"><?= icon('check', 16) ?>Answers explained</span>
  </div>
  <div class="actions">
    <form method="post" action="/start">
      <?= csrf_field() ?><input type="hidden" name="kind" value="practice"><input type="hidden" name="count" value="20">
      <input type="hidden" name="category_id" value="<?= $m['category_id'] ? (int)$m['category_id'] : '' ?>">
      <button class="button button-yellow"><?= icon('play') ?>Practice 20 items</button>
    </form>
    <a class="button button-glass" href="<?= e($m['file_url']) ?>" download><?= icon('download') ?>Save PDF</a>
  </div>
<?= cover('violet', 'fox-study', preg_replace('/^REVIO | - \d+ Questions.*/', '', $m['title']), $lead, ob_get_clean(), $back) ?>
<?php if (count($bank) > 1): ?>
<nav class="chips filter-chips" aria-label="Subjects">
  <?php foreach ($bank as $s => $qs): ?><a class="chip <?= $s === $slug ? 'on' : '' ?>" href="/material?id=<?= (int)$m['id'] ?>&amp;s=<?= $s ?>"<?= $s === $slug ? ' aria-current="page"' : '' ?>><?= e($qs[0]['category']) ?> <b><?= count($qs) ?></b></a><?php endforeach; ?>
</nav>
<?php endif; ?>
<div class="reader">
  <nav class="reader-topics" aria-label="Topics">
    <?php $i = 0; foreach ($topics as $topic => $count): ?><a class="<?= $hue($i) ?>" href="#t-<?= $i++ ?>"><span><?= e($topic) ?></span><b><?= $count ?></b></a><?php endforeach; ?>
  </nav>
  <div class="reader-bar">
    <label class="reader-switch"><input type="checkbox" id="reveal-all"><span>Show answers</span></label>
    <div class="reader-progress"><span class="bar"><span style="width:0"></span></span><strong id="reader-score" role="status">Tap a choice to check your answer</strong></div>
  </div>
  <?php $t = 0; foreach ($groups as $topic => $list): ?>
  <section class="reader-group" id="t-<?= $t ?>">
    <h3 class="reader-topic <?= $hue($t++) ?>"><span class="reader-mark"><?= icon($subjectIcon, 26) ?></span><span><?= e($topic) ?><small><?= count($list) ?> questions</small></span><b class="reader-done">0 of <?= count($list) ?> done</b></h3>
    <div class="reader-list">
  <?php foreach ($list as $no => $q): $correct = $q['correct_choice']; ?>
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
  </section>
  <?php endforeach; ?>
  <a class="button button-secondary reader-top" href="#t-0"><?= icon('back', 18) ?>Back to first topic</a>
  <?php if ($about !== ''): ?><p class="reader-about"><?= e($about) ?></p><?php endif; ?>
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
<?= heading('book', $m['title'], ($m['category'] ?? 'All subjects') . ($m['topic'] ? ' · ' . $m['topic'] : '')) ?>
<?= cover($tone, 'fox-study', $m['title'], ($m['category'] ?? 'All subjects') . ($m['topic'] ? ' · ' . $m['topic'] : ''), '<div class="cover-chips"><span>' . icon('clock', 16) . $minutes . ' min read</span><span>' . icon('list', 16)
    . count(array_filter($blocks, fn($b) => $b['type'] !== 'tip')) . ' key points</span></div><form class="actions" method="post" action="/start">' . $practice . '<button class="button button-yellow">' . icon('play') . 'Practice 10 items</button></form>', $back) ?>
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
<?= heading('book', $m['title'], ($m['category'] ?? 'All subjects') . ($m['topic'] ? ' · ' . $m['topic'] : '')) ?>
<?= cover('violet', 'fox-study', $m['title'], ($m['category'] ?? 'All subjects') . ($m['topic'] ? ' · ' . $m['topic'] : ''), '<div class="cover-chips"><span>' . icon('file', 16) . e($kind) . '</span>' . ($isPdf ? '<span>' . icon('download', 16) . 'PDF</span>' : '') . '</div>', $back) ?>
<article class="card library-detail">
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
