<?php
// One review material.
$m = row('select m.*, c.name as category, t.name as topic from materials m
    left join categories c on c.id = m.category_id left join topics t on t.id = m.topic_id
    where m.id = ? and m.is_published', [(int)get('id')]);
if (!$m) redirect('/materials');
$title = $m['title'];
?>
<?= heading('book', $m['title'], trim(($m['category'] ?? 'General') . ($m['topic'] ? ' · ' . $m['topic'] : '')), '<a class="button button-secondary" href="/materials">' . icon('back') . 'All materials</a>') ?>
<article class="card">
  <?php if ($m['body']): ?><div class="material-body"><?= e($m['body']) ?></div><?php endif; ?>
  <?php if ($m['file_url']): ?>
    <p style="margin-top:24px"><a class="button" href="<?= e($m['file_url']) ?>" target="_blank" rel="noopener"><?= icon('download') ?>Open attached file</a></p>
  <?php endif; ?>
</article>
<?php if ($m['category_id']): ?>
<form method="post" action="/start" class="card">
  <?= csrf_field() ?><input type="hidden" name="kind" value="practice"><input type="hidden" name="category_id" value="<?= (int)$m['category_id'] ?>">
  <input type="hidden" name="topic_id" value="<?= $m['topic_id'] ? (int)$m['topic_id'] : '' ?>"><input type="hidden" name="count" value="10">
  <h2><?= icon('play') ?>Check what you learned</h2>
  <p style="margin-bottom:16px">Answer 10 questions on this <?= $m['topic_id'] ? 'topic' : 'category' ?>.</p>
  <button class="button"><?= icon('play') ?>Start 10-item practice</button>
</form>
<?php endif; ?>
