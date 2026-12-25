<?php
// Examinee performance monitoring: one examinee's mastery, readiness, and attempts.
$u = row("select * from users where id = ? and role = 'examinee'", [(int)get('id')]);
if (!$u) redirect('/admin/users');
$title = $u['full_name'];
$level = $u['level'] ?? 'professional';
$topics = topic_mastery((int)$u['id'], $level);
$cats = category_rollup($topics);
$ready = readiness_for($u + ['level' => $level]);
$attempts = rows('select id, kind, percent, score, total, submitted_at from attempts where user_id = ? and submitted_at is not null order by submitted_at desc limit 15', [$u['id']]);
?>
<?= heading('user', $u['full_name'], $u['email'] . ' · ' . (LEVELS[$u['level']] ?? 'No level') . ' · ' . ($u['city'] ?? null ? "{$u['city']}, {$u['province']}" : 'City not shared') . (payment_on() ? ' · ' . access_label($u)[0] : '')) ?>
<?= cover('blue', 'fox-clipboard', $u['full_name'], $u['email'] . ' · ' . (LEVELS[$u['level']] ?? 'No level') . ' · ' . ($u['city'] ?? null ? "{$u['city']}, {$u['province']}" : 'City not shared') . (payment_on() ? ' · ' . access_label($u)[0] : ''), stat_row([
    ['target', $ready['label'], $ready['index'] . '%'], ['flame', 'Day streak', current_streak($u['last_active_date'], date('Y-m-d'), (int)$u['streak_days'])],
    ['clipboard', 'Recent sets', count($attempts)], ['calendar', 'Exam date', $u['exam_date'] ? fmt_date($u['exam_date'], 'M j') : '—']]), cover_back('/admin/users', 'Users')) ?>
<section>
  <div class="dash-head"><h2>Subject mastery</h2></div>
  <div class="learns"><?php foreach ($cats as $c): ?><?= subject_card($c['name'], $c['pct'], (int)$c['answered'] . ' answers') ?><?php endforeach; ?></div>
</section>
<section class="card"><h2><?= icon('list') ?>Readiness notes</h2>
    <?php if (!$ready['reasons']): ?><?= empty_state('check', 'Meets every readiness criterion.') ?><?php else: ?><ol class="next-steps"><?php foreach ($ready['reasons'] as $reason): ?><li><?= e($reason) ?></li><?php endforeach; ?></ol><?php endif; ?>
  </section>
<section class="card"><h2><?= icon('clock') ?>Recent attempts</h2>
<?php if (!$attempts): ?><?= empty_state('clock', 'No finished attempts.') ?>
<?php else: ?><div class="table-wrap"><table class="responsive-table"><thead><tr><th>Activity</th><th>Date</th><th>Score</th><th>Percent</th><th></th></tr></thead><tbody>
  <?php foreach ($attempts as $a): ?><tr><td data-label="Activity"><?= e(kind_label($a['kind'])) ?></td><td data-label="Date"><?= e(fmt_date($a['submitted_at'], 'M j, Y g:i A')) ?></td>
    <td data-label="Score"><?= (int)$a['score'] ?> / <?= (int)$a['total'] ?></td><td data-label="Percent"><?= number_format((float)$a['percent'], 1) ?>%</td>
    <td data-label=""><a class="button button-secondary button-small" href="/result?id=<?= (int)$a['id'] ?>">View</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</section>
