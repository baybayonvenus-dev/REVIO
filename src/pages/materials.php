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
<?php if ($showFeatured): ?>
<section class="card library-feature" aria-labelledby="reviewer-feature-title">
  <?= mascot_img('fox-study', 64, 'library-fox') ?>
  <div>
    <h2 id="reviewer-feature-title">600-question practice reviewer</h2>
    <p>Original REVIO exercises across five subjects, with answers and explanations. Read it here or save the PDF.</p>
  </div>
  <div class="actions library-feature-actions">
    <a class="button button-yellow" href="/material?id=<?= $featuredId ?>"><?= icon('book', 19) ?>Read now</a>
    <a class="button button-secondary" href="<?= e($featuredUrl) ?>" download><?= icon('download', 19) ?>PDF</a>
  </div>
</section>
<?php endif; ?>
<form class="toolbar library-filters" method="get" action="/materials" aria-label="Filter review materials">
  <label class="library-field library-search">
    <span>Search</span>
    <span class="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search titles, topics, or keywords"></span>
  </label>
  <label class="library-field">
    <span>Category</span>
    <select name="category">
      <option value="">All categories</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $category === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label class="library-field">
    <span>Format</span>
    <select name="format">
      <?php foreach ($formats as $value => $label): ?><option value="<?= e($value) ?>" <?= $format === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label class="library-field">
    <span>Source year</span>
    <select name="year">
      <?php foreach ($years as $value => $label): ?><option value="<?= e((string)$value) ?>" <?= $year === (string)$value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </label>
  <button class="button button-secondary">Filter</button>
</form>
<h2 class="library-categories"><?= icon('layers') ?>Categories</h2>
<div class="grid grid-3 cat-scroll library-category-list">
<?php foreach ($cats as $c):
    [$ic, $tone] = cat_style($c['name']);
    $n = (int)($perCat[$c['id']] ?? 0);
    $link = '/materials?' . http_build_query(array_filter(
        ['category' => $c['id'], 'q' => $search, 'format' => $format, 'year' => $year],
        fn($value) => $value !== ''
    ));
?>
  <a class="cat-card" href="<?= e($link) ?>"<?= $category === (string)$c['id'] ? ' aria-current="true"' : '' ?>><?= tone_tile($ic, $tone) ?><div><strong><?= e($c['name']) ?></strong><small><?= $n ?> material<?= $n === 1 ? '' : 's' ?></small></div><span class="icon-arrow"><?= icon('arrow-right', 18) ?></span></a>
<?php endforeach; ?>
</div>
<section class="card library-results" aria-labelledby="library-results-title">
  <div class="card-head">
    <h2 id="library-results-title"><?= icon('book') ?><?= $filtered ? 'Results' : 'All materials' ?></h2>
    <?php if ($filtered): ?><a href="/materials">Clear filters</a><?php endif; ?>
  </div>
  <div class="library-overview">
    <?php if ($filtered): ?><p><strong><?= count($list) ?> matching material<?= count($list) === 1 ? '' : 's' ?></strong></p><?php endif; ?>
    <p><?= $totalMaterials ?> published for <?= e(LEVELS[$user['level']]) ?> <span aria-hidden="true">·</span> <?= $totalLessons ?> lesson<?= $totalLessons === 1 ? '' : 's' ?> <span aria-hidden="true">·</span> <?= $totalReferences ?> PDF/reference<?= $totalReferences === 1 ? '' : 's' ?></p>
    <p>CSC records dated 2020–2025 document exam announcements, cancellations, or guidance. Practice reviewers have their own answer labels.</p>
  </div>
  <?php if (!$list): ?>
    <?= empty_state('book', $filtered ? 'No materials match these filters. Try a different search or clear the filters.' : 'No materials have been published for this level yet.') ?>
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
</section>
