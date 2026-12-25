<?php
$title = 'Review Materials';
$cats = level_categories($user['level']);
$category = get('category');
$search = get('q');
$formats = ['' => 'All formats', 'lesson' => 'Lessons', 'pdf' => 'PDFs',
    'practice' => 'Practice reviewers', 'guide' => 'Guides', 'archive' => 'Archive notices'];
$years = ['' => 'Any year'];
foreach (range(2020, 2025) as $sourceYear) {
    $years[$sourceYear] = (string)$sourceYear;
}
$years[2026] = '2026 · REVIO edition';
$years['undated'] = 'Undated';
$format = get('format');
$year = get('year');
$format = array_key_exists($format, $formats) ? $format : '';
$year = array_key_exists($year, $years) ? $year : '';
$filtered = $category !== '' || $search !== '' || $format !== '' || $year !== '';

$levelWhere = 'm.is_published and (m.category_id is null or ' . level_column($user['level']) . ')';
$featuredUrl = '/assets/reviewers/revio-practice-600.pdf';
$counts = rows("select m.category_id, count(*) as total,
        count(*) filter (where coalesce(m.file_url, '') = '') as lessons,
        max(m.id) filter (where m.file_url = :featured) as featured
    from materials m left join categories c on c.id = m.category_id
    where $levelWhere group by m.category_id", ['featured' => $featuredUrl]);
$featuredId = (int)max([0, ...array_column($counts, 'featured')]);
$showFeatured = $featuredId > 0;
$totalMaterials = array_sum(array_column($counts, 'total'));
$totalLessons = array_sum(array_column($counts, 'lessons'));
$totalReferences = $totalMaterials - $totalLessons;
// Uncategorized materials group under a null category_id; null array keys are deprecated in PHP 8.5.
$perCat = array_column(array_filter($counts, fn($r) => $r['category_id'] !== null), 'total', 'category_id');

$where = $levelWhere;
$params = [];
if ($category !== '') {
    $where .= ' and m.category_id = :cat';
    $params['cat'] = (int)$category;
}
if ($search !== '') {
    $where .= ' and (m.title ilike :q or m.body ilike :q or t.name ilike :q)';
    $params['q'] = '%' . $search . '%';
}
$list = rows("select m.id, m.title, m.file_url, m.body, c.name as category, t.name as topic
    from materials m left join categories c on c.id = m.category_id left join topics t on t.id = m.topic_id
    where $where order by c.sort_order nulls last, m.title", $params);
$list = reviewer_filter_materials($list, $format, $year);
?>
<?= heading('book', 'Review Materials', 'Browse lessons, practice reviewers, and Civil Service Commission references.') ?>
<?php ob_start(); ?>
<form class="cover-search" method="get" action="/materials" aria-label="Filter review materials" data-autosubmit>
  <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
  <span class="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search lessons and topics" aria-label="Search titles, topics, or keywords"></span>
  <button class="button button-yellow" aria-label="Search"><?= icon('search', 20) ?><span>Search</span></button>
  <select name="format" aria-label="Format">
    <?php foreach ($formats as $value => $label): ?><option value="<?= e($value) ?>" <?= $format === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <select name="year" aria-label="Source year">
    <?php foreach ($years as $value => $label): ?><option value="<?= e((string)$value) ?>" <?= $year === (string)$value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
  </select>
</form>
<?php $filters = ob_get_clean(); ?>
<?= cover('violet', 'fox-study', 'Review Materials', "$totalLessons lesson" . ($totalLessons === 1 ? '' : 's') . " and $totalReferences reference" . ($totalReferences === 1 ? '' : 's') . ' for ' . LEVELS[$user['level']], $filters) ?>
<nav class="cat-pops" aria-label="Subjects">
<?php foreach ($cats as $c):
    $n = (int)($perCat[$c['id']] ?? 0);
    $link = '/materials?' . http_build_query(array_filter(
        ['category' => $c['id'], 'q' => $search, 'format' => $format, 'year' => $year],
        fn($value) => $value !== ''
    ));
?>
  <a class="cat-pop hue-<?= cat_style($c['name'])[1] ?>" href="<?= e($link) ?>"<?= $category === (string)$c['id'] ? ' aria-current="true"' : '' ?>><?= subject_art($c['name']) ?><span><strong><?= e($c['name']) ?></strong><small><?= $n ?> material<?= $n === 1 ? '' : 's' ?></small></span></a>
<?php endforeach; ?>
</nav>
<?php if ($showFeatured && !$filtered): ?>
<section class="library-feature hue-navy" aria-labelledby="reviewer-feature-title">
  <?= art('feat-materials', '', 130) ?>
  <div>
    <h2 id="reviewer-feature-title">600-question practice reviewer</h2>
    <p>Five subjects, with answers and explanations.</p>
    <div class="actions">
      <a class="button button-yellow" href="/material?id=<?= $featuredId ?>"><?= icon('book', 19) ?>Read now</a>
      <a class="button button-glass" href="<?= e($featuredUrl) ?>" download><?= icon('download', 19) ?>PDF</a>
    </div>
  </div>
</section>
<?php endif; ?>
<section class="library-results" aria-labelledby="library-results-title">
  <div class="dash-head">
    <h2 id="library-results-title"><?= $filtered ? count($list) . ' matching material' . (count($list) === 1 ? '' : 's') : 'All materials' ?></h2>
    <?php if ($filtered): ?><a href="/materials">Clear filters</a><?php endif; ?>
  </div>
  <?php if (!$list): ?>
    <div class="card"><?= empty_state('book', $filtered ? 'No materials match these filters. Try a different search or clear the filters.' : 'No materials have been published for this level yet.') ?></div>
  <?php else: ?>
    <div class="lesson-list">
      <?php foreach ($list as $m):
          [$ic, $tone] = cat_style((string)$m['category']);
          $meta = $m['file_url'] ? reviewer_metadata($m['file_url']) : null;
          $description = $meta['summary'] ?? preg_replace('/\s+/', ' ', (string)$m['body']);
          $kind = match ($meta['kind'] ?? null) {
              'practice' => 'Practice reviewer',
              'guide' => 'Guide',
              'archive' => 'Archive notice',
              default => $m['file_url'] ? 'Reference' : 'Lesson',
          };
      ?>
      <a class="lesson" href="/material?id=<?= (int)$m['id'] ?>">
        <?= tone_tile($m['file_url'] ? 'file' : $ic, $tone) ?>
        <div class="lesson-body">
          <strong><?= e($m['title']) ?></strong>
          <?php if ($description !== ''): ?><p><?= e(mb_strimwidth($description, 0, 160, '…')) ?></p><?php endif; ?>
          <?php if ($meta): ?>
            <div class="library-source-line">
              <span><?= e($meta['publisher']) ?> <span aria-hidden="true">·</span> <?= e($meta['year'] === null ? 'Undated' : (string)$meta['year']) ?></span>
              <span><?= e($meta['answer_status']) ?></span>
            </div>
          <?php endif; ?>
          <div class="lesson-tags">
            <?= pill($kind, $meta ? 'amber' : 'gray') ?>
            <?= reviewer_bank_slugs((string)$m['file_url']) ? pill('Read in app', 'green') : ($meta && $meta['format'] === 'pdf' ? pill('PDF', 'gray') : '') ?>
            <?= pill($m['category'] ?? 'All subjects', $tone) ?>
            <?= $m['topic'] ? pill($m['topic'], 'gray') : '' ?>
          </div>
        </div>
        <span class="lesson-go"><?= icon('arrow-right', 18) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <p class="library-note"><?= icon('help', 16) ?>CSC records dated 2020–2025 are exam announcements, cancellations, or guidance. Practice reviewers have their own answer labels.</p>
</section>
