<?php
// Abstract reasoning tests: pick a size, a difficulty, and one question type or all of them. Each type shows a picture from its own questions.
$title = 'Abstract Reasoning';
$types = [];   // topic id => name, counts, and one question picture for each difficulty
foreach (rows("select distinct on (t.id, q.difficulty) t.id, t.name, q.difficulty, q.figure, count(*) over (partition by t.id, q.difficulty) as n
    from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
    where q.is_active and c.name = ? order by t.id, q.difficulty, q.id", [LOGIC_CATEGORY]) as $r) {
    $types[$r['id']]['name'] = $r['name'];
    $types[$r['id']]['n'][$r['difficulty']] = (int)$r['n'];
    $types[$r['id']]['figure'][$r['difficulty']] = $r['figure'];
}
$about = [
    'Figure Series' => 'Find the next figure', 'Moving Shapes' => 'Follow the shapes on the board', 'Shape Groups' => 'Find what all five boxes share',
    'Set A and Set B' => 'Tell two rules apart', 'Odd One Out' => 'Find the figure that differs', 'Matrix Patterns' => 'Fill the missing box',
    'Figure Analogy' => 'Make the same change', 'Turns and Mirrors' => 'Turn or flip a figure', 'Figure Overlay' => 'Put figures on top of each other',
    'Pattern Completion' => 'Find the missing piece',
];
/** Tells app.js how many questions there are for each difficulty, so the text can show the size of the test you get. */
$have = function (array $n): string {
    $n = array_map(fn($x) => array_sum((array)$x), $n);
    return " data-have='" . json_encode(['all' => array_sum($n)] + $n) . "'";
};
/** Sample picture of a type: the question picture, or its first choice when the question has none. */
$sample = function (?string $figure): string {
    $f = json_decode((string)$figure, true);
    $d = figure_draw($f['q'] ?? $f['A'] ?? null);
    return $d ? figure_svg($d, 'Sample: ' . $d[5]) : icon('grid', 48);
};
?>
<?= heading('grid', 'Abstract Reasoning', 'Pattern puzzles, from easy to hard. New random questions each time.') ?>
<?= cover('violet', 'fox-tip', 'Abstract Reasoning', 'Find the rule behind the shapes. Tests start easy and get harder.') ?>
<?php if (!$types): ?><div class="card"><?= empty_state('grid', 'No abstract reasoning questions yet. Please come back later.') ?></div><?php return; endif; ?>
<form method="post" action="/start" class="stack">
  <?= csrf_field() ?><input type="hidden" name="kind" value="logic">
  <section class="card logic-setup">
    <div><h2>Items</h2>
      <div class="chips" role="radiogroup" aria-label="Items">
        <?php foreach ([20 => '20 quick', 50 => '50 items', LOGIC_ITEMS => LOGIC_ITEMS . ' full test'] as $n => $label): ?><label class="chip"><input type="radio" name="count" value="<?= $n ?>" <?= $n === 20 ? 'checked' : '' ?>><?= e($label) ?></label><?php endforeach; ?>
      </div></div>
    <div><h2>Difficulty</h2>
      <?= difficulty_chips() ?></div>
    <button class="button button-lg" name="topic_id" value="0"><?= icon('play', 20) ?>Start <span<?= $have(array_merge_recursive(...array_column($types, 'n'))) ?>>20 items</span><?= by_difficulty(['all' => ''] + array_map(fn($d) => '· ' . $d[0], DIFFICULTIES)) ?></button>
    <small>Extra practice. It does not change your exam readiness.</small>
  </section>
  <section>
    <h2 class="section-title"><?= icon('target') ?>Or train one type</h2>
    <div class="type-grid">
      <?php foreach ($types as $id => $t): ?>
      <button class="type-card" name="topic_id" value="<?= (int)$id ?>">
        <span class="type-art"><?= by_difficulty(array_map($sample, ['all' => $t['figure']['easy'] ?? reset($t['figure'])] + $t['figure'])) ?></span>
        <strong><?= e($t['name']) ?></strong>
        <span><?= e($about[$t['name']] ?? '') ?></span>
        <span class="subject-meta"><b<?= $have($t['n']) ?>>20 items</b><span><?= icon('play', 16) ?>Start</span></span>
      </button>
      <?php endforeach; ?>
    </div>
  </section>
</form>
