<?php
// Review materials: categories, search, filters, and lesson cards. Published only, filtered to the examinee's level.
$title = 'Review Materials';
$cats = level_categories($user['level']);
$where = 'm.is_published and (m.category_id is null or ' . level_column($user['level']) . ')';
$params = [];
if (get('category') !== '') {
    $where .= ' and m.category_id = :cat';
    $params['cat'] = (int)get('category');
}
if (get('q') !== '') {
    $where .= ' and (m.title ilike :q or m.body ilike :q)';
    $params['q'] = '%' . get('q') . '%';
}
$list = rows("select m.id, m.title, m.file_url, m.body, m.created_at, c.name as category, t.name as topic
    from materials m left join categories c on c.id = m.category_id left join topics t on t.id = m.topic_id
    where $where order by c.sort_order nulls last, m.title limit 200", $params);
$perCat = array_column(rows('select category_id, count(*) as n from materials where is_published group by category_id'), 'n', 'category_id');
$totalLessons = array_sum(array_map(fn($c) => (int)($perCat[$c['id']] ?? 0), $cats));
?>
<?= heading('book', 'Review Materials', 'Comprehensive, organized, and easy-to-follow review lessons for the Civil Service Examination.') ?>
<div class="grid grid-wide">
  <?= mascot_card('Study by subject, then check what you learned with a 10-item practice at the end of each lesson. Consistent, focused review brings you closer to your goal!', 'tip') ?>
  <section class="card">
    <h2><?= icon('book') ?>Your Library</h2>
    <div class="actions" style="justify-content:space-between"><span class="big-number" style="font-size:36px"><?= $totalLessons ?></span><small>lessons for <?= e(LEVELS[$user['level']]) ?></small></div>
    <div class="bar" style="margin-top:12px"><span style="width:<?= $totalLessons ? 100 : 2 ?>%"></span></div>
  </section>
</div>
<form class="toolbar" style="margin-top:16px">
  <div class="search"><?= icon('search', 18) ?><input name="q" value="<?= e(get('q')) ?>" placeholder="Search review materials, lessons, or topics…" aria-label="Search materials"></div>
  <select name="category" aria-label="Category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= get('category') === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <button class="button button-secondary">Filter</button>
</form>
<h2 style="display:flex;align-items:center;gap:8px;margin:8px 0 12px"><?= icon('layers') ?>Categories</h2>
<div class="grid grid-3" style="margin-bottom:16px">
<?php foreach ($cats as $c): [$ic, $tone] = cat_style($c['name']); ?>
  <a class="cat-card" href="?category=<?= (int)$c['id'] ?>"><?= tone_tile($ic, $tone) ?><div><strong><?= e($c['name']) ?></strong><small><?= $n = (int)($perCat[$c['id']] ?? 0) ?> lesson<?= $n === 1 ? '' : 's' ?></small></div><span class="icon-arrow"><?= icon('arrow-right', 18) ?></span></a>
<?php endforeach; ?>
</div>
<section class="card">
  <div class="card-head"><h2><?= icon('star') ?><?= get('category') !== '' || get('q') !== '' ? 'Results' : 'All Lessons' ?></h2><?php if (get('category') !== '' || get('q') !== ''): ?><a href="/materials">Clear filters</a><?php endif; ?></div>
  <?php if (!$list): ?><?= empty_state('book', 'No materials found yet.') ?>
  <?php else: ?><ul class="list"><?php foreach ($list as $m): [$ic, $tone] = cat_style((string)$m['category']); ?>
    <li><?= tone_tile($m['file_url'] ? 'file' : $ic, $tone) ?>
      <div><a href="/material?id=<?= (int)$m['id'] ?>" style="color:var(--navy);font-size:16px"><?= e($m['title']) ?></a>
        <span class="cell-sub"><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', (string)$m['body']), 0, 110, '…')) ?></span>
        <div class="actions" style="margin-top:4px"><?= pill($m['category'] ?? 'General', $tone === 'orange' ? 'amber' : $tone) ?><?= $m['topic'] ? pill($m['topic'], 'gray') : '' ?></div></div>
      <a class="button button-secondary button-small" href="/material?id=<?= (int)$m['id'] ?>">Read</a></li>
  <?php endforeach; ?></ul><?php endif; ?>
</section>
