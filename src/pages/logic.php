<?php
// 3D logic tests: pick a size, a difficulty, and one question type or all of them. Each type shows a picture from its own questions.
$title = '3D Logic';
$types = rows('select distinct on (t.id) t.id, t.name, q.figure, count(*) over (partition by t.id) as n
    from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
    where q.is_active and c.name = ? order by t.id, q.id', [LOGIC_CATEGORY]);
$about = [
    'Cube Counting' => 'Count the cubes, even the hidden ones', 'Mental Rotation' => 'Find the same solid after a turn', 'Odd One Out' => 'Find the solid that differs',
    'Cube Nets' => 'Fold a flat net into a cube', 'Dice Logic' => 'Work out the opposite faces', 'Views of a Solid' => 'See it from the front, side or top',
    '3D Pattern Series' => 'Find the next step', '3D Matrix Patterns' => 'Fill the missing cell', 'Missing Piece' => 'Complete the block',
    'Painted Block' => 'Count the painted faces', 'Cut the Solid' => 'Name the shape of the cut', 'Paper Folding' => 'Fold, punch, then open',
];
/** Sample picture of a type: the question picture, or its first choice when the question has none. */
$sample = function (array $t): string {
    $f = json_decode((string)$t['figure'], true);
    $d = figure_draw($f['q'] ?? $f['A'] ?? null);
    return $d ? figure_svg($d, 'Sample: ' . $d[5]) : icon('cube', 48);
};
?>
<?= heading('cube', '3D Logic', 'Picture puzzles that train how you see shapes. New random questions each time.') ?>
<?= cover('violet', 'fox-tip', '3D Logic', 'Picture puzzles that train how you see shapes.') ?>
<?php if (!$types): ?><div class="card"><?= empty_state('cube', 'No 3D questions yet. Please come back later.') ?></div><?php return; endif; ?>
<form method="post" action="/start" class="stack">
  <?= csrf_field() ?><input type="hidden" name="kind" value="logic">
  <section class="card logic-setup">
    <div><h2>Items</h2>
      <div class="chips" role="radiogroup" aria-label="Items">
        <?php foreach ([20 => '20 quick', 50 => '50 items', LOGIC_ITEMS => LOGIC_ITEMS . ' full test'] as $n => $label): ?><label class="chip"><input type="radio" name="count" value="<?= $n ?>" <?= $n === 20 ? 'checked' : '' ?>><?= e($label) ?></label><?php endforeach; ?>
      </div></div>
    <div><h2>Difficulty</h2>
      <div class="chips" role="radiogroup" aria-label="Difficulty">
        <?php foreach (['' => ['All', ''], 'easy' => ['Easy', 'dot-green'], 'moderate' => ['Medium', 'dot-amber'], 'difficult' => ['Hard', 'dot-red']] as $v => [$label, $dot]): ?>
          <label class="chip"><input type="radio" name="difficulty" value="<?= $v ?>" <?= $v === '' ? 'checked' : '' ?>><?php if ($dot): ?><i class="<?= $dot ?>"></i><?php endif; ?><?= e($label) ?></label>
        <?php endforeach; ?>
      </div></div>
    <button class="button button-lg" name="topic_id" value="0"><?= icon('play', 20) ?>Start with all types</button>
    <small>Extra practice. It does not change your exam readiness.</small>
  </section>
  <section>
    <h2 class="section-title"><?= icon('target') ?>Or train one type</h2>
    <div class="type-grid">
      <?php foreach ($types as $t): ?>
      <button class="type-card" name="topic_id" value="<?= (int)$t['id'] ?>">
        <span class="type-art"><?= $sample($t) ?></span>
        <strong><?= e($t['name']) ?></strong>
        <span><?= e($about[$t['name']] ?? '') ?></span>
        <span class="subject-meta"><b><?= (int)$t['n'] ?> questions</b><span><?= icon('play', 16) ?>Start</span></span>
      </button>
      <?php endforeach; ?>
    </div>
  </section>
</form>
