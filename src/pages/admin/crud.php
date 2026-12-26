<?php
// Generic admin CRUD. One config per table covers: categories, topics, question bank (with answers,
// explanations, difficulty), review materials, announcements, achievements, mascot messages.
// Table and column names come only from this config, never from the request.
$catSql = 'select id, name as label from categories order by sort_order, name';
$topicSql = "select t.id, c.name || ' — ' || t.name as label from topics t join categories c on c.id = t.category_id order by c.sort_order, c.name, t.name";
$text = fn(string $label, int $max, bool $req = false, bool $full = false) => ['label' => $label, 'type' => 'text', 'max' => $max, 'required' => $req, 'full' => $full];
$area = fn(string $label, int $max, bool $req = false) => ['label' => $label, 'type' => 'textarea', 'max' => $max, 'required' => $req, 'full' => true];
$bool = fn(string $label, int $default = 0) => ['label' => $label, 'type' => 'bool', 'default' => $default];

$configs = [
    'categories' => ['title' => 'Subject categories', 'icon' => 'layers', 'one' => 'category', 'search' => 'name', 'order' => 'sort_order, name',
        'list' => ['name', 'for_professional', 'for_subprofessional', 'sort_order'],
        'fields' => [
            'name' => $text('Name', 100, true),
            'sort_order' => ['label' => 'Display order', 'type' => 'number', 'min' => 0, 'max' => 999, 'default' => 0],
            'description' => $area('Description', 500),
            'for_professional' => $bool('Included in Professional', 1),
            'for_subprofessional' => $bool('Included in Subprofessional', 1),
        ]],
    'topics' => ['title' => 'Topics', 'icon' => 'tag', 'one' => 'topic', 'search' => 'name', 'order' => 'category_id, name',
        'list' => ['name', 'category_id'], 'filters' => ['category_id'],
        'fields' => [
            'category_id' => ['label' => 'Category', 'type' => 'select', 'sql' => $catSql, 'required' => true],
            'name' => $text('Topic name', 100, true),
        ]],
    'questions' => ['title' => 'Question bank', 'icon' => 'help', 'one' => 'question', 'search' => 'stem', 'order' => 'id desc',
        'list' => ['stem', 'topic_id', 'difficulty', 'correct_choice', 'in_diagnostic', 'is_active'], 'filters' => ['topic_id', 'difficulty'],
        'fields' => [
            'topic_id' => ['label' => 'Topic', 'type' => 'select', 'sql' => $topicSql, 'required' => true],
            'difficulty' => ['label' => 'Difficulty', 'type' => 'select', 'options' => ['easy' => 'Easy', 'moderate' => 'Moderate', 'difficult' => 'Difficult'], 'required' => true, 'default' => 'moderate'],
            'stem' => $area('Question', 3000, true),
            'choice_a' => $text('Choice A', 500, true),
            'choice_b' => $text('Choice B', 500, true),
            'choice_c' => $text('Choice C', 500, true),
            'choice_d' => $text('Choice D', 500, true),
            'correct_choice' => ['label' => 'Correct answer', 'type' => 'select', 'options' => array_combine(CHOICES, CHOICES), 'required' => true],
            'explanation' => $area('Explanation', 3000),
            'in_diagnostic' => $bool('Use in diagnostic test'),
            'is_active' => $bool('Active', 1),
        ]],
    'materials' => ['title' => 'Review materials', 'icon' => 'book', 'one' => 'material', 'search' => 'title', 'order' => 'id desc',
        'list' => ['title', 'category_id', 'file_url', 'is_published'], 'filters' => ['category_id'],
        'fields' => [
            'title' => $text('Title', 200, true, true),
            'category_id' => ['label' => 'Category', 'type' => 'select', 'sql' => $catSql],
            'topic_id' => ['label' => 'Topic', 'type' => 'select', 'sql' => $topicSql],
            'body' => $area('Lesson text', 20000),
            'file_url' => ['label' => 'Attachment (PDF or image, max 4 MB)', 'type' => 'file', 'full' => true],
            'is_published' => $bool('Published'),
        ]],
    'announcements' => ['title' => 'Announcements', 'icon' => 'megaphone', 'one' => 'announcement', 'search' => 'title', 'order' => 'created_at desc',
        'list' => ['title', 'is_published', 'created_at'],
        'fields' => [
            'title' => $text('Title', 200, true, true),
            'body' => $area('Message', 2000, true),
            'is_published' => $bool('Published', 1),
        ]],
    'achievements' => ['title' => 'Achievements', 'icon' => 'award', 'one' => 'achievement', 'search' => 'name', 'order' => 'rule, threshold',
        'list' => ['name', 'rule', 'subject', 'threshold', 'is_active'],
        'fields' => [
            'name' => $text('Badge name', 100, true),
            'icon' => ['label' => 'Icon', 'type' => 'select', 'options' => array_combine($i = ['award', 'star', 'crown', 'swords', 'shield', 'flame', 'target', 'eye', 'play', 'clipboard', 'clock', 'check', 'zap', 'layers', 'sparkle', 'cpu', 'book'], array_map('ucfirst', $i)), 'required' => true, 'default' => 'award'],
            'description' => $text('Description', 300, true, true),
            'rule' => ['label' => 'Earned when', 'type' => 'select', 'required' => true, 'options' => [
                'attempts' => 'Finished sets ≥ threshold', 'streak' => 'Study streak (days) ≥ threshold', 'mock_score' => 'Best mock score (%) ≥ threshold',
                'mastery' => 'Mastery (%) ≥ threshold', 'diagnostic' => 'Diagnostic taken (threshold 1)', 'correct' => 'Different questions right ≥ threshold',
                'mocks' => 'Finished mock exams ≥ threshold', 'perfect' => 'Perfect sets of 10+ items ≥ threshold', 'fixed' => 'Mistakes fixed ≥ threshold']],
            'subject' => ['label' => 'Subject (only for mastery and questions right)', 'type' => 'select',
                'sql' => 'select name as id, name as label from (select name from categories union select name from topics) s order by name'],
            'threshold' => ['label' => 'Threshold', 'type' => 'number', 'min' => 1, 'max' => 1000, 'default' => 1],
            'is_active' => $bool('Active', 1),
        ]],
    'mascot_messages' => ['title' => 'Mascot messages', 'icon' => 'smile', 'one' => 'message', 'search' => 'message', 'order' => 'context, id',
        'list' => ['message', 'context', 'is_active'], 'filters' => ['context'],
        'fields' => [
            'context' => ['label' => 'Shown when', 'type' => 'select', 'required' => true, 'options' => [
                'dashboard' => 'Dashboard greeting', 'low_score' => 'After a low score', 'high_score' => 'After a high score', 'streak' => 'On a study streak', 'tip' => 'Study tip (any time)']],
            'message' => $area('Message', 300, true),
            'is_active' => $bool('Active', 1),
        ]],
];

$table = $routeArg;
$cfg = $configs[$table];
$fields = $cfg['fields'];
foreach ($fields as &$f) {
    if (isset($f['sql'])) $f['options'] = array_column(rows($f['sql']), 'label', 'id');
}
unset($f);
$title = $cfg['title'];
$listUrl = $path . (($qs = http_build_query(array_diff_key($_GET, ['edit' => 1, 'add' => 1]))) ? "?$qs" : '');
$errors = [];
$editing = null;

if (is_post()) {
    $id = (int)post('id');
    if (post('action') === 'delete') {
        // Deleting an answered question would also delete its answers and change past results.
        $keep = $table === 'questions' ? ' and not exists (select 1 from answers where question_id = questions.id)' : '';
        try {
            q("delete from $table where id = ?$keep", [$id]);
            if ($keep && val('select 1 from questions where id = ?', [$id])) {
                flash('This question was already answered, so deleting it would change past results. Turn off "Active" to hide it instead.', 'error');
                redirect("$path?edit=$id");
            }
            audit('Deleted ' . $cfg['one'], "#$id");
            flash(ucfirst($cfg['one']) . ' deleted.');
        } catch (PDOException $e) {
            if (!in_array($e->getCode(), ['23503', '23001'], true)) throw $e;   // Postgres 18+ reports "on delete restrict" as 23001
            flash('Cannot delete: other records still use this ' . $cfg['one'] . '.', 'error');
        }
        redirect($listUrl);
    }
    $data = [];
    foreach ($fields as $k => $f) {
        if ($f['type'] === 'file') {
            $up = $_FILES[$k] ?? null;
            if ($up && $up['error'] === UPLOAD_ERR_OK) {
                try { $data[$k] = storage_upload($up); } catch (RuntimeException $ex) { $errors[$k] = $ex->getMessage(); }
            } elseif ($up && $up['error'] !== UPLOAD_ERR_NO_FILE) {
                $errors[$k] = 'Upload failed. The file may be larger than 4 MB.';
            } elseif (post($k . '_remove') === '1') {
                $data[$k] = null;
            }
            continue;
        }
        if ($f['type'] === 'bool') { $data[$k] = post($k) === '1' ? 1 : 0; continue; }
        $v = post($k);
        if ($v === '') {
            if (!empty($f['required'])) $errors[$k] = 'Required.';
            $data[$k] = null;
            continue;
        }
        if ($f['type'] === 'number') {
            if (!preg_match('/^-?\d+$/', $v) || (int)$v < $f['min'] || (int)$v > $f['max']) $errors[$k] = "Enter a whole number from {$f['min']} to {$f['max']}.";
            $v = (int)$v;
        } elseif ($f['type'] === 'select') {
            if (!array_key_exists($v, $f['options'])) $errors[$k] = 'Choose a valid option.';
        } elseif (mb_strlen($v) > $f['max']) {
            $errors[$k] = "Too long. Maximum {$f['max']} characters.";
        }
        $data[$k] = $v;
    }
    if (!$errors) {
        try {
            if ($id) {
                q("update $table set " . implode(', ', array_map(fn($c) => "$c = ?", array_keys($data))) . ' where id = ?', [...array_values($data), $id]);
            } else {
                $id = (int)val("insert into $table (" . implode(', ', array_keys($data)) . ') values (' . implode(', ', array_fill(0, count($data), '?')) . ') returning id', array_values($data));
            }
            audit((post('id') ? 'Updated ' : 'Created ') . $cfg['one'], "#$id " . mb_strimwidth((string)($data[$cfg['list'][0]] ?? ''), 0, 80, '…'));
            flash(ucfirst($cfg['one']) . ' saved.');
            redirect($listUrl);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23505') throw $e;
            $errors['_'] = 'A record with the same name already exists.';
        }
    }
    $editing = ['id' => $id ?: null] + $data + ($id ? (row("select * from $table where id = ?", [$id]) ?? []) : []);
} elseif (get('edit') !== '') {
    $editing = row("select * from $table where id = ?", [(int)get('edit')]);
} elseif (get('add') === '1') {
    $editing = ['id' => null] + array_map(fn($f) => $f['default'] ?? '', $fields);
}

// List with search, filters, pagination.
$where = ['true'];
$params = [];
if (get('q') !== '') {
    $where[] = "{$cfg['search']}::text ilike :q";
    $params['q'] = '%' . get('q') . '%';
}
foreach ($cfg['filters'] ?? [] as $k) {
    if (get($k) !== '' && array_key_exists(get($k), $fields[$k]['options'])) {
        $where[] = "$k = :$k";
        $params[$k] = get($k);
    }
}
$per = 25;
$page = page_num();
$total = (int)val("select count(*) from $table where " . implode(' and ', $where), $params);
$list = rows("select * from $table where " . implode(' and ', $where) . " order by {$cfg['order']} limit $per offset " . (($page - 1) * $per), $params);

$cell = function (string $k, mixed $v) use ($fields): string {
    $f = $fields[$k] ?? ['type' => str_ends_with($k, '_at') ? 'date' : 'text'];
    return match (true) {
        $f['type'] === 'bool' => truthy($v) ? pill('Yes', 'green') : pill('No', 'gray'),
        $f['type'] === 'select' => e($f['options'][$v] ?? '—'),
        $f['type'] === 'file' => $v ? '<a href="' . e($v) . '" target="_blank" rel="noopener">File</a>' : '—',
        $f['type'] === 'date' => e(fmt_date($v)),
        default => '<span class="truncate">' . e($v) . '</span>',
    };
};
$multipart = in_array('file', array_column($fields, 'type'), true);
?>
<?= heading($cfg['icon'], $cfg['title'], "$total records") ?>
<?php ob_start(); ?>
<form class="cover-search flow" data-autosubmit>
  <span class="search"><?= icon('search', 18) ?><input name="q" value="<?= e(get('q')) ?>" placeholder="Search" aria-label="Search"></span>
  <button class="button button-yellow" aria-label="Search"><?= icon('search', 20) ?><span>Search</span></button>
  <?php foreach ($cfg['filters'] ?? [] as $k): ?>
    <select name="<?= $k ?>" aria-label="<?= e($fields[$k]['label']) ?>"><option value="">All: <?= e($fields[$k]['label']) ?></option>
      <?php foreach ($fields[$k]['options'] as $ov => $ol): ?><option value="<?= e($ov) ?>" <?= get($k) === (string)$ov ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select>
  <?php endforeach; ?>
</form>
<?php $filters = ob_get_clean(); ?>
<?php [$hue, $fox] = ['categories' => ['green', 'fox-tip'], 'topics' => ['violet', 'fox-coach'], 'questions' => ['blue', 'fox-clipboard'], 'materials' => ['violet', 'fox-study'],
    'announcements' => ['red', 'fox-wave'], 'achievements' => ['amber', 'fox-cheer']][$table] ?? ['blue', 'fox-wave']; ?>
<?= cover($hue, $fox, $cfg['title'], number_format($total) . ' record' . ($total === 1 ? '' : 's'), $filters . '<a class="button button-glass" href="?' . e(http_build_query(array_merge(array_diff_key($_GET, ['edit' => 1]), ['add' => 1]))) . '">' . icon('plus') . 'Add ' . e($cfg['one']) . '</a>') ?>
<section class="card">
<?php if (!$list): ?><?= empty_state($cfg['icon'], 'No records found.') ?>
<?php else: ?>
  <div class="table-wrap"><table class="responsive-table">
    <thead><tr><?php foreach ($cfg['list'] as $k): ?><th><?= e($fields[$k]['label'] ?? ucfirst(str_replace('_', ' ', $k))) ?></th><?php endforeach; ?><th></th></tr></thead>
    <tbody><?php foreach ($list as $r): ?>
      <tr><?php foreach ($cfg['list'] as $k): ?><td data-label="<?= e($fields[$k]['label'] ?? ucfirst(str_replace('_', ' ', $k))) ?>"><?= $cell($k, $r[$k]) ?></td><?php endforeach; ?>
        <td data-label=""><div class="actions" style="flex-wrap:nowrap">
          <a class="button button-secondary button-small" href="?<?= e(http_build_query(array_merge(array_diff_key($_GET, ['add' => 1]), ['edit' => $r['id']]))) ?>" aria-label="Edit"><?= icon('edit', 18) ?></a>
          <form method="post" data-confirm="Delete this <?= e($cfg['one']) ?>? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="button button-secondary button-small" aria-label="Delete"><?= icon('trash', 18) ?></button></form>
        </div></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= pager($total, $page, $per) ?>
<?php endif; ?>
</section>

<?php if ($editing !== null): ?>
<a class="modal-backdrop" href="<?= e($listUrl) ?>" aria-label="Close"></a>
<dialog open class="modal" aria-labelledby="form-title">
  <div class="modal-head"><h2 id="form-title"><?= $editing['id'] ? 'Edit' : 'Add' ?> <?= e($cfg['one']) ?></h2><a class="icon-button" href="<?= e($listUrl) ?>" aria-label="Close" style="color:var(--muted)">×</a></div>
  <?php if (isset($errors['_'])): ?><div class="errors"><?= e($errors['_']) ?></div><?php elseif ($errors): ?><div class="errors">Please fix the fields marked below.</div><?php endif; ?>
  <form method="post" <?= $multipart ? 'enctype="multipart/form-data"' : '' ?>>
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?: '' ?>">
    <?php if (!empty($editing['figure'])): ?><?= question_figure($editing) ?><div class="choices"><?php foreach (CHOICES as $c): ?><div class="choice"><span><b><?= $c ?>.</b> <?= choice_html($editing, $c) ?></span></div><?php endforeach; ?></div><?php endif; ?>
    <div class="form-grid">
    <?php foreach ($fields as $k => $f): $v = $editing[$k] ?? ''; $err = isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : ''; ?>
      <?php if ($f['type'] === 'bool'): ?>
        <label class="check"><input type="checkbox" name="<?= $k ?>" value="1" <?= truthy($v) ? 'checked' : '' ?>><?= e($f['label']) ?></label>
      <?php elseif ($f['type'] === 'select'): ?>
        <label class="<?= !empty($f['full']) ? 'full' : '' ?>"><?= e($f['label']) ?><select name="<?= $k ?>" <?= !empty($f['required']) ? 'required' : '' ?>>
          <?php if (empty($f['required'])): ?><option value="">None</option><?php endif; ?>
          <?php foreach ($f['options'] as $ov => $ol): ?><option value="<?= e($ov) ?>" <?= (string)$v === (string)$ov ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
        </select><?= $err ?></label>
      <?php elseif ($f['type'] === 'textarea'): ?>
        <label class="full"><?= e($f['label']) ?><textarea name="<?= $k ?>" maxlength="<?= $f['max'] ?>" <?= !empty($f['required']) ? 'required' : '' ?>><?= e($v) ?></textarea><?= $err ?></label>
      <?php elseif ($f['type'] === 'file'): ?>
        <label class="full"><?= e($f['label']) ?><input type="file" name="<?= $k ?>" accept=".pdf,.png,.jpg,.jpeg,.webp"><?= $err ?>
          <?php if ($v): ?><span class="cell-sub">Current: <a href="<?= e($v) ?>" target="_blank" rel="noopener">open file</a></span><?php endif; ?></label>
        <?php if ($v): ?><label class="check full"><input type="checkbox" name="<?= $k ?>_remove" value="1">Remove current file</label><?php endif; ?>
      <?php else: ?>
        <label class="<?= !empty($f['full']) ? 'full' : '' ?>"><?= e($f['label']) ?><input type="<?= $f['type'] === 'number' ? 'number' : 'text' ?>" name="<?= $k ?>" value="<?= e($v) ?>"
          <?= $f['type'] === 'number' ? 'min="' . $f['min'] . '" max="' . $f['max'] . '"' : 'maxlength="' . $f['max'] . '"' ?> <?= !empty($f['required']) ? 'required' : '' ?>><?= $err ?></label>
      <?php endif; ?>
    <?php endforeach; ?>
    </div>
    <div class="actions" style="justify-content:flex-end;margin-top:8px"><a class="button button-secondary" href="<?= e($listUrl) ?>">Cancel</a><button class="button"><?= icon('check') ?>Save</button></div>
  </form>
</dialog>
<?php endif; ?>
